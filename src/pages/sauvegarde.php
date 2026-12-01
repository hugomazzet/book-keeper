<?php
// Téléchargement d'une copie de la base (POST uniquement).

declare(strict_types=1);

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    rediriger('liste', $_SESSION['filtre'] ?? []);
}
$contenu = Sauvegarde::contenu(Database::connexion(), config('dossier_prive'));

telecharger('book-keeper-' . date('Y-m-d-His') . '.sqlite', 'application/octet-stream', $contenu);
