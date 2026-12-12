#!/usr/bin/env bash
#
# Prépare une mise à jour légère du site déjà en ligne.
#
# Le paquet complet (deploy/preparer-livraison.sh) fait 164 Mo, dont 128 Mo
# d'images du gabarit et 20 Mo de dépendances qui ne changent jamais. Pour
# une correction de code, tout cela est inutile : seuls partent les fichiers
# que PHP lit à chaque requête, plus les feuilles de style recompilées.
#
# Le résultat est déjà rangé comme le serveur l'attend (disposition « B » :
# le contenu de public/ à la racine du domaine, l'application dans un
# sous-dossier). Il se déballe d'un seul coup à la racine du domaine.
#
# À lancer depuis Git Bash. Voir docs/DEPLOIEMENT.md, section 10.

set -euo pipefail

racine="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
cd "$racine"

# Nom du sous-dossier qui porte l'application sur le serveur, sous la racine
# du domaine. Chez Hostinger : domains/escat.org/public_html/website.
dossier_application="${DOSSIER_APPLICATION:-website}"

chantier="$racine/deploy/correctif"
archive="$racine/deploy/correctif.tar.gz"

etape() {
    printf '\n==> %s\n' "$1"
}

# --- Garde-fous -----------------------------------------------------------

for outil in npm tar gzip; do
    if ! command -v "$outil" > /dev/null 2>&1; then
        echo "Erreur : $outil est introuvable." >&2
        echo "Lancez ce script depuis Git Bash, pas depuis PowerShell." >&2
        exit 1
    fi
done

# --- Feuilles de style et scripts ----------------------------------------

etape 'Recompilation des feuilles de style'
npm run build

# --- Assemblage -----------------------------------------------------------

etape 'Assemblage du correctif'

rm -rf "$chantier"
mkdir -p "$chantier/$dossier_application"

# Le code que PHP lit à l'exécution. Pas de vendor : il ne change que si
# composer.lock change, et il faudrait alors un envoi complet.
#
# resources/css et resources/js restent ici : le serveur n'a ni Node ni
# Vite, il ne lit que le résultat compilé, dans build/.
tar -cf - \
    --exclude='bootstrap/cache/*.php' \
    app bootstrap config database routes artisan \
    resources/views resources/markdown \
  | ( cd "$chantier/$dossier_application" && tar -xf - )

# public/build part à la racine du domaine, à côté de index.php, et non
# dans le dossier de l'application : c'est là que le navigateur le cherche.
cp -R public/build "$chantier/build"

etape 'Compression'
rm -f "$archive"
( cd "$chantier" && tar -czf "$archive" . )

taille="$(du -h "$archive" | cut -f1)"

# --- Compte rendu ---------------------------------------------------------

cat <<FIN

Correctif prêt.
    deploy/correctif.tar.gz    $taille

1. Téléversez ce seul fichier à la racine du domaine, celle qui contient
   index.php et $dossier_application/.

2. Puis, en SSH, depuis cette même racine :

       tar -xzf correctif.tar.gz && rm correctif.tar.gz
       cd $dossier_application
       php artisan migrate --force
       php artisan config:clear && php artisan cache:clear && php artisan view:clear
       php artisan config:cache && php artisan route:cache

Ne sont PAS dans l'archive, et n'ont pas à l'être :
    .env, vendor/, storage/, public/assets/, public/storage

Détail et pièges : docs/DEPLOIEMENT.md, section 10.
FIN
