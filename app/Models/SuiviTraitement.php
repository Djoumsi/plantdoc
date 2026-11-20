<?php

namespace App\Models;

use App\Enums\StatutApplication;
use App\Enums\StatutSuivi;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SuiviTraitement extends Model
{
    protected $table = 'suivis_traitement';

    protected $fillable = ['utilisateur_id', 'diagnostic_id', 'traitement_id', 'date_debut', 'date_fin',
        'statut', 'observation', 'evolution'];

    protected $casts = ['date_debut' => 'date', 'date_fin' => 'date', 'statut' => StatutSuivi::class];

    public function utilisateur(): BelongsTo
    {
        return $this->belongsTo(Utilisateur::class);
    }

    public function diagnostic(): BelongsTo
    {
        return $this->belongsTo(Diagnostic::class);
    }

    public function traitement(): BelongsTo
    {
        return $this->belongsTo(Traitement::class);
    }

    public function applications(): HasMany
    {
        return $this->hasMany(ApplicationTraitement::class)->orderBy('date_prevue');
    }

    /**
     * Crée une application tous les « frequence_jours » sur « duree_jours » à partir
     * de la date de début (au moins une). Ne fait rien si elles existent déjà.
     */
    public function planifierApplications(): int
    {
        if ($this->applications()->exists()) {
            return 0;
        }
        $frequence = max(1, (int) $this->traitement->frequence_jours);
        $duree = max(0, (int) $this->traitement->duree_jours);
        $debut = $this->date_debut->copy()->setTime(8, 0);

        $nombre = 0;
        for ($jour = 0; $jour <= $duree; $jour += $frequence) {
            $this->applications()->create([
                'date_prevue' => $debut->copy()->addDays($jour),
                'statut' => StatutApplication::PLANIFIEE,
            ]);
            $nombre++;
        }
        $this->forceFill(['date_fin' => $debut->copy()->addDays($duree)->toDateString()])->save();

        return $nombre;
    }

    /** Pourcentage (0–100) des applications effectuées. */
    public function calculerProgression(): float
    {
        $total = $this->applications->count();
        if ($total === 0) {
            return 0.0;
        }
        $faites = $this->applications->where('statut', StatutApplication::EFFECTUEE)->count();

        return round($faites * 100 / $total, 1);
    }

    /** Clôture automatiquement le suivi quand plus aucune application n'est planifiée. */
    public function terminerSiComplet(): void
    {
        $restantes = $this->applications()->where('statut', StatutApplication::PLANIFIEE)->exists();
        if (! $restantes && $this->statut === StatutSuivi::EN_COURS) {
            $this->forceFill(['statut' => StatutSuivi::TERMINE, 'date_fin' => now()->toDateString()])->save();
        }
    }
}
