#!/bin/sh
# Compile tailwind/app.css vers public/assets/app.css (sans Node.js).
#   bin/css.sh           compilation minifiée (avant un déploiement)
#   bin/css.sh --watch   recompilation automatique pendant le développement
# La CLI autonome est téléchargée au premier lancement, puis vérifiée par empreinte.
set -eu

VERSION="4.3.5"
RACINE="$(cd "$(dirname "$0")/.." && pwd)"
CLI="$RACINE/bin/tailwindcss-$VERSION"

if [ ! -x "$CLI" ]; then
    case "$(uname -sm)" in
        "Darwin arm64")  FICHIER="tailwindcss-macos-arm64"
                         EMPREINTE="f3f4f5d1727e2b693b8f1c9a1492b5dd87008c86ea286bee1589cb458e6235fc" ;;
        "Darwin x86_64") FICHIER="tailwindcss-macos-x64"
                         EMPREINTE="a63702686a3ed048b3135d84a73be49ea9d47f880c9b20e54b3ef60934ad8cdf" ;;
        *) echo "Système non prévu : $(uname -sm)" >&2; exit 1 ;;
    esac
    echo "Téléchargement de Tailwind CSS ${VERSION} ..."
    curl -fsSL -o "$CLI.tmp" \
        "https://github.com/tailwindlabs/tailwindcss/releases/download/v$VERSION/$FICHIER"
    if ! echo "$EMPREINTE  $CLI.tmp" | shasum -a 256 -c - >/dev/null; then
        rm -f "$CLI.tmp"
        echo "Empreinte incorrecte : téléchargement refusé." >&2
        exit 1
    fi
    chmod +x "$CLI.tmp"
    mv "$CLI.tmp" "$CLI"
fi

cd "$RACINE"
exec "$CLI" -i tailwind/app.css -o public/assets/app.css --minify "$@"
