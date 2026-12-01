<?php
// Listes de valeurs : le SEUL endroit où elles sont définies.
//
// Attention : ces listes alimentent aussi les contraintes CHECK de la base, qui
// sont figées à sa création. Pour ajouter ou renommer une valeur, il faut donc
// aussi ajouter une migration dans Database.php (recréation de la table).

declare(strict_types=1);

const CATEGORIE_VENTE = 'Vente de marchandises';

const CATEGORIES = ['Prestation de service', CATEGORIE_VENTE];
const REGIMES    = ['BNC', 'BIC'];
const PAIEMENTS  = ['Virement', 'Espèces', 'Chèque', 'Carte', 'Autre'];
