<?php /** @var array $l  @var ?string $alerte */ ?>
<div class="carte mx-auto max-w-lg">
    <h1 class="text-2xl font-semibold tracking-tight">Supprimer cet encaissement&nbsp;?</h1>
    <?php if ($alerte !== null): ?>
        <p role="alert" class="mt-4 rounded-xl bg-alerte/10 px-4 py-3 text-sm text-alerte"><?= e($alerte) ?></p>
    <?php endif ?>

    <div class="mt-5 flex items-start justify-between gap-4 rounded-xl border border-trait px-4 py-3">
        <div class="min-w-0">
            <p class="font-medium wrap-anywhere"><?= e($l['client']) ?></p>
            <p class="text-sm wrap-anywhere"><?= e($l['designation']) ?></p>
            <p class="mt-1 text-xs text-discret wrap-anywhere"><?= e($l['facture']) ?> · <?= e($l['paiement']) ?> · <?= e($l['regime']) ?></p>
        </div>
        <div class="shrink-0 text-right">
            <p class="font-semibold tabular-nums <?= $l['montant_centimes'] < 0 ? 'text-alerte' : '' ?>"><?= e(Format::euros($l['montant_centimes'])) ?></p>
            <p class="mt-0.5 text-xs text-discret tabular-nums"><?= e(Format::date($l['date_encaissement'])) ?></p>
        </div>
    </div>
    <p class="mt-4 text-sm text-discret">La ligne disparaîtra de la liste et des totaux. Une trace restera dans le journal.</p>

    <form method="post" action="<?= e(url('suppression', ['id' => $l['id']])) ?>" class="mt-6 grid gap-3 sm:grid-cols-2">
        <?= Csrf::champ() ?>
        <input type="hidden" name="version" value="<?= e($l['updated_at']) ?>">
        <a href="<?= e(url('saisie', ['id' => $l['id']])) ?>" class="inline-flex min-h-12 items-center justify-center rounded-xl border border-trait px-5 font-medium">Annuler</a>
        <button type="submit" class="bouton bg-alerte">Supprimer</button>
    </form>
</div>
