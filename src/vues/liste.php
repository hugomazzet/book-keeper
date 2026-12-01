<?php
/**
 * @var ?string $message
 * @var Filtre $filtre
 * @var int[] $annees
 * @var int $nombre
 * @var array<string, array[]> $parMois
 * @var array<string, int> $totaux
 */
$chevron = '<svg viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M6 8l4 4 4-4"/></svg>';
$option  = static function (string $valeur, string $libelle, string $choisie): string {
    return '<option value="' . e($valeur) . '"' . ($valeur === $choisie ? ' selected' : '') . '>' . e($libelle) . '</option>';
};
$couleur = static fn (int $centimes): string => $centimes < 0 ? 'text-alerte' : '';
?>
<?php if ($message !== null): ?>
    <p role="status" class="mb-4 rounded-xl bg-accent/10 px-4 py-3 text-sm text-accent wrap-anywhere"><?= e($message) ?></p>
<?php endif ?>

<form method="get" action="index.php" data-envoi-auto class="grid grid-cols-2 gap-3 sm:grid-cols-[9rem_13rem_1fr_auto]">
    <input type="hidden" name="page" value="liste">

    <div class="selection">
        <select name="annee" aria-label="Année" class="champ">
            <?php foreach ($annees as $annee): ?>
                <?= $option((string) $annee, (string) $annee, (string) ($filtre->annee ?? 'toutes')) ?>
            <?php endforeach ?>
            <?= $option('toutes', 'Toutes', (string) ($filtre->annee ?? 'toutes')) ?>
        </select>
        <?= $chevron ?>
    </div>

    <div class="selection">
        <select name="periode" aria-label="Période" class="champ disabled:opacity-50" <?= $filtre->annee === null ? 'disabled' : '' ?>>
            <?= $option('', 'Année entière', $filtre->periode) ?>
            <optgroup label="Trimestres">
                <?php foreach (range(1, 4) as $n): ?>
                    <?= $option("t$n", Filtre::libellePeriode("t$n"), $filtre->periode) ?>
                <?php endforeach ?>
            </optgroup>
            <optgroup label="Mois">
                <?php foreach (range(1, 12) as $n): ?>
                    <?= $option("m$n", ucfirst(Filtre::libellePeriode("m$n")), $filtre->periode) ?>
                <?php endforeach ?>
            </optgroup>
        </select>
        <?= $chevron ?>
    </div>

    <div class="col-span-2 flex gap-3 sm:col-span-2">
        <input type="search" name="client" value="<?= e($filtre->recherche) ?>" placeholder="Rechercher un client"
               aria-label="Rechercher un client" maxlength="100" autocomplete="off" autocapitalize="off"
               autocorrect="off" spellcheck="false" enterkeyhint="search" class="champ min-w-0 flex-1">
        <button type="submit" class="bouton">Filtrer</button>
    </div>
</form>

<section class="mt-6" aria-label="Totaux">
    <div class="flex items-center justify-between gap-4">
        <h1 class="text-sm text-discret wrap-anywhere">
            <?= e($filtre->libelle()) ?><?= $filtre->recherche !== '' ? ' · « ' . e($filtre->recherche) . ' »' : '' ?>
            · <?= e($nombre) ?> encaissement<?= $nombre > 1 ? 's' : '' ?>
        </h1>
        <?php if ($nombre > 0): ?>
            <a href="<?= e(url('export', $filtre->parametres())) ?>" class="inline-flex min-h-11 shrink-0 items-center text-sm font-medium text-accent hover:underline">Exporter en CSV</a>
        <?php endif ?>
    </div>
    <dl class="mt-1 grid grid-cols-2 gap-3 sm:grid-cols-3">
        <div class="total col-span-2 sm:order-last sm:col-span-1">
            <dt>Total général</dt>
            <dd class="text-2xl <?= $couleur($totaux['general']) ?>"><?= e(Format::euros($totaux['general'])) ?></dd>
        </div>
        <div class="total">
            <dt>BNC</dt>
            <dd class="text-lg sm:text-2xl <?= $couleur($totaux['bnc']) ?>"><?= e(Format::euros($totaux['bnc'])) ?></dd>
        </div>
        <div class="total">
            <dt>BIC</dt>
            <dd class="text-lg sm:text-2xl <?= $couleur($totaux['bic']) ?>"><?= e(Format::euros($totaux['bic'])) ?></dd>
            <?php if ($totaux['bic_ventes'] !== 0): ?>
                <dd class="detail">Prestations <?= e(Format::euros($totaux['bic_prestations'])) ?></dd>
                <dd class="detail">Ventes <?= e(Format::euros($totaux['bic_ventes'])) ?></dd>
            <?php elseif ($totaux['bic'] !== 0): ?>
                <dd class="detail">Prestations uniquement</dd>
            <?php endif ?>
        </div>
    </dl>
</section>

<?php if ($nombre === 0): ?>
    <p class="carte mt-6 text-center text-discret">Aucun encaissement pour cette sélection.</p>
<?php endif ?>

<?php foreach ($parMois as $lignes): ?>
    <section class="mt-8">
        <?php $sousTotal = array_sum(array_column($lignes, 'montant_centimes')) ?>
        <h2 class="flex items-baseline justify-between gap-4 px-1">
            <span class="font-semibold"><?= e(ucfirst(Format::moisAnnee($lignes[0]['date_encaissement']))) ?></span>
            <span class="text-sm tabular-nums <?= $couleur($sousTotal) ?: 'text-discret' ?>"><?= e(Format::euros($sousTotal)) ?></span>
        </h2>
        <ul class="mt-2 divide-y divide-trait overflow-hidden rounded-2xl border border-trait bg-carte">
            <?php foreach ($lignes as $l): ?>
                <?php $rembourse = $l['montant_centimes'] < 0 ?>
                <li class="<?= $rembourse ? 'bg-alerte/5' : '' ?>">
                <a href="<?= e(url('saisie', ['id' => $l['id']])) ?>" class="flex items-start justify-between gap-4 px-4 py-3 hover:bg-texte/5 sm:px-5">
                    <div class="min-w-0">
                        <p class="font-medium wrap-anywhere"><?= e($l['client']) ?></p>
                        <p class="text-sm wrap-anywhere"><?= e($l['designation']) ?></p>
                        <p class="mt-1 text-xs text-discret wrap-anywhere">
                            <?= e($l['facture']) ?><?= $l['devis'] !== null ? ' · devis ' . e($l['devis']) : '' ?>
                            · <?= e($l['paiement']) ?><?= $l['categorie'] === CATEGORIE_VENTE ? ' · ' . e($l['categorie']) : '' ?>
                        </p>
                    </div>
                    <div class="shrink-0 text-right">
                        <p class="font-semibold tabular-nums <?= $rembourse ? 'text-alerte' : '' ?>"><?= e(Format::euros($l['montant_centimes'])) ?></p>
                        <p class="mt-0.5 text-xs text-discret tabular-nums"><?= e(Format::date($l['date_encaissement'])) ?></p>
                        <p class="mt-1.5 flex flex-wrap justify-end gap-1">
                            <?php if ($rembourse): ?><span class="pastille bg-alerte/10 text-alerte">Remboursement</span><?php endif ?>
                            <span class="pastille <?= $l['regime'] === 'BIC' ? 'bg-bic/10 text-bic' : 'bg-accent/10 text-accent' ?>"><?= e($l['regime']) ?></span>
                        </p>
                    </div>
                </a>
                </li>
            <?php endforeach ?>
        </ul>
    </section>
<?php endforeach ?>

<div class="mt-10 grid justify-items-start px-1 text-sm text-discret">
    <form method="post" action="<?= e(url('sauvegarde')) ?>">
        <?= Csrf::champ() ?>
        <button type="submit" class="min-h-11 cursor-pointer hover:text-texte">Télécharger une sauvegarde</button>
    </form>
    <a href="<?= e(url('import')) ?>" class="inline-flex min-h-11 items-center hover:text-texte">Importer un CSV</a>
    <a href="<?= e(url('diagnostic')) ?>" class="inline-flex min-h-11 items-center hover:text-texte">Diagnostic</a>
</div>

<a href="<?= e(url('saisie')) ?>" class="bouton bouton-flottant">+ Ajouter</a>
