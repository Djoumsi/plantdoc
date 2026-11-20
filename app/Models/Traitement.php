<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Traitement extends Model
{
    protected $fillable = ['nom', 'description', 'mode_application', 'dosage', 'frequence_jours', 'duree_jours', 'source'];

    protected $casts = ['frequence_jours' => 'integer', 'duree_jours' => 'integer'];

    public function maladies(): BelongsToMany
    {
        return $this->belongsToMany(Maladie::class, 'maladie_traitement');
    }

    public function suivis(): HasMany
    {
        return $this->hasMany(SuiviTraitement::class);
    }
}
