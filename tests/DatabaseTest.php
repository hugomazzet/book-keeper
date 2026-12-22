<?php

declare(strict_types=1);

$valide = [
    'client' => "L'Étincelle", 'devis' => null, 'facture' => 'F1', 'date_encaissement' => '2026-02-28',
    'designation' => 'Séance', 'categorie' => CATEGORIES[0], 'regime' => 'BNC',
    'paiement' => 'Virement', 'montant_centimes' => 12345,
];
$base = Database::ouvrir(':memory:', true);
$enc  = new Encaissements($base);

// Toutes les combinaisons possibles sont acceptées par la base (pas de vente en BNC)
$id = 0;
foreach (CATEGORIES as $categorie) {
    foreach (REGIMES as $regime) {
        foreach (PAIEMENTS as $paiement) {
            if (Validation::activiteValide($regime, $categorie)) {
                $id = $enc->ajouter(compact('categorie', 'regime', 'paiement') + $valide);
            }
        }
    }
}
verifier_egal('toutes les combinaisons possibles', 15, $id);
verifier_refus('vente en BNC refusée par la base', 'relève toujours du BIC',
    static fn () => $enc->ajouter(['categorie' => CATEGORIE_VENTE, 'regime' => 'BNC'] + $valide));
$vente = $enc->ajouter(['categorie' => CATEGORIE_VENTE, 'regime' => 'BIC'] + $valide);
verifier_refus('passage d\'une vente en BNC refusé', 'relève toujours du BIC',
    static fn () => $base->exec("UPDATE encaissements SET regime = 'BNC' WHERE id = $vente"));
verifier('prestation passée en BNC acceptée', $base->exec("UPDATE encaissements SET regime = 'BNC' WHERE id = 6") === 1);
verifier('remboursement accepté', $enc->ajouter(['montant_centimes' => -500] + $valide) > 0);
verifier('29 février bissextile', $enc->ajouter(['date_encaissement' => '2028-02-29'] + $valide) > 0);

// Valeurs refusées par les contraintes
$refus = [
    'montant nul'         => ['montant_centimes' => 0],
    'montant décimal'     => ['montant_centimes' => 12.5],
    'montant texte'       => ['montant_centimes' => 'abc'],
    'catégorie inconnue'  => ['categorie' => 'Autre'],
    'régime inconnu'      => ['regime' => 'TVA'],
    'paiement inconnu'    => ['paiement' => 'virement'],
    'client vide'         => ['client' => '  '],
    'client absent'       => ['client' => null],
    'facture vide'        => ['facture' => ''],
    'désignation vide'    => ['designation' => ''],
    'devis vide non nul'  => ['devis' => ''],
    'date française'      => ['date_encaissement' => '28/02/2026'],
    'date impossible'     => ['date_encaissement' => '2026-02-30'],
    'mois impossible'     => ['date_encaissement' => '2026-13-01'],
    'date avec heure'     => ['date_encaissement' => '2026-02-28 10:00'],
    'date now'            => ['date_encaissement' => 'now'],
];
foreach ($refus as $nom => $modification) {
    verifier_refus($nom, 'constraint failed', fn () => $enc->ajouter($modification + $valide));
}

// Journal
$base->exec('UPDATE encaissements SET montant_centimes = 999 WHERE id = 1');
$base->exec('DELETE FROM encaissements WHERE id = 1');
$lignes = $base->query('SELECT * FROM journal WHERE encaissement_id = 1 ORDER BY id')->fetchAll();
verifier_egal('journal : trois actions', ['creation', 'modification', 'suppression'], array_column($lignes, 'action'));
verifier_egal('journal : valeur avant', 12345, json_decode($lignes[1]['avant'], true)['montant_centimes']);
verifier_egal('journal : valeur après', 999, json_decode($lignes[1]['apres'], true)['montant_centimes']);
verifier_egal('journal : texte conservé', "L'Étincelle", json_decode($lignes[2]['avant'], true)['client']);
$colonnes = array_column($base->query('PRAGMA table_info(encaissements)')->fetchAll(), 'name');
verifier_egal('journal : toutes les colonnes', $colonnes, array_keys(json_decode($lignes[0]['apres'], true)));
verifier_refus('journal non modifiable', 'ne peut pas être modifié', fn () => $base->exec("UPDATE journal SET avant = 'x'"));
verifier_refus('journal non effaçable', 'ne peut pas être effacé', fn () => $base->exec('DELETE FROM journal'));

$base->exec("INSERT OR REPLACE INTO encaissements (id, client, facture, date_encaissement, designation, categorie, regime, paiement, montant_centimes)
             VALUES (2, 'X', 'F', '2026-01-01', 'D', 'Prestation de service', 'BNC', 'Carte', 1)");
verifier_egal('remplacement tracé', 1, $base->query("SELECT COUNT(*) FROM journal WHERE encaissement_id = 2 AND action = 'suppression'")->fetchColumn());

// Un identifiant supprimé n'est jamais réutilisé
$dernier = $enc->ajouter($valide);
$base->exec("DELETE FROM encaissements WHERE id = $dernier");
verifier_egal('identifiant non réutilisé', $dernier + 1, $enc->ajouter($valide));

// L'index sert aux filtres de période
$plan = $base->query("EXPLAIN QUERY PLAN SELECT * FROM encaissements WHERE date_encaissement BETWEEN '2026-01-01' AND '2026-12-31'")->fetch();
verifier('index utilisé', str_contains($plan['detail'], 'idx_encaissements_date'));

// Fichier : réouverture, base absente, base trop récente
$fichier = tempnam(sys_get_temp_dir(), 'bk');
unlink($fichier);
verifier_refus('base absente refusée', 'Base introuvable', fn () => Database::ouvrir($fichier, false));
verifier('aucun fichier créé', !is_file($fichier));
new Encaissements(Database::ouvrir($fichier, true))->ajouter($valide);
verifier_egal('droits du fichier', '0600', sprintf('%04o', fileperms($fichier) & 0777));
$b = Database::ouvrir($fichier, false);
verifier_egal('données conservées', 1, $b->query('SELECT COUNT(*) FROM encaissements')->fetchColumn());
verifier_egal('version', 4, $b->query('PRAGMA user_version')->fetchColumn());
$b->exec('PRAGMA user_version = 99');
verifier_refus('base trop récente', 'plus récente', fn () => Database::ouvrir($fichier, false));
$b = null;
unlink($fichier);
