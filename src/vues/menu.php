<?php
// Panneau gauche : navigation et outils. Fixe dès 1 024 px, tiroir (popover natif)
// en dessous. Inclus par gabarit.php, seulement si l'utilisateur est connecté.

$page  = $_GET['page'] ?? 'liste';
$actif = static fn (string ...$pages): string => in_array($page, $pages, true) ? ' aria-current="true"' : '';
?>
<nav id="menu" popover class="menu" aria-label="Menu">
    <div class="mb-2 flex items-center justify-between pl-3 lg:hidden">
        <span class="font-semibold">Menu</span>
        <button type="button" popovertarget="menu" popovertargetaction="hide" aria-label="Fermer le menu" class="bouton-icone"><?= Icone::svg('fermer') ?></button>
    </div>

    <ul class="grid gap-1">
        <li><a class="menu-lien" href="<?= e(url('liste', $_SESSION['filtre'] ?? [])) ?>"<?= $actif('liste', 'saisie', 'suppression', 'import', 'impression') ?>><?= Icone::svg('liste') ?>Encaissements</a></li>
        <li><a class="menu-lien" href="<?= e(url('graphiques')) ?>"<?= $actif('graphiques') ?>><?= Icone::svg('graphique') ?>Graphiques</a></li>
        <li><a class="menu-lien" href="<?= e(url('revenu')) ?>"<?= $actif('revenu', 'revenu-modifier') ?>><?= Icone::svg('objectif') ?>Revenu net</a></li>
    </ul>

    <ul class="mt-4 grid gap-1 border-t border-trait pt-4">
        <li>
            <form method="post" action="<?= e(url('sauvegarde')) ?>">
                <?= Csrf::champ() ?>
                <button type="submit" class="menu-lien"><?= Icone::svg('sauvegarde') ?>
                    <span class="min-w-0">Sauvegarder<span class="block text-xs font-normal text-discret">Copie complète de la base</span></span>
                </button>
            </form>
        </li>
        <li><a class="menu-lien" href="<?= e(url('diagnostic')) ?>"<?= $actif('diagnostic') ?>><?= Icone::svg('diagnostic') ?>Diagnostic</a></li>
    </ul>

    <form method="post" action="<?= e(url('deconnexion')) ?>" class="mt-4 border-t border-trait pt-4">
        <?= Csrf::champ() ?>
        <button type="submit" class="menu-lien text-discret"><?= Icone::svg('deconnexion') ?>Déconnexion</button>
    </form>
</nav>
