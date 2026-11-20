<?php

namespace App\Enums;

use App\Enums\Concerns\ALibelle;

enum Role: string
{
    use ALibelle;

    case AGRICULTEUR = 'AGRICULTEUR';
    case UTILISATEUR = 'UTILISATEUR';
    case EXPERT = 'EXPERT';
    case ADMIN = 'ADMIN';

}
