<?php

namespace App\Models;

use App\Enums\StatutApplication;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ApplicationTraitement extends Model
{
    protected $table = 'applications_traitement';

    protected $fillable = ['suivi_traitement_id', 'date_prevue', 'date_effective', 'dose_appliquee', 'statut',
        'remarque', 'photo_apres'];

    protected $casts = [
        'date_prevue' => 'datetime',
        'date_effective' => 'datetime',
        'statut' => StatutApplication::class,
    ];

    public function suivi(): BelongsTo
    {
        return $this->belongsTo(SuiviTraitement::class, 'suivi_traitement_id');
    }

    public function notifications(): HasMany
    {
        return $this->hasMany(Notification::class);
    }

    public function marquerEffectuee(?string $dose = null, ?string $remarque = null, ?string $photoApres = null): void
    {
        $this->forceFill([
            'statut' => StatutApplication::EFFECTUEE,
            'date_effective' => now(),
            'dose_appliquee' => $dose,
            'remarque' => $remarque,
            'photo_apres' => $photoApres ?? $this->photo_apres,
        ])->save();

        $this->suivi->terminerSiComplet();
    }
}
