<?php

declare(strict_types=1);

// Formats et saisie des taux
verifier_egal('pourcent', "97\u{00A0}%", Format::pourcent(0.974));
verifier_egal('pourcent négatif', "\u{2212}2\u{00A0}%", Format::pourcent(-0.022));
verifier_egal('taux affiché', '21,5', Format::taux(2150));
verifier_egal('taux entier', '20', Format::taux(2000));
verifier_egal('taux saisi', 2150, Validation::taux('21,5 %'));
verifier_egal('taux à point', 2580, Validation::taux('25.80'));
verifier('taux > 100 refusé', Validation::taux('101') === null && Validation::taux('abc') === null && Validation::taux('') === null);

// Estimation URSSAF : CA arrondi à l'euro × taux, arrondi à l'euro, plus la formation
// professionnelle sur le CA total. Valeurs réelles d'une déclaration : 851 € et 176 €.
$taux = Charges::REGLAGES_INITIAUX;
verifier_egal('estimation 3 955,60 € BIC (839 + 12)', 85100, Revenu::estimationUrssaf(['bic_prestations' => 395560], $taux));
verifier_egal('estimation 823 € BIC (174 + 2)', 17600, Revenu::estimationUrssaf(['bic_prestations' => 82300], $taux));
// 839 + 256 (BNC 1 000 €) + 12 (ventes 100 €) + formation sur 5 056 € : 15
verifier_egal('estimation par activité', 83900 + 25600 + 1200 + 1500,
    Revenu::estimationUrssaf(['bic_prestations' => 395560, 'bnc' => 100000, 'bic_ventes' => 10000], $taux));
verifier_egal('sans formation professionnelle', 83900, Revenu::estimationUrssaf(['bic_prestations' => 395560], ['taux_cfp' => 0] + $taux));
verifier_egal('remboursements : pas de cotisation négative', 0, Revenu::estimationUrssaf(['bnc' => -5000], $taux));

// Base : migration, réglages repris, enregistrement et journal
$base = Database::ouvrir(':memory:', true);
$enc  = new Encaissements($base);
$ch   = new Charges($base);
$ajout = static fn (string $date, string $regime, string $categorie, int $montant) => $enc->ajouter([
    'client' => 'Zoé', 'devis' => null, 'facture' => 'F', 'date_encaissement' => $date, 'designation' => 'D',
    'categorie' => $categorie, 'regime' => $regime, 'paiement' => 'Carte', 'montant_centimes' => $montant,
]);
$ajout('2026-01-15', 'BIC', CATEGORIES[0], 30000);
$ajout('2026-02-03', 'BIC', CATEGORIES[0], 51000);
$ajout('2026-02-20', 'BNC', CATEGORIES[0], 10000);
$ajout('2026-02-21', 'BIC', CATEGORIE_VENTE, 5000);
$ajout('2026-03-09', 'BIC', CATEGORIES[0], 200000);
$ajout('2026-03-10', 'BIC', CATEGORIES[0], -20000);
$ajout('2025-12-01', 'BIC', CATEGORIES[0], 99900);

verifier_egal('sommes par mois et activité', [
    1 => ['bnc' => 0, 'bic_prestations' => 30000, 'bic_ventes' => 0],
    2 => ['bnc' => 10000, 'bic_prestations' => 51000, 'bic_ventes' => 5000],
    3 => ['bnc' => 0, 'bic_prestations' => 180000, 'bic_ventes' => 0],
], $enc->sommesParMois(2026));

$r = $ch->reglages(2026);
verifier('réglages initiaux', $r['valeurs'] === Charges::REGLAGES_INITIAUX && !$r['enregistres'] && $r['origine'] === null);

$reglages2025 = ['objectif_centimes' => 120000, 'taux_bnc' => 2460, 'taux_bic_prestations' => 2150, 'taux_bic_ventes' => 1240, 'taux_cfp' => 0, 'acompte_centimes' => 3300];
$ch->enregistrer(2025, $reglages2025, []);
$r = $ch->reglages(2026);
verifier('réglages repris de l\'année précédente', $r['valeurs'] === $reglages2025 && !$r['enregistres'] && $r['origine'] === 2025);
verifier('année antérieure : réglages initiaux', $ch->reglages(2024)['origine'] === null);

$journal = static fn (): int => (int) $base->query('SELECT COUNT(*) FROM journal_revenu')->fetchColumn();
$avant = $journal();
$ch->enregistrer(2025, $reglages2025, []);
verifier_egal('réglages inchangés : rien au journal', $avant, $journal());

$reglages2026 = ['objectif_centimes' => 150000] + $reglages2025;
$ch->enregistrer(2026, $reglages2026, [1 => ['urssaf' => 6600, 'impots' => null], 2 => ['urssaf' => null, 'impots' => null], 3 => ['urssaf' => null, 'impots' => 0]]);
verifier_egal('mois saisis (mois vide non créé)', [1 => ['urssaf' => 6600, 'impots' => null], 3 => ['urssaf' => null, 'impots' => 0]], $ch->mois(2026));
verifier('réglages 2026 enregistrés', $ch->reglages(2026)['enregistres']);

$avant = $journal();
$ch->enregistrer(2026, $reglages2026, [1 => ['urssaf' => 6600, 'impots' => null]]);
verifier_egal('mois inchangé : rien au journal', $avant, $journal());
$ch->enregistrer(2026, $reglages2026, [3 => ['urssaf' => null, 'impots' => null]]);
verifier_egal('mois vidé : supprimé et journalisé', [1 => ['urssaf' => 6600, 'impots' => null]], $ch->mois(2026));
verifier_egal('suppression au journal', 'suppression', $base->query('SELECT action FROM journal_revenu ORDER BY id DESC LIMIT 1')->fetchColumn());
verifier_refus('journal non modifiable', 'ne peut pas être modifié', static fn () => $base->exec('UPDATE journal_revenu SET cle = 1'));
verifier_refus('montant négatif refusé par la base', 'CHECK', static fn () => $ch->enregistrer(2026, $reglages2026, [4 => ['urssaf' => -1, 'impots' => null]]));
verifier_egal('refus : rien de modifié', [1 => ['urssaf' => 6600, 'impots' => null]], $ch->mois(2026));

// Calculs, au 10 mars 2026 (mars en cours)
$ch->enregistrer(2026, $reglages2026, [2 => ['urssaf' => null, 'impots' => 5000]]);
$rev = new Revenu(2026, $enc->sommesParMois(2026), $ch->reglages(2026)['valeurs'], $ch->mois(2026), new DateTimeImmutable('2026-03-10'));
verifier('mois écoulés et terminés', $rev->moisEcoules === 3 && $rev->moisTermines === 2 && $rev->anneeEnCours);
verifier('mois à venir à null', $rev->mois[4] === null && $rev->mois[12] === null);
verifier_egal('janvier : URSSAF saisie, acompte', ['ca' => 30000, 'urssaf' => 6600, 'urssafEstimee' => false, 'impots' => 3300, 'impotsParDefaut' => true, 'net' => 20100, 'enCours' => false], $rev->mois[1]);
// Février : 510 € × 21,5 % = 109,65 → 110 ; 100 € × 24,6 % = 24,6 → 25 ; 50 € × 12,4 % = 6,2 → 6
verifier_egal('février : URSSAF estimée, impôts saisis', ['ca' => 66000, 'urssaf' => 14100, 'urssafEstimee' => true, 'impots' => 5000, 'impotsParDefaut' => false, 'net' => 46900, 'enCours' => false], $rev->mois[2]);
verifier('mars en cours', $rev->mois[3]['enCours'] && $rev->mois[3]['ca'] === 180000);
verifier_egal('totaux', ['ca' => 276000, 'urssaf' => 6600 + 14100 + 38700, 'impots' => 3300 + 5000 + 3300, 'net' => 276000 - 59400 - 11600], $rev->totaux());
verifier_egal('objectif à date sur les mois terminés', (20100 + 46900) / 300000, $rev->objectifADate());
verifier_egal('taux d\'un mois', 20100 / 150000, $rev->taux(1));
verifier_egal('reste à faire', ['reste' => 1800000 - 205000, 'parMois' => 159500, 'mois' => 10], $rev->resteAFaire());
verifier_egal('mois atteints', 0, $rev->moisAtteints());

$passee = new Revenu(2025, $enc->sommesParMois(2025), $reglages2025, [], new DateTimeImmutable('2026-03-10'));
verifier('année passée : 12 mois', $passee->moisEcoules === 12 && $passee->moisTermines === 12 && $passee->resteAFaire() === null);
verifier_egal('année passée : acompte sur chaque mois', 12 * 3300, $passee->totaux()['impots']);
verifier_egal('décembre : 999 € − 215 € − 33 €', 75100, $passee->mois[12]['net']);
verifier_egal('aucun mois à l\'objectif de 1 200 €', 0, $passee->moisAtteints());
verifier_egal('un mois à l\'objectif de 700 €', 1, new Revenu(2025, $enc->sommesParMois(2025), ['objectif_centimes' => 70000] + $reglages2025, [], new DateTimeImmutable('2026-03-10'))->moisAtteints());
$sansObjectif = new Revenu(2025, [], ['objectif_centimes' => 0] + $reglages2025, [], new DateTimeImmutable('2026-03-10'));
verifier('objectif nul : pas de division', $sansObjectif->progressionAnnuelle() === null && $sansObjectif->taux(1) === null);
verifier('janvier : aucun mois terminé', new Revenu(2026, [], $reglages2026, [], new DateTimeImmutable('2026-01-05'))->objectifADate() === null);

// Formulaire
$f = Validation::charges(['objectif' => '1 500', 'acompte' => '', 'taux_bnc' => '25,8', 'taux_bic_prestations' => '21,5 %',
    'taux_bic_ventes' => '12,4', 'taux_cfp' => '0,3', 'urssaf' => [1 => '851', 2 => '', 5 => '999'], 'impots' => [1 => '33,00', 2 => '-3']], 2);
verifier_egal('formulaire : réglages', ['objectif_centimes' => 150000, 'acompte_centimes' => 0, 'taux_bnc' => 2580, 'taux_bic_prestations' => 2150, 'taux_bic_ventes' => 1240, 'taux_cfp' => 30], $f['reglages']);
verifier_egal('formulaire : mois écoulés seulement', [1 => ['urssaf' => 85100, 'impots' => 3300], 2 => ['urssaf' => null, 'impots' => -300]], $f['mois']);
verifier_egal('formulaire : montant négatif refusé', ['impots_2'], array_keys($f['erreurs']));
$f = Validation::charges(['objectif' => 'x', 'taux_bnc' => '200', 'urssaf' => 'pas une liste'], 1);
verifier('formulaire : erreurs', isset($f['erreurs']['objectif'], $f['erreurs']['taux_bnc'], $f['erreurs']['taux_bic_ventes'], $f['erreurs']['taux_cfp']) && $f['mois'][1]['urssaf'] === null);

// Migration 3 : taux de formation professionnelle par défaut et journal à jour
$migree = Database::ouvrir(':memory:', true);
$migree->exec("INSERT INTO reglages_annee (annee, objectif_centimes, taux_bnc, taux_bic_prestations, taux_bic_ventes, acompte_centimes) VALUES (2024, 1, 1, 1, 1, 0)");
verifier_egal('taux de formation par défaut', 30, (int) $migree->query('SELECT taux_cfp FROM reglages_annee')->fetchColumn());
verifier('journal avec le taux de formation', str_contains((string) $migree->query('SELECT apres FROM journal_revenu')->fetchColumn(), '"taux_cfp":30'));
