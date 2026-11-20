<?php

namespace App\Enums;

use App\Enums\Concerns\ALibelle;

enum StadeCroissance: string
{
    use ALibelle;

    case SEMIS = 'SEMIS';
    case CROISSANCE = 'CROISSANCE';
    case FLORAISON = 'FLORAISON';
    case FRUCTIFICATION = 'FRUCTIFICATION';
    case RECOLTE = 'RECOLTE';

}
