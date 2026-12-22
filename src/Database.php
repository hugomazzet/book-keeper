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
        return [1 => self::migration1(), 2 => self::migration2(), 3 => self::migration3(), 4 => self::migration4()];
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

    /**
     * Page Revenu net : réglages de chaque année (objectif, taux URSSAF, acompte
     * d'impôt) et montants réellement payés chaque mois. Un montant NULL signifie
     * « pas encore saisi » : l'application utilise alors l'estimation.
     */
    private static function migration2(): string
    {
        $centimes  = static fn (string $c, bool $nul): string =>
            "$c INTEGER" . ($nul ? '' : ' NOT NULL') . " CHECK ($c IS NULL OR (typeof($c) = 'integer' AND $c >= 0))";
        // Taux en centièmes de point : 2150 = 21,50 %
        $taux = static fn (string $c): string =>
            "$c INTEGER NOT NULL CHECK (typeof($c) = 'integer' AND $c BETWEEN 0 AND 10000)";
        $maintenant = "strftime('%Y-%m-%dT%H:%M:%SZ', 'now')";

        $journal = self::journalRevenu('reglages_annee', self::COLONNES_REGLAGES_V2)
                 . self::journalRevenu('charges_mois', ['annee', 'mois', 'urssaf_centimes', 'impots_centimes', 'updated_at']);

        return <<<SQL
            CREATE TABLE reglages_annee (
                annee INTEGER PRIMARY KEY CHECK (typeof(annee) = 'integer' AND annee BETWEEN 2000 AND 2999),
                {$centimes('objectif_centimes', false)},
                {$taux('taux_bnc')},
                {$taux('taux_bic_prestations')},
                {$taux('taux_bic_ventes')},
                {$centimes('acompte_centimes', false)},
                updated_at TEXT NOT NULL DEFAULT ($maintenant)
            );

            CREATE TABLE charges_mois (
                annee INTEGER NOT NULL CHECK (typeof(annee) = 'integer' AND annee BETWEEN 2000 AND 2999),
                mois  INTEGER NOT NULL CHECK (typeof(mois) = 'integer' AND mois BETWEEN 1 AND 12),
                {$centimes('urssaf_centimes', true)},
                {$centimes('impots_centimes', true)},
                updated_at TEXT NOT NULL DEFAULT ($maintenant),
                PRIMARY KEY (annee, mois)
            );

            -- Journal de ces deux tables, sur le modèle de celui des encaissements.
            CREATE TABLE journal_revenu (
                id             INTEGER PRIMARY KEY AUTOINCREMENT,
                horodatage     TEXT NOT NULL DEFAULT ($maintenant),
                action         TEXT NOT NULL CHECK (action IN ('creation', 'modification', 'suppression')),
                table_modifiee TEXT NOT NULL,
                cle            TEXT NOT NULL,
                avant          TEXT,
                apres          TEXT
            );
            $journal
            CREATE TRIGGER journal_revenu_non_modifiable BEFORE UPDATE ON journal_revenu BEGIN
                SELECT RAISE(ABORT, 'Le journal ne peut pas être modifié');
            END;
            CREATE TRIGGER journal_revenu_non_supprimable BEFORE DELETE ON journal_revenu BEGIN
                SELECT RAISE(ABORT, 'Le journal ne peut pas être effacé');
            END;
            SQL;
    }

    /**
     * Taux de la contribution à la formation professionnelle, à part : elle se calcule
     * sur le chiffre d'affaires total. Les triggers du journal sont recréés pour
     * inclure la nouvelle colonne.
     */
    private static function migration3(): string
    {
        $taux     = "taux_cfp INTEGER NOT NULL DEFAULT 30 CHECK (typeof(taux_cfp) = 'integer' AND taux_cfp BETWEEN 0 AND 10000)";
        $colonnes = [...array_slice(self::COLONNES_REGLAGES_V2, 0, -1), 'taux_cfp', 'updated_at'];
        return "ALTER TABLE reglages_annee ADD COLUMN $taux;
            DROP TRIGGER reglages_annee_creation;
            DROP TRIGGER reglages_annee_modification;
            DROP TRIGGER reglages_annee_suppression;
            " . self::journalRevenu('reglages_annee', $colonnes);
    }

    /**
     * Une vente de marchandises relève toujours du BIC : la base refuse une vente en
     * BNC. Triggers plutôt que CHECK, qui demanderait de recréer la table. Les lignes
     * déjà enregistrées ne sont pas touchées (voir le diagnostic).
     */
    private static function migration4(): string
    {
        $vente = self::listeSql([CATEGORIE_VENTE]);
        $refus = "SELECT RAISE(ABORT, 'Une vente de marchandises relève toujours du BIC')";
        return <<<SQL
            CREATE TRIGGER encaissements_vente_bic_creation BEFORE INSERT ON encaissements
            WHEN NEW.regime = 'BNC' AND NEW.categorie = $vente BEGIN $refus; END;
            CREATE TRIGGER encaissements_vente_bic_modification BEFORE UPDATE OF regime, categorie ON encaissements
            WHEN NEW.regime = 'BNC' AND NEW.categorie = $vente BEGIN $refus; END;
            SQL;
    }

    private const COLONNES_REGLAGES_V2 = [
        'annee', 'objectif_centimes', 'taux_bnc', 'taux_bic_prestations', 'taux_bic_ventes', 'acompte_centimes', 'updated_at',
    ];

    /** Triggers qui tracent les changements d'une table de la page Revenu net dans journal_revenu. */
    private static function journalRevenu(string $table, array $colonnes): string
    {
        $cle = $table === 'reglages_annee' ? 'NEW.annee' : "NEW.annee || '-' || printf('%02d', NEW.mois)";
        $cleAncienne = str_replace('NEW.', 'OLD.', $cle);
        $json = static fn (string $p): string => 'json_object(' . implode(', ', array_map(
            static fn (string $c): string => "'$c', $p.$c", $colonnes)) . ')';

        return <<<SQL
            CREATE TRIGGER {$table}_creation AFTER INSERT ON $table BEGIN
                INSERT INTO journal_revenu (action, table_modifiee, cle, apres)
                VALUES ('creation', '$table', $cle, {$json('NEW')});
            END;
            CREATE TRIGGER {$table}_modification AFTER UPDATE ON $table BEGIN
                INSERT INTO journal_revenu (action, table_modifiee, cle, avant, apres)
                VALUES ('modification', '$table', $cle, {$json('OLD')}, {$json('NEW')});
            END;
            CREATE TRIGGER {$table}_suppression AFTER DELETE ON $table BEGIN
                INSERT INTO journal_revenu (action, table_modifiee, cle, avant)
                VALUES ('suppression', '$table', $cleAncienne, {$json('OLD')});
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
