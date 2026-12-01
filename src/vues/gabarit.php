<?php /** @var string $contenu HTML déjà échappé par la vue  @var string $titre */ ?>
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
<body>
    <header class="sticky top-0 z-10 border-b border-trait bg-carte">
        <div class="mx-auto flex max-w-5xl items-center justify-between gap-3 px-4 py-2">
            <a href="<?= e(url('liste')) ?>" class="text-lg font-semibold tracking-tight whitespace-nowrap">Book Keeper</a>
            <div class="flex items-center gap-2 sm:gap-3">
                <?php if (est_dev()): ?>
                    <span class="rounded-full bg-accent/10 px-3 py-1 text-xs font-medium text-accent">Dev</span>
                <?php endif ?>
                <?php if (Auth::connecte()): ?>
                    <form method="post" action="<?= e(url('deconnexion')) ?>">
                        <?= Csrf::champ() ?>
                        <button type="submit" aria-label="Déconnexion" title="Déconnexion"
                                class="inline-flex min-h-11 min-w-11 cursor-pointer items-center justify-center text-sm text-discret hover:text-texte">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" class="size-5 sm:hidden"><path d="M9 4H5v16h4M15 8l4 4-4 4M19 12H9"/></svg>
                            <span class="max-sm:hidden">Déconnexion</span>
                        </button>
                    </form>
                    <?php // Masqué pendant une saisie, pour ne pas la perdre d'un appui. ?>
                    <?php if (($_GET['page'] ?? '') !== 'saisie'): ?>
                        <a href="<?= e(url('saisie')) ?>" class="bouton inline-flex min-h-11 items-center px-4 whitespace-nowrap">+ Ajouter</a>
                    <?php endif ?>
                <?php endif ?>
            </div>
        </div>
    </header>
    <main class="mx-auto max-w-5xl px-4 py-6">
        <?= $contenu ?>
    </main>
</body>
</html>
