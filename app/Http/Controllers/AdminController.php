<?php

namespace App\Http\Controllers;

use App\Enums\Role;
use App\Models\Diagnostic;
use App\Models\Maladie;
use App\Models\MaladieRegion;
use App\Models\Region;
use App\Models\Utilisateur;
use App\Services\Courrier;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AdminController extends Controller
{
    public function dashboard(): View
    {
        $jours = collect(range(29, 0))->mapWithKeys(fn ($i) => [now()->subDays($i)->toDateString() => 0]);
        $parJour = Diagnostic::where('date_diagnostic', '>=', now()->subDays(29)->startOfDay())
            ->selectRaw('DATE(date_diagnostic) as jour, COUNT(*) as total')->groupBy('jour')->pluck('total', 'jour');

        return view('admin.dashboard', [
            'stats' => [
                'total' => Diagnostic::count(),
                'aujourdhui' => Diagnostic::whereDate('date_diagnostic', today())->count(),
                'a_valider' => Diagnostic::where('statut_validation', 'a_verifier')->count(),
                'severes' => Diagnostic::where('gravite', 'severe')->count(),
                'precision' => round((float) Diagnostic::avg('taux_confiance'), 1),
                'comptes' => Utilisateur::whereNotNull('email')->count(),
                'visiteurs' => Utilisateur::whereNull('email')->count(),
            ],
            'parJour' => $jours->merge($parJour)->map(fn ($total, $jour) => ['jour' => $jour, 'total' => (int) $total])->values(),
            'topMaladies' => MaladieRegion::with('maladie.plante')->selectRaw('maladie_id, SUM(nb_signalements) as total')
                ->groupBy('maladie_id')->orderByDesc('total')->limit(10)->get(),
            'parRegion' => Region::withCount('diagnostics')->orderByDesc('diagnostics_count')->get(),
            'recents' => Diagnostic::with('utilisateur', 'maladie')->latest('date_diagnostic')->limit(10)->get(),
        ]);
    }

    public function utilisateurs(Request $request): View
    {
        $voirVisiteurs = $request->boolean('visiteurs');

        return view('admin.users', [
            'utilisateurs' => Utilisateur::with('region')->withCount('diagnostics')
                ->when(! $voirVisiteurs, fn ($q) => $q->whereNotNull('email'))
                ->latest()->paginate(50)->withQueryString(),
            'voirVisiteurs' => $voirVisiteurs,
            'roles' => Role::cases(),
        ]);
    }

    public function changerRole(Request $request, Utilisateur $utilisateur): RedirectResponse
    {
        $this->interdireSoiMeme($utilisateur);
        abort_if($utilisateur->estInvite(), 422, 'Un visiteur sans compte ne peut pas changer de rôle.');
        $role = $request->validate(['role' => ['required', Rule::enum(Role::class)->except([Role::UTILISATEUR])]])['role'];
        $utilisateur->forceFill(['role' => $role])->save();

        return back()->with('success', 'Rôle mis à jour.');
    }

    public function basculerStatut(Utilisateur $utilisateur): RedirectResponse
    {
        $this->interdireSoiMeme($utilisateur);
        $utilisateur->forceFill(['actif' => ! $utilisateur->actif])->save();
        if (! $utilisateur->actif) {
            DB::table('sessions')->where('user_id', $utilisateur->id)->delete();
        }

        return back()->with('success', $utilisateur->actif ? 'Compte réactivé.' : 'Compte suspendu.');
    }

    public function supprimer(Utilisateur $utilisateur): RedirectResponse
    {
        $this->interdireSoiMeme($utilisateur);
        abort_if($utilisateur->articles()->exists(), 422, "Cet utilisateur a rédigé des articles : réattribuez-les d'abord.");
        DB::table('sessions')->where('user_id', $utilisateur->id)->delete();
        $utilisateur->delete();

        return back()->with('success', 'Utilisateur supprimé avec ses données.');
    }

    public function diagnostics(Request $request): View
    {
        $statut = in_array($request->query('statut'), Diagnostic::STATUTS_VALIDATION, true) ? $request->query('statut') : null;

        return view('admin.diagnostics', [
            'diagnostics' => Diagnostic::with('utilisateur', 'analyseImage', 'region', 'validateur')
                ->when($statut, fn ($q) => $q->where('statut_validation', $statut))
                ->latest('date_diagnostic')->paginate(30)->withQueryString(),
            'statut' => $statut,
        ]);
    }

    public function valider(Request $request, Diagnostic $diagnostic, Courrier $courrier): RedirectResponse
    {
        $donnees = $request->validate([
            'statut' => ['required', Rule::in(['valide', 'rejete'])],
            'commentaire' => ['nullable', 'string', 'max:2000'],
        ]);
        $diagnostic->valider($request->user(), $donnees['statut'], $donnees['commentaire'] ?? null);
        $courrier->diagnosticValide($diagnostic);

        return back()->with('success', 'Diagnostic #'.$diagnostic->id.' '.($donnees['statut'] === 'valide' ? 'validé' : 'rejeté').'.');
    }

    public function exportCsv(): StreamedResponse
    {
        return response()->streamDownload(function () {
            $sortie = fopen('php://output', 'w');
            fwrite($sortie, "\xEF\xBB\xBF");
            fputcsv($sortie, ['ID', 'Date', 'Utilisateur', 'Email', 'Région', 'Plante', 'Résultat', 'Confiance', 'Gravité', 'Statut'], ';');
            Diagnostic::with('utilisateur', 'region', 'plante')->orderByDesc('date_diagnostic')
                ->chunk(500, function ($lot) use ($sortie) {
                    foreach ($lot as $d) {
                        fputcsv($sortie, array_map([self::class, 'celluleSure'], [$d->id, $d->date_diagnostic->format('Y-m-d H:i'), $d->utilisateur->nomAffiche(),
                            $d->utilisateur->email ?? '(sans compte)', $d->region?->nom, $d->plante?->nom_commun,
                            $d->resultat, $d->taux_confiance, $d->gravite, $d->statut_validation]), ';');
                    }
                });
            fclose($sortie);
        }, 'plantdoc-diagnostics-'.now()->format('Y-m-d').'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function maladies(): View
    {
        return view('admin.maladies', [
            'maladies' => Maladie::with('plante')->withCount('diagnostics', 'symptomes', 'traitements')->orderBy('nom')->get(),
        ]);
    }

    /** Neutralise les formules Excel (=, +, -, @…) dans les valeurs saisies par les utilisateurs. */
    private static function celluleSure(mixed $valeur): mixed
    {
        return is_string($valeur) && preg_match('/^[=+\-@\t\r]/', $valeur) ? "'".$valeur : $valeur;
    }

    private function interdireSoiMeme(Utilisateur $cible): void
    {
        abort_if($cible->is(auth()->user()), 422, 'Action impossible sur votre propre compte.');
    }
}
