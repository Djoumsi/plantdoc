<?php

namespace App\Models;

use App\Enums\StadeCroissance;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Plantation extends Model
{
    protected $fillable = ['utilisateur_id', 'region_id', 'nom', 'superficie', 'type_sol', 'latitude', 'longitude', 'date_creation'];

    protected $casts = ['date_creation' => 'date', 'superficie' => 'float', 'latitude' => 'float', 'longitude' => 'float'];

    public function proprietaire(): BelongsTo
    {
        return $this->belongsTo(Utilisateur::class, 'utilisateur_id');
    }

    public function region(): BelongsTo
    {
        return $this->belongsTo(Region::class);
    }

    public function cultures(): HasMany
    {
        return $this->hasMany(Culture::class)->latest('date_plantation');
    }

    public function ajouterCulture(array $donnees): Culture
    {
        return $this->cultures()->create([
            'plante_id' => $donnees['plante_id'],
            'date_plantation' => $donnees['date_plantation'] ?? now()->toDateString(),
            'quantite' => $donnees['quantite'] ?? 0,
            'stade_croissance' => $donnees['stade_croissance'] ?? StadeCroissance::SEMIS,
            'etat_sante' => $donnees['etat_sante'] ?? 'Sain',
            'date_recolte_prevue' => $donnees['date_recolte_prevue'] ?? null,
        ]);
    }

    /** Résumé lisible de l'état sanitaire de la plantation. */
    public function consulterEtat(): string
    {
        $cultures = $this->cultures;
        if ($cultures->isEmpty()) {
            return 'Aucune culture enregistrée';
        }
        $malades = $cultures->filter(fn (Culture $c) => ! $c->estSaine())->count();

        return $malades === 0
            ? 'Toutes les cultures sont saines ('.$cultures->count().')'
            : $malades.' culture(s) sur '.$cultures->count().' à surveiller';
    }
}
