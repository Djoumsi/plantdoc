<?php

namespace App\Enums;

use App\Enums\Concerns\ALibelle;

enum StatutApplication: string
{
    use ALibelle;

    case PLANIFIEE = 'PLANIFIEE';
    case EFFECTUEE = 'EFFECTUEE';
    case MANQUEE = 'MANQUEE';

}
