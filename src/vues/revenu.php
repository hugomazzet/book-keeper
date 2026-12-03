<?php
/**
 * @var Revenu $revenu
 * @var array{valeurs: array<string, int>, enregistres: bool, origine: ?int} $reglages
 * @var ?string $message
 */
$annee    = $revenu->annee;
$objectif = $revenu->objectif;
$totaux   = $revenu->totaux();
$reste    = $revenu->resteAFaire();
$aDate    = $revenu->objectifADate();
$annuel   = $revenu->progressionAnnuelle();

// Barre de progression : SVG à dimensions fixes (pas de style en ligne, CSP oblige).
$jauge = static function (?float $taux): string {
    if ($taux === null) {
        return '';
    }
    return sprintf(
        '<svg class="jauge%s" viewBox="0 0 64 6" aria-hidden="true"><rect class="jauge-fond" width="64" height="6" rx="3"/>'
        . '<rect class="jauge-valeur" width="%.1f" height="6" rx="3"/></svg>',
        $taux >= 1 ? ' atteint' : '', max(0, min(1, $taux)) * 64,
    );
};
// Montant arrondi à l'euro sur téléphone (place limitée), exact au-delà
$montant = static fn (int $v): string => '<span class="sm:hidden">' . e(Format::eurosArrondis($v)) . '</span><span class="max-sm:hidden">' . e(Format::euros($v)) . '</span>';
$moisCourts = Format::MOIS_COURTS;
?>
<?php if ($message !== null): ?>
    <p role="status" class="mb-4 rounded-xl bg-accent/10 px-4 py-3 text-sm text-accent"><?= e($message) ?></p>
<?php endif ?>

<h1 class="text-2xl font-semibold tracking-tight">Revenu net <?= e($annee) ?></h1>
<p class="mt-1 text-sm text-discret">
    Chiffre d'affaires − URSSAF − impôts · objectif <?= e(Format::eurosArrondis($objectif)) ?> par mois
</p>
<?php if (!$reglages['enregistres']): ?>
    <p class="mt-3 rounded-xl bg-bic/10 px-4 py-3 text-sm text-bic">
        <?= $reglages['origine'] === null
            ? 'Objectif et taux proposés par défaut : vérifie-les dans « Saisir les montants ».'
            : 'Objectif, taux et acompte repris de ' . e($reglages['origine']) . ' : à confirmer dans « Saisir les montants ».' ?>
    </p>
<?php endif ?>

<dl class="mt-4 grid grid-cols-2 gap-3 md:grid-cols-4">
    <div class="total">
        <dt>Revenu net</dt>
        <dd class="text-lg sm:text-2xl <?= $totaux['net'] < 0 ? 'text-alerte' : '' ?>"><?= e(Format::eurosArrondis($totaux['net'])) ?></dd>
        <dd class="detail">
            <?= $revenu->moisEcoules > 0
                ? e(Format::eurosArrondis(intdiv($totaux['net'], $revenu->moisEcoules))) . ' par mois en moyenne'
                : 'Année pas commencée' ?>
        </dd>
    </div>
    <div class="total">
        <?php if ($revenu->anneeEnCours): ?>
            <dt>Objectif à date</dt>
            <dd class="text-lg sm:text-2xl"><?= $aDate === null ? '—' : e(Format::pourcent($aDate)) ?></dd>
            <dd class="detail">
                <?= $revenu->moisTermines > 0
                    ? 'Sur ' . e($revenu->moisTermines) . ' mois terminé' . ($revenu->moisTermines > 1 ? 's' : '')
                    : 'Aucun mois terminé' ?>
            </dd>
        <?php else: ?>
            <dt>Mois à l'objectif</dt>
            <dd class="text-lg sm:text-2xl"><?= e($revenu->moisAtteints()) ?> sur 12</dd>
            <dd class="detail"><?= e(Format::eurosArrondis($objectif)) ?> ou plus de revenu net</dd>
        <?php endif ?>
    </div>
    <div class="total">
        <dt>Objectif de l'année</dt>
        <dd class="text-lg sm:text-2xl <?= $annuel !== null && $annuel >= 1 ? 'text-accent' : '' ?>"><?= $annuel === null ? '—' : e(Format::pourcent($annuel)) ?></dd>
        <dd class="detail">
            <?= e(Format::eurosArrondis($totaux['net'])) ?> sur <?= e(Format::eurosArrondis(12 * $objectif)) ?>
        </dd>
    </div>
    <div class="total">
        <?php $taux = $revenu->tauxPrelevement() ?>
        <?php if ($reste !== null): ?>
            <dt>Pour finir l'année</dt>
            <?php if ($reste['reste'] === 0): ?>
                <dd class="text-lg text-accent sm:text-2xl">Atteint</dd>
                <dd class="detail">Objectif annuel dépassé</dd>
            <?php else: ?>
                <dd class="text-lg sm:text-2xl"><?= e(Format::eurosArrondis($reste['reste'])) ?></dd>
                <dd class="detail">
                    <?= $reste['mois'] > 1
                        ? 'Soit ' . e(Format::eurosArrondis($reste['parMois'])) . ' par mois d\'ici décembre'
                        : 'À faire en décembre' ?>
                </dd>
            <?php endif ?>
            <?php if ($taux !== null): ?>
                <dd class="detail">URSSAF et impôts : <?= e(Format::pourcent($taux)) ?> du CA</dd>
            <?php endif ?>
        <?php else: ?>
            <dt>Prélèvements</dt>
            <dd class="text-lg sm:text-2xl"><?= $taux === null ? '—' : e(Format::pourcent($taux)) ?></dd>
            <dd class="detail">URSSAF et impôts, en part du CA</dd>
        <?php endif ?>
    </div>
</dl>

<section class="carte-graphique mt-6">
    <div class="-mx-4 overflow-x-auto px-4 sm:-mx-5 sm:px-5">
        <table class="tableau-revenu">
            <thead>
                <tr>
                    <th scope="col" class="text-left">Mois</th>
                    <th scope="col" class="max-sm:hidden">CA</th>
                    <th scope="col">URSSAF</th>
                    <th scope="col">Impôts</th>
                    <th scope="col">Net</th>
                    <th scope="col">Objectif</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($revenu->mois as $n => $m): ?>
                    <tr class="<?= $m === null ? 'a-venir' : '' ?>">
                        <th scope="row" class="text-left font-normal">
                            <span class="sm:hidden"><?= e($moisCourts[$n]) ?></span><span class="max-sm:hidden"><?= e(ucfirst(Format::MOIS[$n])) ?></span>
                            <?php if ($m !== null && $m['enCours']): ?><span class="block text-xs text-discret">en cours</span><?php endif ?>
                        </th>
                        <?php if ($m === null): ?>
                            <td class="max-sm:hidden">—</td><td>—</td><td>—</td><td>—</td><td></td>
                        <?php else: ?>
                            <td class="max-sm:hidden <?= $m['ca'] < 0 ? 'text-alerte' : '' ?>"><?= $montant($m['ca']) ?></td>
                            <td<?= $m['urssafEstimee'] ? ' class="estime" title="Estimation : montant déclaré pas encore saisi"' : '' ?>><?= $m['urssafEstimee'] ? '≈&nbsp;' : '' ?><?= $montant($m['urssaf']) ?></td>
                            <td<?= $m['impotsParDefaut'] ? ' class="estime"' : '' ?><?= $m['impotsParDefaut'] ? ' title="Acompte de l\'année : montant prélevé pas encore saisi"' : '' ?>><?= $montant($m['impots']) ?></td>
                            <td class="font-semibold <?= $m['net'] < 0 ? 'text-alerte' : '' ?>"><?= $montant($m['net']) ?></td>
                            <td>
                                <?php $t = $revenu->taux($n) ?>
                                <span class="inline-flex items-center justify-end gap-2">
                                    <span class="max-sm:hidden"><?= $jauge($t) ?></span>
                                    <span class="w-12 text-right <?= $t !== null && $t >= 1 ? 'font-semibold text-accent' : '' ?>"><?= $t === null ? '—' : e(Format::pourcent($t)) ?></span>
                                </span>
                            </td>
                        <?php endif ?>
                    </tr>
                <?php endforeach ?>
            </tbody>
            <tfoot>
                <tr>
                    <th scope="row" class="text-left">Total</th>
                    <td class="max-sm:hidden"><?= $montant($totaux['ca']) ?></td>
                    <td><?= $montant($totaux['urssaf']) ?></td>
                    <td><?= $montant($totaux['impots']) ?></td>
                    <td class="<?= $totaux['net'] < 0 ? 'text-alerte' : '' ?>"><?= $montant($totaux['net']) ?></td>
                    <td>
                        <?php $t = $revenu->progressionAnnuelle() ?>
                        <span class="inline-flex items-center justify-end gap-2">
                            <span class="max-sm:hidden"><?= $jauge($t) ?></span>
                            <span class="w-12 text-right"><?= $t === null ? '—' : e(Format::pourcent($t)) ?></span>
                        </span>
                    </td>
                </tr>
            </tfoot>
        </table>
    </div>
    <p class="mt-3 text-xs text-discret">
        ≈ URSSAF estimée avec les taux de l'année, en attendant le montant déclaré.
        Impôts en gris : acompte de l'année, en attendant le montant prélevé.
    </p>
    <p class="mt-3 xl:hidden">
        <a href="<?= e(url('revenu-modifier', ['annee' => $annee])) ?>" class="inline-flex min-h-11 items-center gap-2 text-sm font-medium text-accent"><?= str_replace('<svg ', '<svg class="size-5" ', Icone::svg('modifier')) ?>Saisir les montants</a>
    </p>
</section>

<?php if ($revenu->moisEcoules > 0): ?>
    <?php
    $nets = $classes = $libellesCourts = $libellesInitiales = [];
    foreach ($revenu->mois as $n => $m) {
        if ($m === null) {
            continue;
        }
        $cle = Format::MOIS[$n];
        $nets[$cle]              = $m['net'];
        $classes[$cle]           = match (true) {
            $m['enCours']                => 'barre en-cours',
            $m['net'] >= $objectif       => 'barre serie-0',
            default                      => 'barre',
        };
        $libellesCourts[$cle]    = $moisCourts[$n];
        $libellesInitiales[$cle] = mb_strtoupper(mb_substr(Format::MOIS[$n], 0, 1));
    }
    $titreGraphique = "Revenu net par mois en $annee";
    ?>
    <section class="carte-graphique mt-6">
        <h2 class="font-semibold">Revenu net par mois</h2>
        <p class="text-sm text-discret">Pointillé : objectif de <?= e(Format::eurosArrondis($objectif)) ?> · en vert : objectif atteint<?= $revenu->anneeEnCours ? ' · en clair : mois en cours' : '' ?></p>
        <div class="mt-3 sm:hidden"><?= Graphique::barres($nets, $classes, $titreGraphique, 360, 240, $libellesInitiales, $objectif, '', false) ?></div>
        <div class="mt-3 max-sm:hidden"><?= Graphique::barres($nets, $classes, $titreGraphique, 760, 300, $libellesCourts, $objectif, '', true) ?></div>
    </section>
<?php endif ?>
