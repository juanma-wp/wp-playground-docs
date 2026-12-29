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
php -r 'file_put_contents($argv[1], "{}");' "${HIGHLIGHTS}"
while IFS= read -r mount; do
	SHIKI_MODULE="${SHIKI_DIR}/node_modules/shiki" node "${KIT}/scripts/highlight-code-blocks.mjs" "${mount%%:*}" "${KIT}/.cache/code-highlights.part.json"
	php -r '$a=json_decode(file_get_contents($argv[1]), true) ?: []; $b=json_decode(file_get_contents($argv[2]), true) ?: []; file_put_contents($argv[1], json_encode($a + $b));' "${HIGHLIGHTS}" "${KIT}/.cache/code-highlights.part.json"
done < <( docs_site_section_mounts )

mount_args=()
while IFS= read -r mount; do
	mount_args+=( --mount="${mount}" )
done < <( docs_site_section_mounts )

npx --yes "${CLI_PACKAGE}" server \
	--blueprint="${BLUEPRINT_DIR}/serve.json" \
	"${mount_args[@]}" \
	--mount="${THEME_DIR}:/wordpress/wp-content/themes/playground-docs" \
	--mount="${KIT}/plugins/docs-markdown:/wordpress/wp-content/plugins/docs-markdown" \
	--mount="${KIT}/site-plugins.json:/site-plugins.json" \
	--mount="${CONFIG}:/docs-site.json" \
	--mount="${KIT}/scripts/install-site-plugins.php:/install-site-plugins.php" \
	--mount="${HIGHLIGHTS}:/code-highlights.json" \
	--login \
	"$@"
