<?php
// Démarrage commun à toutes les pages et à tous les scripts de bin/.

declare(strict_types=1);

const RACINE = __DIR__ . '/..';

require RACINE . '/src/listes.php';

// Charge automatiquement src/NomDeClasse.php
spl_autoload_register(static function (string $classe): void {
    $fichier = __DIR__ . "/$classe.php";
    if (is_file($fichier)) {
        require $fichier;
    }
});

date_default_timezone_set('Europe/Paris');
mb_internal_encoding('UTF-8');
error_reporting(E_ALL);
umask(0077); // fichiers créés lisibles par le seul propriétaire

// Aucune erreur affichée tant que la configuration n'est pas lue.
ini_set('display_errors', '0');
ini_set('log_errors', '1');
// Pas d'arguments de fonctions (noms de clients…) dans le journal d'erreurs.
ini_set('zend.exception_ignore_args', '1');

if (!is_file(RACINE . '/config/config.php')) {
    http_response_code(500);
    exit("Configuration absente : copier config/config.example.php en config/config.php.\n");
}

/** Lit une valeur de config/config.php. Une clé absente est une erreur. */
function config(string $cle): mixed
{
    static $valeurs = null;
    $valeurs ??= require RACINE . '/config/config.php';

    if (!array_key_exists($cle, $valeurs)) {
        throw new RuntimeException("Clé de configuration absente : $cle");
    }
    return $valeurs[$cle];
}

/**
 * Vrai seulement si l'environnement est 'dev' ET si PHP tourne en local (terminal
 * ou serveur intégré) : une configuration de dev envoyée par erreur chez
 * l'hébergeur n'affaiblit donc pas la sécurité du site.
 */
function est_dev(): bool
{
    return config('environnement') === 'dev' && in_array(PHP_SAPI, ['cli', 'cli-server'], true);
}

/** HTTPS, directement ou derrière le serveur mandataire de l'hébergeur. */
function requete_https(): bool
{
    return !in_array(strtolower($_SERVER['HTTPS'] ?? ''), ['', 'off'], true)
        || ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https';
}

/** Échappe un texte pour l'affichage HTML. À utiliser partout dans les vues. */
function e(string|int|null $texte): string
{
    return htmlspecialchars((string) $texte, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/** Adresse d'une page de l'application, ex. url('liste', ['annee' => 2026]). */
function url(string $page, array $parametres = []): string
{
    return 'index.php?' . http_build_query(['page' => $page] + $parametres);
}

/** Redirige vers une page et arrête le script. */
function rediriger(string $page, array $parametres = []): never
{
    header('Location: ' . url($page, $parametres), true, 303);
    exit;
}

/** Envoie un fichier à télécharger et arrête le script. Nom en ASCII uniquement. */
function telecharger(string $nom, string $type, string $contenu): never
{
    header("Content-Type: $type");
    header('Content-Disposition: attachment; filename="' . $nom . '"');
    header('Content-Length: ' . strlen($contenu));
    echo $contenu;
    exit;
}

/** Message à afficher une seule fois, déposé avant une redirection. */
function message_unique(): ?string
{
    $message = $_SESSION['message'] ?? null;
    unset($_SESSION['message']);
    return $message;
}

/** Adresse d'un fichier de assets/, avec sa date pour contourner le cache. */
function asset(string $fichier): string
{
    $chemin = dirname($_SERVER['SCRIPT_FILENAME']) . '/assets/' . $fichier;
    return 'assets/' . $fichier . '?v=' . (@filemtime($chemin) ?: '0');
}

/**
 * Affiche une vue de src/vues dans le gabarit commun. Si src/vues/actions contient
 * un fichier du même nom, il remplit le panneau droit (actions de cette vue).
 */
function afficher(string $vue, array $donnees = [], string $titre = ''): void
{
    $rendu = static function (string $__fichier, array $__donnees): string {
        extract($__donnees, EXTR_SKIP);
        ob_start();
        require $__fichier;
        return (string) ob_get_clean();
    };

    $contenu = $rendu(RACINE . "/src/vues/$vue.php", $donnees);
    $actions = RACINE . "/src/vues/actions/$vue.php";
    $actions = is_file($actions) ? $rendu($actions, $donnees) : '';
    echo $rendu(RACINE . '/src/vues/gabarit.php', ['contenu' => $contenu, 'titre' => $titre, 'actions' => $actions]);
}

if (est_dev()) {
    ini_set('display_errors', '1');
}
ini_set('error_log', config('dossier_prive') . '/erreurs.log');

// Un avertissement PHP devient une exception : rien ne passe inaperçu.
set_error_handler(static function (int $niveau, string $message, string $fichier, int $ligne): bool {
    if (!(error_reporting() & $niveau)) {
        return false; // erreur volontairement masquée avec @
    }
    throw new ErrorException($message, 0, $niveau, $fichier, $ligne);
});

set_exception_handler(static function (Throwable $erreur): void {
    error_log((string) $erreur);

    if (PHP_SAPI === 'cli') {
        fwrite(STDERR, $erreur->getMessage() . "\n");
        exit(1);
    }
    while (ob_get_level() > 0) {
        ob_end_clean();
    }
    http_response_code(500);
    if (est_dev()) {
        echo '<pre>' . e((string) $erreur) . '</pre>';
    } else {
        echo '<!doctype html><meta charset="utf-8"><title>Erreur</title>'
           . '<p>Une erreur est survenue. Aucun détail n\'est affiché ; voir le journal d\'erreurs.</p>';
    }
});
