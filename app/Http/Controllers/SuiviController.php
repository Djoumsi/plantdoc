<?php

namespace App\Http\Controllers;

use App\Enums\StatutApplication;
use App\Enums\StatutSuivi;
use App\Models\ApplicationTraitement;
use App\Models\Diagnostic;
use App\Models\SuiviTraitement;
use App\Models\Traitement;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/**
 * Suivi d'un traitement après un diagnostic : planning des applications et progression.
 */
class SuiviController extends Controller
{
    public function index(): View
    {
        $moi = $this->moi();

        return view('suivis.index', [
            'suivis' => $moi ? $moi->suivis()->with('traitement', 'diagnostic', 'applications')->latest()->get() : collect(),
        ]);
    }

    public function store(Request $request, Diagnostic $diagnostic): RedirectResponse
    {
        $this->verifierProprietaire($diagnostic->utilisateur_id);
        $donnees = $request->validate([
            'traitement_id' => ['required', 'exists:traitements,id'],
            'date_debut' => ['required', 'date', 'after_or_equal:today'],
        ]);
        $traitement = Traitement::findOrFail($donnees['traitement_id']);

        $suivi = DB::transaction(function () use ($diagnostic, $traitement, $donnees) {
            $suivi = SuiviTraitement::create([
                'utilisateur_id' => $diagnostic->utilisateur_id,
                'diagnostic_id' => $diagnostic->id,
                'traitement_id' => $traitement->id,
                'date_debut' => $donnees['date_debut'],
                'statut' => StatutSuivi::EN_COURS,
            ]);
            $suivi->setRelation('traitement', $traitement);
            $suivi->planifierApplications();

            return $suivi;
        });

        return redirect()->route('suivis.show', $suivi)->with('success', 'Suivi lancé : vous recevrez un rappel à chaque application.');
    }

    public function show(SuiviTraitement $suivi): View
    {
        $this->verifierProprietaire($suivi->utilisateur_id);
        $suivi->load('traitement', 'diagnostic.analyseImage', 'applications');

        return view('suivis.show', ['suivi' => $suivi]);
    }

    public function maj(Request $request, SuiviTraitement $suivi): RedirectResponse
    {
        $this->verifierProprietaire($suivi->utilisateur_id);
        $donnees = $request->validate([
            'observation' => ['nullable', 'string', 'max:2000'],
            'evolution' => ['nullable', 'in:Amélioration,Stable,Aggravation'],
            'abandonner' => ['nullable', 'boolean'],
        ]);
        $suivi->fill(collect($donnees)->only('observation', 'evolution')->all());
        if ($request->boolean('abandonner')) {
            $suivi->statut = StatutSuivi::ABANDONNE;
            $suivi->date_fin = now();
            $suivi->applications()->where('statut', StatutApplication::PLANIFIEE)->update(['statut' => StatutApplication::MANQUEE]);
        }
        $suivi->save();

        return back()->with('success', 'Suivi mis à jour.');
    }

    public function effectuer(Request $request, ApplicationTraitement $application): RedirectResponse
    {
        $this->verifierProprietaire($application->suivi->utilisateur_id);
        abort_if($application->statut === StatutApplication::EFFECTUEE, 409, 'Application déjà effectuée.');
        $donnees = $request->validate([
            'dose_appliquee' => ['nullable', 'string', 'max:120'],
            'remarque' => ['nullable', 'string', 'max:1000'],
            'photo_apres' => ['nullable', 'file', 'mimetypes:image/jpeg,image/png,image/webp', 'max:5120'],
        ]);
        $photo = $request->file('photo_apres')?->store('traitements', 'public');
        $application->marquerEffectuee($donnees['dose_appliquee'] ?? null, $donnees['remarque'] ?? null, $photo);
        $application->notifications()->update(['lue' => true]);

        return back()->with('success', 'Application enregistrée.');
    }
}
