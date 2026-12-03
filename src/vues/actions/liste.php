<?php
/**
 * Actions de la liste (panneau droit, voir gabarit.php).
 * @var Filtre $filtre
 * @var int $nombre
 */
?>
<?php // Sur petit écran, le bouton flottant de la liste remplace celui-ci. ?>
<a href="<?= e(url('saisie')) ?>" class="bouton bouton-ajouter mb-4 w-full max-xl:hidden"><?= Icone::svg('plus') ?>Ajouter</a>

<ul class="grid gap-1">
    <li><a class="menu-lien" href="<?= e(url('import')) ?>"><?= Icone::svg('import') ?>Importer un CSV</a></li>
    <li>
        <?php if ($nombre > 0): ?>
            <a class="menu-lien" href="<?= e(url('export', $filtre->parametres())) ?>">
        <?php else: ?>
            <a class="menu-lien" aria-disabled="true">
        <?php endif ?>
            <?= Icone::svg('export') ?>
            <span class="min-w-0">
                Exporter en CSV
                <span class="block text-xs font-normal text-discret wrap-anywhere"><?= e($nombre > 0 ? $filtre->libelleComplet() : 'Rien à exporter') ?></span>
            </span>
        </a>
    </li>
    <li>
        <?php if ($nombre > 0): ?>
            <a class="menu-lien" href="<?= e(url('impression', $filtre->parametres())) ?>">
        <?php else: ?>
            <a class="menu-lien" aria-disabled="true">
        <?php endif ?>
            <?= Icone::svg('imprimer') ?>
            <span class="min-w-0">
                Version imprimable
                <span class="block text-xs font-normal text-discret wrap-anywhere"><?= e($nombre > 0 ? $filtre->libelleComplet() : 'Rien à imprimer') ?></span>
            </span>
        </a>
    </li>
</ul>
