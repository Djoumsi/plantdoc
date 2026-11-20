<?php

namespace App\Http\Controllers;

use App\Models\Article;
use App\Models\DonneeMeteo;
use App\Models\Maladie;
use App\Models\MaladieRegion;
use App\Models\Plante;
use App\Models\Region;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Contenus publics : maladies, articles, carte des risques et météo des régions.
 */
class CatalogueController extends Controller
{
    public function maladies(Request $request): View
    {
        $recherche = trim((string) $request->query('q'));
        $planteId = $request->integer('plante') ?: null;
        $type = in_array($request->query('type'), Maladie::TYPES_PATHOLOGIE, true) ? $request->query('type') : null;

        $maladies = Maladie::with('plante')
            ->when($recherche !== '', fn ($q) => $q->where(fn ($q) => $q->where('nom', 'like', "%$recherche%")
                ->orWhere('nom_scientifique', 'like', "%$recherche%")
                ->orWhere('description', 'like', "%$recherche%")))
            ->when($planteId, fn ($q) => $q->where('plante_id', $planteId))
            ->when($type, fn ($q) => $q->where('type_pathologie', $type))
            ->orderBy('nom')->get();

        return view('maladies.index', [
            'maladies' => $maladies,
            'plantes' => Plante::orderBy('nom_commun')->get(),
            'recherche' => $recherche,
            'filtres' => ['plante' => $planteId, 'type' => $type],
        ]);
    }

    public function maladie(Maladie $maladie): View
    {
        $maladie->load('plante', 'symptomes', 'traitements', 'photos', 'regions.region', 'regions.periodeARisque');

        return view('maladies.show', ['maladie' => $maladie]);
    }

    public function articles(): View
    {
        return view('articles.index', ['articles' => Article::publies()->with('auteur')->paginate(12)]);
    }

    public function article(Article $article): View
    {
        abort_unless($article->publie || $this->moi()?->peutModerer(), 404);
        $article->load('auteur', 'saisons', 'regions');

        return view('articles.show', ['article' => $article]);
    }

    public function carte(): View
    {
        $regions = Region::withCount('diagnostics')
            ->withCount(['diagnostics as severes_count' => fn ($q) => $q->where('gravite', 'severe')])
            ->with(['maladiesRegion' => fn ($q) => $q->with('maladie')->orderByDesc('nb_signalements')])
            ->orderBy('nom')->get();

        return view('carte.index', [
            'regions' => $regions,
            'topMaladies' => MaladieRegion::with('maladie.plante')
                ->selectRaw('maladie_id, SUM(nb_signalements) as total')->groupBy('maladie_id')
                ->orderByDesc('total')->limit(5)->get(),
            'stats' => [
                'total' => $regions->sum('diagnostics_count'),
                'severes' => $regions->sum('severes_count'),
                'regions_actives' => $regions->where('diagnostics_count', '>', 0)->count(),
            ],
        ]);
    }

    public function region(Region $region): View
    {
        $region->load('saisons', 'maladiesRegion.maladie.plante', 'maladiesRegion.periodeARisque');
        $meteo = DonneeMeteo::recupererMeteo($region);

        return view('carte.region', [
            'region' => $region,
            'meteo' => $meteo,
            'historique' => $region->donneesMeteo()->latest('date_releve')->limit(12)->get(),
            'astuce' => Article::getAstuceDuJour($region, $meteo?->temperature),
            'articles' => Article::publies()->whereHas('regions', fn ($q) => $q->whereKey($region->id))->limit(5)->get(),
        ]);
    }
}
