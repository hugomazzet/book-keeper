<?php
// Copie la base dans un fichier :  php bin/sauvegarde.php /chemin/copie.sqlite

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    exit;
}
require __DIR__ . '/../src/bootstrap.php';

$destination = $argv[1] ?? '';
if ($destination === '' || file_exists($destination)) {
    fwrite(STDERR, "Indiquer un fichier de destination qui n'existe pas encore.\n");
    exit(1);
}
// On lit une base existante, sans jamais en créer une vide.
Sauvegarde::creer(Database::ouvrir(config('base'), false), $destination);
chmod($destination, 0600);
echo "Sauvegarde créée : $destination\n";
