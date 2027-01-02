// Point d'entrée du back-office. Livewire apporte déjà Alpine et ses requêtes.
import { marquerEquipe } from './mesure.js';
import { surveillerCollage } from './tirets.js';

surveillerCollage();
marquerEquipe();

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

document.addEventListener('alpine:init', () => {
    window.Alpine.data('editeurTexte', ({ champ, libelle, invite }) => {
        // Hors des données d'Alpine : rendu réactif, l'éditeur ne fonctionne plus.
        let editeur = null;
        let outils = null;
        let detruit = false;

        return {
            actif: {},
            pret: false,
            echec: false,
            lienOuvert: false,
            lien: '',
            erreurLien: '',

            async init() {
                // Chargé à part : seuls les formulaires de saisie en ont besoin.
                try {
                    outils = await import('./editeur.js');
                } catch {
                    this.echec = true;

                    return;
                }

                if (detruit) {
                    return;
                }

                editeur = outils.creerEditeur({
                    element: this.$refs.zone,
                    contenu: this.$wire[champ] ?? '',
                    libelle,
                    invite,
                    surModification: (markdown) => {
                        this.$wire[champ] = markdown;
                    },
                    surEtat: (e) => this.lireEtat(e),
                });
                this.pret = true;
                this.lireEtat(editeur);
            },

            destroy() {
                detruit = true;
                editeur?.destroy();
            },

            lireEtat(e) {
                this.actif = {
                    titre: e.isActive('heading', { level: 2 }),
                    sousTitre: e.isActive('heading', { level: 3 }),
                    gras: e.isActive('bold'),
                    italique: e.isActive('italic'),
                    puces: e.isActive('bulletList'),
                    numeros: e.isActive('orderedList'),
                    citation: e.isActive('blockquote'),
                    lien: e.isActive('link'),
                    annuler: e.can().undo(),
                    retablir: e.can().redo(),
                };
            },

            agir(commande, options) {
                editeur?.chain().focus()[commande](options).run();
            },

            effacer() {
                editeur?.chain().focus().unsetAllMarks().clearNodes().run();
            },

            ouvrirLien() {
                this.lien = editeur?.getAttributes('link').href ?? '';
                this.erreurLien = '';
                this.lienOuvert = true;
                this.$nextTick(() => this.$refs.lien.focus());
            },

            poserLien() {
                const href = outils.normaliserLien(this.lien);

                if (!href) {
                    this.erreurLien = 'Cette adresse ne semble pas valide. Exemple : https://escat.org';

                    return;
                }

                const suite = editeur.chain().focus().extendMarkRange('link');

                // Sans texte sélectionné, l'adresse elle-même devient le texte du lien.
                if (editeur.state.selection.empty && !editeur.isActive('link')) {
                    suite.insertContent({ type: 'text', text: this.lien.trim(), marks: [{ type: 'link', attrs: { href } }] }).run();
                } else {
                    suite.setLink({ href }).run();
                }

                this.lienOuvert = false;
            },

            retirerLien() {
                editeur?.chain().focus().extendMarkRange('link').unsetLink().run();
                this.lienOuvert = false;
            },
        };
    });
});
