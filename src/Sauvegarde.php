<?php
// Copie cohérente de la base, même si elle est utilisée au même moment.

declare(strict_types=1);

final class Sauvegarde
{
    /** Copie la base vers un fichier vide ou inexistant, puis contrôle la copie. */
    public static function creer(PDO $base, string $destination): void
    {
        // VACUUM INTO demande SQLite 3.27 ou plus.
        $base->prepare('VACUUM INTO ?')->execute([$destination]);

        $copie = new PDO("sqlite:$destination");
        if ($copie->query('PRAGMA integrity_check')->fetchColumn() !== 'ok') {
            throw new RuntimeException('La sauvegarde est invalide.');
        }
    }

    /** Contenu d'une sauvegarde, sans laisser de fichier sur le serveur. */
    public static function contenu(PDO $base, string $dossier): string
    {
        $fichier = tempnam($dossier, 'sauvegarde-');
        try {
            self::creer($base, $fichier);
            $contenu = file_get_contents($fichier);
        } finally {
            @unlink($fichier);
        }
        return $contenu;
    }
}
