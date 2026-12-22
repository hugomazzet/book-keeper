<?php
// Contrôle des encaissements. Utilisé par la saisie, et plus tard par l'import.

declare(strict_types=1);

final class Validation
{
    private const LONGUEURS = ['client' => 150, 'devis' => 50, 'facture' => 50, 'designation' => 200];

    /**
     * @param array  $saisie         textes bruts : client, devis, facture, date_encaissement,
     *                               designation, categorie, regime, paiement, montant
     * @param string $aujourdhui     AAAA-MM-JJ : une date d'encaissement ne peut pas être future
     * @param bool   $remboursement  rend le montant négatif
     * @param bool   $signeAutorise  accepte un montant déjà négatif (import)
     *
     * @return array{valeurs: array, erreurs: array<string, string>}
     */
    public static function encaissement(
        array $saisie,
        string $aujourdhui,
        bool $remboursement = false,
        bool $signeAutorise = false,
    ): array {
        $valeurs = [];
        $erreurs = [];

        foreach (self::LONGUEURS as $champ => $maximum) {
            $valeurs[$champ] = self::texte($saisie[$champ] ?? null);
            if ($valeurs[$champ] === '' && $champ !== 'devis') {
                $erreurs[$champ] = 'Ce champ est obligatoire.';
            } elseif (mb_strlen($valeurs[$champ]) > $maximum) {
                $erreurs[$champ] = "$maximum caractères maximum.";
            }
        }
        $valeurs['devis'] = $valeurs['devis'] === '' ? null : $valeurs['devis'];

        $date = self::texte($saisie['date_encaissement'] ?? null);
        $valeurs['date_encaissement'] = $date;
        if (!self::dateValide($date)) {
            $erreurs['date_encaissement'] = 'Date invalide.';
        } elseif ($date > $aujourdhui) {
            $erreurs['date_encaissement'] = 'La date ne peut pas être dans le futur.';
        }

        foreach (['categorie' => CATEGORIES, 'regime' => REGIMES, 'paiement' => PAIEMENTS] as $champ => $liste) {
            $valeurs[$champ] = self::texte($saisie[$champ] ?? null);
            if (!in_array($valeurs[$champ], $liste, true)) {
                $erreurs[$champ] = 'Choix obligatoire.';
            }
        }

        // Seules combinaisons possibles : BIC prestation, BIC vente, BNC prestation.
        if (!isset($erreurs['regime']) && !isset($erreurs['categorie'])
            && !self::activiteValide($valeurs['regime'], $valeurs['categorie'])) {
            $erreurs['categorie'] = 'Une vente de marchandises relève toujours du BIC.';
        }

        $montant = self::montant(self::texte($saisie['montant'] ?? null));
        if ($montant === null) {
            $erreurs['montant'] = 'Montant invalide (exemple : 1234,56).';
        } elseif ($montant === 0) {
            $erreurs['montant'] = 'Le montant ne peut pas être nul.';
        } elseif ($montant < 0 && !$signeAutorise) {
            $erreurs['montant'] = 'Saisis le montant sans signe, et active « Remboursement ».';
        }
        $valeurs['montant_centimes'] = $remboursement && $montant !== null ? -$montant : $montant;

        return ['valeurs' => $valeurs, 'erreurs' => $erreurs];
    }

    /** Faux pour une vente de marchandises en BNC, qui n'existe pas (ventes = BIC uniquement). */
    public static function activiteValide(string $regime, string $categorie): bool
    {
        return !($regime === 'BNC' && $categorie === CATEGORIE_VENTE);
    }

    /**
     * Formulaire de la page Revenu net : réglages de l'année et montants payés des
     * mois écoulés. Un montant mensuel vide vaut null (estimation ou acompte).
     *
     * @return array{reglages: array<string, int>, mois: array<int, array{urssaf: ?int, impots: ?int}>,
     *               champs: array, erreurs: array<string, string>}
     */
    public static function charges(array $saisie, int $moisEcoules): array
    {
        $reglages = [];
        $erreurs  = [];
        $champs   = [];

        foreach (['objectif' => 'objectif_centimes', 'acompte' => 'acompte_centimes'] as $nom => $cle) {
            $champs[$nom]   = self::texte($saisie[$nom] ?? null);
            $reglages[$cle] = self::montant($champs[$nom] === '' ? '0' : $champs[$nom]);
            if ($reglages[$cle] === null || $reglages[$cle] < 0) {
                $erreurs[$nom] = 'Montant invalide (exemple : 1500).';
            }
        }
        foreach (['taux_bnc', 'taux_bic_prestations', 'taux_bic_ventes', 'taux_cfp'] as $nom) {
            $champs[$nom]   = self::texte($saisie[$nom] ?? null);
            $reglages[$nom] = self::taux($champs[$nom]);
            if ($reglages[$nom] === null) {
                $erreurs[$nom] = 'Taux invalide (exemple : 21,5).';
            }
        }

        $mois = [];
        foreach (['urssaf', 'impots'] as $nom) {
            $liste = is_array($saisie[$nom] ?? null) ? $saisie[$nom] : [];
            for ($n = 1; $n <= $moisEcoules; $n++) {
                $texte = self::texte($liste[$n] ?? null);
                $champs[$nom][$n]   = $texte;
                $montant            = $texte === '' ? null : self::montant($texte);
                $mois[$n][$nom]     = $montant;
                if ($texte !== '' && ($montant === null || $montant < 0)) {
                    $erreurs["{$nom}_$n"] = 'Montant invalide.';
                }
            }
        }

        return ['reglages' => $reglages, 'mois' => $mois, 'champs' => $champs, 'erreurs' => $erreurs];
    }

    /** « 21,5 », « 21,50 % » → 2150 (centièmes de point), entre 0 et 100 %. Null si illisible. */
    public static function taux(string $texte): ?int
    {
        $texte = (string) preg_replace('/[\s\x{00A0}\x{202F}%]/u', '', $texte);
        if (preg_match('/^(\d{1,3})(?:[.,](\d{1,2}))?$/D', $texte, $m) !== 1) {
            return null;
        }
        $taux = (int) $m[1] * 100 + (int) str_pad($m[2] ?? '', 2, '0');
        return $taux <= 10000 ? $taux : null;
    }

    /**
     * « 1 234,56 € », « -150,00 », « 12.5 » → centimes. Null si illisible.
     * « 1.234 » est refusé : impossible de savoir si le point sépare les milliers.
     */
    public static function montant(string $texte): ?int
    {
        $texte = (string) preg_replace('/[\s\x{00A0}\x{202F}\x{2009}€]/u', '', $texte);
        $texte = str_replace(["\u{2212}", "\u{2013}"], '-', $texte);

        if (preg_match('/^([+-]?)(\d{1,9})(?:[.,](\d{1,2}))?$/D', $texte, $m) !== 1) {
            return null;
        }
        $centimes = (int) $m[2] * 100 + (int) str_pad($m[3] ?? '', 2, '0');
        return $m[1] === '-' ? -$centimes : $centimes;
    }

    public static function dateValide(string $iso): bool
    {
        return preg_match('/^(\d{4})-(\d{2})-(\d{2})$/D', $iso, $m) === 1
            && (int) $m[1] >= 2000
            && checkdate((int) $m[2], (int) $m[3], (int) $m[1]);
    }

    /** Texte sur une ligne, sans espaces superflus ni caractères de contrôle. */
    private static function texte(mixed $valeur): string
    {
        if (!is_string($valeur)) {
            return '';
        }
        $valeur = mb_scrub($valeur, 'UTF-8');
        return trim((string) preg_replace('/[\s\p{Cc}\x{00A0}]+/u', ' ', $valeur));
    }
}
