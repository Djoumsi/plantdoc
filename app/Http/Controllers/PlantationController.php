<?php

namespace App\Http\Controllers;

use App\Enums\StadeCroissance;
use App\Enums\TypeActivite;
use App\Models\Culture;
use App\Models\Plantation;
use App\Models\Plante;
use App\Models\Region;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Plantations, cultures et journal d'activités — accessibles sans compte.
 */
class PlantationController extends Controller
{
    public function index(): View
    {
        $moi = $this->moi();

        return view('plantations.index', [
            'plantations' => $moi ? $moi->plantations()->with('region', 'cultures.plante')->latest()->get() : collect(),
        ]);
    }

    public function create(): View
    {
        return view('plantations.create', [
            'regions' => Region::orderBy('nom')->get(['id', 'nom']),
            'regionParDefaut' => $this->moi()?->region_id,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $donnees = $request->validate([
            'nom' => ['required', 'string', 'max:120'],
            'region_id' => ['required', 'exists:regions,id'],
            'superficie' => ['nullable', 'numeric', 'min:0', 'max:100000'],
            'type_sol' => ['nullable', 'string', 'max:80'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
            'date_creation' => ['nullable', 'date', 'before_or_equal:today'],
        ]);
        $moi = $this->moiOuVisiteur($request);
        if ($moi->region_id === null) {
            $moi->forceFill(['region_id' => $donnees['region_id']])->save();
        }
        $plantation = $moi->plantations()->create($donnees + ['date_creation' => now()->toDateString()]);

        return redirect()->route('plantations.show', $plantation)->with('success', 'Plantation créée. Ajoutez-y vos cultures.');
    }

    public function show(Plantation $plantation): View
    {
        $this->verifierProprietaire($plantation->utilisateur_id);
        $plantation->load('region.saisons', 'cultures.plante', 'cultures.activites');

        return view('plantations.show', [
            'plantation' => $plantation,
            'plantes' => Plante::orderBy('nom_commun')->get(['id', 'nom_commun']),
            'stades' => StadeCroissance::cases(),
        ]);
    }

    public function destroy(Plantation $plantation): RedirectResponse
    {
        $this->verifierProprietaire($plantation->utilisateur_id);
        $plantation->delete();

        return redirect()->route('plantations.index')->with('success', 'Plantation supprimée.');
    }

    public function ajouterCulture(Request $request, Plantation $plantation): RedirectResponse
    {
        $this->verifierProprietaire($plantation->utilisateur_id);
        $donnees = $request->validate([
            'plante_id' => ['required', 'exists:plantes,id'],
            'date_plantation' => ['required', 'date'],
            'quantite' => ['nullable', 'integer', 'min:0'],
            'stade_croissance' => ['required', Rule::enum(StadeCroissance::class)],
            'date_recolte_prevue' => ['nullable', 'date', 'after_or_equal:date_plantation'],
        ]);
        $plantation->ajouterCulture($donnees);

        return back()->with('success', 'Culture ajoutée.');
    }

    public function culture(Culture $culture): View
    {
        $culture->load('plantation', 'plante.maladies', 'activites', 'diagnostics.analyseImage');
        $this->verifierProprietaire($culture->plantation->utilisateur_id);

        return view('plantations.culture', [
            'culture' => $culture,
            'stades' => StadeCroissance::cases(),
            'typesActivite' => TypeActivite::cases(),
        ]);
    }

    public function majCulture(Request $request, Culture $culture): RedirectResponse
    {
        $this->verifierProprietaire($culture->plantation->utilisateur_id);
        $culture->update($request->validate([
            'stade_croissance' => ['required', Rule::enum(StadeCroissance::class)],
            'etat_sante' => ['required', 'string', 'max:60'],
            'quantite' => ['nullable', 'integer', 'min:0'],
            'date_recolte_prevue' => ['nullable', 'date'],
        ]));

        return back()->with('success', 'Culture mise à jour.');
    }

    public function supprimerCulture(Culture $culture): RedirectResponse
    {
        $plantation = $culture->plantation;
        $this->verifierProprietaire($plantation->utilisateur_id);
        $culture->delete();

        return redirect()->route('plantations.show', $plantation)->with('success', 'Culture supprimée.');
    }

    public function ajouterActivite(Request $request, Culture $culture): RedirectResponse
    {
        $this->verifierProprietaire($culture->plantation->utilisateur_id);
        $donnees = $request->validate([
            'type' => ['required', Rule::enum(TypeActivite::class)],
            'date_activite' => ['required', 'date', 'before_or_equal:now'],
            'description' => ['nullable', 'string', 'max:2000'],
            'photo' => ['nullable', 'file', 'mimetypes:image/jpeg,image/png,image/webp', 'max:5120'],
        ]);
        $donnees['photo'] = $request->file('photo')?->store('activites', 'public');
        $culture->activites()->create($donnees);

        return back()->with('success', 'Activité enregistrée.');
    }
}
