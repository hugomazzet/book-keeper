<?php
// POST uniquement : un simple lien ne doit pas pouvoir déconnecter.

declare(strict_types=1);

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    rediriger('accueil');
}
Auth::deconnecter();
rediriger('connexion');
