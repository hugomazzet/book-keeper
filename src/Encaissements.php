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
