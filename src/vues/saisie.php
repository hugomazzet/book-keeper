<?php
/**
 * @var ?int $id
 * @var array $champs
 * @var array<string, string> $erreurs
 * @var ?string $alerte
 * @var string $envoi
 * @var string $aujourdhui
 * @var string[] $clients
 * @var string[] $designations
 * @var string $retour
 */
$chevron = '<svg viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M6 8l4 4 4-4"/></svg>';

// Attributs communs à un champ : nom, valeur, et lien vers son message d'erreur
$attributs = static fn (string $nom): string => 'id="' . $nom . '" name="' . $nom . '"'
    . (isset($erreurs[$nom]) ? ' aria-invalid="true" aria-describedby="erreur-' . $nom . '"' : '');
$valeur = static fn (string $nom): string => 'value="' . e($champs[$nom]) . '"';
$erreur = static fn (string $nom): string => isset($erreurs[$nom])
    ? '<p id="erreur-' . $nom . '" class="mt-1 text-sm text-alerte">' . e($erreurs[$nom]) . '</p>'
    : '';
$liste = static function (string $nom, array $options) use ($champs): string {
    $html = '';
    foreach ($options as $option) {
        $html .= '<option' . ($option === $champs[$nom] ? ' selected' : '') . '>' . e($option) . '</option>';
    }
    return $html;
};
?>
<div class="mx-auto max-w-2xl">
    <a href="<?= e($retour) ?>" class="inline-flex min-h-11 items-center text-sm text-discret hover:text-texte">← Retour à la liste</a>
    <h1 class="mt-1 text-2xl font-semibold tracking-tight"><?= $id === null ? 'Nouvel encaissement' : 'Modifier l\'encaissement' ?></h1>

    <?php if ($alerte !== null || $erreurs !== []): ?>
        <p role="alert" class="mt-4 rounded-xl bg-alerte/10 px-4 py-3 text-sm text-alerte">
            <?= e($alerte ?? 'Rien n\'a été enregistré : vérifie les champs signalés.') ?>
        </p>
    <?php endif ?>

    <form method="post" action="<?= e(url('saisie', $id === null ? [] : ['id' => $id])) ?>"
          class="carte group mt-4 grid gap-5 sm:grid-cols-2">
        <?= Csrf::champ() ?>
        <input type="hidden" name="envoi" value="<?= e($envoi) ?>">
        <input type="hidden" name="version" <?= $valeur('version') ?>>

        <div class="sm:col-span-2">
            <label for="client" class="etiquette">Client</label>
            <input <?= $attributs('client') ?> <?= $valeur('client') ?> type="text" required maxlength="150" list="clients"
                   autocomplete="off" autocapitalize="words" autocorrect="off" spellcheck="false" class="champ mt-2">
            <datalist id="clients">
                <?php foreach ($clients as $suggestion): ?><option value="<?= e($suggestion) ?>"></option><?php endforeach ?>
            </datalist>
            <?= $erreur('client') ?>
        </div>

        <div class="sm:col-span-2">
            <label for="designation" class="etiquette">Désignation</label>
            <input <?= $attributs('designation') ?> <?= $valeur('designation') ?> type="text" required maxlength="200"
                   list="designations" autocomplete="off" class="champ mt-2">
            <datalist id="designations">
                <?php foreach ($designations as $suggestion): ?><option value="<?= e($suggestion) ?>"></option><?php endforeach ?>
            </datalist>
            <?= $erreur('designation') ?>
        </div>

        <div>
            <label for="montant" class="etiquette">Montant</label>
            <div class="relative mt-2">
                <span class="absolute top-1/2 left-4 hidden -translate-y-1/2 font-semibold text-alerte group-has-[[name=remboursement]:checked]:block" aria-hidden="true">−</span>
                <input <?= $attributs('montant') ?> <?= $valeur('montant') ?> type="text" inputmode="decimal" required
                       autocomplete="off" placeholder="0,00"
                       class="champ pr-10 font-semibold tabular-nums group-has-[[name=remboursement]:checked]:pl-8 group-has-[[name=remboursement]:checked]:text-alerte">
                <span class="absolute top-1/2 right-4 -translate-y-1/2 text-discret" aria-hidden="true">€</span>
            </div>
            <?= $erreur('montant') ?>
        </div>

        <div>
            <span class="etiquette max-sm:hidden" aria-hidden="true">&nbsp;</span>
            <label class="flex min-h-12 cursor-pointer items-center justify-between gap-3 rounded-xl border border-trait px-4 has-checked:border-alerte has-checked:bg-alerte/10 sm:mt-2">
                <span>
                    <span class="block font-medium">Remboursement</span>
                    <span class="hidden text-xs text-alerte group-has-[[name=remboursement]:checked]:block">Enregistré en négatif</span>
                </span>
                <input type="checkbox" role="switch" name="remboursement" value="1" class="interrupteur" <?= $champs['remboursement'] ? 'checked' : '' ?>>
            </label>
        </div>

        <div>
            <label for="facture" class="etiquette">N° de facture ou d'avoir</label>
            <input <?= $attributs('facture') ?> <?= $valeur('facture') ?> type="text" required maxlength="50"
                   autocomplete="off" autocapitalize="characters" autocorrect="off" spellcheck="false" class="champ mt-2">
            <?= $erreur('facture') ?>
        </div>

        <div>
            <label for="devis" class="etiquette">N° de devis <span class="font-normal text-discret">(facultatif)</span></label>
            <input <?= $attributs('devis') ?> <?= $valeur('devis') ?> type="text" maxlength="50"
                   autocomplete="off" autocapitalize="characters" autocorrect="off" spellcheck="false" class="champ mt-2">
            <?= $erreur('devis') ?>
        </div>

        <div>
            <label for="date_encaissement" class="etiquette">Date d'encaissement</label>
            <input <?= $attributs('date_encaissement') ?> <?= $valeur('date_encaissement') ?> type="date" required
                   min="2000-01-01" max="<?= e($aujourdhui) ?>" class="champ mt-2">
            <?= $erreur('date_encaissement') ?>
        </div>

        <div role="radiogroup" aria-labelledby="titre-regime">
            <span id="titre-regime" class="etiquette">Régime</span>
            <div class="mt-2 grid grid-cols-2 gap-2">
                <?php foreach (REGIMES as $regime): ?>
                    <label class="choix min-h-12">
                        <input type="radio" name="regime" value="<?= e($regime) ?>" required class="sr-only" <?= $regime === $champs['regime'] ? 'checked' : '' ?>>
                        <?= e($regime) ?>
                    </label>
                <?php endforeach ?>
            </div>
            <?= $erreur('regime') ?>
        </div>

        <div>
            <label for="paiement" class="etiquette">Paiement</label>
            <div class="selection mt-2"><select <?= $attributs('paiement') ?> class="champ"><?= $liste('paiement', PAIEMENTS) ?></select><?= $chevron ?></div>
            <?= $erreur('paiement') ?>
        </div>

        <div>
            <label for="categorie" class="etiquette">Catégorie</label>
            <?php // En BNC, seule la prestation de service existe : liste bloquée (voir app.js et pages/saisie.php). ?>
            <div class="selection mt-2"><select <?= $attributs('categorie') ?> data-bnc="<?= e(CATEGORIES[0]) ?>"
                class="champ disabled:cursor-not-allowed disabled:opacity-60" <?= $champs['regime'] === 'BNC' ? 'disabled' : '' ?>><?= $liste('categorie', CATEGORIES) ?></select><?= $chevron ?></div>
            <?= $erreur('categorie') ?>
        </div>

        <button type="submit" class="bouton sm:col-span-2">Enregistrer</button>
    </form>

    <?php if ($id !== null): ?>
        <p class="mt-4 text-center">
            <a href="<?= e(url('suppression', ['id' => $id])) ?>" class="inline-flex min-h-11 items-center px-4 text-sm text-alerte hover:underline">Supprimer cet encaissement</a>
        </p>
    <?php endif ?>
</div>
