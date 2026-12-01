<?php
// Remplit la base de développement avec de fausses données.
//   php bin/donnees-test.php             si la base est vide
//   php bin/donnees-test.php --ecraser   repart d'une base neuve

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    exit;
}
require __DIR__ . '/../src/bootstrap.php';

// Deux protections : l'environnement ET le nom du fichier.
if (!est_dev() || basename(config('base')) !== 'dev.sqlite') {
    fwrite(STDERR, "Refusé : réservé à l'environnement 'dev' et à une base nommée dev.sqlite.\n");
    exit(1);
}

$ecraser = in_array('--ecraser', $argv, true);
$chemin  = config('base');

if ($ecraser && is_file($chemin)) {
    unlink($chemin);
}
$base = Database::connexion();
if ($base->query('SELECT COUNT(*) FROM encaissements')->fetchColumn() > 0) {
    fwrite(STDERR, "La base contient déjà des données. Ajouter --ecraser pour la recréer.\n");
    exit(1);
}

// Tirage reproductible : mêmes données à chaque lancement le même jour.
$hasard = new Random\Randomizer(new Random\Engine\Mt19937(2026));
$choix  = static fn (array $liste): mixed => $liste[$hasard->getInt(0, count($liste) - 1)];

$clients = [
    'Hélène & Marc Dupont', 'Zoé Lefèvre', "Agence L'Étincelle", 'Mairie de Saint-Égrève',
    'Camille Moreau', 'Noé Girard', 'Studio Ça & Là', 'Inès Benali', 'Garage Martin',
    'Éditions du Lac', 'Famille Nguyen', 'Restaurant Le Cèdre', 'Test <b>HTML</b> "guillemets"',
];
$encaissements = new Encaissements($base);
$aujourdhui    = new DateTimeImmutable('today');
$nombre        = 0;

$ajouter = function (array $ligne, DateTimeImmutable $date) use ($encaissements, $aujourdhui, &$nombre): void {
    if ($date > $aujourdhui) {
        return; // rien dans le futur
    }
    $encaissements->ajouter($ligne + ['date_encaissement' => $date->format('Y-m-d')]);
    $nombre++;
};

$base->beginTransaction();
$anneeFin = (int) $aujourdhui->format('Y');

for ($annee = $anneeFin - 3; $annee <= $anneeFin; $annee++) {
    for ($n = 1; $n <= 35; $n++) {
        $date    = new DateTimeImmutable("$annee-01-01")->modify('+' . $hasard->getInt(0, 364) . ' days');
        $numero  = sprintf('%d-%03d', $annee, $n);
        $commun  = [
            'client'    => $choix($clients),
            'devis'     => $hasard->getInt(1, 4) === 1 ? null : "D$numero",
            'facture'   => "F$numero",
            'categorie' => 'Prestation de service',
            'regime'    => $choix(['BNC', 'BNC', 'BIC']),
            'paiement'  => $choix(['Virement', 'Virement', 'Virement', ...PAIEMENTS]),
        ];
        $total = $hasard->getInt(8000, 220000); // en centimes

        if ($n % 3 === 0) {
            // Mariage : acompte, puis solde ou remboursement de l'acompte
            $acompte = intdiv($total * 30, 100);
            $ajouter($commun + ['designation' => "Acompte mariage $annee", 'montant_centimes' => $acompte], $date);
            if ($n % 12 === 0) {
                $ajouter(
                    ['facture' => "A$numero", 'designation' => 'Remboursement acompte', 'montant_centimes' => -$acompte] + $commun,
                    $date->modify('+10 days'),
                );
            } else {
                $ajouter(
                    ['facture' => "F$numero-S", 'designation' => 'Solde mariage', 'montant_centimes' => $total - $acompte] + $commun,
                    $date->modify('+60 days'),
                );
            }
        } else {
            $ajouter(
                $commun + ['designation' => $choix(['Séance portrait', 'Reportage entreprise', 'Pack photo']), 'montant_centimes' => $total],
                $date,
            );
        }
    }
}
// Une vente de marchandises, pour vérifier l'affichage du total « BIC ventes »
$ajouter([
    'client' => 'Zoé Lefèvre', 'devis' => null, 'facture' => 'F-TIRAGE-1', 'designation' => 'Tirage encadré',
    'categorie' => 'Vente de marchandises', 'regime' => 'BIC', 'paiement' => 'Carte', 'montant_centimes' => 12050,
], new DateTimeImmutable(($anneeFin - 1) . '-06-15'));

$base->commit();
echo "$nombre encaissements fictifs créés dans " . realpath($chemin) . "\n";
