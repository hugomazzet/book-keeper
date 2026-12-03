<?php
// Revenu net de chaque mois (CA − URSSAF − impôts) comparé à l'objectif mensuel.

declare(strict_types=1);

$base          = Database::connexion();
$encaissements = new Encaissements($base);
$charges       = new Charges($base);
$aujourdhui    = new DateTimeImmutable('today');
$annees        = $encaissements->annees((int) $aujourdhui->format('Y'));

// Année demandée, si elle existe ; sinon l'année en cours.
$annee = filter_var($_GET['annee'] ?? null, FILTER_VALIDATE_INT);
$annee = in_array($annee, $annees, true) ? $annee : $annees[0];

$reglages = $charges->reglages($annee);

afficher('revenu', [
    'annees'   => $annees,
    'reglages' => $reglages,
    'revenu'   => new Revenu($annee, $encaissements->sommesParMois($annee), $reglages['valeurs'], $charges->mois($annee), $aujourdhui),
    'message'  => message_unique(),
], "Revenu net $annee");
