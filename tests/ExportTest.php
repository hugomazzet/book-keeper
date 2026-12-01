<?php

declare(strict_types=1);

$ligne = [
    'client' => 'Zoé; "Test"', 'devis' => null, 'facture' => '0042', 'date_encaissement' => '2026-03-09',
    'designation' => '=SOMME(A1)', 'categorie' => CATEGORIES[0], 'regime' => 'BNC', 'paiement' => 'Espèces',
    'montant_centimes' => -123405,
];
$csv = CsvExport::generer([$ligne, ['client' => "L'été", 'montant_centimes' => 100000000, 'designation' => 'a\\"b'] + $ligne]);

verifier('BOM', str_starts_with($csv, "\xEF\xBB\xBF"));
verifier('UTF-8 valide', mb_check_encoding($csv, 'UTF-8'));
$lignes = explode("\r\n", substr($csv, 3));
verifier_egal('nombre de lignes', 4, count($lignes));
verifier_egal('en-tête', 'Client;Devis;Facture;Encaissement;Désignation;Catégorie;Régime;Paiement;Montant', $lignes[0]);
verifier_egal('ligne', "\"Zoé; \"\"Test\"\"\";;0042;09/03/2026;'=SOMME(A1);\"Prestation de service\";BNC;Espèces;-1234,05", $lignes[1]);
$relue = str_getcsv($lignes[2], ';', '"', '');
verifier_egal('apostrophe interne intacte', "L'été", $relue[0]);
verifier_egal('barre oblique et guillemet', 'a\\"b', $relue[4]);
verifier_egal('grand montant', '1000000,00', $relue[8]);

$nom = static fn (array $get): string => CsvExport::nomFichier(Filtre::depuis($get, [2026], 2026));
verifier_egal('nom année', 'recettes-2026.csv', $nom([]));
verifier_egal('nom trimestre et client', 'recettes-2026-t2-zoe-lefevre.csv', $nom(['periode' => 't2', 'client' => 'Zoé Lefèvre']));
verifier_egal('nom toutes', 'recettes-toutes.csv', $nom(['annee' => 'toutes']));
verifier_egal('nom hostile', 'recettes-2026-etc-x-y.csv', $nom(['client' => "../etc/\"x\r\ny"]));

// Sauvegarde : copie fidèle, sans fichier résiduel
$dossier = sys_get_temp_dir() . '/bk-' . bin2hex(random_bytes(6));
mkdir($dossier, 0700);
$base = Database::ouvrir("$dossier/base.sqlite", true);
$enc  = new Encaissements($base);
$id   = $enc->ajouter($ligne);
$enc->ajouter($ligne);
$enc->supprimer($id, $enc->trouver((string) $id)['updated_at']);

file_put_contents("$dossier/copie.sqlite", Sauvegarde::contenu($base, $dossier));
verifier_egal('aucun fichier résiduel', ['base.sqlite', 'copie.sqlite'], array_map(basename(...), glob("$dossier/*")));
$copie = Database::ouvrir("$dossier/copie.sqlite", false);
foreach (['encaissements', 'journal', 'sqlite_sequence'] as $table) {
    $sql = "SELECT * FROM $table";
    verifier_egal("copie identique : $table", $base->query($sql)->fetchAll(), $copie->query($sql)->fetchAll());
}
verifier_egal('version conservée', 1, $copie->query('PRAGMA user_version')->fetchColumn());
verifier_refus('journal protégé dans la copie', 'ne peut pas être effacé', fn () => $copie->exec('DELETE FROM journal'));

$base = $enc = $copie = null;
array_map(unlink(...), glob("$dossier/*"));
rmdir($dossier);
