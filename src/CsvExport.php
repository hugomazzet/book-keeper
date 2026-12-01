<?php
// Export CSV pour Numbers et Excel en français : point-virgule, UTF-8 avec BOM,
// dates JJ/MM/AAAA, virgule décimale.

declare(strict_types=1);

final class CsvExport
{
    /** Mêmes noms et même ordre que l'ancien fichier Numbers, plus le régime. */
    private const COLONNES = [
        'Client', 'Devis', 'Facture', 'Encaissement', 'Désignation', 'Catégorie', 'Régime', 'Paiement', 'Montant',
    ];

    /** Contenu du fichier, dans l'ordre des encaissements donnés. */
    public static function generer(array $encaissements): string
    {
        $flux = fopen('php://temp', 'w+');
        fwrite($flux, "\xEF\xBB\xBF");
        self::ligne($flux, self::COLONNES);

        foreach ($encaissements as $e) {
            self::ligne($flux, [
                self::texte($e['client']),
                self::texte($e['devis'] ?? ''),
                self::texte($e['facture']),
                Format::date($e['date_encaissement']),
                self::texte($e['designation']),
                $e['categorie'],
                $e['regime'],
                $e['paiement'],
                ($e['montant_centimes'] < 0 ? '-' : '') . Format::montantSaisi(abs($e['montant_centimes'])),
            ]);
        }

        rewind($flux);
        return (string) stream_get_contents($flux);
    }

    /** Nom du fichier selon le filtre, ex. « recettes-2026-t2-zoe.csv ». */
    public static function nomFichier(Filtre $filtre): string
    {
        $parties = ['recettes', $filtre->annee ?? 'toutes', $filtre->periode, $filtre->recherche];
        $nom     = preg_replace('/[^a-z0-9]+/', '-', Format::sansAccents(implode(' ', array_filter($parties))));
        return trim(substr((string) $nom, 0, 60), '-') . '.csv';
    }

    /** @param resource $flux */
    private static function ligne($flux, array $champs): void
    {
        fputcsv($flux, $champs, separator: ';', enclosure: '"', escape: '', eol: "\r\n");
    }

    /**
     * Un texte commençant par = + - ou @ serait exécuté comme une formule par un
     * tableur : on le fait précéder d'une apostrophe.
     */
    private static function texte(string $texte): string
    {
        return preg_match('/^[=+\-@]/', $texte) === 1 ? "'$texte" : $texte;
    }
}
