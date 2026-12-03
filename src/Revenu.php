<?php
// Calculs de la page Revenu net, pour une année :
//   revenu net du mois = chiffre d'affaires − URSSAF − impôts
// URSSAF : montant saisi, sinon estimation (CA × taux de l'année).
// Impôts : montant saisi, sinon acompte mensuel de l'année.
// Tout est en centimes. Les mois à venir ne comptent pas.

declare(strict_types=1);

final class Revenu
{
    /**
     * Mois de l'année : [1..12 => null pour un mois à venir, ou
     *   ['ca', 'urssaf', 'urssafEstimee' (bool), 'impots', 'impotsParDefaut' (bool : acompte de l'année),
     *    'net', 'enCours' (bool)]].
     */
    public readonly array $mois;
    /** Objectif de revenu net par mois. */
    public readonly int $objectif;
    /** Mois écoulés (mois en cours compris) : 12 pour une année passée. */
    public readonly int $moisEcoules;
    /** Mois entièrement terminés : ceux qui servent à juger l'objectif. */
    public readonly int $moisTermines;
    public readonly bool $anneeEnCours;

    /**
     * @param array $sommes    voir Encaissements::sommesParMois()
     * @param array $reglages  voir Charges::reglages()['valeurs']
     * @param array $saisies   voir Charges::mois()
     */
    public function __construct(public readonly int $annee, array $sommes, array $reglages, array $saisies, DateTimeImmutable $aujourdhui)
    {
        $anneeActuelle = (int) $aujourdhui->format('Y');
        $moisActuel    = (int) $aujourdhui->format('n');

        $this->anneeEnCours = $annee === $anneeActuelle;
        $this->moisEcoules  = match (true) {
            $annee < $anneeActuelle => 12,
            $annee > $anneeActuelle => 0,
            default                 => $moisActuel,
        };
        $this->moisTermines = $this->anneeEnCours ? $moisActuel - 1 : $this->moisEcoules;
        $this->objectif     = $reglages['objectif_centimes'];

        $mois = [];
        foreach (range(1, 12) as $n) {
            if ($n > $this->moisEcoules) {
                $mois[$n] = null;
                continue;
            }
            $activites = $sommes[$n] ?? ['bnc' => 0, 'bic_prestations' => 0, 'bic_ventes' => 0];
            $ca        = array_sum($activites);
            $urssaf    = $saisies[$n]['urssaf'] ?? null;
            $impots    = $saisies[$n]['impots'] ?? null;
            $parDefaut = $impots === null;
            $impots  ??= $reglages['acompte_centimes'];
            $estimee   = $urssaf === null;
            $urssaf  ??= self::estimationUrssaf($activites, $reglages);

            $mois[$n] = [
                'ca'            => $ca,
                'urssaf'        => $urssaf,
                'urssafEstimee' => $estimee,
                'impots'        => $impots,
                'impotsParDefaut' => $parDefaut,
                'net'           => $ca - $urssaf - $impots,
                'enCours'       => $this->anneeEnCours && $n === $moisActuel,
            ];
        }
        $this->mois = $mois;
    }

    /**
     * Cotisations estimées d'un mois, à l'euro près comme sur la déclaration :
     * chiffre d'affaires arrondi à l'euro × taux de l'activité, arrondi à l'euro,
     * plus la formation professionnelle (CA déclaré × son taux, arrondie à part).
     */
    public static function estimationUrssaf(array $activites, array $reglages): int
    {
        $taux     = ['bnc' => 'taux_bnc', 'bic_prestations' => 'taux_bic_prestations', 'bic_ventes' => 'taux_bic_ventes'];
        $euros    = 0;
        $declare  = 0;
        foreach ($taux as $activite => $champ) {
            $ca = (int) round(($activites[$activite] ?? 0) / 100);
            if ($ca > 0) { // un mois de remboursements ne donne pas de cotisations négatives
                $euros   += (int) round($ca * $reglages[$champ] / 10000);
                $declare += $ca;
            }
        }
        $euros += (int) round($declare * $reglages['taux_cfp'] / 10000);
        return $euros * 100;
    }

    /** Sommes des mois écoulés : ['ca', 'urssaf', 'impots', 'net']. */
    public function totaux(): array
    {
        return $this->somme($this->moisEcoules);
    }

    /** Part de l'objectif annuel (12 × objectif mensuel) déjà atteinte, ou null sans objectif. */
    public function progressionAnnuelle(): ?float
    {
        return $this->objectif > 0 ? $this->totaux()['net'] / (12 * $this->objectif) : null;
    }

    /** Revenu net des mois terminés comparé à l'objectif de ces mois, ou null. */
    public function objectifADate(): ?float
    {
        return $this->objectif > 0 && $this->moisTermines > 0
            ? $this->somme($this->moisTermines)['net'] / ($this->moisTermines * $this->objectif)
            : null;
    }

    /** Taux de réussite d'un mois (1.0 = objectif atteint), ou null. */
    public function taux(int $mois): ?float
    {
        return $this->objectif > 0 && $this->mois[$mois] !== null ? $this->mois[$mois]['net'] / $this->objectif : null;
    }

    /** Mois terminés dont le revenu net atteint l'objectif. */
    public function moisAtteints(): int
    {
        $nombre = 0;
        for ($n = 1; $n <= $this->moisTermines; $n++) {
            $nombre += $this->mois[$n]['net'] >= $this->objectif ? 1 : 0;
        }
        return $nombre;
    }

    /**
     * Année en cours : revenu net encore nécessaire pour l'objectif annuel, et ce
     * que cela représente par mois restant (mois en cours compris). Null sinon.
     * @return ?array{reste: int, parMois: int, mois: int}
     */
    public function resteAFaire(): ?array
    {
        if (!$this->anneeEnCours || $this->objectif <= 0) {
            return null;
        }
        $reste = max(0, 12 * $this->objectif - $this->totaux()['net']);
        $mois  = 13 - $this->moisEcoules;
        return ['reste' => $reste, 'parMois' => intdiv($reste + $mois - 1, $mois), 'mois' => $mois];
    }

    /** Part du chiffre d'affaires partie en URSSAF et en impôts, ou null sans CA. */
    public function tauxPrelevement(): ?float
    {
        $t = $this->totaux();
        return $t['ca'] > 0 ? ($t['urssaf'] + $t['impots']) / $t['ca'] : null;
    }

    private function somme(int $jusquA): array
    {
        $somme = ['ca' => 0, 'urssaf' => 0, 'impots' => 0, 'net' => 0];
        for ($n = 1; $n <= $jusquA; $n++) {
            foreach ($somme as $cle => $_) {
                $somme[$cle] += $this->mois[$n][$cle];
            }
        }
        return $somme;
    }
}
