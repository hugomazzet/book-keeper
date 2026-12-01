<?php

declare(strict_types=1);

if (Auth::connecte()) {
    rediriger('accueil');
}

$erreur = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $saisi  = $_POST['mot_de_passe'] ?? '';
    $erreur = Auth::connecter(is_string($saisi) ? $saisi : '');
    if ($erreur === null) {
        rediriger('accueil');
    }
    http_response_code(403);
}

$message = $_SESSION['message'] ?? null;
unset($_SESSION['message']);

afficher('connexion', ['erreur' => $erreur, 'message' => $message], 'Connexion');
