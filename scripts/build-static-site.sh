#!/usr/bin/env bash
# Build the static documentation site with WordPress Playground CLI.
set -euo pipefail

ROOT="$(cd "$(dirname "$0")/.." && pwd)"
OUT="${ROOT}/output"
SITE="${OUT}/site"
CLI_PACKAGE="${PLAYGROUND_CLI_PACKAGE:-@wp-playground/cli@latest}"

rm -rf "${OUT}"
mkdir -p "${SITE}"

SHIKI_DIR="${ROOT}/.cache/shiki"
if [ ! -d "${SHIKI_DIR}/node_modules/shiki" ]; then
	npm install --prefix "${SHIKI_DIR}" shiki@0.14.7
fi
SHIKI_MODULE="${SHIKI_DIR}/node_modules/shiki" node "${ROOT}/scripts/highlight-code-blocks.mjs" "${ROOT}/docs" "${OUT}/code-highlights.json"

npx --yes "${CLI_PACKAGE}" run-blueprint \
	--blueprint="${ROOT}/blueprints/build.json" \
	--mount="${ROOT}/docs:/docs" \
	--mount="${ROOT}/theme:/wordpress/wp-content/themes/playground-docs" \
	--mount="${ROOT}/plugins/docs-markdown:/wordpress/wp-content/plugins/docs-markdown" \
	--mount="${ROOT}/plugins/stillpress:/wordpress/wp-content/plugins/stillpress" \
	--mount="${ROOT}/site-plugins.json:/site-plugins.json" \
	--mount="${ROOT}/scripts/install-site-plugins.php:/install-site-plugins.php" \
	--mount="${OUT}/code-highlights.json:/code-highlights.json" \
	--mount="${OUT}:/output" \
	--login=false

php "${ROOT}/scripts/cleanup-static-site.php" "${SITE}"

npx --yes pagefind@1 --site "${SITE}"

# GitHub Pages should not run Jekyll on wp-includes or other folders.
touch "${SITE}/.nojekyll"

echo "Static site written to ${SITE}"
