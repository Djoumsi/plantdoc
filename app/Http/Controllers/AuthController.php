<?php

namespace App\Http\Controllers;

use App\Models\Region;
use App\Models\Utilisateur;
use App\Services\Courrier;
use App\Services\Visiteur;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Le compte est facultatif : il sert à retrouver ses données sur plusieurs appareils
 * et à accéder à l'administration. Les données saisies sans compte sont conservées.
 */
class AuthController extends Controller
{
    public function __construct(private Visiteur $visiteur) {}

    public function loginForm(): View|RedirectResponse
    {
        return $this->dejaConnecte() ?? view('auth.login');
    }

    public function login(Request $request): RedirectResponse
    {
        $identifiants = $request->validate(['email' => ['required', 'email'], 'password' => ['required', 'string']]);
        $cle = 'login:'.$request->ip().':'.strtolower($identifiants['email']);
        if (RateLimiter::tooManyAttempts($cle, 5)) {
            return back()->withInput()->with('error', 'Trop de tentatives. Réessayez dans '.ceil(RateLimiter::availableIn($cle) / 60).' min.');
        }

        $invite = $this->inviteCourant();
        $identifiants['email'] = strtolower($identifiants['email']);
        if (! Auth::attempt($identifiants + ['actif' => true], $request->boolean('remember'))) {
            RateLimiter::hit($cle, 900);
            Log::warning('Échec de connexion', ['email' => $identifiants['email'], 'ip' => $request->ip()]);

            return back()->withInput($request->only('email'))->with('error', 'Identifiants incorrects');
        }
        RateLimiter::clear($cle);
        $request->session()->regenerate();

        /** @var Utilisateur $compte */
        $compte = Auth::user();
        $compte->seConnecter();
        $this->visiteur->rattacher($invite, $compte);

        return redirect()->intended($compte->peutModerer() ? '/admin' : '/dashboard');
    }

    public function registerForm(): View|RedirectResponse
    {
        return $this->dejaConnecte() ?? view('auth.register', ['regions' => Region::orderBy('nom')->get()]);
    }

    public function register(Request $request, Courrier $courrier): RedirectResponse
    {
        $infos = $request->validate([
            'nom' => ['required', 'string', 'min:2', 'max:120'],
            'email' => ['required', 'email', 'max:190', Rule::unique('utilisateurs', 'email')],
            'telephone' => ['nullable', 'string', 'max:30'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
            'region_id' => ['nullable', 'exists:regions,id'],
        ]);
        if (RateLimiter::tooManyAttempts('register:'.$request->ip(), 3)) {
            return back()->withInput()->with('error', "Trop d'inscriptions. Réessayez plus tard.");
        }
        RateLimiter::hit('register:'.$request->ip(), 3600);

        // Le visiteur de cet appareil devient le compte : ses données suivent.
        $compte = ($this->inviteCourant() ?? new Utilisateur)->creerCompte($infos);
        $this->visiteur->oublier();
        Auth::login($compte);
        $request->session()->regenerate();
        $compte->seConnecter();
        Log::info('Nouveau compte', ['utilisateur' => $compte->id]);
        $courrier->bienvenue($compte);

        return redirect('/dashboard')->with('success', 'Compte créé ! Vos données sont maintenant accessibles depuis tous vos appareils.');
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/');
    }

    private function inviteCourant(): ?Utilisateur
    {
        $moi = $this->moi();

        return $moi && $moi->estInvite() ? $moi : null;
    }

    private function dejaConnecte(): ?RedirectResponse
    {
        $moi = $this->moi();

        return $moi && ! $moi->estInvite() ? redirect('/dashboard') : null;
    }
}
