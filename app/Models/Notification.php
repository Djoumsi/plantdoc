<?php

namespace App\Models;

use App\Enums\TypeNotification;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Notification extends Model
{
    protected $fillable = ['utilisateur_id', 'application_traitement_id', 'message', 'date_envoi', 'type', 'lue'];

    protected $casts = ['date_envoi' => 'datetime', 'type' => TypeNotification::class, 'lue' => 'boolean'];

    public function utilisateur(): BelongsTo
    {
        return $this->belongsTo(Utilisateur::class);
    }

    public function application(): BelongsTo
    {
        return $this->belongsTo(ApplicationTraitement::class, 'application_traitement_id');
    }

    public function icone(): string
    {
        return match ($this->type) {
            TypeNotification::RAPPEL_TRAITEMENT => 'fa-syringe',
            TypeNotification::ALERTE_METEO => 'fa-cloud-sun-rain',
            TypeNotification::ALERTE_MALADIE => 'fa-virus',
        };
    }
}
