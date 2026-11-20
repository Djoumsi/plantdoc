<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Region extends Model
{
    protected $fillable = ['nom', 'pays', 'zone_climatique', 'latitude', 'longitude', 'contour_geo_json'];

    protected $casts = ['latitude' => 'float', 'longitude' => 'float'];

    public function saisons(): HasMany
    {
        return $this->hasMany(Saison::class);
    }

    public function donneesMeteo(): HasMany
    {
        return $this->hasMany(DonneeMeteo::class);
    }

    public function plantations(): HasMany
    {
        return $this->hasMany(Plantation::class);
    }

    public function habitants(): HasMany
    {
        return $this->hasMany(Utilisateur::class);
    }

    public function maladiesRegion(): HasMany
    {
        return $this->hasMany(MaladieRegion::class);
    }

    public function diagnostics(): HasMany
    {
        return $this->hasMany(Diagnostic::class);
    }

    public function articles(): BelongsToMany
    {
        return $this->belongsToMany(Article::class, 'article_region');
    }

    public function saisonEnCours(): ?Saison
    {
        return $this->saisons->first(fn (Saison $s) => $s->estEnCours());
    }

    public function derniereMeteo(): ?DonneeMeteo
    {
        return $this->donneesMeteo()->latest('date_releve')->first();
    }
}
