<?php

namespace Tests\Unit;

use App\Enums\NiveauRisque;
use App\Enums\StatutApplication;
use App\Enums\StatutSuivi;
use App\Models\Diagnostic;
use App\Models\MaladieRegion;
use App\Models\Saison;
use App\Models\SuiviTraitement;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\Concerns\CreeReferentiel;
use Tests\TestCase;

/**
 * Méthodes métier du diagramme de classes.
 */
class ModelesDiagrammeTest extends TestCase
{
    use CreeReferentiel, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->creerReferentiel();
    }

    public function test_saison_est_en_cours_y_compris_a_cheval_sur_deux_annees(): void
    {
        $seche = new Saison(['mois_debut' => 11, 'mois_fin' => 3]);
        $this->assertTrue($seche->estEnCours(Carbon::create(2026, 12, 15)));
        $this->assertTrue($seche->estEnCours(Carbon::create(2027, 2, 1)));
        $this->assertFalse($seche->estEnCours(Carbon::create(2026, 6, 1)));

        $pluies = new Saison(['mois_debut' => 4, 'mois_fin' => 10]);
        $this->assertTrue($pluies->estEnCours(Carbon::create(2026, 4, 1)));
        $this->assertFalse($pluies->estEnCours(Carbon::create(2026, 11, 1)));
    }

    public function test_niveau_de_risque_selon_les_signalements(): void
    {
        $this->assertSame(NiveauRisque::FAIBLE, MaladieRegion::niveauPour(1));
        $this->assertSame(NiveauRisque::MOYEN, MaladieRegion::niveauPour(3));
        $this->assertSame(NiveauRisque::ELEVE, MaladieRegion::niveauPour(10));

        foreach (range(1, 3) as $i) {
            $ligne = MaladieRegion::signaler($this->mildiou->id, $this->region->id);
        }
        $this->assertSame(3, $ligne->nb_signalements);
        $this->assertSame(NiveauRisque::MOYEN, $ligne->niveau_risque);
        $this->assertNotNull($ligne->saison_id, 'Période à risque = saison en cours');
    }

    private function suivi(): SuiviTraitement
    {
        $compte = $this->compte();
        $diagnostic = Diagnostic::create(['utilisateur_id' => $compte->id, 'date_diagnostic' => now(), 'resultat' => 'Mildiou']);

        return SuiviTraitement::create(['utilisateur_id' => $compte->id, 'diagnostic_id' => $diagnostic->id,
            'traitement_id' => $this->bouillie->id, 'date_debut' => '2026-11-20', 'statut' => StatutSuivi::EN_COURS]);
    }

    public function test_planifier_applications_et_calculer_progression(): void
    {
        $suivi = $this->suivi();
        $this->assertSame(3, $suivi->planifierApplications());
        $this->assertSame(0, $suivi->planifierApplications(), 'Pas de double planification');
        $this->assertSame(['2026-11-20', '2026-11-27', '2026-12-04'],
            $suivi->applications->map(fn ($a) => $a->date_prevue->toDateString())->all());
        $this->assertSame('2026-12-04', $suivi->fresh()->date_fin->toDateString());
        $this->assertSame(0.0, $suivi->calculerProgression());

        $suivi->applications->each->marquerEffectuee();
        $suivi->refresh();
        $this->assertSame(100.0, $suivi->calculerProgression());
        $this->assertSame(StatutSuivi::TERMINE, $suivi->statut, 'Terminé quand tout est effectué');
        $this->assertTrue($suivi->applications->every(fn ($a) => $a->statut === StatutApplication::EFFECTUEE));
    }

    public function test_plantation_ajouter_culture_et_consulter_etat(): void
    {
        $plantation = $this->compte()->plantations()->create(['nom' => 'Champ', 'region_id' => $this->region->id, 'date_creation' => now()]);
        $this->assertSame('Aucune culture enregistrée', $plantation->consulterEtat());

        $plantation->ajouterCulture(['plante_id' => $this->tomate->id]);
        $plantation->ajouterCulture(['plante_id' => $this->tomate->id, 'etat_sante' => 'Mildiou de la tomate']);
        $this->assertSame('1 culture(s) sur 2 à surveiller', $plantation->fresh()->consulterEtat());
    }

    public function test_utilisateur_creer_compte_depuis_un_visiteur(): void
    {
        $visiteur = new \App\Models\Utilisateur(['role' => \App\Enums\Role::UTILISATEUR]);
        $visiteur->jeton_invite = str_repeat('f', 64);
        $visiteur->save();
        $this->assertTrue($visiteur->estInvite());

        $visiteur->creerCompte(['nom' => 'Awa', 'email' => 'AWA@Exemple.cm', 'password' => 'secret123']);
        $this->assertFalse($visiteur->estInvite());
        $this->assertSame('awa@exemple.cm', $visiteur->email);
        $this->assertNull($visiteur->jeton_invite);
        $this->assertTrue(\Illuminate\Support\Facades\Hash::check('secret123', $visiteur->password));
    }
}
