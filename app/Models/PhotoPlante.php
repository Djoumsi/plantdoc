<?php

namespace App\Models;

use App\Enums\TypePhoto;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PhotoPlante extends Model
{
    protected $table = 'photos_plante';

    protected $fillable = ['plante_id', 'maladie_id', 'url', 'type', 'legende', 'date_ajout'];

    protected $casts = ['type' => TypePhoto::class, 'date_ajout' => 'datetime'];

    public function plante(): BelongsTo
    {
        return $this->belongsTo(Plante::class);
    }

    public function maladie(): BelongsTo
    {
        return $this->belongsTo(Maladie::class);
    }
}
