<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Diagnostic extends Model
{
    public const STATUTS_VALIDATION = ['a_verifier', 'valide', 'rejete'];

    protected $fillable = ['utilisateur_id', 'plante_id', 'culture_id', 'maladie_id', 'date_diagnostic', 'resultat',
        'taux_confiance', 'latitude', 'longitude', 'region_id', 'gravite', 'plante_saine', 'nom_scientifique',
        'recommandation', 'prevention', 'statut_validation'];

    protected $casts = [
        'date_diagnostic' => 'datetime',
        'valide_le' => 'datetime',
        'taux_confiance' => 'float',
        'plante_saine' => 'boolean',
        'latitude' => 'float',
        'longitude' => 'float',
    ];

    public function utilisateur(): BelongsTo
    {
        return $this->belongsTo(Utilisateur::class);
    }

    public function plante(): BelongsTo
    {
        return $this->belongsTo(Plante::class);
    }

    public function culture(): BelongsTo
    {
        return $this->belongsTo(Culture::class);
    }

    public function maladie(): BelongsTo
    {
        return $this->belongsTo(Maladie::class);
    }

    public function region(): BelongsTo
    {
        return $this->belongsTo(Region::class);
    }

    public function validateur(): BelongsTo
    {
        return $this->belongsTo(Utilisateur::class, 'validateur_id');
    }

    public function analyseImage(): HasOne
    {
        return $this->hasOne(AnalyseImage::class);
    }

    public function symptomes(): BelongsToMany
    {
        return $this->belongsToMany(Symptome::class, 'diagnostic_symptome');
    }

    public function suivis(): HasMany
    {
        return $this->hasMany(SuiviTraitement::class);
    }

    public function appartientA(?Utilisateur $utilisateur): bool
    {
        return $utilisateur !== null && $this->utilisateur_id === $utilisateur->id;
    }

    public function photoUrl(): ?string
    {
        $chemin = $this->analyseImage?->chemin_image;

        return $chemin ? asset('storage/'.$chemin) : null;
    }

    public function valider(Utilisateur $expert, string $statut, ?string $commentaire): void
    {
        $this->forceFill([
            'statut_validation' => $statut,
            'validateur_id' => $expert->id,
            'commentaire_expert' => $commentaire,
            'valide_le' => now(),
        ])->save();
    }
}
