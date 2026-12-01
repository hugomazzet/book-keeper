// JavaScript de l'application : strict minimum, sans dépendance.
'use strict';

// Filtres : changer une liste déroulante envoie le formulaire.
for (const formulaire of document.querySelectorAll('[data-envoi-auto]')) {
    for (const liste of formulaire.querySelectorAll('select')) {
        liste.addEventListener('change', () => formulaire.requestSubmit());
    }
}
