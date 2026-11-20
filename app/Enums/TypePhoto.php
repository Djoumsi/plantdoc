<?php

namespace App\Enums;

use App\Enums\Concerns\ALibelle;

enum TypePhoto: string
{
    use ALibelle;

    case SAINE = 'SAINE';
    case MALADE = 'MALADE';

}
