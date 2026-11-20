<?php

namespace App\Services;

use App\Enums\StatutApplication;
use App\Enums\StatutSuivi;
use App\Enums\TypeNotification;
use App\Models\ApplicationTraitement;
use App\Models\Notification;
use App\Models\Region;
use App\Models\Utilisateur;

/**
 * Génère les notifications : rappels de traitement (applications du jour),
 * applications manquées et alertes météo des régions où l'on cultive.
 * Exécuté chaque jour (plantdoc:rappels) et, pour un utilisateur, à l'ouverture de ses notifications.
 */
class Rappels
{
    private const DELAI_MANQUEE_JOURS = 2;

    public function __construct(private MeteoService $meteo) {}

    public function pourTous(): array
    {
        return [
            'manquees' => $this->marquerManquees(),
            'rappels' => $this->rappelsTraitement(),
            'alertes_meteo' => $this->alertesMeteo(),
        ];
    }

    public function pourUtilisateur(Utilisateur $utilisateur): void
    {
        $this->marquerManquees($utilisateur);
        $this->rappelsTraitement($utilisateur);
    }

    private function applications(?Utilisateur $utilisateur)
    {
        return ApplicationTraitement::query()
            ->where('statut', StatutApplication::PLANIFIEE)
            ->whereHas('suivi', fn ($q) => $q->where('statut', StatutSuivi::EN_COURS)
                ->when($utilisateur, fn ($q) => $q->where('utilisateur_id', $utilisateur->id)));
    }

    private function marquerManquees(?Utilisateur $utilisateur = null): int
    {
        return $this->applications($utilisateur)
            ->where('date_prevue', '<', now()->subDays(self::DELAI_MANQUEE_JOURS)->startOfDay())
            ->update(['statut' => StatutApplication::MANQUEE]);
    }

    private function rappelsTraitement(?Utilisateur $utilisateur = null): int
    {
        $creees = 0;
        $this->applications($utilisateur)
            ->where('date_prevue', '<=', now()->endOfDay())
            ->whereDoesntHave('notifications', fn ($q) => $q->where('type', TypeNotification::RAPPEL_TRAITEMENT))
            ->with('suivi.traitement', 'suivi.diagnostic')
            ->each(function (ApplicationTraitement $application) use (&$creees) {
                $suivi = $application->suivi;
                Notification::create([
                    'utilisateur_id' => $suivi->utilisateur_id,
                    'application_traitement_id' => $application->id,
                    'type' => TypeNotification::RAPPEL_TRAITEMENT,
                    'date_envoi' => now(),
                    'message' => sprintf('Application prévue le %s : %s (%s).', $application->date_prevue->format('d/m'),
                        $suivi->traitement->nom, $suivi->diagnostic->resultat),
                ]);
                $creees++;
            });

        return $creees;
    }

    private function alertesMeteo(): int
    {
        $creees = 0;
        Region::whereHas('plantations')->with('plantations:id,region_id,utilisateur_id')->get()
            ->each(function (Region $region) use (&$creees) {
                $releve = $this->meteo->pourRegion($region);
                $message = $releve ? $this->meteo->alertePour($releve) : null;
                if ($message === null) {
                    return;
                }
                foreach ($region->plantations->pluck('utilisateur_id')->unique() as $utilisateurId) {
                    $dejaAujourdhui = Notification::where('utilisateur_id', $utilisateurId)
                        ->where('type', TypeNotification::ALERTE_METEO)
                        ->where('date_envoi', '>=', now()->startOfDay())->exists();
                    if (! $dejaAujourdhui) {
                        Notification::create(['utilisateur_id' => $utilisateurId, 'type' => TypeNotification::ALERTE_METEO,
                            'date_envoi' => now(), 'message' => $message]);
                        $creees++;
                    }
                }
            });

        return $creees;
    }
}
