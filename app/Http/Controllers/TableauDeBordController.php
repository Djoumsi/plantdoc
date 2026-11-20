<?php

namespace App\Http\Controllers;

use App\Enums\StatutApplication;
use App\Enums\StatutSuivi;
use App\Models\ApplicationTraitement;
use App\Models\Article;
use App\Models\DonneeMeteo;
use App\Models\Region;
use App\Services\Rappels;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TableauDeBordController extends Controller
{
    public function __invoke(Request $request, Rappels $rappels): View
    {
        $moi = $this->moi();
        $region = $moi?->region ?? ($request->integer('region') ? Region::find($request->integer('region')) : null);
        $meteo = $region ? DonneeMeteo::recupererMeteo($region) : null;

        if ($moi) {
            $rappels->pourUtilisateur($moi);
        }
        $diagnostics = $moi?->diagnostics();

        return view('tableau.index', [
            'moi' => $moi,
            'region' => $region,
            'regions' => Region::orderBy('nom')->get(['id', 'nom']),
            'meteo' => $meteo,
            'astuce' => Article::getAstuceDuJour($region, $meteo?->temperature),
            'stats' => [
                'total' => $diagnostics?->count() ?? 0,
                'severes' => $moi?->diagnostics()->where('gravite', 'severe')->count() ?? 0,
                'saines' => $moi?->diagnostics()->where('plante_saine', true)->count() ?? 0,
                'plantations' => $moi?->plantations()->count() ?? 0,
            ],
            'recents' => $moi?->diagnostics()->with('analyseImage', 'maladie')->latest('date_diagnostic')->limit(5)->get() ?? collect(),
            'aFaire' => $moi ? ApplicationTraitement::with('suivi.traitement', 'suivi.diagnostic')
                ->where('statut', StatutApplication::PLANIFIEE)
                ->where('date_prevue', '<=', now()->addDays(3)->endOfDay())
                ->whereHas('suivi', fn ($q) => $q->where('utilisateur_id', $moi->id)->where('statut', StatutSuivi::EN_COURS))
                ->orderBy('date_prevue')->limit(6)->get() : collect(),
        ]);
    }
}
