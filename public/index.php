<?php
// Point d'entrée unique. Chez Hostinger, ce fichier est dans public_html/ et
// src/ est juste à côté de public_html/ : le chemin relatif reste le même.

declare(strict_types=1);

require __DIR__ . '/../src/bootstrap.php';

// En-têtes de sécurité (aucun script ni style externe ou en ligne).
header_remove('X-Powered-By');
header("Content-Security-Policy: default-src 'self'; base-uri 'none'; form-action 'self'; frame-ancestors 'none'; object-src 'none'");
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: same-origin');
header('X-Robots-Tag: noindex, nofollow');
header('Cache-Control: no-store');
if (!est_dev()) {
    header('Strict-Transport-Security: max-age=31536000');
}

// Seules les pages de cette liste peuvent être chargées.
const PAGES = ['accueil'];

$page = $_GET['page'] ?? 'accueil';

if (!is_string($page) || !in_array($page, PAGES, true)) {
    http_response_code(404);
    afficher('introuvable', titre: 'Page introuvable');
    exit;
}

require RACINE . "/src/pages/$page.php";
