# Book Keeper

Livre de recettes personnel d'un photographe micro-entrepreneur (micro-BNC et micro-BIC).
Un seul utilisateur, saisie manuelle, usage sur Mac et iPhone. Tout est en français.

## Stack (ne pas changer sans demander)
- PHP 8.5 uniquement, natif, sans framework ni Composer. Local et production.
- SQLite via PDO. Tailwind CSS v4 via la CLI autonome (`bin/css.sh`), ni Node.js ni CDN.
- JavaScript natif, strict minimum. Exports CSV.
- Production : Hostinger mutualisé Premium, sous-domaine, HTTPS, FTP.

## Méthode
- Avancer étape par étape ; l'utilisateur teste et valide avant l'étape suivante.
- Claude gère les commits Git ; messages toujours en anglais. Signaler tout point risqué plutôt que l'appliquer.
- Code simple, commenté, maintenable. Interface épurée, mobile d'abord.
- La base de production n'est jamais touchée par le développement.
- Les scripts de test refusent de tourner si `environnement` n'est pas `dev`.

## Étapes
1. Socle  2. Base, journal, données fictives  3. Connexion  4. Liste et totaux
5. Saisie  6. Export CSV et sauvegarde  7. Import CSV  8. Sécurité, README, déploiement

## Données
Table `encaissements` : id, client, devis (facultatif), facture, date_encaissement (ISO),
designation, categorie, regime, paiement, montant_centimes (entier non nul, négatif = remboursement),
created_at, updated_at. Contraintes CHECK, index sur la date, migrations via `PRAGMA user_version`.
- categorie : Prestation de service, Vente de marchandises. regime : BNC, BIC (indépendants).
- Combinaisons possibles : BIC prestation, BIC vente, BNC prestation. Une vente en BNC est
  refusée par `Validation::activiteValide()` (saisie, import) et par la base (migration 4, triggers) ;
  le diagnostic compte les anciennes lignes incohérentes. À l'import, une vente sans régime passe en BIC.
- paiement : Virement, Espèces, Chèque, Carte, Autre.
- Listes définies à un seul endroit : `src/listes.php`.

## Décisions validées
- Totaux : BNC, BIC prestations, BIC ventes, total BIC, total général. Ils suivent les lignes
  affichées, recherche comprise ; l'export aussi.
- Table `journal` remplie par triggers SQLite (création, modification, suppression).
- Bouton « Sauvegarder » (menu gauche) : copie cohérente de la base, téléchargée.
- Import CSV tout ou rien, aperçu, doublons signalés, fichier analysé gardé côté serveur
  (limite PHP de 1 000 champs par formulaire).
- Blocage de connexion par IP avec délai progressif ; déconnexion après 60 min d'inactivité.
- Recherche client insensible aux accents, faite en PHP (`Filtre`) ; l'export réutilise `Filtre`.
- Liste groupée par mois avec sous-total ; période par défaut : année en cours.
- Base de production hors du dossier de l'application (ex. `/home/uXXX/book-keeper-donnees/`),
  chemin défini dans le `config.php` du serveur, jamais renvoyé par FTP.
- Catégorie « Vente de marchandises » conservée pour l'avenir (pas de vente aujourd'hui) ;
  le total BIC ventes ne s'affiche que s'il n'est pas nul. Pas de registre des achats.

- En production, base absente = erreur ; création seulement si `creer_base` vaut true.
- SQLite de l'hébergeur peut être ancien : ni STRICT, ni RETURNING, ni `->>`.

- Saisie : montant sans signe + interrupteur Remboursement ; régime sans valeur par défaut ;
  date future refusée ; jeton `envoi` contre le double appui ; `version` (updated_at) contre les
  modifications simultanées. `Validation` sert aussi à l'import.

- Graphiques : SVG dessiné en PHP (`Graphique`, calculs dans `Statistiques`), sans bibliothèque
  ni JS (CSP). CA net des remboursements ; 3 dernières années en courbes ; mois en cours en pointillé.
- Version imprimable (`impression`) : lignes de la liste (filtre compris) en ordre chronologique,
  groupées par mois, totaux BNC/BIC/général ; impression ou PDF via le navigateur, sans PDF côté serveur.
- Revenu net (`revenu`, `revenu-modifier`) : CA − URSSAF − impôts par mois, comparé à un objectif
  mensuel (barre de progression). Calculs dans `Revenu`, accès dans `Charges` (migrations 2 et 3 :
  `reglages_annee`, `charges_mois`, `journal_revenu` rempli par triggers). Réglages par année
  (objectif, taux BNC / BIC prestations / BIC ventes / formation professionnelle en centièmes de
  point, acompte), repris de l'année précédente tant qu'ils ne sont pas enregistrés. URSSAF vide =
  estimation (CA arrondi à l'euro × taux de l'activité, plus CA déclaré total × taux de formation,
  chaque part arrondie à l'euro), impôts vides = acompte. Déclaration URSSAF mensuelle. Mois à venir ignorés ;
  « objectif à date » sur les mois terminés seulement.
- Panneau gauche (`src/vues/menu.php`) = navigation et outils globaux ; panneau droit
  (`src/vues/actions/<vue>.php`) = actions de la vue ; sans fichier, colonne vide pour rester centré.
  Gauche fixe dès 1 024 px (sinon burger), droit fixe dès 1 280 px (sinon « ⋯ ») ; `popover` natif.
  « Ajouter » : bouton du panneau droit, flottant en dessous de 1 280 px.

## Export et import CSV
- Export : mêmes colonnes que l'ancien fichier Numbers plus Régime, ordre chronologique. Texte
  commençant par = + - @ précédé d'une apostrophe (à retirer à l'import).
- Export : `;`, UTF-8 avec BOM, JJ/MM/AAAA, virgule décimale.
- Import : Client, Devis, Facture, Encaissement, Désignation, Catégorie, Paiement, Montant.
  Dates JJ/MM/AAAA ou « 7 janvier 2026 » ; « Virement (Banque) » devient Virement (signalé à l'aperçu).
  400 lignes maximum par fichier ; lignes de total ignorées ; doublons déjà en base ignorés par défaut.
  Régime absent : valeur par défaut (BIC), corrigeable ligne par ligne. Montants « 1 234,56 € », « -150,00 ».

## Sécurité
- `public/` seul dossier exposé ; base et configuration en dehors, plus .htaccess de blocage.
- Hash password_hash dans la configuration, cookies HttpOnly/Secure/SameSite, CSRF partout,
  requêtes préparées, échappement `e()` partout. CSP stricte : ni script ni style en ligne.

- CSRF et connexion vérifiés au même endroit, dans `public/index.php`, avant toute page.
- `est_dev()` n'est vrai qu'en local (cli, cli-server), même si la configuration dit 'dev'.
- Page `diagnostic` : contrôles du serveur à lancer après chaque mise en ligne.
- Tentatives de connexion dans `tentatives.sqlite`, séparé de la base comptable.

## Commandes
- Mot de passe : `php bin/mot-de-passe.php`
- Serveur : `php -S localhost:8000 -t public` (iPhone : `0.0.0.0:8000`)
- Paquet FTP : `bin/paquet.sh` (tests, CSS, puis `dist/`) ; jamais de config.php ni de base dedans.
- Sauvegarde : `php bin/sauvegarde.php copie.sqlite` (VACUUM INTO, SQLite ≥ 3.27)
- Tests : `php tests/lancer.php` (bases temporaires uniquement)
- Données fictives : `php bin/donnees-test.php [--ecraser]`
- CSS : `bin/css.sh` ou `bin/css.sh --watch`
