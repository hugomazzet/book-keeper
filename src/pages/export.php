<?php
// Export CSV des lignes affichées : même filtre que la liste, ordre chronologique.

declare(strict_types=1);

$encaissements = new Encaissements(Database::connexion());
$anneeEnCours  = (int) date('Y');
$filtre        = Filtre::depuis($_GET, $encaissements->annees($anneeEnCours), $anneeEnCours);
$contenu       = CsvExport::generer(array_reverse($encaissements->lister($filtre)));

telecharger(CsvExport::nomFichier($filtre), 'text/csv; charset=UTF-8', $contenu);
