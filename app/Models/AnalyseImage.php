<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AnalyseImage extends Model
{
    protected $table = 'analyses_image';

    protected $fillable = ['diagnostic_id', 'chemin_image', 'date_analyse', 'statut', 'modele_ia', 'duree_ms', 'reponse_brute'];

    protected $casts = ['date_analyse' => 'datetime', 'reponse_brute' => 'array'];

    public function diagnostic(): BelongsTo
    {
        return $this->belongsTo(Diagnostic::class);
    }
}
