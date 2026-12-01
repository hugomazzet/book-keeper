<?php

declare(strict_types=1);

$encaissements = new Encaissements(Database::connexion());
$anneeEnCours  = (int) date('Y');
$annees        = $encaissements->annees($anneeEnCours);
$filtre        = Filtre::depuis($_GET, $annees, $anneeEnCours);
$lignes        = $encaissements->lister($filtre);

// Regroupement par mois, dans l'ordre de la liste
$parMois = [];
foreach ($lignes as $ligne) {
    $parMois[substr($ligne['date_encaissement'], 0, 7)][] = $ligne;
}

afficher('liste', [
    'filtre'  => $filtre,
    'annees'  => $annees,
    'nombre'  => count($lignes),
    'parMois' => $parMois,
    'totaux'  => Encaissements::totaux($lignes),
], 'Encaissements');
