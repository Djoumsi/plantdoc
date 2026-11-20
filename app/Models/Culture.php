<?php

namespace App\Models;

use App\Enums\StadeCroissance;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Culture extends Model
{
    protected $fillable = ['plantation_id', 'plante_id', 'date_plantation', 'quantite', 'stade_croissance',
        'etat_sante', 'date_recolte_prevue'];

    protected $casts = [
        'date_plantation' => 'date',
        'date_recolte_prevue' => 'date',
        'quantite' => 'integer',
        'stade_croissance' => StadeCroissance::class,
    ];

    public function plantation(): BelongsTo
    {
        return $this->belongsTo(Plantation::class);
    }

    public function plante(): BelongsTo
    {
        return $this->belongsTo(Plante::class);
    }

    public function activites(): HasMany
    {
        return $this->hasMany(ActiviteCulture::class)->latest('date_activite');
    }

    public function diagnostics(): HasMany
    {
        return $this->hasMany(Diagnostic::class);
    }

    public function estSaine(): bool
    {
        return strcasecmp($this->etat_sante, 'Sain') === 0;
    }
}
