import { Editor } from '@tiptap/core';
import { Placeholder } from '@tiptap/extensions';
import { Markdown } from '@tiptap/markdown';
import StarterKit from '@tiptap/starter-kit';
import { corrigerTirets } from './tirets.js';

/**
 * Éditeur de texte du back-office. Il montre la mise en forme, mais lit et
 * écrit du Markdown : le site garde son rendu, qui retire tout HTML brut.
 *
 * Le soulignement est absent : Markdown ne sait pas l'écrire.
 */
export function creerEditeur({ element, contenu, libelle, invite, surModification, surEtat }) {
    return new Editor({
        element,
        extensions: [
            StarterKit.configure({
                underline: false,
                link: { openOnClick: false, autolink: true, defaultProtocol: 'https' },
            }),
            Markdown,
            Placeholder.configure({ placeholder: invite }),
        ],
        content: contenu,
        contentType: 'markdown',
        editorProps: {
            transformPastedText: corrigerTirets,
            transformPastedHTML: corrigerTirets,
            attributes: { role: 'textbox', 'aria-multiline': 'true', 'aria-label': libelle, class: 'editeur-texte' },
        },
        onUpdate: ({ editor }) => surModification(editor.isEmpty ? '' : nettoyer(editor.getMarkdown())),
        onTransaction: ({ editor }) => surEtat(editor),
    });
}

/** Retire les paragraphes vides, que l'éditeur écrit « &nbsp; » et qui feraient des blancs en ligne. */
export function nettoyer(markdown) {
    return markdown
        .replace(/^(&nbsp;|\u00a0)[ \t]*$/gm, '')
        .replace(/\n{3,}/g, '\n\n')
        .trim();
}

/** Complète une adresse saisie à la main ; rend null si elle est inutilisable. */
export function normaliserLien(saisie) {
    const valeur = saisie.trim();

    if (/^[^\s@/:]+@[^\s@/]+\.[^\s@/]+$/.test(valeur)) {
        return `mailto:${valeur}`;
    }

    if (/^(https?:\/\/|mailto:|tel:|\/(?!\/))\S+$/i.test(valeur)) {
        return valeur;
    }

    return /^[^\s/:]+\.[^\s]+$/.test(valeur) ? `https://${valeur}` : null;
}
