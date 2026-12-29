#!/usr/bin/env bash
# Build the static documentation site with WordPress Playground CLI.
set -euo pipefail

source "$(cd "$(dirname "$0")" && pwd)/kit-paths.sh"
OUT="${KIT}/output"
SITE="${OUT}/site"
CLI_PACKAGE="${PLAYGROUND_CLI_PACKAGE:-@wp-playground/cli@latest}"

php "${KIT}/scripts/generate-blueprints.php"

rm -rf "${OUT}"
mkdir -p "${SITE}"

SHIKI_DIR="${KIT}/.cache/shiki"
if [ ! -d "${SHIKI_DIR}/node_modules/shiki" ]; then
	npm install --prefix "${SHIKI_DIR}" shiki@0.14.7
fi
SHIKI_MODULE="${SHIKI_DIR}/node_modules/shiki" node "${KIT}/scripts/highlight-code-blocks.mjs" "${CONTENT_DIR}" "${OUT}/code-highlights.json"

npx --yes "${CLI_PACKAGE}" run-blueprint \
	--blueprint="${KIT}/blueprints/build.json" \
	--mount="${CONTENT_DIR}:${CONTENT_ROOT}" \
	--mount="${THEME_DIR}:/wordpress/wp-content/themes/playground-docs" \
	--mount="${KIT}/plugins/docs-markdown:/wordpress/wp-content/plugins/docs-markdown" \
	--mount="${KIT}/plugins/stillpress:/wordpress/wp-content/plugins/stillpress" \
	--mount="${KIT}/site-plugins.json:/site-plugins.json" \
	--mount="${KIT}/docs-site.json:/docs-site.json" \
	--mount="${KIT}/scripts/install-site-plugins.php:/install-site-plugins.php" \
	--mount="${OUT}/code-highlights.json:/code-highlights.json" \
	--mount="${OUT}:/output" \
	--login=false

php "${KIT}/scripts/cleanup-static-site.php" "${SITE}"

npx --yes pagefind@1 --site "${SITE}"

# Static hosts should not run Jekyll on exported folders.
touch "${SITE}/.nojekyll"

echo "Static site written to ${SITE}"
