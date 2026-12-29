#!/usr/bin/env bash
# Serve the WordPress documentation site locally with Playground CLI.
set -euo pipefail

source "$(cd "$(dirname "$0")" && pwd)/kit-paths.sh"
CLI_PACKAGE="${PLAYGROUND_CLI_PACKAGE:-@wp-playground/cli@latest}"
HIGHLIGHTS="${KIT}/.cache/code-highlights.json"

php "${KIT}/scripts/generate-blueprints.php"

SHIKI_DIR="${KIT}/.cache/shiki"
if [ ! -d "${SHIKI_DIR}/node_modules/shiki" ]; then
	npm install --prefix "${SHIKI_DIR}" shiki@0.14.7
fi
mkdir -p "${KIT}/.cache"
SHIKI_MODULE="${SHIKI_DIR}/node_modules/shiki" node "${KIT}/scripts/highlight-code-blocks.mjs" "${CONTENT_DIR}" "${HIGHLIGHTS}"

npx --yes "${CLI_PACKAGE}" server \
	--blueprint="${KIT}/blueprints/serve.json" \
	--mount="${CONTENT_DIR}:${CONTENT_ROOT}" \
	--mount="${THEME_DIR}:/wordpress/wp-content/themes/playground-docs" \
	--mount="${KIT}/plugins/docs-markdown:/wordpress/wp-content/plugins/docs-markdown" \
	--mount="${KIT}/site-plugins.json:/site-plugins.json" \
	--mount="${KIT}/docs-site.json:/docs-site.json" \
	--mount="${KIT}/scripts/install-site-plugins.php:/install-site-plugins.php" \
	--mount="${HIGHLIGHTS}:/code-highlights.json" \
	--login \
	"$@"
