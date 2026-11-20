<?php

namespace App\Enums;

use App\Enums\Concerns\ALibelle;

enum StatutSuivi: string
{
    use ALibelle;

    case EN_COURS = 'EN_COURS';
    case TERMINE = 'TERMINE';
    case ABANDONNE = 'ABANDONNE';

}
