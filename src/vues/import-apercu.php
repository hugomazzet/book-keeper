<?php
/**
 * @var array $import
 * @var ?string $erreur
 * @var array<int, string> $doublons
 * @var array<string, int> $conversions
 * @var int $invalides
 * @var array<string, array{nombre: int, total: int}> $parAnnee
 * @var array $choixRegimes
 * @var ?array $choixIgnorer null au premier affichage
 */
$nombre = count($import['lignes']);
$noms = ['client' => 'Client', 'devis' => 'Devis', 'facture' => 'Facture', 'date_encaissement' => 'Encaissement',
         'designation' => 'Désignation', 'categorie' => 'Catégorie', 'regime' => 'Régime', 'paiement' => 'Paiement', 'montant' => 'Montant'];
?>
<h1 class="text-2xl font-semibold tracking-tight">Vérifier l'import</h1>
<p class="mt-1 text-sm text-discret">
    <?= e($nombre) ?> ligne<?= $nombre > 1 ? 's' : '' ?> lue<?= $nombre > 1 ? 's' : '' ?>. Rien n'est encore enregistré.
    <?php if ($import['ignorees'] !== []): ?>
        Ignorée<?= count($import['ignorees']) > 1 ? 's' : '' ?> car sans client, facture ni date (total ?) : ligne <?= e(implode(', ', $import['ignorees'])) ?>.
    <?php endif ?>
</p>

<?php if ($erreur !== null || $invalides > 0): ?>
    <p role="alert" class="mt-4 rounded-xl bg-alerte/10 px-4 py-3 text-sm text-alerte">
        <?= e($erreur ?? ($invalides . ' ligne' . ($invalides > 1 ? 's invalides' : ' invalide') . ' : l\'import est bloqué. Corrige-les dans Numbers, exporte à nouveau, puis renvoie le fichier.')) ?>
    </p>
<?php endif ?>
<?php if ($doublons !== []): ?>
    <p role="status" class="mt-4 rounded-xl bg-bic/10 px-4 py-3 text-sm text-bic">
        <?= e(count($doublons)) ?> doublon<?= count($doublons) > 1 ? 's probables' : ' probable' ?> (mêmes date, client, facture et montant). Ceux déjà enregistrés sont ignorés, sauf si tu décides du contraire.
    </p>
<?php endif ?>

<?php if ($conversions !== []): ?>
    <div class="mt-4 rounded-xl bg-bic/10 px-4 py-3 text-sm text-bic">
        <p>Modes de paiement simplifiés :</p>
        <?php foreach ($conversions as $conversion => $n): ?>
            <p class="wrap-anywhere"><?= e($conversion) ?> (<?= e($n) ?> ligne<?= $n > 1 ? 's' : '' ?>)</p>
        <?php endforeach ?>
    </div>
<?php endif ?>

<?php if ($parAnnee !== []): ?>
    <section class="carte mt-4 p-4 sm:p-5">
        <h2 class="text-sm text-discret">Totaux du fichier, à comparer avec Numbers (lignes valides, doublons compris)</h2>
        <dl class="mt-2 grid gap-1">
            <?php foreach ($parAnnee as $annee => $t): ?>
                <div class="flex justify-between gap-4">
                    <dt><?= e($annee) ?> <span class="text-sm text-discret">· <?= e($t['nombre']) ?> ligne<?= $t['nombre'] > 1 ? 's' : '' ?></span></dt>
                    <dd class="font-semibold tabular-nums"><?= e(Format::euros($t['total'])) ?></dd>
                </div>
            <?php endforeach ?>
        </dl>
    </section>
<?php endif ?>

<form method="post" action="<?= e(url('import')) ?>" class="mt-6">
    <?= Csrf::champ() ?>
    <input type="hidden" name="import" value="<?= e($import['id']) ?>">

    <ul class="divide-y divide-trait overflow-hidden rounded-2xl border border-trait bg-carte">
        <?php foreach ($import['lignes'] as $i => $l): ?>
            <?php
            $v = $l['valeurs'];
            $invalide = $l['erreurs'] !== [];
            $doublon  = $doublons[$i] ?? null;
            $regime   = $choixRegimes[$i] ?? $l['regime_lu'] ?? $import['regime'];
            $ignoree  = $choixIgnorer === null ? $doublon === 'base' : isset($choixIgnorer[$i]);
            ?>
            <li class="px-4 py-3 sm:px-5 <?= $invalide ? 'bg-alerte/5' : '' ?>">
                <?php if ($invalide): ?>
                    <p class="text-sm font-medium text-alerte">Ligne <?= e($l['numero']) ?> invalide</p>
                    <ul class="mt-1 text-sm text-alerte">
                        <?php foreach ($l['erreurs'] as $champ => $message): ?>
                            <li class="wrap-anywhere"><?= e($noms[$champ]) ?> « <?= e($l['brut'][$champ] ?? '') ?> » : <?= e($message) ?></li>
                        <?php endforeach ?>
                    </ul>
                    <p class="mt-1 text-xs text-discret wrap-anywhere"><?= e(implode(' · ', array_filter($l['brut'], static fn (string $t): bool => $t !== ''))) ?></p>
                <?php else: ?>
                    <div class="flex items-start justify-between gap-4">
                        <div class="min-w-0">
                            <p class="font-medium wrap-anywhere"><?= e($v['client']) ?></p>
                            <p class="text-sm wrap-anywhere"><?= e($v['designation']) ?></p>
                            <p class="mt-1 text-xs text-discret wrap-anywhere">
                                Ligne <?= e($l['numero']) ?> · <?= e($v['facture']) ?><?= $v['devis'] !== null ? ' · devis ' . e($v['devis']) : '' ?>
                                · <?= e($v['paiement']) ?> · <?= e($v['categorie']) ?>
                            </p>
                        </div>
                        <div class="shrink-0 text-right">
                            <p class="font-semibold tabular-nums <?= $v['montant_centimes'] < 0 ? 'text-alerte' : '' ?>"><?= e(Format::euros($v['montant_centimes'])) ?></p>
                            <p class="mt-0.5 text-xs text-discret tabular-nums"><?= e(Format::date($v['date_encaissement'])) ?></p>
                        </div>
                    </div>
                    <div class="mt-2 flex flex-wrap items-center justify-between gap-x-4 gap-y-2">
                        <div role="radiogroup" aria-label="Régime, ligne <?= e($l['numero']) ?>" class="grid grid-cols-2 gap-2">
                            <?php foreach ($v['categorie'] === CATEGORIE_VENTE ? ['BIC'] : REGIMES as $r): ?>
                                <label class="choix min-h-11 w-20 text-sm"><input type="radio" name="regime[<?= e($i) ?>]" value="<?= e($r) ?>" class="sr-only" <?= $r === $regime ? 'checked' : '' ?>><?= e($r) ?></label>
                            <?php endforeach ?>
                        </div>
                        <?php if ($doublon !== null): ?>
                            <label class="flex min-h-11 cursor-pointer items-center gap-2 text-sm text-bic">
                                <input type="checkbox" name="ignorer[<?= e($i) ?>]" value="1" class="size-5 accent-accent" <?= $ignoree ? 'checked' : '' ?>>
                                <?= $doublon === 'base' ? 'Déjà enregistré : ignorer' : 'Répété dans le fichier : ignorer' ?>
                            </label>
                        <?php endif ?>
                    </div>
                <?php endif ?>
            </li>
        <?php endforeach ?>
    </ul>

    <div class="mt-6 grid gap-3 sm:grid-cols-2">
        <button type="submit" name="action" value="annuler" class="min-h-12 cursor-pointer rounded-xl border border-trait px-5 font-medium">Annuler</button>
        <?php if ($invalides === 0): ?>
            <button type="submit" name="action" value="confirmer" class="bouton max-sm:order-first">Importer</button>
        <?php endif ?>
    </div>
</form>
