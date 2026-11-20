<?php

namespace App\Enums;

use App\Enums\Concerns\ALibelle;

enum TypeNotification: string
{
    use ALibelle;

    case RAPPEL_TRAITEMENT = 'RAPPEL_TRAITEMENT';
    case ALERTE_METEO = 'ALERTE_METEO';
    case ALERTE_MALADIE = 'ALERTE_MALADIE';

}
