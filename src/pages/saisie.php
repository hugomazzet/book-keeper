<?php
// Saisie d'un nouvel encaissement, ou modification si un id est donné.

declare(strict_types=1);

$encaissements = new Encaissements(Database::connexion());
$aujourdhui    = date('Y-m-d');
$existant      = null;

if (isset($_GET['id'])) {
    $existant = $encaissements->trouver($_GET['id']);
    if ($existant === null) {
        // Déjà supprimé, par exemple depuis un autre appareil
        http_response_code(404);
        afficher('introuvable', titre: 'Encaissement introuvable');
        exit;
    }
}

$erreurs = [];
$alerte  = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Numéro unique du formulaire : un double appui ne crée pas deux lignes.
    $envoi = $_POST['envoi'] ?? '';
    if (!is_string($envoi) || preg_match('/^[0-9a-f]{32}$/D', $envoi) !== 1) {
        http_response_code(400);
        afficher('refus', titre: 'Formulaire expiré');
        exit;
    }
    if (in_array($envoi, $_SESSION['envois'] ?? [], true)) {
        rediriger('liste', $_SESSION['filtre'] ?? []);
    }

    // En BNC, la liste des catégories est bloquée (donc non envoyée) : seule la
    // prestation de service existe.
    if (($_POST['regime'] ?? null) === 'BNC') {
        $_POST['categorie'] = CATEGORIES[0];
    }

    $remboursement = isset($_POST['remboursement']);
    ['valeurs' => $valeurs, 'erreurs' => $erreurs] =
        Validation::encaissement($_POST, $aujourdhui, $remboursement);

    if ($erreurs === []) {
        if ($existant === null) {
            $encaissements->ajouter($valeurs);
            $enregistre = true;
        } else {
            $version    = is_string($_POST['version'] ?? null) ? $_POST['version'] : '';
            $enregistre = $encaissements->modifier($existant['id'], $valeurs, $version);
        }

        if ($enregistre) {
            $_SESSION['envois']  = array_slice([...($_SESSION['envois'] ?? []), $envoi], -50);
            $_SESSION['message'] = ($existant === null ? 'Encaissement ajouté : ' : 'Encaissement modifié : ')
                . $valeurs['client'] . ', ' . Format::euros($valeurs['montant_centimes'])
                . ', le ' . Format::date($valeurs['date_encaissement']) . '.';

            // Retour au filtre en cours, sauf s'il cache la ligne enregistrée
            $annees = $encaissements->annees((int) date('Y'));
            $filtre = Filtre::depuis($_SESSION['filtre'] ?? [], $annees, (int) date('Y'));
            rediriger('liste', $filtre->contient($valeurs)
                ? $filtre->parametres()
                : ['annee' => substr($valeurs['date_encaissement'], 0, 4)]);
        }
        $alerte = 'Cet encaissement a été modifié entre-temps, sur un autre appareil ou dans un autre onglet. '
                . 'Rien n\'a été enregistré : rouvre-le depuis la liste pour repartir de la dernière version.';
    }
    http_response_code(422);

    // Réaffichage de ce qui a été saisi
    $champs = [];
    foreach (['client', 'devis', 'facture', 'date_encaissement', 'designation', 'categorie', 'regime', 'paiement', 'montant', 'version'] as $nom) {
        $champs[$nom] = is_string($_POST[$nom] ?? null) ? mb_scrub($_POST[$nom], 'UTF-8') : '';
    }
    $champs['remboursement'] = $remboursement;
} elseif ($existant !== null) {
    $champs = $existant + [
        'montant'       => Format::montantSaisi(abs($existant['montant_centimes'])),
        'remboursement' => $existant['montant_centimes'] < 0,
        'version'       => $existant['updated_at'],
    ];
} else {
    $champs = [
        'client' => '', 'devis' => '', 'facture' => '', 'date_encaissement' => $aujourdhui, 'designation' => '',
        // Le régime n'a volontairement pas de valeur par défaut.
        'categorie' => CATEGORIES[0], 'regime' => '', 'paiement' => PAIEMENTS[0],
        'montant' => '', 'remboursement' => false, 'version' => '',
    ];
}

afficher('saisie', [
    'id'           => $existant['id'] ?? null,
    'champs'       => $champs,
    'erreurs'      => $erreurs,
    'alerte'       => $alerte,
    'envoi'        => bin2hex(random_bytes(16)),
    'aujourdhui'   => $aujourdhui,
    'clients'      => $encaissements->suggestions('client'),
    'designations' => $encaissements->suggestions('designation'),
    'retour'       => url('liste', $_SESSION['filtre'] ?? []),
], $existant === null ? 'Nouvel encaissement' : 'Modifier');
