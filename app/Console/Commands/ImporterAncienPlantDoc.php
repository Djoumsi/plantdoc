<?php

namespace App\Console\Commands;

use App\Enums\Role;
use App\Models\AnalyseImage;
use App\Models\Diagnostic;
use App\Models\Maladie;
use App\Models\MaladieRegion;
use App\Models\Plante;
use App\Models\Region;
use App\Models\Symptome;
use App\Models\Traitement;
use App\Models\Utilisateur;
use Illuminate\Console\Command;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * Transfère la base de l'ancien PlantDoc (connexion « legacy ») vers le nouveau schéma.
 * Rejouable : chaque enregistrement est retrouvé par une clé naturelle (nom, email…)
 * avant d'être créé, et un diagnostic déjà importé n'est pas dupliqué.
 */
class ImporterAncienPlantDoc extends Command
{
    protected $signature = 'plantdoc:importer-ancien {--sans-seed : ne pas lancer le seeder des saisons et articles}';

    protected $description = "Importe régions, cultures, maladies, utilisateurs et diagnostics de l'ancien PlantDoc";

    private const ROLES = [1 => Role::AGRICULTEUR, 2 => Role::EXPERT, 3 => Role::ADMIN];

    private ConnectionInterface $ancien;

    /** @var array<string, array<int, int>> ancien id => nouvel id, par table */
    private array $correspondances = [];

    public function handle(): int
    {
        try {
            $this->ancien = DB::connection('legacy');
            $this->ancien->getPdo();
        } catch (Throwable $e) {
            $this->error('Base ancienne inaccessible : '.$e->getMessage());

            return self::FAILURE;
        }

        DB::transaction(function () {
            $this->importerRegions();
            $this->importerPlantes();
            $this->importerMaladies();
            $this->importerUtilisateurs();
            $this->importerDiagnostics();
        });

        if (! $this->option('sans-seed')) {
            $this->call('db:seed', ['--force' => true]);
        }

        $this->table(['Table', 'Lignes importées'], collect($this->correspondances)
            ->map(fn ($ids, $table) => [$table, count($ids)])->values()->all());

        return self::SUCCESS;
    }

    private function importerRegions(): void
    {
        foreach ($this->ancien->table('regions')->get() as $r) {
            $region = Region::updateOrCreate(['nom' => $r->nom], [
                'pays' => 'Cameroun',
                'zone_climatique' => $r->climat,
                'latitude' => $r->latitude,
                'longitude' => $r->longitude,
            ]);
            $this->correspondances['regions'][$r->id] = $region->id;
        }
    }

    private function importerPlantes(): void
    {
        foreach ($this->ancien->table('cultures')->get() as $c) {
            $plante = Plante::updateOrCreate(['nom_commun' => $c->nom], [
                'nom_scientifique' => $c->nom_scientifique,
                'famille' => $c->famille,
                'cycle_culture' => $c->saison,
                'icone' => $c->icone,
                'couleur' => $c->couleur,
            ]);
            $this->correspondances['plantes'][$c->id] = $plante->id;
        }
    }

    private function importerMaladies(): void
    {
        foreach ($this->ancien->table('maladies')->get() as $m) {
            $maladie = Maladie::updateOrCreate(['nom' => $m->nom_commun], [
                'plante_id' => $this->correspondances['plantes'][$m->culture_id],
                'description' => $m->symptomes,
                'gravite' => $m->severite_typique ?? 'moderee',
                'conditions_favorables' => $m->causes,
                'nom_scientifique' => $m->nom_scientifique,
                'type_pathologie' => $m->type_pathologie,
                'prevention' => $m->prevention,
            ]);

            $symptomes = collect(preg_split('/,/', (string) $m->symptomes))
                ->map(fn ($s) => trim($s))->filter()
                ->map(fn ($s) => Symptome::firstOrCreate(['nom' => mb_strtoupper(mb_substr($s, 0, 1)).mb_substr($s, 1)])->id);
            $maladie->symptomes()->syncWithoutDetaching($symptomes->all());

            $traitements = [];
            if (filled($m->traitements_bio)) {
                $traitements[] = $this->traitement('Traitement biologique', $m->nom_commun, $m->traitements_bio);
            }
            if (filled($m->traitements_chim) && ! str_starts_with(mb_strtolower($m->traitements_chim), 'aucun')) {
                $traitements[] = $this->traitement('Traitement chimique', $m->nom_commun, $m->traitements_chim);
            }
            $maladie->traitements()->syncWithoutDetaching($traitements);

            $this->correspondances['maladies'][$m->id] = $maladie->id;
        }
    }

    private function traitement(string $nature, string $maladie, string $description): int
    {
        return Traitement::firstOrCreate(['nom' => "$nature — $maladie"], [
            'description' => $description,
            'mode_application' => $nature === 'Traitement biologique' ? 'Mesures culturales et pulvérisation naturelle' : 'Pulvérisation foliaire',
            'dosage' => 'Selon la notice du produit',
            'frequence_jours' => 7,
            'duree_jours' => 21,
            'source' => 'Catalogue PlantDoc v1',
        ])->id;
    }

    private function importerUtilisateurs(): void
    {
        foreach ($this->ancien->table('users')->get() as $u) {
            $email = strtolower(trim((string) $u->email));
            if ($email === '') {
                $this->warn("Utilisateur ancien #{$u->id} sans email : ignoré.");

                continue;
            }
            $existant = Utilisateur::where('email', $email)->first();
            if ($existant) {
                // Déjà présent (import précédent ou compte créé depuis) : on ne l'écrase pas.
                $this->correspondances['utilisateurs'][$u->id] = $existant->id;

                continue;
            }
            $utilisateur = new Utilisateur(['email' => $email]);
            $utilisateur->forceFill([
                'nom' => trim(($u->prenom ?? '').' '.$u->nom),
                'telephone' => $u->telephone,
                'role' => self::ROLES[$u->role_id] ?? Role::AGRICULTEUR,
                'region_id' => $u->region_id ? ($this->correspondances['regions'][$u->region_id] ?? null) : null,
                'langue' => $u->langue ?? 'fr',
                'actif' => $u->statut === 'actif',
                'derniere_connexion' => $u->derniere_connexion,
                'created_at' => $u->created_at,
            ]);
            // Hash bcrypt repris tel quel : les mots de passe actuels restent valables.
            $utilisateur->setRawAttributes(['password' => $u->password_hash] + $utilisateur->getAttributes());
            $utilisateur->save();
            $this->correspondances['utilisateurs'][$u->id] = $utilisateur->id;
        }
    }

    private function importerDiagnostics(): void
    {
        $statuts = ['valide' => 'valide', 'rejete' => 'rejete'];

        foreach ($this->ancien->table('diagnostics')->orderBy('id')->get() as $d) {
            $chemin = preg_replace('#^uploads/#', '', $d->photo_path);
            if (AnalyseImage::where('chemin_image', $chemin)->exists()) {
                continue;
            }
            $maladieId = $d->maladie_id ? ($this->correspondances['maladies'][$d->maladie_id] ?? null) : null;
            $regionId = $d->region_id ? ($this->correspondances['regions'][$d->region_id] ?? null) : null;

            $diagnostic = new Diagnostic([
                'utilisateur_id' => $this->correspondances['utilisateurs'][$d->user_id],
                'maladie_id' => $maladieId,
                'plante_id' => $maladieId ? Maladie::find($maladieId)->plante_id : null,
                'date_diagnostic' => $d->created_at,
                'resultat' => $d->plante_saine ? 'Plante saine' : ($d->maladie_detectee ?: 'Maladie non identifiée'),
                'taux_confiance' => (float) $d->confiance,
                'latitude' => $d->latitude,
                'longitude' => $d->longitude,
                'region_id' => $regionId,
                'gravite' => $d->gravite,
                'plante_saine' => (bool) $d->plante_saine,
                'nom_scientifique' => $d->nom_scientifique,
                'recommandation' => $d->traitement_propose,
                'prevention' => $d->prevention_proposee,
                'statut_validation' => $statuts[$d->statut] ?? 'a_verifier',
            ]);
            $diagnostic->forceFill([
                'validateur_id' => $d->validateur_id ? ($this->correspondances['utilisateurs'][$d->validateur_id] ?? null) : null,
                'commentaire_expert' => $d->commentaire_expert,
                'valide_le' => $d->validated_at,
                'created_at' => $d->created_at,
            ])->save();

            AnalyseImage::create([
                'diagnostic_id' => $diagnostic->id,
                'chemin_image' => $chemin,
                'date_analyse' => $d->created_at,
                'statut' => $d->ia_model === 'simulation' ? 'SIMULEE' : 'TERMINEE',
                'modele_ia' => $d->ia_model,
                'duree_ms' => $d->ia_duration_ms,
                'reponse_brute' => $d->ia_raw_response ? json_decode($d->ia_raw_response, true) : null,
            ]);

            if ($maladieId) {
                $diagnostic->symptomes()->sync(Maladie::find($maladieId)->symptomes()->pluck('symptomes.id'));
                if ($regionId) {
                    MaladieRegion::signaler($maladieId, $regionId);
                }
            }
            $this->correspondances['diagnostics'][$d->id] = $diagnostic->id;
        }
    }
}
