/**
 * Mesure d'audience (Google Analytics), active dès l'arrivée.
 *
 * Un lien en bas de page permet de refuser. L'équipe, dont le navigateur a
 * déjà ouvert l'administration, n'est jamais comptée.
 */
const CLE_CHOIX = 'escat-mesure';
const CLE_EQUIPE = 'escat-equipe';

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
        // Sans stockage, le refus ne vaut que pour la page en cours.
    }
}

/** Appelé par l'administration : ce navigateur est celui d'un membre de l'équipe. */
export function marquerEquipe() {
    ecrire(CLE_EQUIPE, 'oui');
}

function demarrer(id) {
    window[`ga-disable-${id}`] = false;

    if (document.querySelector('script[data-mesure-script]')) {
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
    script.dataset.mesureScript = '';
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
    const bouton = document.querySelector('[data-mesure]');

    if (!bouton) {
        return;
    }

    const id = bouton.dataset.mesure;

    const appliquer = (refuse) => {
        bouton.textContent = refuse ? 'Accepter les cookies' : 'Refuser les cookies';

        if (refuse || lire(CLE_EQUIPE) === 'oui') {
            arreter(id);
        } else {
            demarrer(id);
        }
    };

    let refuse = (lire(CLE_CHOIX) ?? '').startsWith('non');

    bouton.addEventListener('click', () => {
        refuse = !refuse;
        ecrire(CLE_CHOIX, refuse ? 'non' : 'oui');
        appliquer(refuse);
    });

    appliquer(refuse);
}
