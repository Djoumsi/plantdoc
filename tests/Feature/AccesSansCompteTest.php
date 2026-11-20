<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Enums\StatutApplication;
use App\Models\ApplicationTraitement;
use App\Models\Diagnostic;
use App\Models\MaladieRegion;
use App\Models\Notification;
use App\Models\Plantation;
use App\Models\SuiviTraitement;
use App\Models\Utilisateur;
use App\Services\Visiteur;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\CreeReferentiel;
use Tests\TestCase;

class AccesSansCompteTest extends TestCase
{
    use CreeReferentiel, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
        $this->creerReferentiel();
        $this->simulerIA();
    }

    /** Envoie un diagnostic sans compte et renvoie [diagnostic, jeton du cookie visiteur]. */
    private function diagnostiquerCommeVisiteur(): array
    {
        $reponse = $this->post('/diagnostic', ['photo' => $this->photo(), 'region_id' => $this->region->id]);
        $diagnostic = Diagnostic::latest('id')->firstOrFail();
        $reponse->assertRedirect('/diagnostic/'.$diagnostic->id);

        return [$diagnostic, $reponse->getCookie(Visiteur::COOKIE)->getValue()];
    }

    public function test_pages_publiques_et_espace_personnel_sans_compte(): void
    {
        foreach (['/', '/dashboard', '/diagnostic/new', '/history', '/plantations', '/plantations/create', '/suivis',
            '/notifications', '/profile', '/maladies', '/maladies/'.$this->mildiou->id, '/map', '/articles', '/about', '/contact'] as $url) {
            $this->get($url)->assertOk();
        }
        $this->assertSame(0, Utilisateur::count(), 'Une simple visite ne doit créer aucun utilisateur');
    }

    public function test_un_visiteur_diagnostique_sans_compte(): void
    {
        [$diagnostic, $jeton] = $this->diagnostiquerCommeVisiteur();

        $visiteur = Utilisateur::sole();
        $this->assertTrue($visiteur->estInvite());
        $this->assertSame(Role::UTILISATEUR, $visiteur->role);
        $this->assertSame(hash('sha256', $jeton), $visiteur->jeton_invite);
        $this->assertSame($this->mildiou->id, $diagnostic->maladie_id);
        $this->assertSame($this->tomate->id, $diagnostic->plante_id);
        $this->assertSame('valide', $diagnostic->statut_validation);
        $this->assertSame('TERMINEE', $diagnostic->analyseImage->statut);
        Storage::disk('public')->assertExists($diagnostic->analyseImage->chemin_image);
        $this->assertSame(1, MaladieRegion::where('maladie_id', $this->mildiou->id)->value('nb_signalements'));

        $this->withCookie(Visiteur::COOKIE, $jeton)->get('/diagnostic/'.$diagnostic->id)
            ->assertOk()->assertSee('Mildiou de la tomate')->assertSee('Planifier les rappels');
        $this->withCookie(Visiteur::COOKIE, $jeton)->get('/history')->assertSee('Mildiou de la tomate');
    }

    public function test_un_autre_appareil_ne_voit_pas_le_diagnostic(): void
    {
        [$diagnostic] = $this->diagnostiquerCommeVisiteur();
        $this->app['auth']->forgetGuards(); // nouvelle requête, sans le visiteur en mémoire

        $this->get('/diagnostic/'.$diagnostic->id)->assertNotFound();
        $this->withCookie(Visiteur::COOKIE, str_repeat('a', 64))->get('/diagnostic/'.$diagnostic->id)->assertNotFound();
    }

    public function test_plantation_culture_activite_et_suivi_de_traitement_sans_compte(): void
    {
        [$diagnostic, $jeton] = $this->diagnostiquerCommeVisiteur();
        $visiteur = $this->withCookie(Visiteur::COOKIE, $jeton);

        $visiteur->post('/plantations', ['nom' => 'Champ du bas', 'region_id' => $this->region->id, 'superficie' => 1.5])->assertRedirect();
        $plantation = Plantation::sole();
        $this->assertSame($diagnostic->utilisateur_id, $plantation->utilisateur_id);

        $visiteur->post("/plantations/{$plantation->id}/cultures", ['plante_id' => $this->tomate->id,
            'date_plantation' => now()->subMonth()->toDateString(), 'stade_croissance' => 'FLORAISON'])->assertRedirect();
        $culture = $plantation->cultures()->sole();
        $visiteur->post("/cultures/{$culture->id}/activites", ['type' => 'ARROSAGE', 'date_activite' => now()->subHour()->format('Y-m-d H:i')])->assertRedirect();
        $this->assertSame(1, $culture->activites()->count());
        $visiteur->get("/cultures/{$culture->id}")->assertOk()->assertSee('Arrosage');

        $visiteur->post("/diagnostic/{$diagnostic->id}/suivis", ['traitement_id' => $this->bouillie->id, 'date_debut' => now()->toDateString()])->assertRedirect();
        $suivi = SuiviTraitement::sole();
        $this->assertSame(3, $suivi->applications()->count(), '14 jours tous les 7 jours = J0, J7, J14');

        $visiteur->get('/notifications')->assertOk()->assertSee('Bouillie bordelaise');
        $this->assertSame(1, Notification::where('type', 'RAPPEL_TRAITEMENT')->count());

        $premiere = $suivi->applications()->first();
        $visiteur->post("/applications/{$premiere->id}/effectuee", ['dose_appliquee' => '2 L'])->assertRedirect();
        $this->assertSame(StatutApplication::EFFECTUEE, $premiere->fresh()->statut);
        $this->assertEqualsWithDelta(33.3, $suivi->fresh()->calculerProgression(), 0.1);
    }

    public function test_la_creation_de_compte_conserve_les_donnees_du_visiteur(): void
    {
        [$diagnostic, $jeton] = $this->diagnostiquerCommeVisiteur();
        $idVisiteur = $diagnostic->utilisateur_id;

        $this->withCookie(Visiteur::COOKIE, $jeton)->post('/register', [
            'nom' => 'Awa Ngono', 'email' => 'awa@exemple.cm', 'password' => 'motdepasse123', 'password_confirmation' => 'motdepasse123',
        ])->assertRedirect('/dashboard');

        $compte = Utilisateur::sole();
        $this->assertSame($idVisiteur, $compte->id);
        $this->assertFalse($compte->estInvite());
        $this->assertSame(Role::AGRICULTEUR, $compte->role);
        $this->assertNull($compte->jeton_invite);
        $this->assertAuthenticatedAs($compte);
        $this->get('/diagnostic/'.$diagnostic->id)->assertOk();
    }

    public function test_la_connexion_rattache_les_donnees_du_visiteur_au_compte(): void
    {
        $compte = $this->compte(attributs: ['email' => 'paul@exemple.cm']);
        [$diagnostic, $jeton] = $this->diagnostiquerCommeVisiteur();

        $this->withCookie(Visiteur::COOKIE, $jeton)->post('/login', ['email' => 'paul@exemple.cm', 'password' => 'motdepasse123'])
            ->assertRedirect('/dashboard');

        $this->assertSame($compte->id, $diagnostic->fresh()->utilisateur_id);
        $this->assertSame(1, Utilisateur::count(), 'Le visiteur fusionné est supprimé');
    }

    public function test_limite_horaire_des_diagnostics_pour_les_visiteurs(): void
    {
        config(['services.plantdoc.diagnostics_par_heure_invite' => 2]);
        $this->post('/diagnostic', ['photo' => $this->photo()]);
        $this->post('/diagnostic', ['photo' => $this->photo()]);
        $this->post('/diagnostic', ['photo' => $this->photo()])->assertSessionHas('error');
        $this->assertSame(2, Diagnostic::count());
    }

    public function test_sans_cle_api_le_resultat_est_marque_comme_simulation(): void
    {
        config(['services.anthropic.key' => '']);
        $this->post('/diagnostic', ['photo' => $this->photo()])->assertRedirect();
        $this->assertSame('SIMULEE', Diagnostic::sole()->analyseImage->statut);
    }

    public function test_photo_invalide_refusee(): void
    {
        $this->post('/diagnostic', ['photo' => \Illuminate\Http\UploadedFile::fake()->create('virus.php', 10, 'text/x-php')])
            ->assertSessionHasErrors('photo');
        $this->assertSame(0, Utilisateur::count());
    }
}
