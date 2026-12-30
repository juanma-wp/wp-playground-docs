#!/usr/bin/env bash
# Build the static documentation site with WordPress Playground CLI.
set -euo pipefail

source "$(cd "$(dirname "$0")" && pwd)/kit-paths.sh"
OUT="${OUTPUT_DIR}"
SITE="${OUT}/site"
CLI_PACKAGE="${PLAYGROUND_CLI_PACKAGE:-@wp-playground/cli@latest}"

rm -rf "${SITE}"
mkdir -p "${SITE}"

php "${KIT}/scripts/goatcounter.php" validate "${CONFIG}"
php "${KIT}/scripts/generate-blueprints.php"

SHIKI_DIR="${KIT}/.cache/shiki"
if [ ! -d "${SHIKI_DIR}/node_modules/shiki" ]; then
	npm install --prefix "${SHIKI_DIR}" shiki@0.14.7
fi
highlight_args=()
while IFS= read -r mount; do
	highlight_args+=( "${mount%%:*}" )
done < <( docs_site_section_mounts )
php -r 'file_put_contents($argv[1], "{}");' "${OUT}/code-highlights.json"
for content_dir in "${highlight_args[@]}"; do
	SHIKI_MODULE="${SHIKI_DIR}/node_modules/shiki" node "${KIT}/scripts/highlight-code-blocks.mjs" "${content_dir}" "${OUT}/code-highlights.part.json"
	php -r '$a=json_decode(file_get_contents($argv[1]), true) ?: []; $b=json_decode(file_get_contents($argv[2]), true) ?: []; file_put_contents($argv[1], json_encode($a + $b));' "${OUT}/code-highlights.json" "${OUT}/code-highlights.part.json"
done

mount_args=()
while IFS= read -r mount; do
	mount_args+=( --mount="${mount}" )
done < <( docs_site_section_mounts )

npx --yes "${CLI_PACKAGE}" run-blueprint \
	--blueprint="${BLUEPRINT_DIR}/build.json" \
	"${mount_args[@]}" \
	--mount="${THEME_DIR}:/wordpress/wp-content/themes/playground-docs" \
	--mount="${KIT}/plugins/docs-markdown:/wordpress/wp-content/plugins/docs-markdown" \
	--mount="${KIT}/plugins/stillpress:/wordpress/wp-content/plugins/stillpress" \
	--mount="${KIT}/site-plugins.json:/site-plugins.json" \
	--mount="${CONFIG}:/docs-site.json" \
	--mount="${KIT}/scripts/install-site-plugins.php:/install-site-plugins.php" \
	--mount="${OUT}/code-highlights.json:/code-highlights.json" \
	--mount="${OUT}:/output" \
	--login=false

DOCS_SITE_CONFIG="${CONFIG}" php "${KIT}/scripts/cleanup-static-site.php" "${SITE}"

npx --yes pagefind@1 --site "${SITE}"

# Static hosts should not run Jekyll on exported folders.
touch "${SITE}/.nojekyll"

echo "Static site written to ${SITE}"
