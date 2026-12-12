#!/usr/bin/env bash
#
# Mise à jour de escat.org sur le serveur, à lancer en SSH après chaque
# push sur « main » :
#
#     cd ~/domains/escat.org/public_html/website && ./deploy.sh
#
# Le dossier de l'application (website/) est un clone du dépôt GitHub. Le
# script récupère le code (avance rapide uniquement), installe les
# dépendances, compile les feuilles de style, copie build/ et assets/ à la
# racine du domaine, migre la base et refait les caches.
# En cas d'erreur, le site sort de maintenance et le script indique le
# commit précédent pour revenir en arrière.
#
# Jamais touchés : .env, storage/, et index.php / .htaccess de la racine du
# domaine, adaptés au serveur.
#
# Options (variables d'environnement) :
#   BRANCH=main            branche déployée
#   PHP=php                binaire PHP
#   PUBLIC_DIR=..          racine du domaine (celle qui contient index.php)
#   SKIP_FRONT=1           ne pas recompiler les feuilles de style (npm)
#   NODE_DIR=…             dossier de node/npm s'ils ne sont pas dans le PATH
#                          (défaut : /opt/alt/alt-nodejs22/root/usr/bin)

set -Eeuo pipefail

BRANCH="${BRANCH:-main}"
PHP="${PHP:-php}"
APP_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
PUBLIC_DIR="${PUBLIC_DIR:-$APP_DIR/..}"

# Tout le script est dans main() : Bash le lit en entier avant de l'exécuter,
# donc la mise à jour du code ne peut pas modifier ce fichier en cours de route.
main() {

cd "$APP_DIR"

step() { printf '\n\033[1;32m==> %s\033[0m\n' "$*"; }
warn() { printf '\033[1;33m!! %s\033[0m\n' "$*" >&2; }
fail() { printf '\033[1;31mxx %s\033[0m\n' "$*" >&2; exit 1; }

MAINTENANCE=0
PREVIOUS_COMMIT=""

on_error() {
    local line="$1"
    warn "Échec à la ligne ${line}."
    if [[ "$MAINTENANCE" == "1" ]]; then
        "$PHP" artisan up || true
        warn "Le site est sorti du mode maintenance."
    fi
    if [[ -n "$PREVIOUS_COMMIT" ]]; then
        warn "Pour revenir à la version précédente : git reset --hard ${PREVIOUS_COMMIT} puis SKIP_PULL=1 ./deploy.sh"
    fi
}
trap 'on_error $LINENO' ERR

# Remplace le dossier $2 par une copie de $1, d'un seul coup : en cas
# d'échec de la copie, l'ancien dossier reste en place.
replace_dir() {
    local source="$1" target="$2"
    rm -rf "${target}-next" "${target}-old"
    cp -a "$source" "${target}-next"
    [[ -d "$target" ]] && mv "$target" "${target}-old"
    mv "${target}-next" "$target"
    rm -rf "${target}-old"
}

# ---------------------------------------------------------------------------
step "Vérifications"
# ---------------------------------------------------------------------------
[[ -f artisan ]] || fail "Lancer ce script depuis le dossier de l'application (fichier artisan introuvable)."
[[ -f .env ]] || fail "Fichier .env absent : créez-le d'abord (docs/DEPLOIEMENT.md, section 3)."
[[ -d .git ]] || fail "Ce dossier n'est pas encore relié à GitHub : suivez docs/DEPLOIEMENT.md, section 12."
[[ -f "$PUBLIC_DIR/index.php" ]] || fail "Racine du domaine introuvable (${PUBLIC_DIR}/index.php) : précisez-la avec PUBLIC_DIR=…"
command -v git >/dev/null || fail "git n'est pas installé."
command -v composer >/dev/null || fail "composer n'est pas installé."
"$PHP" -r 'exit(version_compare(PHP_VERSION, "8.3.0", ">=") ? 0 : 1);' \
    || fail "PHP 8.3 ou plus est requis (Laravel 13) : $("$PHP" -r 'echo PHP_VERSION;')."

# Le serveur ne doit pas porter de modifications locales : elles seraient
# écrasées ou bloqueraient la mise à jour.
if [[ -n "$(git status --porcelain --untracked-files=no)" ]]; then
    git status --short --untracked-files=no
    fail "Des fichiers du dépôt ont été modifiés sur le serveur. Faites la modification dans le dépôt, puis : git checkout -- ."
fi

PREVIOUS_COMMIT="$(git rev-parse --short HEAD)"
echo "Version actuelle : ${PREVIOUS_COMMIT} ($(git log -1 --format=%s))"

# ---------------------------------------------------------------------------
step "Mode maintenance"
# ---------------------------------------------------------------------------
"$PHP" artisan down --refresh=30 --retry=60
MAINTENANCE=1

# ---------------------------------------------------------------------------
if [[ "${SKIP_PULL:-0}" != "1" ]]; then
    step "Récupération du code (origin/${BRANCH})"
    git fetch --prune origin "$BRANCH"
    git checkout "$BRANCH"
    # Avance rapide uniquement : jamais de fusion ni de réécriture sur le serveur.
    SELF_BEFORE="$(git hash-object "$APP_DIR/deploy.sh")"
    git merge --ff-only "origin/${BRANCH}"
    # Si ce script a changé, on relance la nouvelle version (sans refaire le pull).
    if [[ "$(git hash-object "$APP_DIR/deploy.sh")" != "$SELF_BEFORE" ]]; then
        step "deploy.sh a été mis à jour : relance avec la nouvelle version"
        trap - ERR
        exec env SKIP_PULL=1 BRANCH="$BRANCH" PHP="$PHP" PUBLIC_DIR="$PUBLIC_DIR" bash "$APP_DIR/deploy.sh"
    fi
fi
NEW_COMMIT="$(git rev-parse --short HEAD)"
echo "Version déployée : ${NEW_COMMIT} ($(git log -1 --format=%s))"

# ---------------------------------------------------------------------------
step "Dépendances PHP (composer)"
# ---------------------------------------------------------------------------
# --no-scripts : sur l'hébergement mutualisé, proc_open est désactivé et les
# scripts Composer échouent ; la découverte des paquets est lancée à part.
composer install --no-dev --optimize-autoloader --no-interaction --prefer-dist --no-scripts
# La liste des paquets en cache peut nommer un paquet que composer vient de
# retirer (ex. laravel/pail, outil de développement) : Laravel planterait au
# démarrage. On l'efface ; package:discover la reconstruit.
rm -f bootstrap/cache/packages.php bootstrap/cache/services.php
"$PHP" artisan package:discover --ansi

# ---------------------------------------------------------------------------
if [[ "${SKIP_FRONT:-0}" != "1" ]]; then
    step "Feuilles de style et scripts (npm)"
    # Hébergement mutualisé (CloudLinux) : Node n'est pas dans le PATH, mais
    # disponible dans /opt/alt. NODE_DIR permet d'en choisir un autre.
    if ! command -v npm >/dev/null; then
        NODE_DIR="${NODE_DIR:-/opt/alt/alt-nodejs22/root/usr/bin}"
        [[ -x "$NODE_DIR/npm" ]] && export PATH="$NODE_DIR:$PATH"
    fi
    command -v npm >/dev/null || fail "npm introuvable : relancez avec NODE_DIR=… (ou SKIP_FRONT=1 si rien n'a changé côté style)."
    # Un seul thread pour esbuild (Go) : sur l'hébergement mutualisé, la limite
    # de processus fait échouer la compilation (« fatal error: newosproc »).
    export GOMAXPROCS=1
    npm ci --no-audit --no-fund
    npx vite build --outDir public/build --emptyOutDir
    [[ -f public/build/manifest.json ]] || fail "Compilation incomplète : le site en ligne garde ses anciens fichiers."
fi

# ---------------------------------------------------------------------------
step "Copie vers la racine du domaine"
# ---------------------------------------------------------------------------
# Le site est servi depuis la racine du domaine, pas depuis website/public :
# build/ y est remplacé d'un bloc, assets/ complété (rien n'y est effacé).
if [[ -f public/build/manifest.json ]]; then
    replace_dir public/build "$PUBLIC_DIR/build"
fi
mkdir -p "$PUBLIC_DIR/assets"
cp -a public/assets/. "$PUBLIC_DIR/assets/"
cp -a public/favicon.ico public/robots.txt "$PUBLIC_DIR/"

# ---------------------------------------------------------------------------
step "Migrations de la base de données"
# ---------------------------------------------------------------------------
"$PHP" artisan migrate --force

# ---------------------------------------------------------------------------
step "Caches Laravel"
# ---------------------------------------------------------------------------
"$PHP" artisan optimize:clear
"$PHP" artisan optimize
"$PHP" artisan view:cache

# ---------------------------------------------------------------------------
step "Sortie du mode maintenance"
# ---------------------------------------------------------------------------
"$PHP" artisan up
MAINTENANCE=0

step "Mise à jour terminée : ${PREVIOUS_COMMIT} → ${NEW_COMMIT}"
}

main "$@"
