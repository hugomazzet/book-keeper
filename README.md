# Book Keeper

Livre de recettes personnel. PHP 8.5, SQLite, Tailwind CSS v4.

## Installation locale

```sh
brew install php@8.5 && brew link --force php@8.5
cp config/config.example.php config/config.php
bin/css.sh
php -S localhost:8000 -t public
```

Depuis l'iPhone (même Wi-Fi) : `php -S 0.0.0.0:8000 -t public`, puis
`http://<IP du Mac>:8000`. L'IP s'affiche avec `ipconfig getifaddr en0`.

## Base de développement et tests

```sh
php bin/donnees-test.php            # fausses données dans data/dev.sqlite
php bin/donnees-test.php --ecraser  # repart d'une base neuve
php tests/lancer.php                # tests, sur des bases temporaires
```

## CSS

`bin/css.sh` compile une fois, `bin/css.sh --watch` recompile à chaque modification.
Le CSS compilé est versionné. La CLI Tailwind est téléchargée au premier lancement.

## Mot de passe

`php bin/mot-de-passe.php` affiche une ligne à coller dans `config/config.php`.
Changer le mot de passe ferme toutes les sessions ouvertes.

Bloqué après trop d'essais ? Attendre, ou supprimer `tentatives.sqlite` du dossier privé.

Déploiement et sauvegarde : complétés aux étapes correspondantes.
