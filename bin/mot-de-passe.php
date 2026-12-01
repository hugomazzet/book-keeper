<?php
// Génère le hash du mot de passe, à coller dans config/config.php.
//   php bin/mot-de-passe.php

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    exit;
}

/** Demande un texte sans l'afficher à l'écran. */
function demander(string $question): string
{
    echo $question;
    $terminal = stream_isatty(STDIN);
    if ($terminal) {
        shell_exec('stty -echo');
    }
    $saisie = rtrim((string) fgets(STDIN), "\r\n");
    if ($terminal) {
        shell_exec('stty echo');
    }
    echo "\n";
    return $saisie;
}

// Ctrl+C pendant la saisie : on réactive l'affichage avant de quitter.
if (function_exists('pcntl_async_signals')) {
    pcntl_async_signals(true);
    pcntl_signal(SIGINT, static function (): never {
        shell_exec('stty echo');
        exit(1);
    }, false);
}

$motDePasse = demander('Mot de passe (12 caractères minimum) : ');

if (mb_strlen($motDePasse, 'UTF-8') < 12) {
    fwrite(STDERR, "Trop court : 12 caractères minimum.\n");
    exit(1);
}
// bcrypt ignore tout ce qui dépasse 72 octets.
if (strlen($motDePasse) > 72) {
    fwrite(STDERR, "Trop long : 72 octets maximum.\n");
    exit(1);
}
if (!hash_equals($motDePasse, demander('Encore une fois : '))) {
    fwrite(STDERR, "Les deux saisies sont différentes.\n");
    exit(1);
}

echo "\nLigne à mettre dans config/config.php :\n\n";
echo "    'mot_de_passe_hash' => '" . password_hash($motDePasse, PASSWORD_BCRYPT) . "',\n\n";
