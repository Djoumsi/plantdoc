<?php

namespace Tests\Concerns;

use App\Enums\Role;
use App\Models\Maladie;
use App\Models\Plante;
use App\Models\Region;
use App\Models\Saison;
use App\Models\Traitement;
use App\Models\Utilisateur;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;

trait CreeReferentiel
{
    protected Region $region;

    protected Plante $tomate;

    protected Maladie $mildiou;

    protected Traitement $bouillie;

    protected function creerReferentiel(): void
    {
        $this->region = Region::create(['nom' => 'Centre', 'zone_climatique' => 'Équatorial', 'latitude' => 3.848, 'longitude' => 11.502]);
        Saison::create(['region_id' => $this->region->id, 'nom' => 'Toute l\'année', 'mois_debut' => 1, 'mois_fin' => 12]);
        $this->tomate = Plante::create(['nom_commun' => 'Tomate', 'nom_scientifique' => 'Solanum lycopersicum']);
        $this->mildiou = Maladie::create(['plante_id' => $this->tomate->id, 'nom' => 'Mildiou de la tomate',
            'nom_scientifique' => 'Phytophthora infestans', 'gravite' => 'severe', 'type_pathologie' => 'fongique']);
        $this->bouillie = Traitement::create(['nom' => 'Bouillie bordelaise', 'frequence_jours' => 7, 'duree_jours' => 14]);
        $this->mildiou->traitements()->attach($this->bouillie);
    }

    protected function compte(Role $role = Role::AGRICULTEUR, array $attributs = []): Utilisateur
    {
        return Utilisateur::create($attributs + [
            'nom' => 'Jean Mbarga', 'email' => uniqid().'@exemple.cm', 'password' => 'motdepasse123', 'role' => $role,
        ]);
    }

    /** Réponse factice de Claude : mildiou détecté. */
    protected function simulerIA(array $diagnostic = []): void
    {
        config(['services.anthropic.key' => 'sk-ant-test']);
        Http::fake(['api.anthropic.com/*' => Http::response(['content' => [['type' => 'text', 'text' => json_encode($diagnostic + [
            'plante_saine' => false, 'culture_identifiee' => 'Tomate', 'maladie_nom_commun' => 'Mildiou de la tomate',
            'maladie_nom_scientifique' => 'Phytophthora infestans', 'confiance' => 88, 'gravite' => 'severe',
            'symptomes_observes' => ['Taches brunes'], 'traitement' => 'Bouillie bordelaise', 'prevention' => 'Arroser au pied',
        ])]]])]);
    }

    protected function photo(): UploadedFile
    {
        return UploadedFile::fake()->image('feuille.jpg', 400, 300);
    }
}
