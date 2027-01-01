// Point d'entrée du back-office. Livewire apporte déjà Alpine et ses requêtes.

/**
 * Ouvre la fenêtre de confirmation du gabarit d'administration.
 *
 * Le texte vient de `wire:confirm`, en trois parties séparées par « | » :
 * la question, une précision facultative, le libellé du bouton.
 */
function demander(texte) {
    const fenetre = document.getElementById('fenetre-confirmation');
    const [question, precision = '', bouton = 'Supprimer'] = texte.split('|').map((partie) => partie.trim());

    if (!fenetre) {
        return Promise.resolve(window.confirm(question));
    }

    fenetre.querySelector('[data-question]').textContent = question;
    fenetre.querySelector('[data-precision]').textContent = precision;
    fenetre.querySelector('[data-precision]').hidden = precision === '';
    fenetre.querySelector('[data-accepter]').textContent = bouton;
    fenetre.returnValue = '';
    fenetre.showModal();

    return new Promise((repondre) => {
        fenetre.addEventListener('close', () => repondre(fenetre.returnValue === 'oui'), { once: true });
    });
}

document.addEventListener('livewire:init', () => {
    // Enregistré après la directive d'origine, ce crochet prend sa place.
    window.Livewire.hook('directive.init', ({ el, directive }) => {
        if (directive.value !== 'confirm') {
            return;
        }

        el.__livewire_confirm = async (agir, suspendre) => {
            suspendre();

            // Lu au moment du clic : le nombre de messages cochés a pu changer.
            if (await demander(el.getAttribute(directive.raw) ?? directive.expression)) {
                agir();
            }
        };
    });
});
