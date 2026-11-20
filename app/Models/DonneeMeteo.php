<?php

namespace App\Models;

use App\Services\MeteoService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DonneeMeteo extends Model
{
    protected $table = 'donnees_meteo';

    protected $fillable = ['region_id', 'date_releve', 'temperature', 'humidite', 'precipitation',
        'vitesse_vent', 'conditions', 'source'];

    protected $casts = [
        'date_releve' => 'datetime',
        'temperature' => 'float', 'humidite' => 'float', 'precipitation' => 'float', 'vitesse_vent' => 'float',
    ];

    public function region(): BelongsTo
    {
        return $this->belongsTo(Region::class);
    }

    /** Relevé le plus récent d'une région, rafraîchi depuis Open-Meteo s'il date de plus d'une heure. */
    public static function recupererMeteo(Region $region): ?self
    {
        return app(MeteoService::class)->pourRegion($region);
    }
}
