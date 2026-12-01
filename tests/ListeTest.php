<?php

declare(strict_types=1);

// Format
verifier_egal('euros', "1\u{00A0}234,56\u{00A0}€", Format::euros(123456));
verifier_egal('euros négatif', "\u{2212}0,05\u{00A0}€", Format::euros(-5));
verifier_egal('euros zéro', "0,00\u{00A0}€", Format::euros(0));
verifier_egal('euros million', "1\u{00A0}000\u{00A0}000,10\u{00A0}€", Format::euros(100000010));
verifier_egal('date', '09/03/2026', Format::date('2026-03-09'));
verifier_egal('mois', 'août 2026', Format::moisAnnee('2026-08-01'));
verifier_egal('sans accents', "helene coeur l'ete", Format::sansAccents('Hélène CŒUR L’Été'));
verifier_egal('accents décomposés', 'helene', Format::sansAccents("He\u{0301}le\u{0300}ne"));

// Filtre : lecture et valeurs invalides
$filtre = static fn (array $get): Filtre => Filtre::depuis($get, [2026, 2025, 2024], 2026);
$bornes = static fn (array $get): ?array => $filtre($get)->bornes();
verifier_egal('défaut', ['2026-01-01', '2026-12-31'], $bornes([]));
verifier_egal('trimestre 1', ['2025-01-01', '2025-03-31'], $bornes(['annee' => '2025', 'periode' => 't1']));
verifier_egal('trimestre 4', ['2025-10-01', '2025-12-31'], $bornes(['annee' => '2025', 'periode' => 't4']));
verifier_egal('février bissextile', ['2024-02-01', '2024-02-29'], $bornes(['annee' => '2024', 'periode' => 'm2']));
verifier_egal('décembre', ['2026-12-01', '2026-12-31'], $bornes(['periode' => 'm12']));
verifier_egal('toutes', null, $bornes(['annee' => 'toutes', 'periode' => 't1']));
verifier_egal('toutes : libellé', 'Toutes les années', $filtre(['annee' => 'toutes'])->libelle());
verifier_egal('libellé trimestre', '1er trimestre 2026', $filtre(['periode' => 't1'])->libelle());
verifier_egal('libellé mois', 'Février 2026', $filtre(['periode' => 'm2'])->libelle());
foreach (['t0', 't5', 'm0', 'm13', 'm01', "t1\n", "m1' OR 1"] as $code) {
    verifier_egal("période invalide $code", '', $filtre(['periode' => $code])->periode);
}
verifier_egal('année inconnue', 2026, $filtre(['annee' => '1999'])->annee);
verifier_egal('tableaux ignorés', ['2026-01-01', '2026-12-31'], $bornes(['annee' => ['x'], 'periode' => ['t1'], 'client' => ['x']]));
verifier('UTF-8 invalide sans erreur', $filtre(['client' => "\xff\xfe"])->accepteClient('Zoé') === false);

// Recherche
$trouve = static fn (string $cherche, string $client): bool => $filtre(['client' => $cherche])->accepteClient($client);
verifier('sans accent', $trouve('helene', 'Hélène & Marc Dupont'));
verifier('avec accent', $trouve('LEFÈVRE', 'Zoe Lefevre'));
verifier('mots dans le désordre', $trouve('dupont hel', 'Hélène & Marc Dupont'));
verifier('absent', !$trouve('martin', 'Zoé'));
verifier('vide accepte tout', $trouve('   ', 'Zoé'));
verifier('% non interprété', !$trouve('%', 'Zoé'));

// Liste et totaux
$base = Database::ouvrir(':memory:', true);
$enc  = new Encaissements($base);
$ajout = static fn (string $date, string $regime, string $categorie, int $montant, string $client = 'Zoé') => $enc->ajouter([
    'client' => $client, 'devis' => null, 'facture' => 'F', 'date_encaissement' => $date, 'designation' => 'D',
    'categorie' => $categorie, 'regime' => $regime, 'paiement' => 'Carte', 'montant_centimes' => $montant,
]);
$ajout('2025-12-31', 'BNC', CATEGORIES[0], 1000);
$ajout('2026-01-01', 'BNC', CATEGORIES[0], 2000);
$ajout('2026-03-31', 'BIC', CATEGORIES[0], 500);
$ajout('2026-03-31', 'BIC', CATEGORIES[1], 300, 'Hélène');
$ajout('2026-04-01', 'BNC', CATEGORIES[0], -700);
$ajout('2026-04-02', 'BNC', CATEGORIES[1], 50);
$ids = static fn (array $get): array => array_column($enc->lister($filtre($get)), 'id');

verifier_egal('année, ordre décroissant', [6, 5, 4, 3, 2], $ids([]));
verifier_egal('trimestre, bornes incluses', [4, 3, 2], $ids(['periode' => 't1']));
verifier_egal('toutes les années', 6, count($ids(['annee' => 'toutes'])));
verifier_egal('client et période', [4], $ids(['periode' => 't1', 'client' => 'helene']));
verifier_egal('années', [2026, 2025], $enc->annees(2026));
verifier_egal('années avec année en cours vide', [2027, 2026, 2025], $enc->annees(2027));
verifier_egal(
    'totaux',
    ['bnc' => 1350, 'bic_prestations' => 500, 'bic_ventes' => 300, 'bic' => 800, 'general' => 2150],
    Encaissements::totaux($enc->lister($filtre([]))),
);
verifier_egal('totaux vides', 0, Encaissements::totaux([])['general']);
