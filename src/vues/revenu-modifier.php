<?php
/**
 * @var int $annee
 * @var array{valeurs: array<string, int>, enregistres: bool, origine: ?int} $reglages
 * @var array $champs     textes saisis (réglages, urssaf[n], impots[n])
 * @var array<string, string> $erreurs
 * @var int $moisEcoules
 * @var array<int, int> $estimations  URSSAF estimée de chaque mois
 * @var array $sommes     voir Encaissements::sommesParMois()
 */
$attributs = static fn (string $id, string $nom): string => 'id="' . $id . '" name="' . $nom . '"'
    . (isset($erreurs[$id]) ? ' aria-invalid="true" aria-describedby="erreur-' . $id . '"' : '');
$erreur = static fn (string $id): string => isset($erreurs[$id])
    ? '<p id="erreur-' . $id . '" class="mt-1 text-sm text-alerte">' . e($erreurs[$id]) . '</p>'
    : '';
// Champ de réglage avec son unité à droite
$reglage = static function (string $nom, string $libelle, string $unite, string $aide = '') use ($champs, $attributs, $erreur): string {
    return '<div><label for="' . $nom . '" class="etiquette">' . e($libelle) . '</label>'
        . '<div class="relative mt-2"><input ' . $attributs($nom, $nom) . ' value="' . e($champs[$nom]) . '" type="text" inputmode="decimal" required autocomplete="off" class="champ pr-10 tabular-nums">'
        . '<span class="absolute top-1/2 right-4 -translate-y-1/2 text-discret" aria-hidden="true">' . e($unite) . '</span></div>'
        . ($aide === '' ? '' : '<p class="mt-1 text-xs text-discret">' . e($aide) . '</p>')
        . $erreur($nom) . '</div>';
};
$acompte = Format::montantSaisi($reglages['valeurs']['acompte_centimes']);
?>
<div class="mx-auto max-w-2xl">
    <a href="<?= e(url('revenu', ['annee' => $annee])) ?>" class="inline-flex min-h-11 items-center text-sm text-discret hover:text-texte">← Revenu net <?= e($annee) ?></a>
    <h1 class="mt-1 text-2xl font-semibold tracking-tight">Montants <?= e($annee) ?></h1>

    <?php if ($erreurs !== []): ?>
        <p role="alert" class="mt-4 rounded-xl bg-alerte/10 px-4 py-3 text-sm text-alerte">Rien n'a été enregistré : vérifie les champs signalés.</p>
    <?php endif ?>

    <form method="post" action="<?= e(url('revenu-modifier', ['annee' => $annee])) ?>" class="mt-4 grid gap-6">
        <?= Csrf::champ() ?>

        <fieldset class="carte">
            <legend class="float-left w-full font-semibold">Réglages de l'année
                <?php if (!$reglages['enregistres']): ?>
                    <span class="block text-sm font-normal text-discret">
                        <?= $reglages['origine'] === null ? 'Valeurs proposées : à vérifier.' : 'Repris de ' . e($reglages['origine']) . '.' ?>
                    </span>
                <?php endif ?>
            </legend>
            <div class="clear-both grid gap-5 pt-4 sm:grid-cols-2">
            <?= $reglage('objectif', 'Objectif de revenu net par mois', '€', 'Le SMIC net tourne autour de 1 500 €.') ?>
            <?= $reglage('acompte', 'Acompte d\'impôt par mois', '€', 'Prélèvement à la source, 0 si aucun.') ?>
            <p class="text-sm text-discret sm:col-span-2">
                Taux URSSAF (voir ton compte URSSAF). Ils servent à estimer les cotisations tant que le
                montant déclaré n'est pas saisi.
            </p>
            <?= $reglage('taux_bic_prestations', 'BIC prestations', '%') ?>
            <?= $reglage('taux_bnc', 'BNC', '%') ?>
            <?= $reglage('taux_bic_ventes', 'BIC ventes', '%') ?>
            <?= $reglage('taux_cfp', 'Formation professionnelle', '%') ?>
            </div>
        </fieldset>

        <?php if ($moisEcoules > 0): ?>
            <fieldset class="carte">
                <legend class="float-left w-full font-semibold">Montants payés
                    <span class="block text-sm font-normal text-discret">
                        Laisse vide pour garder l'estimation URSSAF ou l'acompte (en gris).
                    </span>
                </legend>
                <table class="clear-both mt-4 w-full text-sm tabular-nums">
                    <thead>
                        <tr class="text-discret">
                            <th scope="col" class="py-2 text-left font-normal">Mois</th>
                            <th scope="col" class="py-2 pr-2 text-right font-normal max-sm:hidden">CA</th>
                            <th scope="col" class="px-1 py-2 text-left font-normal">URSSAF</th>
                            <th scope="col" class="py-2 pl-1 text-left font-normal">Impôts</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-trait">
                        <?php for ($n = 1; $n <= $moisEcoules; $n++): ?>
                            <?php $ca = array_sum($sommes[$n] ?? []) ?>
                            <tr>
                                <th scope="row" class="py-2 pr-2 text-left font-normal">
                                    <span class="sm:hidden"><?= e(Format::MOIS_COURTS[$n]) ?></span><span class="max-sm:hidden"><?= e(ucfirst(Format::MOIS[$n])) ?></span>
                                    <span class="block text-xs text-discret sm:hidden"><?= e(Format::eurosArrondis($ca)) ?></span>
                                </th>
                                <td class="py-2 pr-2 text-right whitespace-nowrap text-discret max-sm:hidden"><?= e(Format::euros($ca)) ?></td>
                                <?php foreach (['urssaf' => Format::montantSaisi($estimations[$n]), 'impots' => $acompte] as $nom => $defaut): ?>
                                    <td class="py-2 <?= $nom === 'urssaf' ? 'px-1' : 'pl-1' ?>">
                                        <input <?= $attributs("{$nom}_$n", "{$nom}[$n]") ?> value="<?= e($champs[$nom][$n] ?? '') ?>"
                                               type="text" inputmode="decimal" autocomplete="off" placeholder="<?= e($defaut) ?>"
                                               aria-label="<?= e(($nom === 'urssaf' ? 'URSSAF ' : 'Impôts ') . Format::MOIS[$n]) ?>"
                                               class="champ min-h-11 px-3 text-right tabular-nums placeholder:text-discret/70">
                                        <?= $erreur("{$nom}_$n") ?>
                                    </td>
                                <?php endforeach ?>
                            </tr>
                        <?php endfor ?>
                    </tbody>
                </table>
            </fieldset>
        <?php endif ?>

        <button type="submit" class="bouton">Enregistrer</button>
    </form>
</div>
