<?php

declare(strict_types=1);

if (Auth::connecte()) {
    rediriger('liste');
}

$erreur = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $saisi  = $_POST['mot_de_passe'] ?? '';
    $erreur = Auth::connecter(is_string($saisi) ? $saisi : '');
    if ($erreur === null) {
        rediriger('liste');
    }
    http_response_code(403);
}

afficher('connexion', ['erreur' => $erreur, 'message' => message_unique()], 'Connexion');
