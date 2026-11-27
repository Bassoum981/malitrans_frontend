<?php

namespace App\Support;

/**
 * Calcule le prochain identifiant métier d'une série (matricule, numéro de ligne, code d'appareil…)
 * à partir des valeurs déjà présentes côté API.
 *
 * Exemple : suivant(['CHF-001', 'CHF-007', 'X'], 'CHF') === 'CHF-008'
 */
final class GenerateurIdentifiant
{
    /**
     * @param  iterable<mixed>  $valeurs  valeurs existantes (les valeurs hors format sont ignorées)
     * @param  string  $prefixe  préfixe de la série (ex. 'CHF', 'L', 'P')
     * @param  int  $chiffres  nombre minimal de chiffres (complété par des zéros)
     * @param  string  $separateur  séparateur entre préfixe et numéro ('' pour 'P01')
     */
    public static function suivant(iterable $valeurs, string $prefixe, int $chiffres = 3, string $separateur = '-'): string
    {
        $motif = '/^'.preg_quote($prefixe.$separateur, '/').'(\d+)$/i';
        $max = 0;

        foreach ($valeurs as $valeur) {
            if (is_scalar($valeur) && preg_match($motif, trim((string) $valeur), $m)) {
                $max = max($max, (int) $m[1]);
            }
        }

        return $prefixe.$separateur.str_pad((string) ($max + 1), $chiffres, '0', STR_PAD_LEFT);
    }

    /**
     * Prochain identifiant d'une série à partir d'un champ d'une liste d'objets de l'API.
     *
     * @param  array<int, array<string, mixed>>  $elements
     */
    public static function suivantDepuis(array $elements, string $champ, string $prefixe, int $chiffres = 3, string $separateur = '-'): string
    {
        return self::suivant(array_column($elements, $champ), $prefixe, $chiffres, $separateur);
    }
}
