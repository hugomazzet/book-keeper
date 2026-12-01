<?php
// Ouverture de la base SQLite et évolutions de son schéma.
//
// L'hébergeur peut avoir une version de SQLite ancienne : ne pas utiliser de
// fonctions récentes (tables STRICT, RETURNING, opérateurs -> et ->>).

declare(strict_types=1);

final class Database
{
    private static ?PDO $connexion = null;

    /** Connexion unique à la base définie dans la configuration. */
    public static function connexion(): PDO
    {
        // En production, une base absente signale une erreur de chemin : on refuse
        // d'en créer une vide, sauf demande explicite dans la configuration.
        return self::$connexion ??= self::ouvrir(
            config('base'),
            est_dev() || config('creer_base') === true,
        );
    }

    /** Ouvre un fichier de base et le met à jour si nécessaire. */
    public static function ouvrir(string $chemin, bool $creer): PDO
    {
        if ($chemin !== ':memory:' && !is_file($chemin)) {
            if (!$creer) {
                throw new RuntimeException("Base introuvable : $chemin");
            }
            touch($chemin);
            chmod($chemin, 0600);
        }

        $base = new PDO("sqlite:$chemin", options: [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_TIMEOUT            => 5, // attente en secondes si la base est occupée
        ]);
        // Sans cela, un INSERT OR REPLACE contournerait les triggers de suppression.
        $base->exec('PRAGMA recursive_triggers = ON');

        self::migrer($base);
        return $base;
    }

    /** Applique les migrations manquantes, toutes ou aucune. */
    private static function migrer(PDO $base): void
    {
        $migrations = self::migrations();
        $cible = array_key_last($migrations);

        if (self::version($base) === $cible) {
            return;
        }

        $base->exec('BEGIN IMMEDIATE');
        try {
            // Relue sous verrou : une autre requête a pu migrer entre-temps.
            $version = self::version($base);
            if ($version > $cible) {
                throw new RuntimeException(
                    "La base (version $version) est plus récente que le code (version $cible)."
                );
            }
            foreach ($migrations as $numero => $sql) {
                if ($numero > $version) {
                    $base->exec($sql);
                    $base->exec("PRAGMA user_version = $numero");
                }
            }
            $base->exec('COMMIT');
        } catch (Throwable $erreur) {
            $base->exec('ROLLBACK');
            throw $erreur;
        }
    }

    private static function version(PDO $base): int
    {
        return (int) $base->query('PRAGMA user_version')->fetchColumn();
    }

    /**
     * Migrations numérotées. Ne jamais modifier une migration déjà en
     * production : en ajouter une nouvelle à la suite.
     *
     * @return array<int, string>
     */
    private static function migrations(): array
    {
        return [1 => self::migration1()];
    }

    private static function migration1(): string
    {
        $categories = self::listeSql(CATEGORIES);
        $regimes    = self::listeSql(REGIMES);
        $paiements  = self::listeSql(PAIEMENTS);

        // Contenu d'une ligne en JSON, pour le journal.
        $avant = self::ligneJson('OLD');
        $apres = self::ligneJson('NEW');

        return <<<SQL
            CREATE TABLE encaissements (
                id                INTEGER PRIMARY KEY AUTOINCREMENT,
                client            TEXT NOT NULL CHECK (trim(client) <> ''),
                devis             TEXT CHECK (devis IS NULL OR trim(devis) <> ''),
                facture           TEXT NOT NULL CHECK (trim(facture) <> ''),
                date_encaissement TEXT NOT NULL CHECK (
                    date_encaissement GLOB '[0-9][0-9][0-9][0-9]-[0-9][0-9]-[0-9][0-9]'
                    AND date(date_encaissement) IS date_encaissement
                ),
                designation       TEXT NOT NULL CHECK (trim(designation) <> ''),
                categorie         TEXT NOT NULL CHECK (categorie IN ($categories)),
                regime            TEXT NOT NULL CHECK (regime IN ($regimes)),
                paiement          TEXT NOT NULL CHECK (paiement IN ($paiements)),
                montant_centimes  INTEGER NOT NULL CHECK (
                    typeof(montant_centimes) = 'integer' AND montant_centimes <> 0
                ),
                created_at        TEXT NOT NULL DEFAULT (strftime('%Y-%m-%dT%H:%M:%SZ', 'now')),
                updated_at        TEXT NOT NULL DEFAULT (strftime('%Y-%m-%dT%H:%M:%SZ', 'now'))
            );
            CREATE INDEX idx_encaissements_date ON encaissements (date_encaissement);

            -- Journal : trace de chaque création, modification et suppression.
            -- Volontairement sans clé étrangère : il survit aux suppressions.
            CREATE TABLE journal (
                id              INTEGER PRIMARY KEY AUTOINCREMENT,
                horodatage      TEXT NOT NULL DEFAULT (strftime('%Y-%m-%dT%H:%M:%SZ', 'now')),
                action          TEXT NOT NULL CHECK (action IN ('creation', 'modification', 'suppression')),
                encaissement_id INTEGER NOT NULL,
                avant           TEXT,
                apres           TEXT
            );
            CREATE INDEX idx_journal_encaissement ON journal (encaissement_id);

            CREATE TRIGGER encaissements_creation AFTER INSERT ON encaissements BEGIN
                INSERT INTO journal (action, encaissement_id, apres)
                VALUES ('creation', NEW.id, $apres);
            END;
            CREATE TRIGGER encaissements_modification AFTER UPDATE ON encaissements BEGIN
                INSERT INTO journal (action, encaissement_id, avant, apres)
                VALUES ('modification', OLD.id, $avant, $apres);
            END;
            CREATE TRIGGER encaissements_suppression AFTER DELETE ON encaissements BEGIN
                INSERT INTO journal (action, encaissement_id, avant)
                VALUES ('suppression', OLD.id, $avant);
            END;

            -- Le journal ne se modifie pas et ne s'efface pas.
            CREATE TRIGGER journal_non_modifiable BEFORE UPDATE ON journal BEGIN
                SELECT RAISE(ABORT, 'Le journal ne peut pas être modifié');
            END;
            CREATE TRIGGER journal_non_supprimable BEFORE DELETE ON journal BEGIN
                SELECT RAISE(ABORT, 'Le journal ne peut pas être effacé');
            END;
            SQL;
    }

    /** Transforme une liste PHP en liste SQL : 'a', 'b', 'c'. */
    private static function listeSql(array $valeurs): string
    {
        return implode(', ', array_map(
            static fn (string $v): string => "'" . str_replace("'", "''", $v) . "'",
            $valeurs,
        ));
    }

    /** Expression json_object() reprenant toutes les colonnes d'un encaissement. */
    private static function ligneJson(string $prefixe): string
    {
        $colonnes = [
            'id', 'client', 'devis', 'facture', 'date_encaissement', 'designation', 'categorie',
            'regime', 'paiement', 'montant_centimes', 'created_at', 'updated_at',
        ];
        return 'json_object(' . implode(', ', array_map(
            static fn (string $c): string => "'$c', $prefixe.$c",
            $colonnes,
        )) . ')';
    }
}
