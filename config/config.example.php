<?php
// Modèle de configuration. À copier en config/config.php (ignoré par Git).

declare(strict_types=1);

return [
    // 'dev' sur le Mac, 'prod' chez Hostinger.
    // En 'prod' : HTTPS obligatoire, erreurs masquées, scripts de test refusés.
    'environnement' => 'dev',

    // Chemin de la base SQLite. En production, choisir un chemin absolu situé
    // HORS du dossier de l'application, pour qu'un envoi FTP ne l'écrase jamais.
    'base' => __DIR__ . '/../data/dev.sqlite',

    // Dossier privé des sessions et du journal d'erreurs.
    'dossier_prive' => __DIR__ . '/../data',
];
