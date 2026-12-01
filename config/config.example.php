<?php
// Modèle de configuration. À copier en config/config.php (ignoré par Git).

declare(strict_types=1);

return [
    // 'dev' sur le Mac, 'prod' chez Hostinger.
    // En 'prod' : HTTPS obligatoire, erreurs masquées, scripts de test refusés.
    'environnement' => 'dev',

    // Chemin de la base SQLite. En production, choisir un chemin absolu situé
    // HORS du dossier de l'application, pour qu'un envoi FTP ne l'écrase jamais.
    // Exemple : '/home/uXXX/book-keeper-donnees/recettes.sqlite'
    'base' => __DIR__ . '/../data/dev.sqlite',

    // En production, la base n'est jamais créée automatiquement (un mauvais chemin
    // donnerait un livre vide). Mettre true pour la toute première visite
    // seulement, puis remettre false.
    'creer_base' => false,

    // Dossier privé des sessions et du journal d'erreurs.
    // Exemple en production : '/home/uXXX/book-keeper-donnees'
    'dossier_prive' => __DIR__ . '/../data',

    // Hash du mot de passe, généré par : php bin/mot-de-passe.php
    'mot_de_passe_hash' => '',

    // Déconnexion automatique après cette durée sans activité.
    'inactivite_minutes' => 60,
];
