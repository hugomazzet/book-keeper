<div class="carte">
    <h1 class="text-2xl font-semibold tracking-tight">Livre de recettes</h1>
    <p class="mt-2 text-discret">Le socle de l'application fonctionne.</p>
    <dl class="mt-6 grid gap-4 sm:grid-cols-3">
        <div><dt class="text-sm text-discret">PHP</dt><dd class="font-medium"><?= e(PHP_VERSION) ?></dd></div>
        <div><dt class="text-sm text-discret">SQLite</dt><dd class="font-medium"><?= e((new PDO('sqlite::memory:'))->query('SELECT sqlite_version()')->fetchColumn()) ?></dd></div>
        <div><dt class="text-sm text-discret">JavaScript</dt><dd class="font-medium" data-test-js>non chargé</dd></div>
    </dl>
</div>
