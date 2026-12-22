<?php

declare(strict_types=1);

// Montants
$montants = [
    '1234,56' => 123456, '1 234,56 €' => 123456, "1\u{202F}234,56\u{00A0}€" => 123456, '12.5' => 1250, '0,05' => 5,
    '150' => 15000, '-150,00' => -15000, "\u{2212}3,10" => -310, '0' => 0, '+5' => 500,
    '1.234' => null, '1.234,56' => null, '1,234.56' => null, '12,345' => null, '' => null, 'abc' => null,
    ',5' => null, '5,' => null, '1e3' => null, '--5' => null, '1234567890' => null,
];
foreach ($montants as $texte => $attendu) {
    verifier_egal("montant « $texte »", $attendu, Validation::montant((string) $texte));
}
foreach ([1, 5, 99, 100, 123456, 29, 1999] as $c) {
    verifier_egal("aller-retour $c", $c, Validation::montant(Format::montantSaisi($c)));
}

// Dates
foreach (['2026-02-28' => true, '2028-02-29' => true, '2026-02-29' => false, '2026-13-01' => false, '1999-12-31' => false,
          '26-01-01' => false, "2026-01-01\n" => false, '01/02/2026' => false] as $date => $attendu) {
    verifier_egal("date $date", $attendu, Validation::dateValide($date));
}

// Encaissement complet
$saisie = [
    'client' => "  Zoé   Lefèvre\n", 'devis' => ' ', 'facture' => 'F1', 'date_encaissement' => '2026-03-01', 'designation' => 'Solde',
    'categorie' => CATEGORIES[0], 'regime' => 'BNC', 'paiement' => 'Carte', 'montant' => '150,00',
];
$erreurs = static fn (array $m, bool $r = false, bool $s = false): array => array_keys(Validation::encaissement($m + $saisie, '2026-03-01', $r, $s)['erreurs']);
$resultat = Validation::encaissement($saisie, '2026-03-01');
verifier_egal('saisie valide', [], $resultat['erreurs']);
verifier_egal('client nettoyé', 'Zoé Lefèvre', $resultat['valeurs']['client']);
verifier_egal('devis vide', null, $resultat['valeurs']['devis']);
verifier_egal('remboursement', -15000, Validation::encaissement($saisie, '2026-03-01', true)['valeurs']['montant_centimes']);
verifier_egal('date future', ['date_encaissement'], $erreurs(['date_encaissement' => '2026-03-02']));
verifier_egal('montant négatif refusé', ['montant'], $erreurs(['montant' => '-5']));
verifier_egal('négatif + remboursement refusé', ['montant'], $erreurs(['montant' => '-5'], true));
verifier_egal('montant négatif à l\'import', [], $erreurs(['montant' => '-5'], false, true));
verifier_egal('montant nul', ['montant'], $erreurs(['montant' => '0,00']));
verifier_egal('trop long', ['client'], $erreurs(['client' => str_repeat('é', 151)]));
verifier_egal('longueur maximale', [], $erreurs(['client' => str_repeat('é', 150)]));
verifier_egal('tout vide', 8, count(Validation::encaissement([], '2026-03-01')['erreurs']));
verifier_egal('tableaux', 8, count(Validation::encaissement(array_map(fn ($v) => [$v], $saisie), '2026-03-01')['erreurs']));

// Modification et suppression
$base = Database::ouvrir(':memory:', true);
$enc  = new Encaissements($base);
$valeurs = $resultat['valeurs'];
$id      = $enc->ajouter($valeurs);
$version = $enc->trouver((string) $id)['updated_at'];
$journal = static fn (): int => $base->query('SELECT COUNT(*) FROM journal')->fetchColumn();

verifier('sans changement', $enc->modifier($id, $valeurs, $version));
verifier_egal('sans changement : journal intact', 1, $journal());
verifier('modification', $enc->modifier($id, ['montant_centimes' => -500] + $valeurs, $version));
$apres = $enc->trouver((string) $id);
verifier_egal('montant modifié', -500, $apres['montant_centimes']);
verifier('updated_at change', $apres['updated_at'] !== $version);
verifier_egal('création conservée', $version, $apres['created_at']);
verifier('version périmée refusée', !$enc->modifier($id, ['client' => 'X'] + $valeurs, $version));
verifier('suppression périmée refusée', !$enc->supprimer($id, $version));
verifier('suppression', $enc->supprimer($id, $apres['updated_at']));
verifier_egal('supprimé', null, $enc->trouver((string) $id));
verifier('modifier un supprimé', !$enc->modifier($id, $valeurs, $apres['updated_at']));
verifier_egal('journal complet', 3, $journal());
foreach (['0', '-1', '1 OR 1=1', ['1'], null, '01', "1\n"] as $mauvais) {
    verifier_egal('id invalide ' . json_encode($mauvais), null, $enc->trouver($mauvais));
}

// Suggestions : dédoublonnées, plus récentes d'abord
foreach (['A' => '2026-01-01', 'B' => '2026-02-01'] as $client => $date) {
    $enc->ajouter(['client' => $client, 'date_encaissement' => $date] + $valeurs);
}
$enc->ajouter(['client' => 'A', 'date_encaissement' => '2026-03-01'] + $valeurs);
verifier_egal('suggestions', ['A', 'B'], $enc->suggestions('client'));
verifier_refus('colonne non prévue', 'Colonne non prévue', fn () => $enc->suggestions('id'));

// Filtre : retour après saisie
$f = Filtre::depuis(['annee' => '2026', 'periode' => 't1', 'client' => 'zoe'], [2026], 2026);
verifier_egal('paramètres', ['annee' => '2026', 'periode' => 't1', 'client' => 'zoe'], $f->parametres());
verifier('contient', $f->contient($valeurs));
verifier('hors période', !$f->contient(['date_encaissement' => '2026-04-01'] + $valeurs));

// Zéros de tête : « 0123 » et « 123 » sont deux factures différentes
$id = $enc->ajouter(['facture' => '123'] + $valeurs);
$enc->modifier($id, ['facture' => '0123'] + $valeurs, $enc->trouver((string) $id)['updated_at']);
verifier_egal('zéro de tête conservé', '0123', $enc->trouver((string) $id)['facture']);

// Activité : pas de vente de marchandises en BNC
$base_saisie = ['client' => 'Zoé', 'facture' => 'F1', 'date_encaissement' => '2026-03-09', 'designation' => 'D',
    'paiement' => 'Carte', 'montant' => '10'];
$activite = static fn (string $regime, string $categorie): array => array_keys(
    Validation::encaissement(['regime' => $regime, 'categorie' => $categorie] + $base_saisie, '2026-12-01')['erreurs']);
verifier_egal('BIC prestation', [], $activite('BIC', CATEGORIES[0]));
verifier_egal('BIC vente', [], $activite('BIC', CATEGORIE_VENTE));
verifier_egal('BNC prestation', [], $activite('BNC', CATEGORIES[0]));
verifier_egal('BNC vente refusée', ['categorie'], $activite('BNC', CATEGORIE_VENTE));
verifier_egal('régime absent : pas d\'erreur de combinaison en plus', ['regime'], $activite('', CATEGORIE_VENTE));
