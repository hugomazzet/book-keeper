<?php
/**
 * Version imprimable. Sur papier, seul ce contenu apparaît (voir @media print).
 * @var Filtre $filtre
 * @var array<string, array[]> $parMois
 * @var int $nombre
 * @var array<string, int> $totaux
 */
$aujourdhui = (int) date('j') . (date('j') === '1' ? 'er' : '') . ' ' . Format::MOIS[(int) date('n')] . ' ' . date('Y');
?>
<div class="mb-6 flex flex-wrap items-center justify-between gap-3 print:hidden">
    <a href="<?= e(url('liste', $filtre->parametres())) ?>" class="inline-flex min-h-11 items-center text-sm text-discret hover:text-texte">← Retour à la liste</a>
    <?php if ($nombre > 0): ?>
        <button type="button" data-imprimer class="bouton inline-flex items-center gap-2"><?= Icone::svg('imprimer') ?>Imprimer ou enregistrer en PDF</button>
    <?php endif ?>
</div>

<article class="registre">
    <header class="flex flex-wrap items-end justify-between gap-x-6 gap-y-1">
        <div>
            <h1 class="text-2xl font-semibold tracking-tight print:text-xl">Livre des recettes</h1>
            <p class="text-sm text-discret"><?= e($filtre->libelleComplet()) ?> · <?= e($nombre) ?> encaissement<?= $nombre > 1 ? 's' : '' ?></p>
        </div>
        <p class="text-sm text-discret">Édité le <?= e($aujourdhui) ?></p>
    </header>

    <?php if ($nombre === 0): ?>
        <p class="carte mt-6 text-center text-discret">Aucun encaissement pour cette sélection.</p>
    <?php else: ?>

    <div class="mt-4 overflow-x-auto print:overflow-visible">
        <table>
            <thead>
                <tr>
                    <th scope="col">Date</th>
                    <th scope="col">Client</th>
                    <th scope="col">Désignation</th>
                    <th scope="col">Facture</th>
                    <th scope="col">Paiement</th>
                    <th scope="col">Régime</th>
                    <th scope="col" class="text-right">Montant</th>
                </tr>
            </thead>
            <?php foreach ($parMois as $lignes): ?>
                <?php $sousTotal = array_sum(array_column($lignes, 'montant_centimes')) ?>
                <tbody>
                    <tr class="mois">
                        <th scope="rowgroup" colspan="6"><?= e(ucfirst(Format::moisAnnee($lignes[0]['date_encaissement']))) ?></th>
                        <td class="text-right"><?= e(Format::euros($sousTotal)) ?></td>
                    </tr>
                    <?php foreach ($lignes as $l): ?>
                        <tr>
                            <td class="whitespace-nowrap"><?= e(Format::date($l['date_encaissement'])) ?></td>
                            <td><?= e($l['client']) ?></td>
                            <td><?= e($l['designation']) ?></td>
                            <td class="whitespace-nowrap">
                                <?= e($l['facture']) ?>
                                <?php if ($l['devis'] !== null): ?><span class="block text-discret">devis <?= e($l['devis']) ?></span><?php endif ?>
                            </td>
                            <td><?= e($l['paiement']) ?></td>
                            <td class="whitespace-nowrap"><?= e($l['regime']) ?><?= $l['categorie'] === CATEGORIE_VENTE ? ' · vente' : '' ?></td>
                            <td class="text-right whitespace-nowrap"><?= e(Format::euros($l['montant_centimes'])) ?></td>
                        </tr>
                    <?php endforeach ?>
                </tbody>
            <?php endforeach ?>
        </table>
    </div>

    <table class="totaux">
        <tbody>
            <tr><th scope="row">Total BNC</th><td><?= e(Format::euros($totaux['bnc'])) ?></td></tr>
            <?php if ($totaux['bic_ventes'] !== 0): ?>
                <tr class="detail"><th scope="row">BIC prestations de services</th><td><?= e(Format::euros($totaux['bic_prestations'])) ?></td></tr>
                <tr class="detail"><th scope="row">BIC ventes de marchandises</th><td><?= e(Format::euros($totaux['bic_ventes'])) ?></td></tr>
            <?php endif ?>
            <tr><th scope="row">Total BIC</th><td><?= e(Format::euros($totaux['bic'])) ?></td></tr>
            <tr class="general"><th scope="row">Total général</th><td><?= e(Format::euros($totaux['general'])) ?></td></tr>
        </tbody>
    </table>
    <p class="mt-2 text-right text-xs text-discret">Montants encaissés, remboursements déduits.</p>
    <?php endif ?>
</article>
