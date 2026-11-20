<?php

namespace App\Services;

use App\Enums\Role;
use App\Models\Utilisateur;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

/**
 * Accès sans compte.
 *
 * Chaque appareil reçoit, à sa première action enregistrée (diagnostic, plantation…),
 * un cookie chiffré contenant un jeton aléatoire. La base ne stocke que le sha256 de
 * ce jeton, sur un Utilisateur de rôle UTILISATEUR sans email ni mot de passe.
 * Toutes les données (diagnostics, plantations, suivis, notifications) sont donc
 * rattachées à un vrai Utilisateur, et un compte créé plus tard les récupère.
 */
class Visiteur
{
    public const COOKIE = 'plantdoc_visiteur';

    private const DUREE_MINUTES = 60 * 24 * 365 * 2;

    private const NOUVEAUX_PAR_HEURE = 10;

    /** Visiteur reconnu par son cookie, ou null. */
    public function resoudre(Request $request): ?Utilisateur
    {
        $jeton = $request->cookie(self::COOKIE);
        if (! is_string($jeton) || strlen($jeton) !== 64) {
            return null;
        }

        return Utilisateur::where('jeton_invite', hash('sha256', $jeton))
            ->whereNull('email')
            ->where('actif', true)
            ->first();
    }

    /** Utilisateur courant (compte ou visiteur), créé à la volée si besoin. */
    public function assurer(Request $request): Utilisateur
    {
        $courant = Auth::user();
        if ($courant instanceof Utilisateur) {
            return $courant;
        }

        // Au plus 10 nouveaux visiteurs par heure et par adresse IP (anti-remplissage de la base).
        $cle = 'nouveau-visiteur:'.$request->ip();
        abort_if(RateLimiter::tooManyAttempts($cle, self::NOUVEAUX_PAR_HEURE), 429,
            'Trop de nouvelles sessions depuis cette connexion. Réessayez plus tard ou créez un compte.');
        RateLimiter::hit($cle, 3600);

        $jeton = Str::random(64);
        $visiteur = new Utilisateur(['role' => Role::UTILISATEUR, 'langue' => app()->getLocale()]);
        $visiteur->jeton_invite = hash('sha256', $jeton);
        $visiteur->save();

        Cookie::queue(Cookie::make(self::COOKIE, $jeton, self::DUREE_MINUTES, null, null, $request->isSecure(), true, false, 'Lax'));
        Auth::setUser($visiteur);

        return $visiteur;
    }

    /**
     * À la connexion : transfère les données du visiteur de cet appareil vers le compte,
     * puis supprime le visiteur et son cookie.
     */
    public function rattacher(?Utilisateur $visiteur, Utilisateur $compte): void
    {
        if ($visiteur === null || ! $visiteur->estInvite() || $visiteur->is($compte)) {
            return;
        }

        DB::transaction(function () use ($visiteur, $compte) {
            foreach (['diagnostics', 'plantations', 'suivis_traitement', 'notifications'] as $table) {
                DB::table($table)->where('utilisateur_id', $visiteur->id)->update(['utilisateur_id' => $compte->id]);
            }
            if ($compte->region_id === null && $visiteur->region_id !== null) {
                $compte->forceFill(['region_id' => $visiteur->region_id])->save();
            }
            $visiteur->delete();
        });

        $this->oublier();
    }

    public function oublier(): void
    {
        Cookie::queue(Cookie::forget(self::COOKIE));
    }
}
