#!/usr/bin/env bash
# Serve the WordPress documentation site locally with Playground CLI.
set -euo pipefail

ROOT="$(cd "$(dirname "$0")/.." && pwd)"
CLI_PACKAGE="${PLAYGROUND_CLI_PACKAGE:-@wp-playground/cli@latest}"
HIGHLIGHTS="${ROOT}/.cache/code-highlights.json"

SHIKI_DIR="${ROOT}/.cache/shiki"
if [ ! -d "${SHIKI_DIR}/node_modules/shiki" ]; then
	npm install --prefix "${SHIKI_DIR}" shiki@0.14.7
fi
mkdir -p "${ROOT}/.cache"
SHIKI_MODULE="${SHIKI_DIR}/node_modules/shiki" node "${ROOT}/scripts/highlight-code-blocks.mjs" "${ROOT}/docs" "${HIGHLIGHTS}"

npx --yes "${CLI_PACKAGE}" server \
	--blueprint="${ROOT}/blueprints/serve.json" \
	--mount="${ROOT}/docs:/docs" \
	--mount="${ROOT}/theme:/wordpress/wp-content/themes/playground-docs" \
	--mount="${ROOT}/plugins/docs-markdown:/wordpress/wp-content/plugins/docs-markdown" \
	--mount="${ROOT}/site-plugins.json:/site-plugins.json" \
	--mount="${ROOT}/scripts/install-site-plugins.php:/install-site-plugins.php" \
	--mount="${HIGHLIGHTS}:/code-highlights.json" \
	--login
