<?php /** @var ?string $erreur  @var ?string $message */ ?>
<div class="carte mx-auto mt-6 max-w-sm sm:mt-16">
    <h1 class="text-2xl font-semibold tracking-tight">Connexion</h1>

    <?php if ($erreur !== null): ?>
        <p role="alert" class="mt-4 rounded-xl bg-alerte/10 px-4 py-3 text-sm text-alerte"><?= e($erreur) ?></p>
    <?php elseif ($message !== null): ?>
        <p role="status" class="mt-4 rounded-xl bg-accent/10 px-4 py-3 text-sm text-accent"><?= e($message) ?></p>
    <?php endif ?>

    <form method="post" action="<?= e(url('connexion')) ?>" class="mt-6">
        <?= Csrf::champ() ?>
        <?php // Aide les gestionnaires de mots de passe ; ignoré par le serveur. ?>
        <input type="text" name="identifiant" value="book-keeper" autocomplete="username" hidden>

        <label for="mot_de_passe" class="text-sm font-medium">Mot de passe</label>
        <input id="mot_de_passe" name="mot_de_passe" type="password" required autofocus
               autocomplete="current-password" class="champ mt-2">

        <button type="submit" class="bouton mt-5 w-full">Se connecter</button>
    </form>
</div>
