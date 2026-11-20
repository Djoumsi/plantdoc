<?php

namespace App\Models;

use App\Enums\TypeActivite;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ActiviteCulture extends Model
{
    protected $table = 'activites_culture';

    protected $fillable = ['culture_id', 'date_activite', 'type', 'description', 'photo'];

    protected $casts = ['date_activite' => 'datetime', 'type' => TypeActivite::class];

    public function culture(): BelongsTo
    {
        return $this->belongsTo(Culture::class);
    }
}
