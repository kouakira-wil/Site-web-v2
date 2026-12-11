#!/usr/bin/env bash
#
# Fin de la mise en ligne, côté serveur. Lancé par GitHub Actions
# (.github/workflows/deploiement.yml) une fois le code envoyé, depuis le
# dossier de l'application :
#
#     cd domains/escat.org/public_html/website && bash deploy/apres-deploiement.sh
#
# Il peut aussi se lancer à la main en SSH, avec le même effet.
#
# Le site est déjà en maintenance quand ce script démarre ; il en sort à la
# fin. En cas d'erreur, il en sort aussi, pour ne jamais laisser le site
# fermé.
#
# Option : PHP_BIN=php8.3 si la commande « php » du serveur n'est pas la
# bonne version.

set -Eeuo pipefail

PHP_BIN="${PHP_BIN:-php}"

# Tout est dans main() : Bash lit la fonction en entier avant de l'exécuter,
# donc un envoi qui réécrit ce fichier pendant qu'il tourne ne le perturbe pas.
main() {
    etape() { printf '\n==> %s\n' "$*"; }

    sortir_de_maintenance() {
        echo "Échec à la ligne $1 : sortie du mode maintenance." >&2
        "$PHP_BIN" artisan up || true
    }
    trap 'sortir_de_maintenance $LINENO' ERR

    [[ -f artisan ]] || { echo "Lancer depuis le dossier de l'application (artisan introuvable)." >&2; exit 1; }
    [[ -f .env ]] || { echo "Fichier .env absent : voir docs/DEPLOIEMENT.md, section 3." >&2; exit 1; }

    # Dossiers que Laravel doit pouvoir écrire ; absents sur une première
    # installation, jamais envoyés par le déploiement.
    for dossier in app/private app/public framework/cache/data framework/sessions framework/views logs; do
        mkdir -p "storage/$dossier"
    done
    mkdir -p bootstrap/cache

    etape 'Découverte des paquets'
    "$PHP_BIN" artisan package:discover --ansi

    etape 'Base de données'
    "$PHP_BIN" artisan migrate --force

    # Les caches sont vidés d'abord : sans view:clear, le serveur continue
    # de servir les anciens gabarits Blade compilés.
    etape 'Caches'
    "$PHP_BIN" artisan optimize:clear
    "$PHP_BIN" artisan config:cache
    "$PHP_BIN" artisan route:cache
    "$PHP_BIN" artisan view:cache

    etape 'Sortie du mode maintenance'
    "$PHP_BIN" artisan up

    etape "Version en ligne : $(date '+%d/%m/%Y %H:%M')"
}

main "$@"
