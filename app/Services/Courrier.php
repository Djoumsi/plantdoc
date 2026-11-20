<?php

namespace App\Services;

use App\Models\Diagnostic;
use App\Models\Utilisateur;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

/**
 * E-mails PlantDoc. Un échec d'envoi est journalisé sans jamais bloquer le parcours.
 */
class Courrier
{
    public function bienvenue(Utilisateur $utilisateur): void
    {
        $this->envoyer($utilisateur, 'Bienvenue sur PlantDoc 🌱', 'Votre compte est prêt', [
            'Bienvenue sur <strong>PlantDoc</strong> ! Votre compte a bien été créé.',
            'Vos diagnostics, plantations et suivis faits sans compte sur cet appareil y sont désormais rattachés.',
        ], url('/dashboard'), 'Ouvrir mon tableau de bord');
    }

    public function diagnosticValide(Diagnostic $diagnostic): void
    {
        $utilisateur = $diagnostic->utilisateur;
        if ($utilisateur->estInvite()) {
            return;
        }
        $valide = $diagnostic->statut_validation === 'valide';
        $titre = $valide ? 'Votre diagnostic a été confirmé' : 'Votre diagnostic a été réévalué';
        $lignes = ['Le diagnostic <strong>#'.$diagnostic->id.'</strong> ('.e($diagnostic->resultat).') a été '
            .($valide ? 'confirmé' : 'réévalué').' par notre expert agronome.'];
        if ($diagnostic->commentaire_expert) {
            $lignes[] = '<em>Avis de l\'expert :</em><br>'.nl2br(e($diagnostic->commentaire_expert));
        }
        $this->envoyer($utilisateur, $titre.' — PlantDoc', $titre, $lignes, url('/diagnostic/'.$diagnostic->id), 'Voir mon diagnostic');
    }

    private function envoyer(Utilisateur $a, string $objet, string $titre, array $lignes, string $lien, string $bouton): void
    {
        try {
            Mail::send('emails.message', compact('titre', 'lignes', 'lien', 'bouton') + ['nom' => $a->nomAffiche()],
                fn ($m) => $m->to($a->email, $a->nom)->subject($objet));
        } catch (Throwable $e) {
            Log::warning('E-mail non envoyé', ['a' => $a->id, 'objet' => $objet, 'erreur' => $e->getMessage()]);
        }
    }
}
