<?php
// Contrôles de l'installation, à lancer après chaque mise en ligne.
// Aucun contrôle ne modifie les données.

declare(strict_types=1);

final class Diagnostic
{
    /** @return array<int, array{nom: string, ok: ?bool, detail: string}> ok = null : simple information */
    public static function controles(): array
    {
        $resultats = [];
        $noter = static function (string $nom, callable $controle) use (&$resultats): void {
            try {
                [$ok, $detail] = $controle();
            } catch (Throwable $erreur) {
                [$ok, $detail] = [false, $erreur->getMessage()];
            }
            $resultats[] = ['nom' => $nom, 'ok' => $ok, 'detail' => (string) $detail];
        };
        $base  = config('base');
        $prive = config('dossier_prive');

        $noter('Environnement', static fn () => [!est_dev(), est_dev() ? 'dev (normal sur le Mac)' : 'prod']);
        $noter('HTTPS', static fn () => [requete_https(), requete_https() ? 'actif' : 'inactif (normal sur le Mac)']);
        $noter('PHP 8.5', static fn () => [PHP_MAJOR_VERSION === 8 && PHP_MINOR_VERSION === 5, PHP_VERSION . ' (' . PHP_SAPI . ')']);
        foreach (['pdo_sqlite', 'mbstring'] as $extension) {
            $noter("Extension $extension", static fn () => [extension_loaded($extension), extension_loaded($extension) ? 'présente' : 'absente']);
        }
        $noter('Extension intl (facultative)', static fn () => [null, extension_loaded('intl') ? 'présente' : 'absente']);
        $noter('Erreurs masquées aux visiteurs', static fn () => [in_array(ini_get('display_errors'), ['0', '', 'off', 'Off'], true), 'display_errors = ' . ini_get('display_errors')]);
        $noter('Champs par formulaire', static fn () => [(int) ini_get('max_input_vars') >= 1000, ini_get('max_input_vars')]);
        $noter('Restriction open_basedir', static fn () => [null, ini_get('open_basedir') ?: 'aucune']);

        $memoire = static fn (string $sql): mixed => new PDO('sqlite::memory:')->query($sql)->fetchColumn();
        $noter('SQLite 3.27 ou plus', static function () use ($memoire) {
            $version = $memoire('SELECT sqlite_version()');
            return [version_compare($version, '3.27', '>='), $version];
        });
        $noter('SQLite : module JSON', static fn () => [$memoire("SELECT json_object('a', 1)") === '{"a":1}', 'disponible']);

        $noter('Dossier privé accessible en écriture', static fn () => [is_dir($prive) && is_writable($prive), $prive]);
        $noter('Dossier privé hors du web', static fn () => [!self::dansLeWeb($prive), $prive]);
        $noter('Configuration hors du web', static fn () => [!self::dansLeWeb(RACINE . '/config'), realpath(RACINE . '/config')]);
        $noter('Base présente et accessible en écriture', static fn () => [is_file($base) && is_writable($base) && is_writable(dirname($base)), $base]);
        $noter('Base hors du web', static fn () => [!self::dansLeWeb(dirname($base)), dirname($base)]);
        $noter('Base hors du dossier de l\'application', static fn () => [!self::dans(dirname($base), RACINE), dirname($base)]);
        $noter('Création automatique désactivée', static fn () => [config('creer_base') === false, config('creer_base') === false ? 'oui' : 'non : remettre creer_base à false']);
        $noter('Intégrité de la base', static function () use ($base) {
            $connexion = Database::ouvrir($base, false);
            return [
                $connexion->query('PRAGMA integrity_check')->fetchColumn() === 'ok',
                'version ' . $connexion->query('PRAGMA user_version')->fetchColumn()
                . ', ' . $connexion->query('SELECT COUNT(*) FROM encaissements')->fetchColumn() . ' encaissements'
                . ', ' . $connexion->query('SELECT COUNT(*) FROM journal')->fetchColumn() . ' lignes de journal',
            ];
        });
        $noter('Ventes de marchandises en BIC', static function () use ($base) {
            $requete = Database::ouvrir($base, false)->prepare("SELECT COUNT(*) FROM encaissements WHERE regime = 'BNC' AND categorie = ?");
            $requete->execute([CATEGORIE_VENTE]);
            $nombre = (int) $requete->fetchColumn();
            return [$nombre === 0, $nombre === 0 ? 'aucune vente en BNC' : "$nombre vente(s) en BNC : à corriger en BIC"];
        });
        $noter('Adresse IP vue par l\'application', static fn () => [null, ($_SERVER['REMOTE_ADDR'] ?? '?') . ' (doit être la tienne)']);

        return $resultats;
    }

    private static function dansLeWeb(string $dossier): bool
    {
        return self::dans($dossier, $_SERVER['DOCUMENT_ROOT'] ?? '');
    }

    /** Vrai si $dossier est $parent ou se trouve dedans. */
    private static function dans(string $dossier, string $parent): bool
    {
        $dossier = realpath($dossier);
        $parent  = realpath($parent);
        if ($dossier === false || $parent === false) {
            throw new RuntimeException('Dossier introuvable ou inaccessible.');
        }
        return str_starts_with("$dossier/", "$parent/");
    }
}
