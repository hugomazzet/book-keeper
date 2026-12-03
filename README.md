# Book Keeper

Livre de recettes personnel. PHP 8.5, SQLite, Tailwind CSS v4.

| Dossier | Contenu |
|---|---|
| `public/` | seul dossier exposé au web |
| `src/` | code PHP (`pages/` : un contrôleur par écran, `vues/` : le HTML) |
| `config/` | `config.example.php` (modèle) et `config.php` (réel, ignoré par Git) |
| `data/` | base de développement, ignorée par Git |
| `tailwind/` | source CSS |
| `bin/` | scripts utilitaires |
| `tests/` | tests automatiques |
| `deploiement/` | solution de repli pour l'hébergement |

## Installation locale

```sh
brew install php@8.5 && brew link --force php@8.5
cp config/config.example.php config/config.php
php bin/mot-de-passe.php              # coller la ligne affichée dans config/config.php
php bin/donnees-test.php              # fausses données
php -S localhost:8000 -t public
```

Depuis l'iPhone (même Wi-Fi) : `php -S 0.0.0.0:8000 -t public`, puis `http://<IP du Mac>:8000`.
L'IP s'affiche avec `ipconfig getifaddr en0`. En local il n'y a pas de HTTPS : utiliser un mot
de passe différent de celui de la production.

## Commandes utiles

```sh
php tests/lancer.php                  # tests, sur des bases temporaires
php bin/donnees-test.php --ecraser    # recrée la base locale avec de fausses données
rm data/dev.sqlite                    # base locale vide, recréée à la visite suivante
bin/css.sh                            # compile le CSS (--watch : en continu)
bin/paquet.sh                         # prépare dist/, à envoyer par FTP
```

Le CSS compilé est versionné. La CLI Tailwind est téléchargée au premier lancement de `bin/css.sh`.

## Mot de passe

`php bin/mot-de-passe.php` affiche une ligne à mettre dans `config/config.php`.
Changer le mot de passe ferme toutes les sessions ouvertes.

Bloqué après trop d'essais ? Attendre, ou supprimer `tentatives.sqlite` du dossier privé.

## Première mise en ligne (Hostinger)

Disposition visée, où `uXXX` est l'identifiant du compte :

```
/home/uXXX/
├── domains/<sous-domaine>/
│   ├── public_html/     ← contenu de dist/public_html (seul dossier web)
│   ├── src/             ← dist/src
│   ├── config/          ← dist/config, plus config.php créé à la main
│   └── bin/             ← dist/bin
└── book-keeper-donnees/ ← base, sessions, journal d'erreurs
```

1. **hPanel** : créer le sous-domaine comme **site indépendant** (PHP/HTML vide), vérifier que
   PHP 8.5 est choisi pour ce site et que le certificat SSL est actif. Noter le chemin exact.
2. **Dossier de données** : créer `book-keeper-donnees` (droits 700) avec le gestionnaire de
   fichiers de hPanel, ou par FTP si le compte permet de remonter jusque-là.
3. **Configuration** : copier `config/config.example.php` sous un autre nom, hors du projet, et
   la remplir :
   - `environnement` : `'prod'`
   - `base` : `'/home/uXXX/book-keeper-donnees/recettes.sqlite'`
   - `creer_base` : `false` si la base est envoyée depuis le Mac (point 5), `true` pour partir
     d'un livre vide (première visite seulement, puis remettre `false`)
   - `dossier_prive` : `'/home/uXXX/book-keeper-donnees'`
   - `mot_de_passe_hash` : un nouveau mot de passe, généré sur le Mac
4. **Paquet** : `bin/paquet.sh`. Pour reprendre les données du Mac, en faire une copie propre :
   `php bin/sauvegarde.php ../book-keeper-envoi/recettes.sqlite` (ne plus rien saisir en local
   avant l'envoi).
5. **Envoi** : respecter la disposition ci-dessus, en affichant les fichiers cachés dans le client
   FTP (`.htaccess` et `.user.ini` sont indispensables). Choisir FTPS ou SFTP, ou le gestionnaire
   de fichiers de hPanel : jamais de FTP en clair pour la base, qui contient les noms des clients.
   Envoyer la configuration sous le nom `config/config.php` et la base dans `book-keeper-donnees/`
   (droits 600). Supprimer la page d'accueil par défaut de Hostinger si elle est dans `public_html/`.
   Effacer ensuite les copies locales de la configuration et de la base.
6. **Première visite** : se connecter. Si la base a été créée vide, remettre `creer_base` à `false`
   dans le `config.php` du serveur.
7. **Contrôles** : ouvrir « Diagnostic », dans le menu. Tout doit être « OK ». Vérifier que
   l'adresse IP affichée est bien la sienne, sinon le blocage des tentatives porterait sur tout
   le monde à la fois.
8. **Blocages** : ces adresses doivent donner une erreur 403 ou 404 :
   `/.htaccess`, `/.user.ini`, `/config/config.php`, `/src/Auth.php`. Et `http://` doit renvoyer
   vers `https://`.
9. **Données** : comparer les totaux par année à ceux du Mac (ou importer l'historique si la base
   est partie vide), puis télécharger une première sauvegarde. À partir de là, la base en ligne
   est la seule référence : ne plus jamais y envoyer la base du Mac.

### Si ça ne marche pas

- **Page d'erreur juste après l'envoi** : lire `erreurs.log` dans le dossier de données, ou le
  journal d'erreurs PHP de hPanel.
- **Dossier de données inaccessible** (restriction `open_basedir`) : le placer dans
  `domains/<sous-domaine>/donnees/`, à côté de `public_html/`, et adapter `config.php`. Le
  diagnostic signalera « Base hors du dossier de l'application : À voir ». C'est acceptable,
  à condition de ne jamais toucher à ce dossier par FTP.
- **Plan B**, sous-domaine rattaché à un site existant : si hPanel accepte un répertoire
  personnalisé, le faire pointer sur le dossier `public_html/` du paquet.
- **Plan C**, rien n'est possible à côté du dossier web : envoyer tout `dist/` dans le dossier du
  sous-domaine, plus `deploiement/repli.htaccess` renommé `.htaccess`. Le dossier de données doit
  rester hors du web. Moins sûr : refaire soigneusement l'étape 8.

## Mettre à jour

1. Télécharger une sauvegarde depuis l'application (menu « Sauvegarder »).
2. `bin/paquet.sh`
3. Envoyer `dist/public_html/`, `dist/src/` et `dist/bin/` en remplaçant les fichiers.
4. Ouvrir « Diagnostic ».

**Ne jamais remplacer ni supprimer sur le serveur :** `config/config.php` et `book-keeper-donnees/`.
Le paquet ne les contient pas. Ne pas utiliser une synchronisation FTP qui supprime les fichiers
absents du Mac.

Une évolution de la base est appliquée à la première visite. Pour revenir en arrière ensuite, il
faut restaurer le code **et** la sauvegarde.

## Sauvegarde

Le bouton « Sauvegarder », dans le menu, donne une copie complète
de la base (encaissements et journal) au format SQLite. À faire au moins une fois par mois,
et avant chaque mise à jour ou import. Ne pas copier le fichier de la base par FTP pendant
que l'application est utilisée : la copie pourrait être incomplète.

La sauvegarde n'est pas chiffrée et contient les noms des clients : la ranger en lieu sûr, en
deux endroits. Les registres se conservent 10 ans.

En ligne de commande : `php bin/sauvegarde.php /chemin/copie.sqlite`

Restaurer : mettre de côté la base actuelle (la renommer, sans la supprimer), puis envoyer
la sauvegarde à sa place, sous le même nom. Vérifier ensuite les totaux et le diagnostic.

Vérifier une sauvegarde sur le Mac :

```sh
sqlite3 copie.sqlite "PRAGMA integrity_check; SELECT COUNT(*) FROM encaissements"
```

## Licence

MIT, voir [LICENSE](LICENSE).
