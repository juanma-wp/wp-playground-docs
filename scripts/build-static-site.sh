#!/usr/bin/env bash
# Build the static documentation site with WordPress Playground CLI.
set -euo pipefail

ROOT="$(cd "$(dirname "$0")/.." && pwd)"
OUT="${ROOT}/output"
SITE="${OUT}/site"
CLI_PACKAGE="${PLAYGROUND_CLI_PACKAGE:-@wp-playground/cli@latest}"

rm -rf "${OUT}"
mkdir -p "${SITE}"

npx --yes "${CLI_PACKAGE}" run-blueprint \
	--blueprint="${ROOT}/blueprints/build.json" \
	--mount="${ROOT}/docs:/docs" \
	--mount="${ROOT}/theme:/wordpress/wp-content/themes/playground-docs" \
	--mount="${ROOT}/plugins/docs-markdown:/wordpress/wp-content/plugins/docs-markdown" \
	--mount="${ROOT}/plugins/stillpress:/wordpress/wp-content/plugins/stillpress" \
	--mount="${OUT}:/output" \
	--login=false

php "${ROOT}/scripts/cleanup-static-site.php" "${SITE}"

npx --yes pagefind@1 --site "${SITE}"

# GitHub Pages should not run Jekyll on wp-includes or other folders.
touch "${SITE}/.nojekyll"

echo "Static site written to ${SITE}"
