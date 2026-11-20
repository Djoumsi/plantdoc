<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Plante extends Model
{
    protected $fillable = ['nom_commun', 'nom_scientifique', 'description', 'famille', 'cycle_culture', 'icone', 'couleur'];

    public function maladies(): HasMany
    {
        return $this->hasMany(Maladie::class);
    }

    public function photos(): HasMany
    {
        return $this->hasMany(PhotoPlante::class);
    }

    public function cultures(): HasMany
    {
        return $this->hasMany(Culture::class);
    }

    public function diagnostics(): HasMany
    {
        return $this->hasMany(Diagnostic::class);
    }

    public static function trouverParNom(?string $nom): ?self
    {
        $nom = trim((string) $nom);

        return $nom === '' ? null : static::where('nom_commun', $nom)
            ->orWhere('nom_commun', 'like', '%'.$nom.'%')
            ->orderByRaw('nom_commun = ? desc', [$nom])
            ->first();
    }
}
