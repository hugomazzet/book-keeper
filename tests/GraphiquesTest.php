<?php

declare(strict_types=1);

// Format arrondi et axes compacts
verifier_egal('euros arrondis', "18\u{00A0}314\u{00A0}€", Format::eurosArrondis(1831444));
verifier_egal('euros arrondis négatif', "\u{2212}2\u{00A0}€", Format::eurosArrondis(-150));
verifier_egal('compact k€', "2,5\u{00A0}k€", Graphique::compact(250000));
verifier_egal('compact k€ entier', "20\u{00A0}k€", Graphique::compact(2000000));
verifier_egal('compact €', "500\u{00A0}€", Graphique::compact(50000));
verifier_egal('compact négatif', "\u{2212}1\u{00A0}k€", Graphique::compact(-100000));

// Graduations rondes
verifier_egal('échelle 18 314 €', ['min' => 0, 'max' => 2000000, 'pas' => 500000], Graphique::echelle(0, 1831444));
verifier_egal('échelle 3 955 €', ['min' => 0, 'max' => 400000, 'pas' => 100000], Graphique::echelle(0, 395560));
verifier_egal('échelle négative', ['min' => -50000, 'max' => 150000, 'pas' => 50000], Graphique::echelle(-30000, 140000));
verifier_egal('échelle vide', ['min' => 0, 'max' => 100000, 'pas' => 25000], Graphique::echelle(0, 0));

// Statistiques
$base = Database::ouvrir(':memory:', true);
$enc  = new Encaissements($base);
$ajout = static fn (string $date, string $regime, int $montant) => $enc->ajouter([
    'client' => 'Zoé', 'devis' => null, 'facture' => 'F', 'date_encaissement' => $date, 'designation' => 'D',
    'categorie' => CATEGORIES[0], 'regime' => $regime, 'paiement' => 'Carte', 'montant_centimes' => $montant,
]);
$ajout('2024-11-03', 'BNC', 10000);
$ajout('2025-03-10', 'BNC', 20000);
$ajout('2025-03-10', 'BIC', 5000);
$ajout('2025-06-20', 'BNC', 40000);
$ajout('2026-02-01', 'BIC', 30000);
$ajout('2026-03-09', 'BNC', 70000);
$ajout('2026-03-12', 'BNC', -10000);

verifier_egal('sommes par jour', ['2024-11-03' => 10000, '2025-03-10' => 25000, '2025-06-20' => 40000,
    '2026-02-01' => 30000, '2026-03-09' => 70000, '2026-03-12' => -10000], $enc->sommesParJour(null));
verifier_egal('sommes BIC', ['2025-03-10' => 5000, '2026-02-01' => 30000], $enc->sommesParJour('BIC'));

$stats = new Statistiques($enc->sommesParJour(null), new DateTimeImmutable('2026-03-10'));
verifier_egal('années', [2024, 2025, 2026], $stats->annees);
verifier_egal('par année', [2024 => 10000, 2025 => 65000, 2026 => 90000], $stats->parAnnee());
verifier_egal('mois à venir à null', [1 => 0, 2 => 30000, 3 => 60000, 4 => null], array_slice($stats->parMois(2026), 0, 4, true));
verifier_egal('année passée complète', 12, count(array_filter($stats->parMois(2025), is_int(...))));
verifier_egal('cumul', [1 => 0, 2 => 30000, 3 => 90000, 4 => null], array_slice($stats->cumul(2026), 0, 4, true));
verifier_egal('à date : remboursement du 12 exclu', 100000, $stats->aDate(2026));
verifier_egal('à date année précédente', 25000, $stats->aDate(2025));
verifier_egal('moyenne sur les mois écoulés', 30000, $stats->moyenneMensuelle(2026));
verifier_egal('moyenne sur 12 mois', 5416, $stats->moyenneMensuelle(2025));
verifier_egal('record', ['annee' => 2026, 'mois' => 3, 'montant' => 60000], $stats->record());

$vide = new Statistiques([], new DateTimeImmutable('2026-01-01'));
verifier('base vide', $vide->vide() && $vide->record() === null && $vide->annees === [2026]);
$bissextile = new Statistiques(['2027-02-28' => 100, '2027-03-01' => 999], new DateTimeImmutable('2028-02-29'));
verifier_egal('29 février comparé au 28', 100, $bissextile->aDate(2027));

// Rendu SVG : bien formé, échappé, sans style en ligne
$svg = Graphique::barres(['2025' => 65000, '2026' => 90000], ['2026' => 'barre serie-0'], 'CA <test>', 360, 220)
     . Graphique::courbes([2025 => $stats->parMois(2025), 2026 => $stats->parMois(2026)], 'Mois', 60000, 'Record', 760, 300);
verifier('SVG bien formé', simplexml_load_string('<div>' . $svg . '</div>') !== false);
verifier('titre échappé', str_contains($svg, 'CA &lt;test&gt;'));
verifier('aucun style en ligne', !str_contains($svg, 'style'));
verifier('courbe arrêtée au mois en cours', substr_count(explode('<g class="serie-0">', $svg)[1], '<circle') === 3);
$partiel = Graphique::courbes([2026 => $stats->parMois(2026)], 'Mois', null, '', 360, 240, 3);
verifier('mois en cours en pointillé', substr_count($partiel, 'class="provisoire"') === 2 && str_contains($partiel, '(mois en cours)'));
