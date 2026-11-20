<?php

namespace App\Services;

use App\Models\AnalyseImage;
use App\Models\Culture;
use App\Models\Diagnostic;
use App\Models\Maladie;
use App\Models\MaladieRegion;
use App\Models\Plante;
use App\Models\Symptome;
use App\Models\Utilisateur;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

/**
 * Enchaîne : stockage de la photo → analyse IA → Diagnostic + AnalyseImage,
 * rapprochement avec le catalogue (Plante, Maladie, Symptome) et signalement régional.
 */
class Diagnostiqueur
{
    private const SEUIL_VALIDATION_AUTO = 70;

    private const GRAVITES = ['legere', 'moderee', 'severe'];

    public function __construct(private DiagnosticIA $ia) {}

    /**
     * @param  array{region_id?: ?int, culture_id?: ?int, latitude?: ?float, longitude?: ?float}  $contexte
     */
    public function diagnostiquer(Utilisateur $utilisateur, UploadedFile $photo, array $contexte = []): Diagnostic
    {
        $chemin = $photo->store('diagnostics', 'public');
        if ($chemin === false) {
            throw new RuntimeException("Impossible d'enregistrer la photo");
        }

        $analyse = $this->ia->analyser(Storage::disk('public')->path($chemin));
        if (! $analyse['ok']) {
            Storage::disk('public')->delete($chemin);
            throw new RuntimeException($analyse['erreur'] ?? "Erreur d'analyse");
        }

        $resultat = $analyse['diagnostic'];
        $saine = ! empty($resultat['plante_saine']);
        $maladie = $saine ? null : Maladie::trouverParNom($resultat['maladie_nom_commun'] ?? null, $resultat['maladie_nom_scientifique'] ?? null);
        $culture = $this->cultureDe($utilisateur, $contexte['culture_id'] ?? null);
        $plante = $maladie?->plante ?? $culture?->plante ?? Plante::trouverParNom($resultat['culture_identifiee'] ?? null);
        $confiance = max(0, min(100, (float) ($resultat['confiance'] ?? 0)));
        $regionId = $contexte['region_id'] ?? $culture?->plantation->region_id ?? $utilisateur->region_id;

        $diagnostic = DB::transaction(function () use ($utilisateur, $resultat, $saine, $maladie, $culture, $plante, $confiance, $regionId, $contexte, $chemin, $analyse) {
            $diagnostic = Diagnostic::create([
                'utilisateur_id' => $utilisateur->id,
                'plante_id' => $plante?->id,
                'culture_id' => $culture?->id,
                'maladie_id' => $maladie?->id,
                'date_diagnostic' => now(),
                'resultat' => $saine ? 'Plante saine' : ($maladie?->nom ?? ($resultat['maladie_nom_commun'] ?: 'Maladie non identifiée')),
                'taux_confiance' => $confiance,
                'latitude' => $contexte['latitude'] ?? null,
                'longitude' => $contexte['longitude'] ?? null,
                'region_id' => $regionId,
                'gravite' => $saine ? 'legere' : (in_array($resultat['gravite'] ?? '', self::GRAVITES, true) ? $resultat['gravite'] : 'inconnue'),
                'plante_saine' => $saine,
                'nom_scientifique' => $resultat['maladie_nom_scientifique'] ?? $maladie?->nom_scientifique,
                'recommandation' => $resultat['traitement'] ?? null,
                'prevention' => $resultat['prevention'] ?? $maladie?->prevention,
                'statut_validation' => $confiance >= self::SEUIL_VALIDATION_AUTO ? 'valide' : 'a_verifier',
            ]);

            AnalyseImage::create([
                'diagnostic_id' => $diagnostic->id,
                'chemin_image' => $chemin,
                'date_analyse' => now(),
                'statut' => $analyse['simule'] ? 'SIMULEE' : 'TERMINEE',
                'modele_ia' => $analyse['modele'] ?? null,
                'duree_ms' => $analyse['duree_ms'] ?? null,
                'reponse_brute' => $analyse['brut'] ?? $resultat,
            ]);

            $diagnostic->symptomes()->sync($this->symptomes($resultat['symptomes_observes'] ?? [], $maladie));

            if ($culture) {
                $culture->update(['etat_sante' => $saine ? 'Sain' : $diagnostic->resultat]);
            }
            if ($maladie && $regionId) {
                MaladieRegion::signaler($maladie->id, (int) $regionId);
            }

            return $diagnostic;
        });

        Log::info('Diagnostic créé', ['id' => $diagnostic->id, 'utilisateur' => $utilisateur->id, 'resultat' => $diagnostic->resultat]);

        return $diagnostic;
    }

    private function cultureDe(Utilisateur $utilisateur, ?int $cultureId): ?Culture
    {
        if (! $cultureId) {
            return null;
        }

        return Culture::whereKey($cultureId)
            ->whereHas('plantation', fn ($q) => $q->where('utilisateur_id', $utilisateur->id))
            ->with('plantation', 'plante')
            ->first();
    }

    /**
     * Symptômes du diagnostic : ceux connus de la maladie détectée, sinon ceux décrits par l'IA.
     *
     * @return list<int>
     */
    private function symptomes(array|string $observes, ?Maladie $maladie): array
    {
        if ($maladie && $maladie->symptomes()->exists()) {
            return $maladie->symptomes()->pluck('symptomes.id')->all();
        }
        $observes = is_string($observes) ? preg_split('/[,;]/', $observes) : $observes;

        return collect($observes)
            ->map(fn ($s) => mb_substr(trim((string) $s), 0, 150))
            ->filter()
            ->take(6)
            ->map(fn ($nom) => Symptome::firstOrCreate(['nom' => mb_strtoupper(mb_substr($nom, 0, 1)).mb_substr($nom, 1)])->id)
            ->unique()->values()->all();
    }
}
