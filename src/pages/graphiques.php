<?php
// Évolution du chiffre d'affaires : par année, par mois ou en cumul.

declare(strict_types=1);

$regime = in_array($_GET['regime'] ?? null, REGIMES, true) ? $_GET['regime'] : null;
$cumul  = ($_GET['courbe'] ?? null) === 'cumul';

$stats = new Statistiques(
    new Encaissements(Database::connexion())->sommesParJour($regime),
    new DateTimeImmutable('today'),
);

afficher('graphiques', [
    'stats'  => $stats,
    'regime' => $regime,
    'cumul'  => $cumul,
    // Les courbes se limitent aux 3 dernières années : au-delà, elles deviennent illisibles.
    'anneesCourbes' => array_slice($stats->annees, -3),
], 'Graphiques');
