<?php

namespace App\Enums;

use App\Enums\Concerns\ALibelle;

enum TypeActivite: string
{
    use ALibelle;

    case ARROSAGE = 'ARROSAGE';
    case FERTILISATION = 'FERTILISATION';
    case DESHERBAGE = 'DESHERBAGE';
    case TAILLE = 'TAILLE';
    case RECOLTE = 'RECOLTE';
    case OBSERVATION = 'OBSERVATION';

}
