<?php
// Lance tous les fichiers tests/*Test.php :  php tests/lancer.php
// Les tests n'utilisent que des bases temporaires, jamais celle de la configuration.

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    exit;
}
require __DIR__ . '/../src/bootstrap.php';

$bilan = ['ok' => 0, 'echec' => 0];

function verifier(string $nom, bool $resultat): void
{
    global $bilan;
    $bilan[$resultat ? 'ok' : 'echec']++;
    if (!$resultat) {
        echo "ÉCHEC  $nom\n";
    }
}

function verifier_egal(string $nom, mixed $attendu, mixed $obtenu): void
{
    verifier($nom . ' (obtenu : ' . var_export($obtenu, true) . ')', $attendu === $obtenu);
}

/** Vérifie que l'action échoue avec un message contenant $extrait. */
function verifier_refus(string $nom, string $extrait, callable $action): void
{
    try {
        $action();
    } catch (Throwable $erreur) {
        verifier("$nom (message : {$erreur->getMessage()})", str_contains($erreur->getMessage(), $extrait));
        return;
    }
    verifier("$nom : aurait dû être refusé", false);
}

foreach (glob(__DIR__ . '/*Test.php') as $fichier) {
    echo basename($fichier) . "\n";
    require $fichier;
}
echo "{$bilan['ok']} vérifications réussies, {$bilan['echec']} échec(s).\n";
exit($bilan['echec'] > 0 ? 1 : 0);
