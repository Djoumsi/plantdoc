<?php

namespace App\Enums;

use App\Enums\Concerns\ALibelle;

enum NiveauRisque: string
{
    use ALibelle;

    case FAIBLE = 'FAIBLE';
    case MOYEN = 'MOYEN';
    case ELEVE = 'ELEVE';

}
