<?php
// Listes de valeurs : le SEUL endroit où elles sont définies.
//
// Attention : ces listes alimentent aussi les contraintes CHECK de la base, qui
// sont figées à sa création. Pour ajouter ou renommer une valeur, il faut donc
// aussi ajouter une migration dans Database.php (recréation de la table).

declare(strict_types=1);

const CATEGORIES = ['Prestation de service', 'Vente de marchandises'];
const REGIMES    = ['BNC', 'BIC'];
const PAIEMENTS  = ['Virement', 'Espèces', 'Chèque', 'Carte', 'Autre'];
