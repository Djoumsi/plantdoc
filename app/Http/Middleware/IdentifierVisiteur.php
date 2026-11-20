<?php

namespace App\Http\Middleware;

use App\Services\Visiteur;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Si personne n'est connecté mais que l'appareil porte un cookie visiteur,
 * le visiteur devient l'utilisateur de la requête (sans session de connexion).
 * Les contrôleurs peuvent ainsi traiter compte et visiteur de la même façon.
 */
class IdentifierVisiteur
{
    public function __construct(private Visiteur $visiteur) {}

    public function handle(Request $request, Closure $next): Response
    {
        if (! Auth::check() && ($invite = $this->visiteur->resoudre($request))) {
            Auth::setUser($invite);
        }

        $utilisateur = Auth::user();
        if ($utilisateur && ! $utilisateur->actif) {
            Auth::logout();
            $this->visiteur->oublier();

            return redirect('/')->with('error', 'Ce compte est suspendu.');
        }

        app()->setLocale(session('lang', $request->cookie('plantdoc_lang', $utilisateur?->langue ?? 'fr')) === 'en' ? 'en' : 'fr');

        return $next($request);
    }
}
