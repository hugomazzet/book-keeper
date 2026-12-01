<?php /** @var array $controles */ ?>
<a href="<?= e(url('liste', $_SESSION['filtre'] ?? [])) ?>" class="inline-flex min-h-11 items-center text-sm text-discret hover:text-texte">← Retour à la liste</a>
<h1 class="mt-1 text-2xl font-semibold tracking-tight">Diagnostic</h1>
<ul class="mt-4 divide-y divide-trait overflow-hidden rounded-2xl border border-trait bg-carte">
    <?php foreach ($controles as $c): ?>
        <li class="flex items-start justify-between gap-4 px-4 py-3 sm:px-5">
            <div class="min-w-0">
                <p class="font-medium"><?= e($c['nom']) ?></p>
                <p class="text-sm text-discret wrap-anywhere"><?= e($c['detail']) ?></p>
            </div>
            <span class="pastille shrink-0 <?= match ($c['ok']) { true => 'bg-accent/10 text-accent', false => 'bg-alerte/10 text-alerte', null => 'bg-texte/5 text-discret' } ?>"><?= match ($c['ok']) { true => 'OK', false => 'À voir', null => 'Info' } ?></span>
        </li>
    <?php endforeach ?>
</ul>
