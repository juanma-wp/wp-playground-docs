# Shared paths for the docs kit. Source this file from the other scripts.
KIT="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
HOST="$(cd "${KIT}/.." && pwd)"
CONFIG="${KIT}/docs-site.json"

docs_site_value() {
	php -r '$c = json_decode(file_get_contents($argv[1]), true); echo $c[$argv[2]] ?? "";' "${CONFIG}" "$1"
}

CONTENT_ROOT="$(docs_site_value playgroundContentRoot)"
THEME_ROOT="$(docs_site_value playgroundThemeRoot)"
CONTENT_DIR="${HOST}/$(docs_site_value contentDir)"
THEME_DIR="${HOST}/$(docs_site_value themeDir)"
