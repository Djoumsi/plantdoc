<?php

/**
 * Raccourcis de vue repris de l'ancien PlantDoc.
 */
if (! function_exists('t')) {
    /** Traduction de l'interface (lang/{fr,en}/app.php). */
    function t(string $cle, array $remplacements = []): string
    {
        $texte = __('app.'.$cle);
        foreach ($remplacements as $k => $v) {
            $texte = str_replace('{'.$k.'}', (string) $v, $texte);
        }

        return $texte === 'app.'.$cle ? $cle : $texte;
    }
}

if (! function_exists('classe_gravite')) {
    /** Classe CSS d'un bloc selon la gravité (severe → danger…). */
    function classe_gravite(?string $gravite): string
    {
        return match ($gravite) {
            'severe' => 'danger',
            'moderee' => 'warning',
            default => 'success',
        };
    }
}
