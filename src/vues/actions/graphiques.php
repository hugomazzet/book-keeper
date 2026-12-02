<?php
/**
 * Choix d'affichage des graphiques (panneau droit, voir gabarit.php).
 * @var ?string $regime
 * @var bool $cumul
 */
$parametres = array_filter(['courbe' => $cumul ? 'cumul' : null, 'regime' => $regime]);
$lien = static function (array $changement, bool $actif, string $libelle) use ($parametres): string {
    return '<a class="choix min-h-11 text-sm" href="' . e(url('graphiques', array_filter($changement + $parametres))) . '"'
         . ($actif ? ' aria-current="true"' : '') . '>' . e($libelle) . '</a>';
};
?>
<div class="grid gap-4 p-1">
    <div>
        <p class="etiquette">Régime</p>
        <div class="mt-2 grid grid-cols-3 gap-2">
            <?= $lien(['regime' => ''], $regime === null, 'Tout') ?>
            <?php foreach (REGIMES as $r): ?>
                <?= $lien(['regime' => $r], $regime === $r, $r) ?>
            <?php endforeach ?>
        </div>
    </div>
    <div>
        <p class="etiquette">Courbes</p>
        <div class="mt-2 grid grid-cols-2 gap-2">
            <?= $lien(['courbe' => ''], !$cumul, 'Mensuel') ?>
            <?= $lien(['courbe' => 'cumul'], $cumul, 'Cumulé') ?>
        </div>
    </div>
</div>
