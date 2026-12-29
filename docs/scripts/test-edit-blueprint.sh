#!/usr/bin/env bash
# Run the edit blueprint flow in Playground CLI with the same WP/PHP versions.
set -euo pipefail

source "$(cd "$(dirname "$0")" && pwd)/kit-paths.sh"
ROOT="${KIT}"
CLI_PACKAGE="${PLAYGROUND_CLI_PACKAGE:-@wp-playground/cli@latest}"
WORK="$(mktemp -d)"
OUT="${WORK}/out"
mkdir -p "${OUT}"
cp -a "${CONTENT_DIR}" "${WORK}/content"
python3 - << PY
import json
from pathlib import Path
config = json.loads(Path("${ROOT}/docs-site.json").read_text())
config.pop("sections", None)
config["contentDir"] = "docs/content"
config["playgroundContentRoot"] = "${CONTENT_ROOT}"
Path("${WORK}/docs-site.json").write_text(json.dumps(config))
PY

python3 - << PY
import json
from pathlib import Path
root = Path("${ROOT}")
config = json.loads((root / "site-plugins.json").read_text())
blueprint = json.loads((root / "blueprints/edit.json").read_text())
urls = []
slugs = []
for step in blueprint["steps"]:
    if step.get("step") != "installPlugin":
        continue
    data = step.get("pluginData") or {}
    if data.get("resource") == "url":
        urls.append(data.get("url"))
    if data.get("resource") == "wordpress.org/plugins":
        slugs.append(data.get("slug"))
for plugin in config["plugins"]:
    source = plugin["source"]
    if source["type"] == "github":
        assert source["releaseZip"] in urls, plugin["slug"]
    elif source["type"] == "wordpress.org":
        assert source["slug"] in slugs, plugin["slug"]
    elif source["type"] == "zip":
        assert source["url"] in urls, plugin["slug"]
print("edit blueprint plugin steps match site-plugins.json")
PY

cat > "${WORK}/assert.php" << 'EOF'
<?php
require '/wordpress/wp-load.php';
$pages = get_posts( array( 'post_type' => 'page', 'post_status' => 'publish', 'posts_per_page' => -1 ) );
$focus = get_page_by_path( 'guides/writing/focus-mode' );
$report = array(
	'pages' => count( $pages ),
	'focus' => $focus ? 'yes' : 'no',
	'toc' => is_plugin_active( 'juanma-floating-toc/juanma-floating-toc.php' ) ? 'yes' : 'no',
	'code' => is_plugin_active( 'code-block-pro/code-block-pro.php' ) ? 'yes' : 'no',
	'cbp_block' => ( $focus && false !== strpos( $focus->post_content, 'kevinbatdorf/code-block-pro' ) ) ? 'yes' : 'no',
	'rendering' => docs_md_edit_rendering_mode( $focus ),
);
function docs_md_edit_rendering_mode( $focus ) {
	$page = get_post_type_object( 'page' );
	$support = get_all_post_type_supports( 'page' );
	$mode = '';
	if ( isset( $support['editor'] ) && is_array( $support['editor'] ) && ! empty( $support['editor']['default-mode'] ) ) {
		$mode = (string) $support['editor']['default-mode'];
	} elseif ( $page && ! empty( $page->default_rendering_mode ) ) {
		$mode = (string) $page->default_rendering_mode;
	}
	$settings = apply_filters( 'block_editor_settings_all', array(), new WP_Block_Editor_Context( array( 'post' => $focus ) ) );
	if ( ! empty( $settings['defaultRenderingMode'] ) ) {
		$mode = (string) $settings['defaultRenderingMode'];
	}
	return $mode;
}
file_put_contents( '/out/edit-assert.json', json_encode( $report ) );
EOF

# The published edit blueprint fetches repository files from GitHub. CI mounts the
# checkout instead, and keeps the same plugin install steps and PHP versions.
python3 - << PY
import json
from pathlib import Path
blueprint = json.loads(Path("${ROOT}/blueprints/edit.json").read_text())
steps = []
for step in blueprint["steps"]:
    if step.get("step") == "unzip":
        continue
    if step.get("step") == "runPHP" and "/content" in step.get("code", ""):
        continue
    if step.get("step") == "writeFiles" and step.get("writeToPath") == "/docs":
        continue
    if step.get("step") == "installTheme":
        continue
    if step.get("step") == "installPlugin" and (step.get("pluginData") or {}).get("path", "").endswith("plugins/docs-markdown"):
        continue
    if step.get("step") == "writeFile" and step.get("path") == "/site-plugins.json":
        continue
    steps.append(step)
steps.insert(0, {"step": "runPHP", "code": "<?php require '/wordpress/wp-load.php'; require_once ABSPATH . 'wp-admin/includes/plugin.php'; switch_theme('playground-docs'); activate_plugin('docs-markdown/docs-markdown.php');"})
steps.append({"step": "runPHP", "code": "<?php require '/assert.php';"})
blueprint["steps"] = steps
Path("${WORK}/edit-ci.json").write_text(json.dumps(blueprint))
PY

# Also run the checked-in edit blueprint when it can fetch this revision.
if [ "${EDIT_BLUEPRINT_FULL:-}" = "1" ]; then
	npx --yes "${CLI_PACKAGE}" run-blueprint \
		--blueprint="${ROOT}/blueprints/edit.json" \
		--login
fi

npx --yes "${CLI_PACKAGE}" run-blueprint \
	--blueprint="${WORK}/edit-ci.json" \
	--mount="${WORK}/content:${CONTENT_ROOT}" \
	--mount="${THEME_DIR}:/wordpress/wp-content/themes/playground-docs" \
	--mount="${ROOT}/plugins/docs-markdown:/wordpress/wp-content/plugins/docs-markdown" \
	--mount="${ROOT}/site-plugins.json:/site-plugins.json" \
	--mount="${WORK}/docs-site.json:/docs-site.json" \
	--mount="${WORK}/assert.php:/assert.php" \
	--mount="${OUT}:/out" \
	--login

python3 - << PY
import json
from pathlib import Path
report = json.loads(Path("${OUT}/edit-assert.json").read_text())
print(report)
assert report["pages"] == 18, report
assert report["focus"] == "yes", report
assert report["toc"] == "yes", report
assert report["code"] == "yes", report
assert report["cbp_block"] == "yes", report
assert report["rendering"] == "template-locked", report
PY

rm -rf "${WORK}"
echo "Edit blueprint check passed."
