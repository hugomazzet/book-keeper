<?php
/**
 * Actions de la page Revenu net (panneau droit, voir gabarit.php).
 * @var Revenu $revenu
 * @var int[] $annees
 */
?>
<div class="grid gap-4 p-1">
    <a href="<?= e(url('revenu-modifier', ['annee' => $revenu->annee])) ?>" class="bouton bouton-ajouter w-full"><?= Icone::svg('modifier') ?>Saisir les montants</a>
    <div>
        <p class="etiquette">Année</p>
        <div class="mt-2 grid grid-cols-3 gap-2">
            <?php foreach ($annees as $a): ?>
                <a class="choix min-h-11 text-sm" href="<?= e(url('revenu', ['annee' => $a])) ?>"<?= $a === $revenu->annee ? ' aria-current="true"' : '' ?>><?= e($a) ?></a>
            <?php endforeach ?>
        </div>
    </div>
</div>
