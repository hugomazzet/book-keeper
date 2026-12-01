<?php

declare(strict_types=1);

$t = 1_800_000_000;
$essais = new Tentatives(':memory:');

for ($i = 1; $i <= 5; $i++) {
    verifier_egal("essai $i permis", 0, $essais->reserver('192.0.2.1', $t));
}
verifier_egal('6e essai bloqué 60 s', 60, $essais->reserver('192.0.2.1', $t));
verifier_egal('autre adresse non bloquée', 0, $essais->reserver('192.0.2.2', $t));
verifier_egal('un essai bloqué ne prolonge pas', 1, $essais->reserver('192.0.2.1', $t + 59));
verifier_egal('permis après le délai', 0, $essais->reserver('192.0.2.1', $t + 60));
verifier_egal('délai doublé', 120, $essais->reserver('192.0.2.1', $t + 60));

// Le délai plafonne à une heure
$quand = $t + 60;
for ($i = 0; $i < 20; $i++) {
    $quand += $essais->reserver('192.0.2.1', $quand);
    $essais->reserver('192.0.2.1', $quand);
}
verifier('délai plafonné', $essais->reserver('192.0.2.1', $quand) <= 3600);

$essais->effacer('192.0.2.1');
verifier_egal('remise à zéro', 0, $essais->reserver('192.0.2.1', $quand));

// IPv6 : même bloc /64 = même compteur
for ($i = 1; $i <= 5; $i++) {
    $essais->reserver("2001:db8:1:2::$i", $t);
}
verifier('IPv6 même bloc bloqué', $essais->reserver('2001:db8:1:2:ffff::9', $t) > 0);
verifier_egal('IPv6 autre bloc permis', 0, $essais->reserver('2001:db8:1:3::1', $t));

// Oubli après 24 h
verifier_egal('oubli après 24 h', 0, $essais->reserver('2001:db8:1:2::1', $t + 86401));
