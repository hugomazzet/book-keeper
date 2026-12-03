<?php
// Graphiques dessinés en SVG côté serveur : ni bibliothèque, ni JavaScript, ni
// style en ligne (compatible avec la CSP). Les couleurs viennent des classes CSS
// « graphique », « serie-0 »… définies dans tailwind/app.css.
//
// Chaque graphique est dessiné dans un repère de $largeur unités : la vue en
// produit un étroit pour le téléphone et un large pour l'ordinateur, pour que le
// texte garde à peu près sa taille réelle.

declare(strict_types=1);

final class Graphique
{
    private const MOIS_INITIALES = [1 => 'J', 'F', 'M', 'A', 'M', 'J', 'J', 'A', 'S', 'O', 'N', 'D'];

    /**
     * Histogramme.
     * @param array<string, int>    $valeurs   libellé complet => centimes (libellé repris dans l'infobulle)
     * @param array<string, string> $classes   libellé => classe CSS de la barre
     * @param array<string, string> $libelles  libellé => texte court sous l'axe (par défaut : le libellé)
     * @param ?int $repere   montant d'une ligne pointillée (objectif…), ou null
     * @param bool $montants montant écrit au-dessus de chaque barre (trop serré pour 12 barres sur téléphone)
     */
    public static function barres(
        array $valeurs, array $classes, string $titre, int $largeur, int $hauteur,
        array $libelles = [], ?int $repere = null, string $libelleRepere = '', bool $montants = true,
    ): string {
        $cadre = self::cadre($largeur, $hauteur, [...array_values($valeurs), ...($repere === null ? [] : [$repere])]);
        $svg   = self::debut($titre, $largeur, $hauteur) . self::grille($cadre);

        $place = ($cadre['droite'] - $cadre['gauche']) / max(1, count($valeurs));
        $epais = min($place * 0.62, 88);
        $i     = 0;
        foreach ($valeurs as $libelle => $montant) {
            $x  = $cadre['gauche'] + $place * $i++ + ($place - $epais) / 2;
            $y0 = $cadre['y'](0);
            $y  = $cadre['y']($montant);
            $svg .= sprintf(
                '<rect class="%s" x="%.1f" y="%.1f" width="%.1f" height="%.1f" rx="4"><title>%s</title></rect>',
                e($classes[$libelle] ?? 'barre'), $x, min($y, $y0), $epais, max(abs($y0 - $y), 1),
                e("$libelle : " . Format::euros($montant)),
            );
            // Montant au-dessus de la barre, libellé sous l'axe
            if ($montants) {
                $svg .= self::texte($x + $epais / 2, min($y, $y0) - 6, Format::eurosArrondis($montant), 'valeur', 'middle');
            }
            $svg .= self::texte($x + $epais / 2, $cadre['bas'] + 18, (string) ($libelles[$libelle] ?? $libelle), '', 'middle');
        }
        // Repère dessiné en dernier : il reste visible par-dessus les barres.
        return $svg . self::repere($cadre, $repere, $libelleRepere) . '</svg>';
    }

    /**
     * Courbes sur les 12 mois. La dernière série est mise en valeur.
     * @param array<int, array<int, ?int>> $series  année => [1..12 => centimes ou null]
     * @param ?int $repere  montant d'une ligne pointillée (record), ou null
     * @param ?int $moisEnCours  mois pas encore terminé de la dernière série : son segment est pointillé
     */
    public static function courbes(array $series, string $titre, ?int $repere, string $libelleRepere, int $largeur, int $hauteur, ?int $moisEnCours = null): string
    {
        $toutes = array_merge(...array_values(array_map(static fn (array $s): array => array_filter($s, is_int(...)), $series)));
        $cadre  = self::cadre($largeur, $hauteur, [...$toutes, ...($repere === null ? [] : [$repere])]);
        $svg    = self::debut($titre, $largeur, $hauteur) . self::grille($cadre);
        $pas    = ($cadre['droite'] - $cadre['gauche']) / 11;
        $x      = static fn (int $mois): float => $cadre['gauche'] + ($mois - 1) * $pas;
        $etroit = $largeur < 500;

        foreach (range(1, 12) as $mois) {
            $svg .= self::texte($x($mois), $cadre['bas'] + 18, $etroit ? self::MOIS_INITIALES[$mois] : Format::MOIS_COURTS[$mois], '', 'middle');
        }

        $svg .= self::repere($cadre, $repere, $libelleRepere);

        // Rang 0 = la plus récente : dessinée en dernier, donc par-dessus les autres.
        $rang = count($series);
        foreach ($series as $annee => $valeurs) {
            $rang--;
            $points = [];
            foreach ($valeurs as $mois => $montant) {
                if ($montant !== null) {
                    $points[] = [$x($mois), $cadre['y']($montant), $mois, $montant];
                }
            }
            if ($points === []) {
                continue;
            }
            // Mois en cours : montant provisoire, relié par un pointillé
            $partiel = $rang === 0 && $moisEnCours !== null && end($points)[2] === $moisEnCours;
            $trace   = static fn (array $liste): string => implode(' ', array_map(static fn (array $p): string => sprintf('%.1f,%.1f', $p[0], $p[1]), $liste));
            $svg .= sprintf('<g class="serie-%d"><polyline points="%s"/>', $rang, $trace($partiel ? array_slice($points, 0, -1) : $points));
            if ($partiel && count($points) > 1) {
                $svg .= sprintf('<polyline class="provisoire" points="%s"/>', $trace(array_slice($points, -2)));
            }
            foreach ($points as $i => [$px, $py, $mois, $montant]) {
                $enCours = $partiel && $i === count($points) - 1;
                $svg .= sprintf('<circle%s cx="%.1f" cy="%.1f" r="%d"><title>%s</title></circle>', $enCours ? ' class="provisoire"' : '',
                    $px, $py, $rang === 0 ? 3 : 2,
                    e(Format::MOIS[$mois] . " $annee : " . Format::euros($montant) . ($enCours ? ' (mois en cours)' : '')));
            }
            $svg .= '</g>';
        }
        return $svg . '</svg>';
    }

    /**
     * Graduations « rondes » couvrant [min, max] (et toujours zéro) en environ 4 pas.
     * @return array{min: int, max: int, pas: int} en centimes
     */
    public static function echelle(int $min, int $max): array
    {
        $min = min($min, 0);
        $max = max($max, 0);
        if ($max === $min) {
            $max = 100000; // 1 000 € : base vide
        }
        $brut      = ($max - $min) / 4;
        $grandeur  = 10 ** floor(log10($brut));
        $pas = (int) (match (true) {
            $brut <= $grandeur       => 1,
            $brut <= 2 * $grandeur   => 2,
            $brut <= 2.5 * $grandeur => 2.5,
            $brut <= 5 * $grandeur   => 5,
            default                  => 10,
        } * $grandeur);
        $pas = max($pas, 100); // 1 € au minimum
        return ['min' => (int) floor($min / $pas) * $pas, 'max' => (int) ceil($max / $pas) * $pas, 'pas' => $pas];
    }

    /** Montant d'axe compact : 250000 → « 2,5 k€ », 50000 → « 500 € » */
    public static function compact(int $centimes): string
    {
        $euros = $centimes / 100;
        $signe = $euros < 0 ? "\u{2212}" : '';
        $euros = abs($euros);
        if ($euros >= 1000) {
            return $signe . str_replace('.', ',', rtrim(rtrim(sprintf('%.1f', $euros / 1000), '0'), '.')) . "\u{00A0}k€";
        }
        return $signe . round($euros) . "\u{00A0}€";
    }

    /** Zone de tracé, échelle et conversion montant → ordonnée. */
    private static function cadre(int $largeur, int $hauteur, array $montants): array
    {
        $echelle = self::echelle($montants === [] ? 0 : min($montants), $montants === [] ? 0 : max($montants));
        $haut    = 22.0;
        $bas     = $hauteur - 28.0;
        $etendue = $echelle['max'] - $echelle['min'];
        return [
            'gauche'  => $largeur < 500 ? 44.0 : 56.0,
            'droite'  => $largeur - 12.0,
            'haut'    => $haut,
            'bas'     => $bas,
            'echelle' => $echelle,
            'y'       => static fn (int $montant): float => $bas - ($montant - $echelle['min']) / $etendue * ($bas - $haut),
        ];
    }

    /** Ligne horizontale pointillée et son libellé à droite (aucun si $libelle est vide). */
    private static function repere(array $cadre, ?int $repere, string $libelle): string
    {
        if ($repere === null) {
            return '';
        }
        $y = $cadre['y']($repere);
        return sprintf('<line class="repere" x1="%.1f" x2="%.1f" y1="%.1f" y2="%.1f"/>', $cadre['gauche'], $cadre['droite'], $y, $y)
             . ($libelle === '' ? '' : self::texte($cadre['droite'], $y - 6, $libelle . ' ' . Format::eurosArrondis($repere), 'repere-texte', 'end'));
    }

    private static function debut(string $titre, int $largeur, int $hauteur): string
    {
        return sprintf('<svg class="graphique" viewBox="0 0 %d %d" role="img" aria-label="%s">', $largeur, $hauteur, e($titre));
    }

    /** Lignes horizontales et montants de l'axe vertical. */
    private static function grille(array $cadre): string
    {
        $svg = '';
        ['min' => $min, 'max' => $max, 'pas' => $pas] = $cadre['echelle'];
        for ($v = $min; $v <= $max; $v += $pas) {
            $y = $cadre['y']($v);
            $svg .= sprintf('<line class="%s" x1="%.1f" x2="%.1f" y1="%.1f" y2="%.1f"/>',
                $v === 0 ? 'axe' : 'grille', $cadre['gauche'], $cadre['droite'], $y, $y);
            $svg .= self::texte($cadre['gauche'] - 8, $y + 4, self::compact($v), '', 'end');
        }
        return $svg;
    }

    private static function texte(float $x, float $y, string $texte, string $classe, string $ancre): string
    {
        return sprintf('<text%s x="%.1f" y="%.1f" text-anchor="%s">%s</text>',
            $classe === '' ? '' : ' class="' . $classe . '"', $x, $y, $ancre, e($texte));
    }
}
