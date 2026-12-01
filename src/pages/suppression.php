<?php
// Suppression : page de confirmation, puis suppression à l'envoi du formulaire.

declare(strict_types=1);

$encaissements = new Encaissements(Database::connexion());
$existant      = $encaissements->trouver($_GET['id'] ?? null);
$alerte        = null;

if ($existant === null) {
    rediriger('liste', $_SESSION['filtre'] ?? []);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $version = is_string($_POST['version'] ?? null) ? $_POST['version'] : '';
    if ($encaissements->supprimer($existant['id'], $version)) {
        $_SESSION['message'] = 'Encaissement supprimé : ' . $existant['client'] . ', '
            . Format::euros($existant['montant_centimes']) . '.';
        rediriger('liste', $_SESSION['filtre'] ?? []);
    }
    http_response_code(409);
    $alerte = 'Cet encaissement vient d\'être modifié ailleurs. Vérifie-le avant de confirmer.';
}

afficher('suppression', ['l' => $existant, 'alerte' => $alerte], 'Supprimer');
