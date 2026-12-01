<?php
// Session et connexion par mot de passe unique.

declare(strict_types=1);

final class Auth
{
    private static bool $connecte = false;

    /** Ouvre la session et détermine si l'utilisateur est connecté. */
    public static function demarrer(): void
    {
        $dossier = config('dossier_prive') . '/sessions';
        if (!is_dir($dossier)) {
            mkdir($dossier, 0700, true);
        }
        $inactivite = config('inactivite_minutes') * 60;

        session_start([
            // Le préfixe __Host- impose au navigateur HTTPS et un seul domaine.
            'name'             => est_dev() ? 'bk_session' : '__Host-bk_session',
            'save_path'        => $dossier,
            'use_strict_mode'  => 1,
            'use_only_cookies' => 1,
            'cookie_lifetime'  => 0,
            'cookie_path'      => '/',
            'cookie_domain'    => '',
            'cookie_secure'    => est_dev() ? 0 : 1,
            'cookie_httponly'  => 1,
            'cookie_samesite'  => 'Lax',
            'cache_limiter'    => '',
            // Le nettoyage passe après l'expiration gérée ci-dessous.
            'gc_maxlifetime'   => $inactivite + 3600,
            'gc_probability'   => 1,
            'gc_divisor'       => 100,
        ]);

        if (!isset($_SESSION['connexion'])) {
            return;
        }

        $inactif = time() - $_SESSION['derniere_activite'] > $inactivite;
        // Changer le mot de passe ferme toutes les sessions ouvertes.
        $perime = !hash_equals(self::empreinte(), $_SESSION['connexion']);

        if ($inactif || $perime) {
            self::vider();
            $_SESSION['message'] = 'Session expirée, reconnecte-toi.';
            return;
        }
        $_SESSION['derniere_activite'] = time();
        self::$connecte = true;
    }

    public static function connecte(): bool
    {
        return self::$connecte;
    }

    /** Tente la connexion. Renvoie null si elle réussit, sinon le message d'erreur. */
    public static function connecter(#[SensitiveParameter] string $motDePasse): ?string
    {
        $hash = config('mot_de_passe_hash');
        if (password_get_info($hash)['algo'] === null) {
            throw new RuntimeException('Mot de passe non configuré : lancer php bin/mot-de-passe.php');
        }

        $tentatives = new Tentatives(config('dossier_prive') . '/tentatives.sqlite');
        $ip = $_SERVER['REMOTE_ADDR'] ?? '';

        $attente = $tentatives->reserver($ip, time());
        if ($attente > 0) {
            $minutes = (int) ceil($attente / 60);
            return "Trop de tentatives. Réessaie dans $minutes minute" . ($minutes > 1 ? 's' : '') . '.';
        }
        if (!password_verify($motDePasse, $hash)) {
            return 'Mot de passe incorrect.';
        }

        $tentatives->effacer($ip);
        self::vider();
        $_SESSION['connexion'] = self::empreinte();
        $_SESSION['derniere_activite'] = time();
        self::$connecte = true;
        return null;
    }

    public static function deconnecter(): void
    {
        self::vider();
        $_SESSION['message'] = 'Tu es déconnecté.';
    }

    /** Vide la session et change son identifiant (l'ancien est détruit). */
    private static function vider(): void
    {
        $_SESSION = [];
        session_regenerate_id(true);
        self::$connecte = false;
    }

    private static function empreinte(): string
    {
        return hash('sha256', config('mot_de_passe_hash'));
    }
}
