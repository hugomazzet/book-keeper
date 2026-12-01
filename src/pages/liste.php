<?php

declare(strict_types=1);

$encaissements = new Encaissements(Database::connexion());
$anneeEnCours  = (int) date('Y');
$annees        = $encaissements->annees($anneeEnCours);
$filtre        = Filtre::depuis($_GET, $annees, $anneeEnCours);
$_SESSION['filtre'] = $filtre->parametres(); // pour y revenir après une saisie
$lignes        = $encaissements->lister($filtre);

// Regroupement par mois, dans l'ordre de la liste
$parMois = [];
foreach ($lignes as $ligne) {
    $parMois[substr($ligne['date_encaissement'], 0, 7)][] = $ligne;
}

afficher('liste', [
    'message' => message_unique(),
    'filtre'  => $filtre,
    'annees'  => $annees,
    'nombre'  => count($lignes),
    'parMois' => $parMois,
    'totaux'  => Encaissements::totaux($lignes),
], 'Encaissements');
