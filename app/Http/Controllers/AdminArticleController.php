<?php

namespace App\Http\Controllers;

use App\Enums\TypeArticle;
use App\Models\Article;
use App\Models\Region;
use App\Models\Saison;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Rédaction des articles, astuces du jour et alertes (admins et experts).
 */
class AdminArticleController extends Controller
{
    public function index(): View
    {
        return view('admin.articles.index', ['articles' => Article::with('auteur')->latest()->paginate(30)]);
    }

    public function create(): View
    {
        return $this->formulaire(new Article(['type' => TypeArticle::ARTICLE_BLOG, 'publie' => true]));
    }

    public function store(Request $request): RedirectResponse
    {
        $article = new Article(['auteur_id' => $request->user()->id]);
        $this->enregistrer($request, $article);

        return redirect()->route('admin.articles.index')->with('success', 'Article créé.');
    }

    public function edit(Article $article): View
    {
        return $this->formulaire($article->load('saisons', 'regions'));
    }

    public function update(Request $request, Article $article): RedirectResponse
    {
        $this->enregistrer($request, $article);

        return redirect()->route('admin.articles.index')->with('success', 'Article mis à jour.');
    }

    public function destroy(Article $article): RedirectResponse
    {
        if ($article->image) {
            Storage::disk('public')->delete($article->image);
        }
        $article->delete();

        return back()->with('success', 'Article supprimé.');
    }

    private function formulaire(Article $article): View
    {
        return view('admin.articles.form', [
            'article' => $article,
            'types' => TypeArticle::cases(),
            'regions' => Region::orderBy('nom')->get(['id', 'nom']),
            'saisons' => Saison::with('region:id,nom')->orderBy('region_id')->get(),
        ]);
    }

    private function enregistrer(Request $request, Article $article): void
    {
        $donnees = $request->validate([
            'titre' => ['required', 'string', 'max:200'],
            'contenu' => ['required', 'string', 'max:20000'],
            'type' => ['required', Rule::enum(TypeArticle::class)],
            'date_publication' => ['nullable', 'date'],
            'temp_min' => ['nullable', 'numeric', 'between:-20,60'],
            'temp_max' => ['nullable', 'numeric', 'between:-20,60', 'gte:temp_min'],
            'publie' => ['nullable', 'boolean'],
            'image' => ['nullable', 'file', 'mimetypes:image/jpeg,image/png,image/webp', 'max:5120'],
            'regions' => ['array'], 'regions.*' => ['exists:regions,id'],
            'saisons' => ['array'], 'saisons.*' => ['exists:saisons,id'],
        ]);
        if ($request->hasFile('image')) {
            if ($article->image) {
                Storage::disk('public')->delete($article->image);
            }
            $article->image = $request->file('image')->store('articles', 'public');
        }
        $article->fill(collect($donnees)->except('image', 'regions', 'saisons')->all());
        $article->publie = $request->boolean('publie');
        $article->date_publication ??= now();
        $article->save();
        $article->regions()->sync($donnees['regions'] ?? []);
        $article->saisons()->sync($donnees['saisons'] ?? []);
    }
}
