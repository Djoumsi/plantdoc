<?php

namespace App\Models;

use App\Enums\TypeArticle;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Article extends Model
{
    protected $fillable = ['auteur_id', 'titre', 'contenu', 'image', 'type', 'date_publication',
        'temp_min', 'temp_max', 'publie'];

    protected $casts = [
        'type' => TypeArticle::class,
        'date_publication' => 'datetime',
        'publie' => 'boolean',
        'temp_min' => 'float',
        'temp_max' => 'float',
    ];

    public function auteur(): BelongsTo
    {
        return $this->belongsTo(Utilisateur::class, 'auteur_id');
    }

    public function saisons(): BelongsToMany
    {
        return $this->belongsToMany(Saison::class, 'article_saison');
    }

    public function regions(): BelongsToMany
    {
        return $this->belongsToMany(Region::class, 'article_region');
    }

    public function scopePublies(Builder $q): Builder
    {
        return $q->where('publie', true)
            ->where(fn ($q) => $q->whereNull('date_publication')->orWhere('date_publication', '<=', now()))
            ->latest('date_publication');
    }

    public function resume(int $longueur = 160): string
    {
        return \Illuminate\Support\Str::limit(strip_tags($this->contenu), $longueur);
    }

    /**
     * Astuce du jour : parmi les astuces publiées qui visent la région (ou aucune région),
     * la saison en cours (ou aucune saison) et dont la plage de température couvre la
     * météo actuelle, on en retient une, stable pour toute la journée.
     */
    public static function getAstuceDuJour(?Region $region = null, ?float $temperature = null): ?self
    {
        $saisonIds = $region?->saisons->filter->estEnCours()->pluck('id')->all() ?? [];

        $candidates = static::publies()
            ->where('type', TypeArticle::ASTUCE_DU_JOUR)
            ->where(fn ($q) => $q->doesntHave('regions')
                ->when($region, fn ($q) => $q->orWhereHas('regions', fn ($r) => $r->whereKey($region->id))))
            ->where(fn ($q) => $q->doesntHave('saisons')
                ->when($saisonIds, fn ($q) => $q->orWhereHas('saisons', fn ($s) => $s->whereKey($saisonIds))))
            ->when($temperature !== null, fn ($q) => $q
                ->where(fn ($q) => $q->whereNull('temp_min')->orWhere('temp_min', '<=', $temperature))
                ->where(fn ($q) => $q->whereNull('temp_max')->orWhere('temp_max', '>=', $temperature)))
            ->orderBy('id')
            ->get();

        return $candidates->isEmpty() ? null : $candidates[now()->dayOfYear % $candidates->count()];
    }
}
