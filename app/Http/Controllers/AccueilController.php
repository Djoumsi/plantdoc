<?php

namespace App\Http\Controllers;

use App\Models\Article;
use App\Models\Diagnostic;
use App\Models\Maladie;
use App\Models\Region;
use App\Models\Utilisateur;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\View\View;

class AccueilController extends Controller
{
    public function index(): View|RedirectResponse
    {
        $moi = $this->moi();
        if ($moi && ! $moi->estInvite()) {
            return redirect($moi->peutModerer() ? '/admin' : '/dashboard');
        }

        return view('home.index', [
            'astuce' => Article::getAstuceDuJour(),
            'stats' => [
                'diagnostics' => Diagnostic::count(),
                'maladies' => Maladie::count(),
                'regions' => Region::count(),
                'agriculteurs' => Utilisateur::count(),
            ],
        ]);
    }

    public function about(): View
    {
        return view('home.about');
    }

    public function contactForm(): View
    {
        return view('home.contact');
    }

    public function contactSend(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'nom' => ['required', 'string', 'min:2', 'max:120'],
            'email' => ['required', 'email', 'max:190'],
            'sujet' => ['nullable', 'string', 'max:190'],
            'message' => ['required', 'string', 'min:10', 'max:5000'],
        ]);
        if (RateLimiter::tooManyAttempts('contact:'.$request->ip(), 5)) {
            return back()->withInput()->with('error', 'Trop de messages envoyés. Réessayez plus tard.');
        }
        RateLimiter::hit('contact:'.$request->ip(), 3600);
        Log::info('Message contact', $data);

        return redirect('/contact')->with('success', 'Merci ! Votre message a bien été envoyé. Nous vous répondrons sous 48h.');
    }

    public function setLanguage(Request $request, string $code): RedirectResponse
    {
        $code = $code === 'en' ? 'en' : 'fr';
        session(['lang' => $code]);
        Cookie::queue('plantdoc_lang', $code, 60 * 24 * 365);
        $this->moi()?->forceFill(['langue' => $code])->save();

        $retour = (string) $request->headers->get('referer', '');

        return parse_url($retour, PHP_URL_HOST) === $request->getHost() ? redirect($retour) : redirect('/');
    }
}
