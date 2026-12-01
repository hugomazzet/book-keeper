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
}
