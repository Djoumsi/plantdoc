<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Carbon;

class Saison extends Model
{
    protected $fillable = ['region_id', 'nom', 'mois_debut', 'mois_fin', 'description'];

    protected $casts = ['mois_debut' => 'integer', 'mois_fin' => 'integer'];

    public function region(): BelongsTo
    {
        return $this->belongsTo(Region::class);
    }

    public function articles(): BelongsToMany
    {
        return $this->belongsToMany(Article::class, 'article_saison');
    }

    /**
     * Vrai si le mois donné (ou le mois courant) tombe dans la saison,
     * y compris pour une saison à cheval sur deux années (ex. novembre → mars).
     */
    public function estEnCours(?Carbon $date = null): bool
    {
        $mois = ($date ?? now())->month;

        return $this->mois_debut <= $this->mois_fin
            ? $mois >= $this->mois_debut && $mois <= $this->mois_fin
            : $mois >= $this->mois_debut || $mois <= $this->mois_fin;
    }
}
