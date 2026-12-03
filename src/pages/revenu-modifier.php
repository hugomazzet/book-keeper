<?php
// Réglages d'une année (objectif, taux URSSAF, acompte) et montants réellement
// payés chaque mois. Réenvoyer le formulaire écrit les mêmes valeurs : un double
// appui est donc sans effet.

declare(strict_types=1);

$base          = Database::connexion();
$encaissements = new Encaissements($base);
$charges       = new Charges($base);
$aujourdhui    = new DateTimeImmutable('today');
$annees        = $encaissements->annees((int) $aujourdhui->format('Y'));

$annee = filter_var($_GET['annee'] ?? null, FILTER_VALIDATE_INT);
if (!in_array($annee, $annees, true)) {
    http_response_code(404);
    afficher('introuvable', titre: 'Année introuvable');
    exit;
}

$reglages = $charges->reglages($annee);
$sommes   = $encaissements->sommesParMois($annee);
// Seuls les mois écoulés se saisissent.
$moisEcoules = new Revenu($annee, [], $reglages['valeurs'], [], $aujourdhui)->moisEcoules;
$erreurs     = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    ['reglages' => $valeurs, 'mois' => $mois, 'champs' => $champs, 'erreurs' => $erreurs] =
        Validation::charges($_POST, $moisEcoules);

    if ($erreurs === []) {
        $charges->enregistrer($annee, $valeurs, $mois);
        $_SESSION['message'] = "Montants de $annee enregistrés.";
        rediriger('revenu', ['annee' => $annee]);
    }
    http_response_code(422);
} else {
    $v      = $reglages['valeurs'];
    $champs = [
        'objectif'             => Format::montantSaisi($v['objectif_centimes']),
        'acompte'              => Format::montantSaisi($v['acompte_centimes']),
        'taux_bnc'             => Format::taux($v['taux_bnc']),
        'taux_bic_prestations' => Format::taux($v['taux_bic_prestations']),
        'taux_bic_ventes'      => Format::taux($v['taux_bic_ventes']),
        'taux_cfp'             => Format::taux($v['taux_cfp']),
    ];
    $saisies = $charges->mois($annee);
    for ($n = 1; $n <= $moisEcoules; $n++) {
        foreach (['urssaf', 'impots'] as $nom) {
            $montant           = $saisies[$n][$nom] ?? null;
            $champs[$nom][$n]  = $montant === null ? '' : Format::montantSaisi($montant);
        }
    }
}

afficher('revenu-modifier', [
    'annee'       => $annee,
    'reglages'    => $reglages,
    'champs'      => $champs,
    'erreurs'     => $erreurs,
    'moisEcoules' => $moisEcoules,
    // Estimation affichée dans les champs URSSAF vides (avec les taux enregistrés)
    'estimations' => array_map(
        static fn (int $n): int => Revenu::estimationUrssaf($sommes[$n] ?? [], $reglages['valeurs']),
        array_combine(range(1, 12), range(1, 12)),
    ),
    'sommes'      => $sommes,
], "Montants $annee");
