// JavaScript de l'application : strict minimum, sans dépendance.
'use strict';

// Filtres : changer une liste déroulante envoie le formulaire.
for (const formulaire of document.querySelectorAll('[data-envoi-auto]')) {
    for (const liste of formulaire.querySelectorAll('select')) {
        liste.addEventListener('change', () => formulaire.requestSubmit());
    }

    // La croix du champ de recherche annule la recherche appliquée. Un effacement
    // au clavier (inputType renseigné) ne recharge pas : on tape un autre nom.
    const recherche = formulaire.querySelector('input[type="search"]');
    recherche?.addEventListener('input', (evenement) => {
        if (recherche.value === '' && recherche.defaultValue !== '' && !evenement.inputType) {
            formulaire.requestSubmit();
        }
    });
}
