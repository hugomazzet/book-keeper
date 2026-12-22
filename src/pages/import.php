<?php
// Import CSV en deux temps : envoi du fichier, puis aperçu et validation.
// Le fichier analysé reste dans la session ; l'aperçu n'envoie que les choix.

declare(strict_types=1);

$encaissements = new Encaissements(Database::connexion());
$erreur = null;
$action = $_SERVER['REQUEST_METHOD'] === 'POST' ? ($_POST['action'] ?? '') : '';

if ($action === 'annuler') {
    unset($_SESSION['import']);
    rediriger('import');
}

if ($action === 'analyser') {
    unset($_SESSION['import']);
    $fichier = $_FILES['fichier'] ?? null;
    $regime  = $_POST['regime_defaut'] ?? '';
    try {
        if (!is_array($fichier) || !is_int($fichier['error'] ?? null) || $fichier['error'] === UPLOAD_ERR_NO_FILE) {
            throw new ImportException('Choisis un fichier CSV.');
        }
        if ($fichier['error'] !== UPLOAD_ERR_OK || $fichier['size'] > CsvImport::TAILLE_MAX) {
            throw new ImportException('Le fichier n\'a pas pu être reçu, ou dépasse 1 Mo.');
        }
        if (!in_array($regime, REGIMES, true)) {
            throw new ImportException('Choisis le régime par défaut.');
        }
        $_SESSION['import'] = CsvImport::analyser((string) file_get_contents($fichier['tmp_name']), date('Y-m-d')) + [
            'id'     => bin2hex(random_bytes(16)),
            'regime' => $regime,
        ];
        rediriger('import');
    } catch (ImportException $e) {
        $erreur = $e->getMessage();
        http_response_code(422);
    }
}

$import = $_SESSION['import'] ?? null;

if ($action === 'confirmer') {
    // Déjà importé (double appui) ou remplacé par un autre fichier
    if ($import === null || ($_POST['import'] ?? '') !== $import['id']) {
        rediriger('liste', ['annee' => 'toutes']);
    }
    $regimes = is_array($_POST['regime'] ?? null) ? $_POST['regime'] : [];
    $ignorer = is_array($_POST['ignorer'] ?? null) ? $_POST['ignorer'] : [];
    $retenues = [];

    foreach ($import['lignes'] as $i => $ligne) {
        if ($ligne['erreurs'] !== []) {
            $erreur = 'Rien n\'a été importé : le fichier contient des lignes invalides.';
        } elseif (!in_array($regimes[$i] ?? null, REGIMES, true)) {
            // Formulaire tronqué ou modifié
            $erreur = 'Rien n\'a été importé : le régime de certaines lignes n\'a pas été reçu.';
        } elseif (!Validation::activiteValide($regimes[$i], $ligne['valeurs']['categorie'])) {
            $erreur = 'Rien n\'a été importé : ligne ' . $ligne['numero'] . ', une vente de marchandises relève toujours du BIC.';
        } elseif (!isset($ignorer[$i])) {
            $retenues[] = ['regime' => $regimes[$i]] + $ligne['valeurs'];
        }
    }
    if ($erreur === null && $retenues === []) {
        $erreur = 'Aucune ligne à importer : elles sont toutes ignorées.';
    }
    if ($erreur === null) {
        $encaissements->importer($retenues);
        unset($_SESSION['import']);
        $nombre = count($retenues);
        $_SESSION['message'] = $nombre . ($nombre > 1 ? ' encaissements importés' : ' encaissement importé')
            . ', total ' . Format::euros(array_sum(array_column($retenues, 'montant_centimes'))) . '.';
        $annees = array_unique(array_map(static fn (array $e): string => substr($e['date_encaissement'], 0, 4), $retenues));
        rediriger('liste', ['annee' => count($annees) === 1 ? reset($annees) : 'toutes']);
    }
    http_response_code(422);
}

if ($import === null) {
    afficher('import', ['erreur' => $erreur, 'defaut' => 'BIC'], 'Importer');
    return;
}

// Doublons probables : déjà dans la base, ou répétés dans le fichier
$connues = [];
foreach ($encaissements->lister(Filtre::depuis(['annee' => 'toutes'], [], (int) date('Y'))) as $e) {
    $connues[CsvImport::signature($e)] = true;
}
$vues = $doublons = $parAnnee = $conversions = [];
$invalides = 0;
foreach ($import['lignes'] as $i => $ligne) {
    if ($ligne['erreurs'] !== []) {
        $invalides++;
        continue;
    }
    $signature = CsvImport::signature($ligne['valeurs']);
    if (isset($connues[$signature])) {
        $doublons[$i] = 'base';
    } elseif (isset($vues[$signature])) {
        $doublons[$i] = 'fichier';
    }
    $vues[$signature] = true;
    $annee = substr($ligne['valeurs']['date_encaissement'], 0, 4);
    if (Format::sansAccents($ligne['brut']['paiement']) !== Format::sansAccents($ligne['valeurs']['paiement'])) {
        $conversion = $ligne['brut']['paiement'] . ' → ' . $ligne['valeurs']['paiement'];
        $conversions[$conversion] = ($conversions[$conversion] ?? 0) + 1;
    }
    $parAnnee[$annee]['nombre'] = ($parAnnee[$annee]['nombre'] ?? 0) + 1;
    $parAnnee[$annee]['total']  = ($parAnnee[$annee]['total'] ?? 0) + $ligne['valeurs']['montant_centimes'];
}
ksort($parAnnee);

// Lignes invalides en tête ; les clés sont conservées, elles relient les choix aux lignes.
uasort($import['lignes'], static fn (array $a, array $b): int =>
    [$a['erreurs'] === [], $a['numero']] <=> [$b['erreurs'] === [], $b['numero']]);

// Après un refus, on garde les choix déjà faits
$choixRegimes = $action === 'confirmer' && is_array($_POST['regime'] ?? null) ? $_POST['regime'] : [];
$choixIgnorer = $action === 'confirmer' ? (is_array($_POST['ignorer'] ?? null) ? $_POST['ignorer'] : []) : null;

afficher('import-apercu', [
    'import'       => $import,
    'erreur'       => $erreur,
    'doublons'     => $doublons,
    'conversions'  => $conversions,
    'invalides'    => $invalides,
    'parAnnee'     => $parAnnee,
    'choixRegimes' => $choixRegimes,
    'choixIgnorer' => $choixIgnorer,
], 'Vérifier l\'import');
