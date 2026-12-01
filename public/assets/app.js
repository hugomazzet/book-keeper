// JavaScript de l'application : strict minimum, sans dépendance.
'use strict';

// Provisoire (étape 1) : vérifie que le script est chargé.
const temoin = document.querySelector('[data-test-js]');
if (temoin) temoin.textContent = 'chargé';
