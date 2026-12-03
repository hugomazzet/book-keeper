// JavaScript de l'application : strict minimum, sans dépendance.
'use strict';

// Version imprimable : bouton « Imprimer » (aucun script en ligne, CSP oblige).
document.querySelector('[data-imprimer]')?.addEventListener('click', () => window.print());

// Panneaux : un téléchargement ne change pas de page, il faut donc les refermer.
for (const panneau of document.querySelectorAll('#menu, #actions')) {
    panneau.addEventListener('click', (evenement) => {
        if (evenement.target.closest('a[href], [type="submit"]') && panneau.matches(':popover-open')) {
            panneau.hidePopover();
        }
    });
}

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
