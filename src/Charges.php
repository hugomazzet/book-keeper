<?php
// Accès aux tables reglages_annee et charges_mois (page Revenu net).
// Requêtes préparées uniquement. Les montants sont en centimes, les taux en
// centièmes de point (2150 = 21,50 %).

declare(strict_types=1);

final class Charges
{
    /**
     * Réglages proposés pour une toute première année : taux micro-entrepreneur 2026,
     * à vérifier sur le compte URSSAF. La formation professionnelle est à part.
     */
    public const REGLAGES_INITIAUX = [
        'objectif_centimes'    => 150000, // environ le SMIC net mensuel
        'taux_bnc'             => 2560,
        'taux_bic_prestations' => 2120,
        'taux_bic_ventes'      => 1230,
        'taux_cfp'             => 30,     // formation professionnelle, sur tout le CA
        'acompte_centimes'     => 0,
    ];

    public const CHAMPS_REGLAGES = ['objectif_centimes', 'taux_bnc', 'taux_bic_prestations', 'taux_bic_ventes', 'taux_cfp', 'acompte_centimes'];

    public function __construct(private PDO $base)
    {
    }

    /**
     * Réglages d'une année. Sans réglages enregistrés, ceux de l'année antérieure
     * la plus proche sont repris (sinon les réglages initiaux).
     *
     * @return array{valeurs: array<string, int>, enregistres: bool, origine: ?int}
     *         origine : année dont les réglages sont repris, null pour les réglages initiaux
     */
    public function reglages(int $annee): array
    {
        $requete = $this->base->prepare(
            'SELECT * FROM reglages_annee WHERE annee <= ? ORDER BY annee DESC LIMIT 1'
        );
        $requete->execute([$annee]);
        $ligne = $requete->fetch();

        if ($ligne === false) {
            return ['valeurs' => self::REGLAGES_INITIAUX, 'enregistres' => false, 'origine' => null];
        }
        $valeurs = [];
        foreach (self::CHAMPS_REGLAGES as $champ) {
            $valeurs[$champ] = (int) $ligne[$champ];
        }
        $origine = (int) $ligne['annee'];
        return ['valeurs' => $valeurs, 'enregistres' => $origine === $annee, 'origine' => $origine];
    }

    /**
     * Montants payés saisis pour une année : [mois => ['urssaf' => ?int, 'impots' => ?int]].
     * Les mois sans saisie sont absents.
     */
    public function mois(int $annee): array
    {
        $requete = $this->base->prepare('SELECT mois, urssaf_centimes, impots_centimes FROM charges_mois WHERE annee = ?');
        $requete->execute([$annee]);

        $mois = [];
        foreach ($requete->fetchAll() as $ligne) {
            $mois[(int) $ligne['mois']] = [
                'urssaf' => $ligne['urssaf_centimes'] === null ? null : (int) $ligne['urssaf_centimes'],
                'impots' => $ligne['impots_centimes'] === null ? null : (int) $ligne['impots_centimes'],
            ];
        }
        return $mois;
    }

    /**
     * Enregistre les réglages et les montants d'une année déjà validés, en une fois.
     * Les lignes inchangées ne sont pas réécrites : le journal ne garde que les vrais changements.
     *
     * @param array<string, int> $reglages
     * @param array<int, array{urssaf: ?int, impots: ?int}> $mois  mois absents = inchangés
     */
    public function enregistrer(int $annee, array $reglages, array $mois): void
    {
        $this->base->beginTransaction();
        try {
            $this->base->prepare(
                "INSERT INTO reglages_annee (annee, objectif_centimes, taux_bnc, taux_bic_prestations, taux_bic_ventes, taux_cfp, acompte_centimes)
                 VALUES (:annee, :objectif_centimes, :taux_bnc, :taux_bic_prestations, :taux_bic_ventes, :taux_cfp, :acompte_centimes)
                 ON CONFLICT (annee) DO UPDATE SET
                    objectif_centimes = excluded.objectif_centimes, taux_bnc = excluded.taux_bnc,
                    taux_bic_prestations = excluded.taux_bic_prestations, taux_bic_ventes = excluded.taux_bic_ventes,
                    taux_cfp = excluded.taux_cfp, acompte_centimes = excluded.acompte_centimes,
                    updated_at = strftime('%Y-%m-%dT%H:%M:%SZ', 'now')
                 WHERE objectif_centimes IS NOT excluded.objectif_centimes OR taux_bnc IS NOT excluded.taux_bnc
                    OR taux_bic_prestations IS NOT excluded.taux_bic_prestations
                    OR taux_bic_ventes IS NOT excluded.taux_bic_ventes OR taux_cfp IS NOT excluded.taux_cfp
                    OR acompte_centimes IS NOT excluded.acompte_centimes"
            )->execute(['annee' => $annee] + array_intersect_key($reglages, array_flip(self::CHAMPS_REGLAGES)));

            $ecrire = $this->base->prepare(
                "INSERT INTO charges_mois (annee, mois, urssaf_centimes, impots_centimes)
                 VALUES (:annee, :mois, :urssaf, :impots)
                 ON CONFLICT (annee, mois) DO UPDATE SET
                    urssaf_centimes = excluded.urssaf_centimes, impots_centimes = excluded.impots_centimes,
                    updated_at = strftime('%Y-%m-%dT%H:%M:%SZ', 'now')
                 WHERE urssaf_centimes IS NOT excluded.urssaf_centimes OR impots_centimes IS NOT excluded.impots_centimes"
            );
            // Un mois redevenu vide (tout effacé) disparaît : il repasse en estimation.
            $effacer = $this->base->prepare('DELETE FROM charges_mois WHERE annee = ? AND mois = ?');

            foreach ($mois as $n => ['urssaf' => $urssaf, 'impots' => $impots]) {
                if ($urssaf === null && $impots === null) {
                    $effacer->execute([$annee, $n]);
                } else {
                    $ecrire->execute(['annee' => $annee, 'mois' => $n, 'urssaf' => $urssaf, 'impots' => $impots]);
                }
            }
            $this->base->commit();
        } catch (Throwable $erreur) {
            $this->base->rollBack();
            throw $erreur;
        }
    }
}
