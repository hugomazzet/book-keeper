<?php
// Calculs de la page Graphiques, à partir des sommes encaissées par jour.
// Tout est en centimes ; les remboursements (montants négatifs) sont déduits.

declare(strict_types=1);

final class Statistiques
{
    /** Années à afficher, de la plus ancienne à la plus récente (année en cours comprise). */
    public readonly array $annees;
    public readonly int $anneeEnCours;
    public readonly int $moisEnCours;

    /**
     * @param array<string, int> $parJour sommes par date ISO (voir Encaissements::sommesParJour)
     */
    public function __construct(private array $parJour, private DateTimeImmutable $aujourdhui)
    {
        $this->anneeEnCours = (int) $aujourdhui->format('Y');
        $this->moisEnCours  = (int) $aujourdhui->format('n');

        $annees = [$this->anneeEnCours];
        foreach (array_keys($parJour) as $date) {
            $annees[] = (int) substr($date, 0, 4);
        }
        $annees = array_unique($annees);
        sort($annees);
        $this->annees = $annees;
    }

    public function vide(): bool
    {
        return $this->parJour === [];
    }

    /** Total de chaque année : [2024 => 790994, …] */
    public function parAnnee(): array
    {
        $totaux = array_fill_keys($this->annees, 0);
        foreach ($this->parJour as $date => $montant) {
            $totaux[(int) substr($date, 0, 4)] += $montant;
        }
        return $totaux;
    }

    /** Total de chaque mois de l'année : [1 => …, 12 => …], null pour un mois pas encore commencé. */
    public function parMois(int $annee): array
    {
        $mois = [];
        foreach (range(1, 12) as $n) {
            $mois[$n] = $this->futur($annee, $n) ? null : 0;
        }
        foreach ($this->parJour as $date => $montant) {
            if ((int) substr($date, 0, 4) === $annee) {
                $mois[(int) substr($date, 5, 2)] += $montant;
            }
        }
        return $mois;
    }

    /** Total depuis le 1er janvier, mois après mois (null pour les mois à venir). */
    public function cumul(int $annee): array
    {
        $somme = 0;
        $cumul = [];
        foreach ($this->parMois($annee) as $n => $montant) {
            $cumul[$n] = $montant === null ? null : $somme += $montant;
        }
        return $cumul;
    }

    /**
     * Total de l'année du 1er janvier jusqu'au même jour qu'aujourd'hui.
     * Le 29 février se compare au 28 février d'une année non bissextile.
     */
    public function aDate(int $annee): int
    {
        $limite = sprintf('%04d-%s', $annee, $this->aujourdhui->format('m-d'));
        $total  = 0;
        foreach ($this->parJour as $date => $montant) {
            if (str_starts_with($date, (string) $annee) && $date <= $limite) {
                $total += $montant;
            }
        }
        return $total;
    }

    /** Moyenne par mois : sur les mois écoulés (mois en cours compris) pour l'année en cours, sinon sur 12. */
    public function moyenneMensuelle(int $annee): int
    {
        $mois = $annee === $this->anneeEnCours ? $this->moisEnCours : 12;
        return intdiv($this->parAnnee()[$annee] ?? 0, $mois);
    }

    /** Meilleur mois de toutes les années : ['annee' => 2026, 'mois' => 9, 'montant' => …], ou null. */
    public function record(): ?array
    {
        $record = null;
        foreach ($this->annees as $annee) {
            foreach ($this->parMois($annee) as $n => $montant) {
                if ($montant !== null && $montant > 0 && ($record === null || $montant > $record['montant'])) {
                    $record = ['annee' => $annee, 'mois' => $n, 'montant' => $montant];
                }
            }
        }
        return $record;
    }

    private function futur(int $annee, int $mois): bool
    {
        return $annee > $this->anneeEnCours || ($annee === $this->anneeEnCours && $mois > $this->moisEnCours);
    }
}
