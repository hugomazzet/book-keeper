<?php
// Mise en forme pour l'affichage en français.

declare(strict_types=1);

final class Format
{
    public const MOIS = [
        1 => 'janvier', 'février', 'mars', 'avril', 'mai', 'juin', 'juillet',
        'août', 'septembre', 'octobre', 'novembre', 'décembre',
    ];
    public const MOIS_COURTS = [1 => 'janv.', 'févr.', 'mars', 'avr.', 'mai', 'juin', 'juil.', 'août', 'sept.', 'oct.', 'nov.', 'déc.'];

    /** 123456 → « 1 234,56 € » (espaces insécables, calcul sur des entiers). */
    public static function euros(int $centimes): string
    {
        $absolu  = abs($centimes);
        $entiers = number_format(intdiv($absolu, 100), 0, '', "\u{00A0}");
        return ($centimes < 0 ? "\u{2212}" : '') . $entiers . sprintf(',%02d', $absolu % 100) . "\u{00A0}€";
    }

    /** 123456 → « 1 235 € » : montant arrondi à l'euro, pour les graphiques */
    public static function eurosArrondis(int $centimes): string
    {
        $euros = (int) round($centimes / 100);
        return ($euros < 0 ? "\u{2212}" : '') . number_format(abs($euros), 0, '', "\u{00A0}") . "\u{00A0}€";
    }

    /** 0.974 → « 97 % » */
    public static function pourcent(float $part): string
    {
        $valeur = (int) round($part * 100);
        return ($valeur < 0 ? "\u{2212}" : '') . abs($valeur) . "\u{00A0}%";
    }

    /** 2150 (centièmes de point) → « 21,5 », pour un champ de saisie ou un texte */
    public static function taux(int $centiemes): string
    {
        $texte = sprintf('%d,%02d', intdiv($centiemes, 100), $centiemes % 100);
        return rtrim(rtrim($texte, '0'), ',');
    }

    /** 123456 → « 1234,56 », pour un champ de saisie */
    public static function montantSaisi(int $centimes): string
    {
        return sprintf('%d,%02d', intdiv($centimes, 100), $centimes % 100);
    }

    /** 2026-03-09 → 09/03/2026 */
    public static function date(string $iso): string
    {
        [$annee, $mois, $jour] = explode('-', $iso);
        return "$jour/$mois/$annee";
    }

    /** 2026-03-09 → mars 2026 */
    public static function moisAnnee(string $iso): string
    {
        return self::MOIS[(int) substr($iso, 5, 2)] . ' ' . substr($iso, 0, 4);
    }

    /** Texte sans accents ni majuscules, pour comparer (sans extension intl). */
    public static function sansAccents(string $texte): string
    {
        $texte = mb_strtolower($texte, 'UTF-8');
        $texte = strtr($texte, [
            'à' => 'a', 'â' => 'a', 'ä' => 'a', 'á' => 'a', 'ã' => 'a', 'å' => 'a', 'ç' => 'c',
            'é' => 'e', 'è' => 'e', 'ê' => 'e', 'ë' => 'e', 'î' => 'i', 'ï' => 'i', 'í' => 'i', 'ì' => 'i',
            'ñ' => 'n', 'ô' => 'o', 'ö' => 'o', 'ó' => 'o', 'ò' => 'o', 'õ' => 'o',
            'ù' => 'u', 'û' => 'u', 'ü' => 'u', 'ú' => 'u', 'ÿ' => 'y', 'ý' => 'y',
            'œ' => 'oe', 'æ' => 'ae', 'ß' => 'ss', '’' => "'",
        ]);
        // Accents saisis séparément de leur lettre (fréquent sur Mac)
        return (string) preg_replace('/\p{Mn}+/u', '', $texte);
    }
}
