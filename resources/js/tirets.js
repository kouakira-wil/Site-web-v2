// Mêmes règles que app/Support/ShortDash.php, qui repasse à l'enregistrement.
const LONGS = /https?:\/\/[^\s"<>)\u2014]+|[\u2012-\u2015]|&(?:mdash|ndash|#821[0-3]);/g;
const CADRATIN = /^(?:\u2014|&mdash;|&#8212;)$/;

/** Remplace les tirets longs par le tiret court ; les adresses web ne changent pas. */
export function corrigerTirets(texte) {
    return texte.replace(LONGS, (trouve, position) => {
        if (trouve.startsWith('http')) {
            return trouve;
        }

        const avant = texte[position - 1] ?? ' ';
        const apres = texte[position + trouve.length] ?? ' ';
        const entreDeuxMots = /\S/.test(avant) && /[^\s.,;:!?)]/.test(apres) && !(/\d/.test(avant) && /\d/.test(apres));

        // « mot—mot » : collé, le tiret court ferait un mot composé.
        return CADRATIN.test(trouve) && entreDeuxMots ? ' - ' : '-';
    });
}

/** Corrige ce qui est collé dans les champs simples ; l'éditeur de texte a son propre réglage. */
export function surveillerCollage() {
    document.addEventListener('paste', (evenement) => {
        const champ = evenement.target;

        if (!(champ instanceof HTMLTextAreaElement || (champ instanceof HTMLInputElement && ['text', 'search'].includes(champ.type)))) {
            return;
        }

        const colle = evenement.clipboardData?.getData('text/plain') ?? '';
        const corrige = corrigerTirets(colle);

        if (corrige === colle || champ.readOnly || champ.disabled) {
            return;
        }

        evenement.preventDefault();
        // Garde l'annulation (Ctrl+Z) et la longueur maximale du champ, et prévient Livewire.
        document.execCommand('insertText', false, champ instanceof HTMLInputElement ? corrige.replace(/\s*\n\s*/g, ' ') : corrige);
    });
}
