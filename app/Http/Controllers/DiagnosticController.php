<?php

namespace App\Http\Controllers;

use App\Models\Culture;
use App\Models\Diagnostic;
use App\Models\Region;
use App\Services\Diagnostiqueur;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\View\View;
use RuntimeException;

class DiagnosticController extends Controller
{
    private const UNE_HEURE = 3600;

    public function create(Request $request): View
    {
        $moi = $this->moi();

        return view('diagnostic.new', [
            'regions' => Region::orderBy('nom')->get(['id', 'nom']),
            'regionParDefaut' => $moi?->region_id,
            'cultures' => $moi ? Culture::with('plante', 'plantation')
                ->whereHas('plantation', fn ($q) => $q->where('utilisateur_id', $moi->id))->get() : collect(),
            'cultureChoisie' => $request->integer('culture') ?: null,
        ]);
    }

    public function store(Request $request, Diagnostiqueur $diagnostiqueur): RedirectResponse
    {
        $donnees = $request->validate([
            'photo' => ['required', 'file', 'mimetypes:image/jpeg,image/png,image/webp', 'max:5120', 'dimensions:min_width=100,min_height=100'],
            'region_id' => ['nullable', 'exists:regions,id'],
            'culture_id' => ['nullable', 'integer'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
        ], [
            'photo.required' => 'Ajoutez une photo de la plante.',
            'photo.mimetypes' => 'Format accepté : JPG, PNG ou WebP.',
            'photo.max' => 'Photo trop lourde (5 Mo maximum).',
            'photo.dimensions' => 'Image trop petite (100×100 minimum).',
        ]);

        // Limite horaire : par compte, ou par adresse IP pour les visiteurs (l'IA a un coût).
        $moi = $this->moi();
        $compte = $moi && ! $moi->estInvite();
        $cle = $compte ? 'diag:u'.$moi->id : 'diag:ip'.$request->ip();
        $max = config($compte ? 'services.plantdoc.diagnostics_par_heure_compte' : 'services.plantdoc.diagnostics_par_heure_invite');
        if (RateLimiter::tooManyAttempts($cle, $max)) {
            return back()->with('error', 'Limite de '.$max.' diagnostics par heure atteinte. Réessayez dans '
                .ceil(RateLimiter::availableIn($cle) / 60).' min'.($compte ? '.' : ', ou créez un compte gratuit.'));
        }
        RateLimiter::hit($cle, self::UNE_HEURE);

        $utilisateur = $this->moiOuVisiteur($request);
        if (! empty($donnees['region_id']) && $utilisateur->region_id === null) {
            $utilisateur->forceFill(['region_id' => $donnees['region_id']])->save();
        }

        try {
            $diagnostic = $diagnostiqueur->diagnostiquer($utilisateur, $request->file('photo'), $donnees);
        } catch (RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect('/diagnostic/'.$diagnostic->id);
    }

    public function show(Diagnostic $diagnostic): View
    {
        $this->verifierProprietaire($diagnostic->utilisateur_id, moderateurAutorise: true);
        $diagnostic->load('analyseImage', 'maladie.traitements', 'maladie.plante', 'plante', 'symptomes', 'region',
            'culture.plantation', 'validateur', 'suivis.traitement', 'suivis.applications');

        return view('diagnostic.result', ['diag' => $diagnostic, 'moi' => $this->moi()]);
    }

    public function pdf(Diagnostic $diagnostic): View
    {
        $this->verifierProprietaire($diagnostic->utilisateur_id, moderateurAutorise: true);
        $diagnostic->load('analyseImage', 'maladie.traitements', 'plante', 'symptomes', 'region', 'utilisateur');

        return view('diagnostic.pdf', ['diag' => $diagnostic]);
    }

    public function history(): View
    {
        $moi = $this->moi();

        return view('diagnostic.history', [
            'diagnostics' => $moi ? $moi->diagnostics()->with('analyseImage', 'plante')->latest('date_diagnostic')->paginate(20) : null,
        ]);
    }
}
