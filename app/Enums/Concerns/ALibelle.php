<?php

namespace App\Enums\Concerns;

/**
 * Libellé lisible (français accentué) et liste des valeurs pour les enums du domaine.
 */
trait ALibelle
{
    private const ACCENTS = [
        'effectuee' => 'effectuée', 'planifiee' => 'planifiée', 'manquee' => 'manquée',
        'termine' => 'terminé', 'abandonne' => 'abandonné', 'eleve' => 'élevé',
        'desherbage' => 'désherbage', 'recolte' => 'récolte', 'meteo' => 'météo',
        'utilisateur' => 'visiteur',
    ];

    public function libelle(): string
    {
        $texte = strtr(strtolower(str_replace('_', ' ', $this->value)), self::ACCENTS);

        return mb_strtoupper(mb_substr($texte, 0, 1)).mb_substr($texte, 1);
    }

    /** @return list<string> */
    public static function valeurs(): array
    {
        return array_column(self::cases(), 'value');
    }
}
