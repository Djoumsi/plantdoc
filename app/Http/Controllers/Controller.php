<?php

namespace App\Http\Controllers;

use App\Models\Utilisateur;
use App\Services\Visiteur;
use Illuminate\Http\Request;

abstract class Controller
{
    /** Utilisateur courant (compte ou visiteur), ou null si l'appareil n'a encore rien enregistré. */
    protected function moi(): ?Utilisateur
    {
        $u = auth()->user();

        return $u instanceof Utilisateur ? $u : null;
    }

    /** Utilisateur courant, en créant un visiteur sans compte si nécessaire. */
    protected function moiOuVisiteur(Request $request): Utilisateur
    {
        return app(Visiteur::class)->assurer($request);
    }

    /** 404 si la ressource n'appartient pas à l'utilisateur courant (sauf admin/expert si autorisé). */
    protected function verifierProprietaire(int $proprietaireId, bool $moderateurAutorise = false): void
    {
        $moi = $this->moi();
        $autorise = $moi && ($moi->id === $proprietaireId || ($moderateurAutorise && $moi->peutModerer()));
        abort_unless($autorise, 404);
    }
}
