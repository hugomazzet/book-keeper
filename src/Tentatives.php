<?php
// Limitation des tentatives de connexion, par adresse IP.
//
// Stockée dans un fichier SQLite séparé, pour ne pas mêler des adresses IP
// aux données comptables ni à leurs sauvegardes.

declare(strict_types=1);

final class Tentatives
{
    private const ESSAIS_LIBRES   = 5;      // échecs tolérés avant le premier blocage
    private const BLOCAGE_INITIAL = 60;     // secondes, doublé à chaque échec suivant
    private const BLOCAGE_MAXIMAL = 3600;   // secondes
    private const OUBLI           = 86400;  // un échec est oublié après 24 h

    private PDO $base;

    public function __construct(string $fichier)
    {
        $this->base = new PDO("sqlite:$fichier", options: [PDO::ATTR_TIMEOUT => 5]);
        if ($fichier !== ':memory:') {
            chmod($fichier, 0600);
        }
        $this->base->exec(
            'CREATE TABLE IF NOT EXISTS tentatives (
                adresse      TEXT PRIMARY KEY,
                echecs       INTEGER NOT NULL,
                dernier      INTEGER NOT NULL,
                bloque_jusqu INTEGER NOT NULL
            )'
        );
    }

    /**
     * À appeler AVANT de vérifier le mot de passe. Renvoie le nombre de secondes
     * de blocage restantes, ou 0 si l'essai est permis. L'essai est compté tout
     * de suite comme un échec : des requêtes simultanées ne contournent pas la limite.
     */
    public function reserver(string $ip, int $maintenant): int
    {
        $adresse = self::normaliser($ip);

        $this->base->exec('BEGIN IMMEDIATE');
        try {
            $this->base->prepare('DELETE FROM tentatives WHERE dernier < ?')
                       ->execute([$maintenant - self::OUBLI]);

            $requete = $this->base->prepare('SELECT echecs, bloque_jusqu FROM tentatives WHERE adresse = ?');
            $requete->execute([$adresse]);
            $ligne = $requete->fetch(PDO::FETCH_ASSOC) ?: ['echecs' => 0, 'bloque_jusqu' => 0];
            $requete->closeCursor();

            $attente = max(0, (int) $ligne['bloque_jusqu'] - $maintenant);
            if ($attente === 0) {
                $echecs = (int) $ligne['echecs'] + 1;
                $this->base->prepare(
                    'REPLACE INTO tentatives (adresse, echecs, dernier, bloque_jusqu) VALUES (?, ?, ?, ?)'
                )->execute([$adresse, $echecs, $maintenant, $maintenant + self::blocage($echecs)]);
            }
            $this->base->exec('COMMIT');
        } catch (Throwable $erreur) {
            $this->base->exec('ROLLBACK');
            throw $erreur;
        }
        return $attente;
    }

    /** À appeler après une connexion réussie. */
    public function effacer(string $ip): void
    {
        $this->base->prepare('DELETE FROM tentatives WHERE adresse = ?')
                   ->execute([self::normaliser($ip)]);
    }

    /** Durée de blocage après ce nombre d'échecs. */
    private static function blocage(int $echecs): int
    {
        if ($echecs < self::ESSAIS_LIBRES) {
            return 0;
        }
        $puissance = min($echecs - self::ESSAIS_LIBRES, 10);
        return min(self::BLOCAGE_INITIAL * 2 ** $puissance, self::BLOCAGE_MAXIMAL);
    }

    /** En IPv6, un même accès dispose de tout un bloc /64 : on ne garde que lui. */
    private static function normaliser(string $ip): string
    {
        $octets = @inet_pton($ip);
        if ($octets === false) {
            return 'inconnue';
        }
        return strlen($octets) === 16 ? bin2hex(substr($octets, 0, 8)) . '::/64' : $ip;
    }
}
