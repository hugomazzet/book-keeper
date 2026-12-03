<?php
// Version imprimable du livre des recettes : mêmes lignes que la liste (filtre et
// recherche compris), ordre chronologique, totaux calculés. À imprimer ou à
// enregistrer en PDF depuis le navigateur.

declare(strict_types=1);

$encaissements = new Encaissements(Database::connexion());
$anneeEnCours  = (int) date('Y');
$filtre        = Filtre::depuis($_GET, $encaissements->annees($anneeEnCours), $anneeEnCours);
$lignes        = array_reverse($encaissements->lister($filtre));

// Regroupement par mois, du plus ancien au plus récent
$parMois = [];
foreach ($lignes as $ligne) {
    $parMois[substr($ligne['date_encaissement'], 0, 7)][] = $ligne;
}

// Le titre de la page devient le nom proposé pour le PDF.
afficher('impression', [
    'filtre'  => $filtre,
    'parMois' => $parMois,
    'nombre'  => count($lignes),
    'totaux'  => Encaissements::totaux($lignes),
], 'Livre des recettes ' . $filtre->libelleComplet());
