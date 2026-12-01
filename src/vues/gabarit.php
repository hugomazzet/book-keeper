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
    <header class="border-b border-trait bg-carte">
        <div class="mx-auto flex max-w-5xl items-center justify-between px-4 py-4">
            <a href="<?= e(url('accueil')) ?>" class="text-lg font-semibold tracking-tight">Book Keeper</a>
            <?php if (est_dev()): ?>
                <span class="rounded-full bg-accent/10 px-3 py-1 text-xs font-medium text-accent">Développement</span>
            <?php endif ?>
        </div>
    </header>
    <main class="mx-auto max-w-5xl px-4 py-6">
        <?= $contenu ?>
    </main>
</body>
</html>
