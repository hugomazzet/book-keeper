<?php /** @var ?string $erreur  @var string $defaut */ ?>
<div class="mx-auto max-w-xl">
    <a href="<?= e(url('liste', $_SESSION['filtre'] ?? [])) ?>" class="inline-flex min-h-11 items-center text-sm text-discret hover:text-texte">← Retour à la liste</a>
    <h1 class="mt-1 text-2xl font-semibold tracking-tight">Importer un fichier CSV</h1>
    <?php if ($erreur !== null): ?>
        <p role="alert" class="mt-4 rounded-xl bg-alerte/10 px-4 py-3 text-sm text-alerte wrap-anywhere"><?= e($erreur) ?></p>
    <?php endif ?>

    <form method="post" action="<?= e(url('import')) ?>" enctype="multipart/form-data" class="carte mt-4 grid gap-5">
        <?= Csrf::champ() ?>
        <input type="hidden" name="action" value="analyser">
        <p class="text-sm text-discret">
            Dans Numbers : Fichier &gt; Exporter vers &gt; CSV. Colonnes attendues : Client, Devis, Facture,
            Encaissement, Désignation, Catégorie, Paiement, Montant. Rien n'est enregistré avant ta validation.
        </p>
        <div>
            <label for="fichier" class="etiquette">Fichier</label>
            <input id="fichier" name="fichier" type="file" accept=".csv,text/csv" required class="mt-2 block w-full text-sm file:mr-3 file:min-h-11 file:cursor-pointer file:rounded-xl file:border file:border-trait file:px-4 file:font-medium">
        </div>
        <div role="radiogroup" aria-labelledby="titre-regime">
            <span id="titre-regime" class="etiquette">Régime par défaut</span>
            <div class="mt-2 grid grid-cols-2 gap-2">
                <?php foreach (REGIMES as $regime): ?>
                    <label class="choix min-h-12"><input type="radio" name="regime_defaut" value="<?= e($regime) ?>" required class="sr-only" <?= $regime === $defaut ? 'checked' : '' ?>><?= e($regime) ?></label>
                <?php endforeach ?>
            </div>
            <p class="mt-2 text-xs text-discret">Modifiable ligne par ligne à l'étape suivante.</p>
        </div>
        <button type="submit" class="bouton">Vérifier le fichier</button>
    </form>
</div>
