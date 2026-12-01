#!/bin/sh
# Prépare dist/ : exactement les fichiers à envoyer par FTP, et rien d'autre.
# Ni config.php, ni base, ni tests : impossible d'écraser les données en ligne.
set -eu

RACINE="$(cd "$(dirname "$0")/.." && pwd)"
cd "$RACINE"

php tests/lancer.php
bin/css.sh

rm -rf "$RACINE/dist"
mkdir -p dist/public_html dist/config dist/bin
cp -R public/. dist/public_html/
cp -R src dist/src
cp config/.htaccess config/config.example.php dist/config/
cp bin/.htaccess bin/mot-de-passe.php bin/sauvegarde.php dist/bin/
find dist -name .DS_Store -delete

# Dernière sécurité : le paquet ne doit contenir ni configuration ni données.
if find dist \( -name 'config.php' -o -name '*.sqlite*' -o -name '*.csv' -o -name '*.log' \) | grep -q .; then
    rm -rf "$RACINE/dist"
    echo "Paquet refusé : il contenait un fichier interdit." >&2
    exit 1
fi
echo "Paquet prêt : dist/"
