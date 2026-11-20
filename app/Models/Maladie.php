<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Maladie extends Model
{
    public const TYPES_PATHOLOGIE = ['fongique', 'bactérienne', 'virale', 'ravageur', 'carence', 'autre'];

    protected $fillable = ['plante_id', 'nom', 'description', 'gravite', 'conditions_favorables',
        'nom_scientifique', 'type_pathologie', 'prevention'];

    public function plante(): BelongsTo
    {
        return $this->belongsTo(Plante::class);
    }

    public function symptomes(): BelongsToMany
    {
        return $this->belongsToMany(Symptome::class, 'maladie_symptome');
    }

    public function traitements(): BelongsToMany
    {
        return $this->belongsToMany(Traitement::class, 'maladie_traitement');
    }

    public function photos(): HasMany
    {
        return $this->hasMany(PhotoPlante::class);
    }

    public function regions(): HasMany
    {
        return $this->hasMany(MaladieRegion::class);
    }

    public function diagnostics(): HasMany
    {
        return $this->hasMany(Diagnostic::class);
    }

    /** Recherche tolérante par nom commun ou scientifique (sortie de l'IA). */
    public static function trouverParNom(?string $nom, ?string $nomScientifique = null): ?self
    {
        $nom = trim((string) $nom);
        $sci = trim((string) $nomScientifique);
        if ($nom === '' && $sci === '') {
            return null;
        }

        return static::query()
            ->where(function ($q) use ($nom, $sci) {
                if ($nom !== '') {
                    $q->where('nom', $nom)->orWhere('nom', 'like', '%'.$nom.'%');
                }
                if ($sci !== '') {
                    $q->orWhere('nom_scientifique', $sci);
                }
            })
            ->orderByRaw('nom = ? desc', [$nom])
            ->first();
    }
}
