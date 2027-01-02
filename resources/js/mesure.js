/**
 * Mesure d'audience (Google Analytics), chargée seulement après accord.
 *
 * Rien n'est demandé à Google avant le clic sur « Accepter ». L'équipe, dont
 * le navigateur a déjà ouvert l'administration, n'est jamais comptée.
 */
const CLE_CHOIX = 'escat-mesure';
const CLE_EQUIPE = 'escat-equipe';
const SIX_MOIS = 182 * 24 * 60 * 60 * 1000;

// Le stockage peut être bloqué par le navigateur : le site doit marcher quand même.
function lire(cle) {
    try {
        return window.localStorage.getItem(cle);
    } catch {
        return null;
    }
}

function ecrire(cle, valeur) {
    try {
        window.localStorage.setItem(cle, valeur);
    } catch {
        // Sans stockage, la question sera simplement reposée à la page suivante.
    }
}

/** Appelé par l'administration : ce navigateur est celui d'un membre de l'équipe. */
export function marquerEquipe() {
    ecrire(CLE_EQUIPE, 'oui');
}

/** Rend « oui », « non », ou null si la question est à poser (ou à reposer après six mois). */
function choixValable() {
    const [choix, date] = (lire(CLE_CHOIX) ?? '').split('|');

    return ['oui', 'non'].includes(choix) && Date.now() - Number(date) < SIX_MOIS ? choix : null;
}

function demarrer(id) {
    window[`ga-disable-${id}`] = false;

    if (document.querySelector('script[data-mesure]')) {
        return;
    }

    window.dataLayer = window.dataLayer || [];
    window.gtag = function gtag() {
        window.dataLayer.push(arguments);
    };
    window.gtag('js', new Date());
    window.gtag('config', id, { allow_google_signals: false, allow_ad_personalization_signals: false });

    const script = document.createElement('script');
    script.async = true;
    script.dataset.mesure = '';
    script.src = `https://www.googletagmanager.com/gtag/js?id=${encodeURIComponent(id)}`;
    document.head.append(script);
}

/** Arrête la mesure et efface ses cookies, posés sur le domaine et ses parents. */
function arreter(id) {
    window[`ga-disable-${id}`] = true;

    const parties = window.location.hostname.split('.');
    const domaines = ['', ...parties.map((_, i) => `; domain=.${parties.slice(i).join('.')}`)];

    document.cookie.split('; ').map((cookie) => cookie.split('=')[0]).filter((nom) => nom === '_ga' || nom.startsWith('_ga_'))
        .forEach((nom) => domaines.forEach((domaine) => {
            document.cookie = `${nom}=; path=/; max-age=0${domaine}`;
        }));
}

export function initMesure() {
    const bandeau = document.querySelector('[data-mesure-bandeau]');

    if (!bandeau) {
        return;
    }

    const id = bandeau.dataset.mesureBandeau;
    const choix = choixValable();

    bandeau.querySelectorAll('[data-mesure-reponse]').forEach((bouton) => {
        bouton.addEventListener('click', () => {
            const reponse = bouton.dataset.mesureReponse;

            ecrire(CLE_CHOIX, `${reponse}|${Date.now()}`);
            bandeau.hidden = true;

            if (reponse === 'oui' && lire(CLE_EQUIPE) !== 'oui') {
                demarrer(id);
            } else {
                arreter(id);
            }
        });
    });

    document.querySelectorAll('[data-mesure-choix]').forEach((bouton) => {
        bouton.addEventListener('click', () => {
            bandeau.hidden = false;
            bandeau.querySelector('button').focus();
        });
    });

    if (lire(CLE_EQUIPE) === 'oui') {
        return;
    }

    if (choix === 'oui') {
        demarrer(id);
    }

    bandeau.hidden = choix !== null;
}
