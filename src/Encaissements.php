<?php
// Accès à la table encaissements. Requêtes préparées uniquement.

declare(strict_types=1);

final class Encaissements
{
    public function __construct(private PDO $base)
    {
    }

    /** Ajoute un encaissement déjà validé et renvoie son identifiant. */
    public function ajouter(array $e): int
    {
        $requete = $this->base->prepare(
            'INSERT INTO encaissements
                (client, devis, facture, date_encaissement, designation,
                 categorie, regime, paiement, montant_centimes)
             VALUES
                (:client, :devis, :facture, :date_encaissement, :designation,
                 :categorie, :regime, :paiement, :montant_centimes)'
        );
        $requete->execute([
            'client'            => $e['client'],
            'devis'             => $e['devis'],
            'facture'           => $e['facture'],
            'date_encaissement' => $e['date_encaissement'],
            'designation'       => $e['designation'],
            'categorie'         => $e['categorie'],
            'regime'            => $e['regime'],
            'paiement'          => $e['paiement'],
            'montant_centimes'  => $e['montant_centimes'],
        ]);
        return (int) $this->base->lastInsertId();
    }

    /** Ajoute plusieurs encaissements validés : tous, ou aucun en cas d'erreur. */
    public function importer(array $liste): void
    {
        $this->base->beginTransaction();
        try {
            foreach ($liste as $e) {
                $this->ajouter($e);
            }
            $this->base->commit();
        } catch (Throwable $erreur) {
            $this->base->rollBack();
            throw $erreur;
        }
    }

    /** Encaissement portant cet identifiant (issu de l'adresse de la page), ou null. */
    public function trouver(mixed $id): ?array
    {
        if (!is_string($id) || preg_match('/^[1-9]\d{0,17}$/D', $id) !== 1) {
            return null;
        }
        $requete = $this->base->prepare('SELECT * FROM encaissements WHERE id = ?');
        $requete->execute([(int) $id]);
        return $requete->fetch() ?: null;
    }

    /**
     * Modifie un encaissement déjà validé. Renvoie false, sans rien changer, s'il
     * a été modifié ou supprimé depuis l'affichage ($version = son updated_at).
     */
    public function modifier(int $id, array $e, string $version): bool
    {
        $actuel = $this->trouver((string) $id);
        if ($actuel === null || $actuel['updated_at'] !== $version) {
            return false;
        }
        // Rien n'a changé : pas d'écriture, donc pas de ligne inutile au journal.
        // Comparaison en texte : avec ==, « 0123 » et « 123 » seraient égaux.
        if (array_diff_assoc($e, $actuel) === []) {
            return true;
        }
        $requete = $this->base->prepare(
            "UPDATE encaissements SET
                client = :client, devis = :devis, facture = :facture,
                date_encaissement = :date_encaissement, designation = :designation,
                categorie = :categorie, regime = :regime, paiement = :paiement,
                montant_centimes = :montant_centimes,
                updated_at = strftime('%Y-%m-%dT%H:%M:%fZ', 'now')
             WHERE id = :id AND updated_at = :version"
        );
        $requete->execute([
            'client'            => $e['client'],
            'devis'             => $e['devis'],
            'facture'           => $e['facture'],
            'date_encaissement' => $e['date_encaissement'],
            'designation'       => $e['designation'],
            'categorie'         => $e['categorie'],
            'regime'            => $e['regime'],
            'paiement'          => $e['paiement'],
            'montant_centimes'  => $e['montant_centimes'],
            'id'                => $id,
            'version'           => $version,
        ]);
        return $requete->rowCount() === 1;
    }

    /** Supprime un encaissement, sauf s'il a changé depuis l'affichage. */
    public function supprimer(int $id, string $version): bool
    {
        $requete = $this->base->prepare('DELETE FROM encaissements WHERE id = ? AND updated_at = ?');
        $requete->execute([$id, $version]);
        return $requete->rowCount() === 1;
    }

    /** Valeurs déjà saisies, les plus récentes d'abord. */
    public function suggestions(string $colonne): array
    {
        // Un nom de colonne ne peut pas être un paramètre : liste fermée.
        if (!in_array($colonne, ['client', 'designation'], true)) {
            throw new InvalidArgumentException("Colonne non prévue : $colonne");
        }
        return $this->base
            ->query("SELECT $colonne FROM encaissements GROUP BY $colonne ORDER BY MAX(date_encaissement) DESC, $colonne LIMIT 300")
            ->fetchAll(PDO::FETCH_COLUMN);
    }

    /** Encaissements correspondant au filtre, du plus récent au plus ancien. */
    public function lister(Filtre $filtre): array
    {
        $bornes  = $filtre->bornes();
        $requete = $this->base->prepare(
            'SELECT * FROM encaissements'
            . ($bornes === null ? '' : ' WHERE date_encaissement BETWEEN ? AND ?')
            . ' ORDER BY date_encaissement DESC, id DESC'
        );
        $requete->execute($bornes ?? []);

        // La recherche se fait en PHP : SQLite ne sait pas ignorer les accents.
        return array_values(array_filter(
            $requete->fetchAll(),
            static fn (array $e): bool => $filtre->accepteClient($e['client']),
        ));
    }

    /** Années présentes dans la base, plus l'année en cours, de la plus récente à la plus ancienne. */
    public function annees(int $anneeEnCours): array
    {
        $annees = $this->base
            ->query('SELECT DISTINCT CAST(substr(date_encaissement, 1, 4) AS INTEGER) FROM encaissements')
            ->fetchAll(PDO::FETCH_COLUMN);
        $annees = array_unique([...array_map(intval(...), $annees), $anneeEnCours]);
        rsort($annees);
        return $annees;
    }

    /**
     * Sommes encaissées par jour, remboursements déduits : ['2026-03-09' => 12345, …].
     * @param ?string $regime 'BNC', 'BIC' ou null pour les deux
     */
    public function sommesParJour(?string $regime): array
    {
        $requete = $this->base->prepare(
            'SELECT date_encaissement, SUM(montant_centimes) FROM encaissements'
            . ($regime === null ? '' : ' WHERE regime = ?')
            . ' GROUP BY date_encaissement ORDER BY date_encaissement'
        );
        $requete->execute($regime === null ? [] : [$regime]);
        return array_map(intval(...), $requete->fetchAll(PDO::FETCH_KEY_PAIR));
    }

    /**
     * Sommes de chaque mois d'une année, par type d'activité (taux URSSAF différents),
     * remboursements déduits : [3 => ['bnc' => …, 'bic_prestations' => …, 'bic_ventes' => …], …].
     * Les mois sans encaissement sont absents.
     */
    public function sommesParMois(int $annee): array
    {
        $requete = $this->base->prepare(
            "SELECT CAST(substr(date_encaissement, 6, 2) AS INTEGER) AS mois,
                    CASE WHEN regime = 'BNC' THEN 'bnc'
                         WHEN categorie = ? THEN 'bic_ventes'
                         ELSE 'bic_prestations' END AS activite,
                    SUM(montant_centimes) AS somme
             FROM encaissements
             WHERE date_encaissement BETWEEN ? AND ?
             GROUP BY mois, activite"
        );
        $requete->execute([CATEGORIE_VENTE, "$annee-01-01", "$annee-12-31"]);

        $sommes = [];
        foreach ($requete->fetchAll() as $ligne) {
            $sommes[(int) $ligne['mois']] ??= ['bnc' => 0, 'bic_prestations' => 0, 'bic_ventes' => 0];
            $sommes[(int) $ligne['mois']][$ligne['activite']] = (int) $ligne['somme'];
        }
        return $sommes;
    }

    /** Totaux en centimes des encaissements donnés. */
    public static function totaux(array $encaissements): array
    {
        $totaux = ['bnc' => 0, 'bic_prestations' => 0, 'bic_ventes' => 0];

        foreach ($encaissements as $e) {
            $cle = match (true) {
                $e['regime'] === 'BNC'              => 'bnc',
                $e['categorie'] === CATEGORIE_VENTE => 'bic_ventes',
                default                             => 'bic_prestations',
            };
            $totaux[$cle] += $e['montant_centimes'];
        }
        $totaux['bic']     = $totaux['bic_prestations'] + $totaux['bic_ventes'];
        $totaux['general'] = $totaux['bnc'] + $totaux['bic'];
        return $totaux;
    }
}
