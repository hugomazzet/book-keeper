<?php
// Point d'entrée unique. Chez Hostinger, ce fichier est dans public_html/ et
// src/ est juste à côté de public_html/ : le chemin relatif reste le même.

declare(strict_types=1);

require __DIR__ . '/../src/bootstrap.php';

// Second rempart si le .htaccess manquait : jamais de mot de passe sans HTTPS.
if (!est_dev() && !requete_https()) {
    header('Location: https://' . ($_SERVER['HTTP_HOST'] ?? '') . ($_SERVER['REQUEST_URI'] ?? '/'), true, 301);
    exit;
}

// En-têtes de sécurité (aucun script ni style externe ou en ligne).
header_remove('X-Powered-By');
header("Content-Security-Policy: default-src 'self'; base-uri 'none'; form-action 'self'; frame-ancestors 'none'; object-src 'none'");
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: same-origin');
header('Cross-Origin-Opener-Policy: same-origin');
header('Permissions-Policy: camera=(), geolocation=(), microphone=()');
header('X-Robots-Tag: noindex, nofollow');
header('Cache-Control: no-store');
if (!est_dev()) {
    header('Strict-Transport-Security: max-age=31536000');
}

// Seules les pages de ces listes peuvent être chargées.
const PAGES_PUBLIQUES = ['connexion'];
const PAGES           = ['liste', 'graphiques', 'revenu', 'revenu-modifier', 'impression', 'saisie', 'suppression', 'export', 'import', 'sauvegarde', 'diagnostic', 'deconnexion'];

$methode = $_SERVER['REQUEST_METHOD'];
if (!in_array($methode, ['GET', 'HEAD', 'POST'], true)) {
    http_response_code(405);
    exit;
}

Auth::demarrer();

$page = $_GET['page'] ?? 'liste';
$page = is_string($page) ? $page : '';

// 1. Sans connexion, seules les pages publiques sont accessibles.
if (!Auth::connecte() && !in_array($page, PAGES_PUBLIQUES, true)) {
    if ($methode === 'POST') {
        $_SESSION['message'] = 'Session expirée : rien n\'a été enregistré. Reconnecte-toi.';
    }
    rediriger('connexion');
}

// 2. Tout envoi de formulaire doit porter un jeton CSRF valide.
if ($methode === 'POST' && !Csrf::valide()) {
    if (!Auth::connecte()) {
        $_SESSION['message'] = 'La page avait expiré, réessaie.';
        rediriger('connexion');
    }
    http_response_code(403);
    afficher('refus', titre: 'Formulaire expiré');
    exit;
}

// 3. Affichage de la page.
if (!in_array($page, [...PAGES_PUBLIQUES, ...PAGES], true)) {
    http_response_code(404);
    afficher('introuvable', titre: 'Page introuvable');
    exit;
}

require RACINE . "/src/pages/$page.php";
