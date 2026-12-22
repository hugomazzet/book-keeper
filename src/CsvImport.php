<?php
// Lecture d'un fichier CSV (Numbers, Excel ou export de l'application).
// Cette classe analyse seulement : elle n'écrit jamais dans la base.

declare(strict_types=1);

final class CsvImport
{
    public const TAILLE_MAX = 1_000_000; // octets

    // Deux champs par ligne à l'aperçu : on reste sous la limite PHP de
    // 1 000 champs par formulaire (max_input_vars).
    public const LIGNES_MAX = 400;

    /** Noms de colonnes reconnus, écrits sans accent, espace ni ponctuation. */
    private const COLONNES = [
        'client'            => ['client'],
        'devis'             => ['devis', 'ndevis'],
        'facture'           => ['facture', 'nfacture'],
        'date_encaissement' => ['encaissement', 'dateencaissement', 'datedencaissement'],
        'designation'       => ['designation'],
        'categorie'         => ['categorie'],
        'regime'            => ['regime'],
        'paiement'          => ['paiement'],
        'montant'           => ['montant', 'montanteneuros', 'montanteneuro'],
    ];
    private const FACULTATIVES = ['devis', 'regime'];

    /**
     * Analyse le contenu d'un fichier.
     *
     * @return array{lignes: array[], ignorees: int[]}
     *     lignes : numero, brut (textes lus), valeurs (prêtes à insérer), erreurs, regime_lu
     *     ignorees : numéros des lignes de total (sans client, facture ni date)
     * @throws ImportException si le fichier entier est inutilisable
     */
    public static function analyser(string $contenu, string $aujourdhui): array
    {
        $rangees = self::lire($contenu, $colonnes);
        $lignes = $ignorees = [];

        foreach ($rangees as $numero => $rangee) {
            $brut = [];
            foreach ($colonnes as $champ => $position) {
                $brut[$champ] = self::nettoyer($rangee[$position] ?? '');
            }
            if (implode('', $brut) === '') {
                continue;
            }
            if ($brut['client'] . $brut['facture'] . $brut['date_encaissement'] === '') {
                $ignorees[] = $numero;
                continue;
            }
            $lignes[] = self::ligne($numero, $brut, $aujourdhui);
        }

        if ($lignes === []) {
            throw new ImportException('Le fichier ne contient aucun encaissement.');
        }
        if (count($lignes) > self::LIGNES_MAX) {
            throw new ImportException('Le fichier dépasse ' . self::LIGNES_MAX . ' lignes : importe-le en plusieurs fois.');
        }
        return ['lignes' => $lignes, 'ignorees' => $ignorees];
    }

    /** Signature servant à repérer les doublons probables. */
    public static function signature(array $e): string
    {
        return implode('|', [
            $e['date_encaissement'],
            Format::sansAccents($e['client']),
            Format::sansAccents($e['facture']),
            $e['montant_centimes'],
        ]);
    }

    private static function ligne(int $numero, array $brut, string $aujourdhui): array
    {
        $saisie = $brut;
        $saisie['date_encaissement'] = self::dateIso($brut['date_encaissement']);
        $saisie['categorie'] = self::dansListe($brut['categorie'], CATEGORIES);
        // « Virement (Banque) » → Virement. La conversion est affichée à l'aperçu.
        $paiement = (string) preg_replace('/\s*\([^()]*\)$/', '', $brut['paiement']);
        $saisie['paiement'] = self::dansListe($paiement, PAIEMENTS);

        // Régime absent : il sera choisi à l'aperçu. Présent mais inconnu : erreur.
        $regimeLu = ($brut['regime'] ?? '') === '' ? null : self::dansListe($brut['regime'], REGIMES);
        // Une vente ne peut être qu'en BIC : inutile de demander le régime à l'aperçu.
        if ($regimeLu === null && $saisie['categorie'] === CATEGORIE_VENTE) {
            $regimeLu = 'BIC';
        }
        $saisie['regime'] = $regimeLu ?? REGIMES[0];

        ['valeurs' => $valeurs, 'erreurs' => $erreurs] =
            Validation::encaissement($saisie, $aujourdhui, signeAutorise: true);

        if (isset($erreurs['date_encaissement']) && $saisie['date_encaissement'] === '') {
            $erreurs['date_encaissement'] = 'Date illisible (attendu : 07/01/2026 ou 7 janvier 2026).';
        }
        foreach (['categorie' => CATEGORIES, 'paiement' => PAIEMENTS, 'regime' => REGIMES] as $champ => $liste) {
            if (isset($erreurs[$champ]) && !in_array($saisie[$champ], $liste, true)) {
                $erreurs[$champ] = 'Valeur inconnue (attendu : ' . implode(', ', $liste) . ').';
            }
        }
        return [
            'numero'    => $numero,
            'brut'      => $brut,
            'valeurs'   => $valeurs,
            'erreurs'   => $erreurs,
            'regime_lu' => isset($erreurs['regime']) ? null : $regimeLu,
        ];
    }

    /**
     * Découpe le fichier et repère l'en-tête, qui peut suivre un titre.
     *
     * @param-out array<string, int> $colonnes position de chaque champ
     * @return array<int, string[]> rangées après l'en-tête, par numéro dans le fichier
     */
    private static function lire(string $contenu, ?array &$colonnes): array
    {
        if (str_starts_with($contenu, "\xEF\xBB\xBF")) {
            $contenu = substr($contenu, 3);
        }
        if (!mb_check_encoding($contenu, 'UTF-8') || str_contains($contenu, "\0")) {
            throw new ImportException('Le fichier doit être un CSV encodé en Unicode (UTF-8).');
        }
        $contenu = str_replace(["\r\n", "\r"], "\n", $contenu);
        $manquantes = null;

        foreach ([';', ',', "\t"] as $separateur) {
            $rangees = self::decouper($contenu, $separateur);
            foreach (array_slice($rangees, 0, 10, true) as $numero => $rangee) {
                $trouvees = self::reconnaitre($rangee);
                $absentes = array_diff(array_keys(self::COLONNES), array_keys($trouvees), self::FACULTATIVES);
                if ($absentes === []) {
                    $colonnes = $trouvees;
                    return array_filter($rangees, static fn (int $n): bool => $n > $numero, ARRAY_FILTER_USE_KEY);
                }
                // Meilleur candidat, pour un message d'erreur utile
                if (count($trouvees) >= 2 && ($manquantes === null || count($absentes) < count($manquantes))) {
                    $manquantes = $absentes;
                }
            }
        }
        throw new ImportException($manquantes === null
            ? 'Ligne d\'en-tête introuvable (Client, Facture, Encaissement, Montant…).'
            : 'Colonnes manquantes : ' . implode(', ', array_map(
                static fn (string $c): string => ucfirst(self::COLONNES[$c][0]),
                $manquantes,
            )) . '.');
    }

    /** @return array<int, string[]> rangées numérotées à partir de 1 */
    private static function decouper(string $contenu, string $separateur): array
    {
        $flux = fopen('php://temp', 'w+');
        fwrite($flux, $contenu);
        rewind($flux);
        $rangees = [];
        for ($numero = 1; ($rangee = fgetcsv($flux, null, $separateur, '"', '')) !== false; $numero++) {
            $rangees[$numero] = array_map(strval(...), $rangee);
        }
        return $rangees;
    }

    /** @return array<string, int> */
    private static function reconnaitre(array $rangee): array
    {
        $trouvees = [];
        foreach ($rangee as $position => $titre) {
            $titre = preg_replace('/[^a-z]/', '', Format::sansAccents(self::nettoyer($titre)));
            foreach (self::COLONNES as $champ => $noms) {
                if (!in_array($titre, $noms, true)) {
                    continue;
                }
                if (isset($trouvees[$champ])) {
                    throw new ImportException("La colonne « {$rangee[$position]} » apparaît deux fois.");
                }
                $trouvees[$champ] = $position;
            }
        }
        return $trouvees;
    }

    private static function nettoyer(string $texte): string
    {
        // Accents composés en un seul caractère, si l'extension intl est là
        if (class_exists(Normalizer::class)) {
            $texte = Normalizer::normalize($texte) ?: $texte;
        }
        $texte = trim((string) preg_replace('/[\s\x{00A0}\x{202F}]+/u', ' ', $texte));
        // Apostrophe de protection ajoutée par CsvExport
        return (string) preg_replace('/^\'(?=[=+\-@])/', '', $texte);
    }

    /** « 07/01/2026 », « 7 janvier 2026 » ou « 1er octobre 2026 » → AAAA-MM-JJ, sinon ''. */
    private static function dateIso(string $texte): string
    {
        if (preg_match('#^(\d{1,2})/(\d{1,2})/(\d{4})$#D', $texte, $m) === 1) {
            return sprintf('%04d-%02d-%02d', $m[3], $m[2], $m[1]);
        }
        if (preg_match('/^(\d{1,2})(?:er)? ([a-z]+) (\d{4})$/D', Format::sansAccents($texte), $m) === 1) {
            $mois = array_search($m[2], array_map(Format::sansAccents(...), Format::MOIS), true);
            return $mois === false ? '' : sprintf('%04d-%02d-%02d', $m[3], $mois, $m[1]);
        }
        return '';
    }

    /** Valeur exacte de la liste, sans tenir compte des accents ni des majuscules. */
    private static function dansListe(string $texte, array $liste): string
    {
        foreach ($liste as $valeur) {
            if (Format::sansAccents($valeur) === Format::sansAccents($texte)) {
                return $valeur;
            }
        }
        return '';
    }
}
