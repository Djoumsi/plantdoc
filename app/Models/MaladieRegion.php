<?php

namespace App\Models;

use App\Enums\NiveauRisque;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MaladieRegion extends Model
{
    protected $table = 'maladie_regions';

    protected $fillable = ['region_id', 'maladie_id', 'saison_id', 'niveau_risque', 'nb_signalements', 'dernier_signalement'];

    protected $casts = ['niveau_risque' => NiveauRisque::class, 'dernier_signalement' => 'date'];

    public function region(): BelongsTo
    {
        return $this->belongsTo(Region::class);
    }

    public function maladie(): BelongsTo
    {
        return $this->belongsTo(Maladie::class);
    }

    public function periodeARisque(): BelongsTo
    {
        return $this->belongsTo(Saison::class, 'saison_id');
    }

    /** Niveau de risque déduit du nombre de signalements. */
    public static function niveauPour(int $signalements): NiveauRisque
    {
        return match (true) {
            $signalements >= 10 => NiveauRisque::ELEVE,
            $signalements >= 3 => NiveauRisque::MOYEN,
            default => NiveauRisque::FAIBLE,
        };
    }

    /** Enregistre un nouveau signalement (diagnostic positif) pour la région. */
    public static function signaler(int $maladieId, int $regionId): self
    {
        $ligne = static::firstOrNew(['maladie_id' => $maladieId, 'region_id' => $regionId]);
        $ligne->nb_signalements = ($ligne->nb_signalements ?? 0) + 1;
        $ligne->dernier_signalement = now();
        $ligne->niveau_risque = self::niveauPour($ligne->nb_signalements);
        $ligne->saison_id ??= Region::with('saisons')->find($regionId)?->saisonEnCours()?->id;
        $ligne->save();

        return $ligne;
    }
}
