<?php /** @var string $contenu HTML déjà échappé par la vue  @var string $titre  @var string $actions HTML, '' si la vue n'en a pas */ ?>
<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="robots" content="noindex, nofollow">
    <meta name="color-scheme" content="light dark">
    <title><?= e($titre !== '' ? "$titre · Book Keeper" : 'Book Keeper') ?></title>
    <link rel="stylesheet" href="<?= e(asset('app.css')) ?>">
    <script src="<?= e(asset('app.js')) ?>" defer></script>
</head>
<?php $cadre = 'mx-auto max-w-5xl' . (Auth::connecte() ? ' lg:max-w-360' : '') ?>
<body>
    <header class="print:hidden border-b border-trait bg-carte">
        <div class="<?= $cadre ?> flex min-h-16 items-center justify-between px-4 py-2">
            <div class="flex items-center gap-1">
                <?php if (Auth::connecte()): ?>
                    <button type="button" popovertarget="menu" aria-label="Ouvrir le menu" class="bouton-icone -ml-2.5 lg:hidden"><?= Icone::svg('burger') ?></button>
                <?php endif ?>
                <a href="<?= e(url('liste')) ?>" class="text-lg font-semibold tracking-tight whitespace-nowrap">Book Keeper</a>
            </div>
            <div class="flex items-center gap-2">
                <?php if (est_dev()): ?>
                    <span class="rounded-full bg-accent/10 px-3 py-1 text-xs font-medium text-accent"><span class="sm:hidden">Dev</span><span class="max-sm:hidden">Développement</span></span>
                <?php endif ?>
                <?php if ($actions !== ''): ?>
                    <button type="button" popovertarget="actions" aria-label="Actions" class="bouton-icone -mr-2.5 xl:hidden"><?= Icone::svg('points') ?></button>
                <?php endif ?>
            </div>
        </div>
    </header>
    <div class="<?= $cadre ?> <?= Auth::connecte() ? 'lg:flex' : '' ?>">
        <?php if (Auth::connecte()) { require __DIR__ . '/menu.php'; } ?>
        <main class="mx-auto min-w-0 max-w-5xl flex-1 px-4 pt-6 pb-28 print:max-w-none print:p-0">
            <?= $contenu ?>
        </main>
        <?php if ($actions !== ''): ?>
            <aside id="actions" popover class="actions" aria-label="Actions"><?= $actions ?></aside>
        <?php elseif (Auth::connecte()): ?>
            <?php // Colonne vide de la largeur du panneau droit : le contenu reste centré. ?>
            <div class="hidden w-64 shrink-0 xl:block print:hidden"></div>
        <?php endif ?>
    </div>
</body>
</html>
