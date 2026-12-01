<?php
// Jeton CSRF, unique par session. Vérifié dans index.php pour TOUT envoi POST.

declare(strict_types=1);

final class Csrf
{
    public static function jeton(): string
    {
        return $_SESSION['jeton_csrf'] ??= bin2hex(random_bytes(32));
    }

    /** Champ caché à placer dans chaque formulaire POST. */
    public static function champ(): string
    {
        return '<input type="hidden" name="jeton" value="' . e(self::jeton()) . '">';
    }

    public static function valide(): bool
    {
        $recu = $_POST['jeton'] ?? null;
        return is_string($recu)
            && isset($_SESSION['jeton_csrf'])
            && hash_equals($_SESSION['jeton_csrf'], $recu);
    }
}
