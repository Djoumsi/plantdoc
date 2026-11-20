<?php

namespace App\Enums;

use App\Enums\Concerns\ALibelle;

enum TypeArticle: string
{
    use ALibelle;

    case ASTUCE_DU_JOUR = 'ASTUCE_DU_JOUR';
    case ARTICLE_BLOG = 'ARTICLE_BLOG';
    case ALERTE = 'ALERTE';

}
