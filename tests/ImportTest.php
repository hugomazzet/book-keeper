<?php

declare(strict_types=1);

$jour = '2026-12-01';
$entete = "Client;Devis;Facture;Encaissement;Désignation;Catégorie;Paiement;Montant\n";
$bonne  = "Zoé;D1;F1;09/03/2026;Solde;Prestation de service;Virement;1 234,56 €\n";
$lire   = static fn (string $csv): array => CsvImport::analyser($csv, $jour);
$premiere = static fn (string $csv): array => $lire($csv)['lignes'][0];

// Ligne normale
$l = $premiere($entete . $bonne);
verifier_egal('sans erreur', [], $l['erreurs']);
verifier_egal('numéro de ligne', 2, $l['numero']);
verifier_egal('montant', 123456, $l['valeurs']['montant_centimes']);
verifier_egal('date', '2026-03-09', $l['valeurs']['date_encaissement']);
verifier_egal('régime absent', null, $l['regime_lu']);

// Variantes de fichier
verifier_egal('BOM et fins de ligne Windows', [], $premiere("\xEF\xBB\xBF" . str_replace("\n", "\r\n", $entete . $bonne))['erreurs']);
verifier_egal('fins de ligne anciennes', [], $premiere(str_replace("\n", "\r", $entete . $bonne))['erreurs']);
verifier_egal('tabulations', [], $premiere(str_replace(';', "\t", $entete . $bonne))['erreurs']);
$virgules = str_replace(';', ',', $entete) . "Zoé,,F1,09/03/2026,Solde,Prestation de service,Virement,\"-150,00\"\n";
verifier_egal('virgules et négatif', -15000, $premiere($virgules)['valeurs']['montant_centimes']);
verifier_egal('titre avant l\'en-tête', 4, $premiere("Recettes 2026\n\n" . $entete . $bonne)['numero']);
verifier_egal('« Montant en euros »', [], $premiere(str_replace('Montant', 'Montant en euros', $entete) . $bonne)['erreurs']);
verifier_egal('colonnes dans un autre ordre', 'F9', $premiere("Montant;Facture;Client;Encaissement;Désignation;Catégorie;Paiement\n5;F9;Zoé;1/2/2026;D;Prestation de service;Carte\n")['valeurs']['facture']);
verifier_egal('casse et accents', 'Espèces', $premiere($entete . str_replace('Virement', 'ESPECES', $bonne))['valeurs']['paiement']);
verifier_egal('texte sur deux lignes', 'Solde mariage', $premiere($entete . str_replace('Solde', "\"Solde\nmariage\"", $bonne))['valeurs']['designation']);

// Dates en toutes lettres, comme les exporte Numbers
foreach (['7 janvier 2026' => '2026-01-07', '9 février 2026' => '2026-02-09', '10 août 2026' => '2026-08-10',
          '1er octobre 2026' => '2026-10-01', '30 NOVEMBRE 2026' => '2026-11-30'] as $texte => $iso) {
    verifier_egal("date « $texte »", $iso, $premiere($entete . str_replace('09/03/2026', $texte, $bonne))['valeurs']['date_encaissement']);
}
foreach (['31 février 2026', '32 mars 2026', '7 janvier 26', 'janvier 2026'] as $texte) {
    verifier_egal("date refusée « $texte »", ['date_encaissement'], array_keys($premiere($entete . str_replace('09/03/2026', $texte, $bonne))['erreurs']));
}

// Précision entre parenthèses après le paiement
verifier_egal('banque retirée', 'Virement', $premiere($entete . str_replace('Virement', 'Virement (Banque)', $bonne))['valeurs']['paiement']);
verifier_egal('parenthèses seules', ['paiement'], array_keys($premiere($entete . str_replace('Virement', '(Banque)', $bonne))['erreurs']));

// Lignes vides et de total
$r = $lire($entete . $bonne . ";;;;;;;\n\n" . ";;;;;;Total;1 234,56 €\n");
verifier_egal('une seule ligne retenue', 1, count($r['lignes']));
verifier_egal('total ignoré', [5], $r['ignorees']);

// Lignes invalides
$invalides = [
    'date américaine'    => ['09/03/2026', '03/25/2026', 'date_encaissement'],
    'date texte'         => ['09/03/2026', '9 mar 2026', 'date_encaissement'],
    'date future'        => ['09/03/2026', '02/12/2026', 'date_encaissement'],
    'montant ambigu'     => ['1 234,56 €', '1.234', 'montant'],
    'montant nul'        => ['1 234,56 €', '0,00 €', 'montant'],
    'montant vide'       => ['1 234,56 €', '', 'montant'],
    'paiement inconnu'   => ['Virement', 'Troc', 'paiement'],
    'catégorie inconnue' => ['Prestation de service', 'Autre', 'categorie'],
    'facture absente'    => ['F1', '', 'facture'],
];
foreach ($invalides as $nom => [$avant, $apres, $champ]) {
    verifier_egal($nom, [$champ], array_keys($premiere($entete . str_replace($avant, $apres, $bonne))['erreurs']));
}

// Fichiers inutilisables
verifier_refus('vide', 'en-tête introuvable', fn () => $lire(''));
verifier_refus('en-tête seul', 'aucun encaissement', fn () => $lire($entete));
verifier_refus('colonne manquante', 'Colonnes manquantes : Montant', fn () => $lire(str_replace(';Montant', '', $entete) . $bonne));
verifier_refus('colonne double', 'deux fois', fn () => $lire(str_replace('Devis', 'Client', $entete) . $bonne));
verifier_refus('pas en UTF-8', 'UTF-8', fn () => $lire(mb_convert_encoding($entete . $bonne, 'Windows-1252', 'UTF-8')));
verifier_refus('UTF-16', 'UTF-8', fn () => $lire(mb_convert_encoding($entete . $bonne, 'UTF-16LE', 'UTF-8')));
verifier_refus('trop de lignes', '400 lignes', fn () => $lire($entete . str_repeat($bonne, 401)));

// Aller-retour avec l'export, régime et formules compris
$origine = ['client' => '=Zoé; "A"', 'devis' => null, 'facture' => '0042', 'date_encaissement' => '2026-03-09', 'designation' => "-L'été",
            'categorie' => CATEGORIES[1], 'regime' => 'BIC', 'paiement' => 'Espèces', 'montant_centimes' => -123405];
$l = $premiere(CsvExport::generer([$origine]));
ksort($origine);
ksort($l['valeurs']);
verifier_egal('aller-retour', $origine, $l['valeurs']);
verifier_egal('régime lu', 'BIC', $l['regime_lu']);
verifier_egal('signature', CsvImport::signature($origine), CsvImport::signature(['client' => '=ZOE; "A"'] + $l['valeurs']));

// Tout ou rien
$base = Database::ouvrir(':memory:', true);
$enc  = new Encaissements($base);
verifier_refus('lot refusé', 'constraint failed', fn () => $enc->importer([$origine, ['montant_centimes' => 0] + $origine]));
verifier_egal('rien d\'écrit', 0, $base->query('SELECT COUNT(*) FROM encaissements')->fetchColumn());
verifier_egal('journal vide', 0, $base->query('SELECT COUNT(*) FROM journal')->fetchColumn());
$enc->importer([$origine, $origine]);
verifier_egal('lot accepté', 2, $base->query('SELECT COUNT(*) FROM journal')->fetchColumn());

// Ventes de marchandises : toujours en BIC
$vente = $premiere($entete . str_replace('Prestation de service', 'Vente de marchandises', $bonne));
verifier('vente sans régime : BIC d\'office', $vente['erreurs'] === [] && $vente['regime_lu'] === 'BIC' && $vente['valeurs']['regime'] === 'BIC');
$avecRegime = "Client;Devis;Facture;Encaissement;Désignation;Catégorie;Paiement;Montant;Régime\n";
$venteBnc = $premiere($avecRegime . str_replace(["Prestation de service", "€\n"], ['Vente de marchandises', "€;BNC\n"], $bonne));
verifier_egal('vente en BNC refusée avec le bon message', ['categorie' => 'Une vente de marchandises relève toujours du BIC.'], $venteBnc['erreurs']);
