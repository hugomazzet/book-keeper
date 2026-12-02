<?php
/**
 * @var Statistiques $stats
 * @var ?string $regime null = BNC et BIC
 * @var bool $cumul
 * @var int[] $anneesCourbes
 */
$n        = $stats->anneeEnCours;
$parAnnee = $stats->parAnnee();
$record   = $stats->record();
$jour     = (int) date('j') . (date('j') === '1' ? 'er' : '') . ' ' . Format::MOIS[(int) date('n')];

// Comparaison avec l'an dernier au même jour
$aDate     = $stats->aDate($n);
$precedent = in_array($n - 1, $stats->annees, true) ? $stats->aDate($n - 1) : null;
$evolution = $precedent !== null && $precedent > 0 ? (int) round(($aDate - $precedent) / $precedent * 100) : null;

// Barres : l'année en cours en couleur, les autres en gris
$barres = [];
foreach ($parAnnee as $annee => $total) {
    $barres[(string) $annee] = $annee === $n ? 'barre serie-0' : 'barre';
}

$series = [];
foreach ($anneesCourbes as $annee) {
    $series[$annee] = $cumul ? $stats->cumul($annee) : $stats->parMois($annee);
}
$titreCourbes = $cumul ? 'Cumul depuis le 1er janvier' : 'Chiffre d\'affaires par mois';
$repere       = $cumul || $record === null ? null : $record['montant'];
?>
<h1 class="text-2xl font-semibold tracking-tight">Graphiques</h1>
<p class="mt-1 text-sm text-discret">
    <?= $regime === null ? 'BNC et BIC' : e($regime) . ' uniquement' ?> · remboursements déduits
</p>

<?php if ($stats->vide()): ?>
    <p class="carte mt-6 text-center text-discret">Aucun encaissement<?= $regime === null ? '' : ' ' . e($regime) ?> pour l'instant.</p>
<?php else: ?>

<dl class="mt-4 grid grid-cols-2 gap-3 sm:grid-cols-3">
    <div class="total col-span-2 sm:col-span-1">
        <dt><?= e($n) ?> au <?= e($jour) ?></dt>
        <dd class="text-2xl"><?= e(Format::euros($aDate)) ?></dd>
        <?php if ($evolution !== null): ?>
            <dd class="detail">
                <span class="font-semibold <?= $evolution < 0 ? 'text-alerte' : 'text-accent' ?>"><?= e(($evolution > 0 ? '+' : ($evolution < 0 ? "\u{2212}" : '')) . abs($evolution)) ?>&nbsp;%</span>
                par rapport au <?= e($jour) ?> <?= e($n - 1) ?> (<?= e(Format::eurosArrondis($precedent)) ?>)
            </dd>
        <?php endif ?>
    </div>
    <div class="total">
        <dt>Moyenne par mois</dt>
        <dd class="text-lg sm:text-2xl"><?= e(Format::eurosArrondis($stats->moyenneMensuelle($n))) ?></dd>
        <dd class="detail"><?= e($n) ?>, sur <?= e($stats->moisEnCours) ?> mois</dd>
    </div>
    <div class="total">
        <dt>Meilleur mois</dt>
        <?php if ($record !== null): ?>
            <dd class="text-lg sm:text-2xl"><?= e(Format::eurosArrondis($record['montant'])) ?></dd>
            <dd class="detail"><?= e(ucfirst(Format::MOIS[$record['mois']]) . ' ' . $record['annee']) ?></dd>
        <?php else: ?>
            <dd class="text-lg sm:text-2xl">—</dd>
        <?php endif ?>
    </div>
</dl>

<section class="carte-graphique mt-6">
    <h2 class="font-semibold">Chiffre d'affaires par année</h2>
    <p class="text-sm text-discret"><?= e($n) ?> : année en cours, au <?= e($jour) ?></p>
    <div class="mt-3 sm:hidden"><?= Graphique::barres(array_combine(array_map(strval(...), array_keys($parAnnee)), $parAnnee), $barres, 'Chiffre d\'affaires par année', 360, 220) ?></div>
    <div class="mt-3 max-sm:hidden"><?= Graphique::barres(array_combine(array_map(strval(...), array_keys($parAnnee)), $parAnnee), $barres, 'Chiffre d\'affaires par année', 760, 260) ?></div>
</section>

<section class="carte-graphique mt-6">
    <h2 class="font-semibold"><?= e($titreCourbes) ?></h2>
    <p class="text-sm text-discret">En pointillé : <?= e(Format::MOIS[$stats->moisEnCours]) ?>, mois en cours</p>
    <ul class="mt-1 flex flex-wrap gap-x-4 gap-y-1 text-sm text-discret" aria-label="Légende">
        <?php foreach (array_reverse($anneesCourbes) as $rang => $annee): ?>
            <li class="flex items-center gap-2"><span class="legende legende-<?= e($rang) ?>"></span><?= e($annee) ?></li>
        <?php endforeach ?>
    </ul>
    <div class="mt-3 sm:hidden"><?= Graphique::courbes($series, $titreCourbes, $repere, 'Record', 360, 240, $stats->moisEnCours) ?></div>
    <div class="mt-3 max-sm:hidden"><?= Graphique::courbes($series, $titreCourbes, $repere, 'Record', 760, 300, $stats->moisEnCours) ?></div>
</section>

<?php
$colonnes = array_reverse($anneesCourbes); // la plus récente d'abord : visible sans défiler sur iPhone
// Montant arrondi à l'euro sur téléphone (place limitée), exact au-delà
$montant = static fn (int $v): string => '<span class="sm:hidden">' . e(Format::eurosArrondis($v)) . '</span><span class="max-sm:hidden">' . e(Format::euros($v)) . '</span>';
?>
<details class="carte-graphique group mt-6">
    <summary class="flex min-h-11 cursor-pointer list-none items-center justify-between gap-4 font-semibold">
        <span>Montants par mois <span class="block text-sm font-normal text-discret">Meilleur montant de chaque mois en vert<span class="sm:hidden">, arrondi à l'euro</span></span></span>
        <svg viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true" class="size-5 text-discret transition-transform group-open:rotate-180"><path d="M6 8l4 4 4-4"/></svg>
    </summary>
    <div class="-mx-4 mt-2 overflow-x-auto px-4">
        <table class="w-full text-[0.8125rem] tabular-nums sm:text-sm">
            <thead>
                <tr class="text-discret">
                    <th scope="col" class="py-2 text-left font-normal">Mois</th>
                    <?php foreach ($colonnes as $annee): ?>
                        <th scope="col" class="py-2 pl-1 text-right font-normal sm:pl-4"><span class="px-2"><?= e($annee) ?></span></th>
                    <?php endforeach ?>
                </tr>
            </thead>
            <tbody class="divide-y divide-trait">
                <?php $mois = array_map($stats->parMois(...), array_combine($anneesCourbes, $anneesCourbes)) ?>
                <?php foreach (range(1, 12) as $m): ?>
                    <?php
                    // Meilleur montant du mois parmi les années affichées (ex aequo compris)
                    $valeurs = array_filter(array_column($mois, $m), is_int(...));
                    $meilleur = count($valeurs) > 1 && max($valeurs) > 0 ? max($valeurs) : null;
                    ?>
                    <tr>
                        <th scope="row" class="py-2 text-left font-normal"><span class="sm:hidden"><?= e(Format::MOIS_COURTS[$m]) ?></span><span class="max-sm:hidden"><?= e(ucfirst(Format::MOIS[$m])) ?></span></th>
                        <?php foreach ($colonnes as $annee): ?>
                            <?php $v = $mois[$annee][$m] ?>
                            <td class="py-1.5 pl-1 text-right whitespace-nowrap <?= $v === null ? 'text-discret' : ($v < 0 ? 'text-alerte' : '') ?>">
                                <?php if ($v !== null && $v === $meilleur): ?>
                                    <span class="meilleur" title="Meilleur <?= e(Format::MOIS[$m]) ?> des années affichées"><?= $montant($v) ?></span>
                                <?php else: ?>
                                    <span class="px-2"><?= $v === null ? '—' : $montant($v) ?></span>
                                <?php endif ?>
                            </td>
                        <?php endforeach ?>
                    </tr>
                <?php endforeach ?>
            </tbody>
            <tfoot>
                <tr class="border-t-2 border-trait font-semibold">
                    <th scope="row" class="py-2 text-left">Total</th>
                    <?php foreach ($colonnes as $annee): ?>
                        <td class="py-2 pl-1 text-right whitespace-nowrap"><span class="px-2"><?= $montant($parAnnee[$annee]) ?></span></td>
                    <?php endforeach ?>
                </tr>
            </tfoot>
        </table>
    </div>
</details>
<?php endif ?>
