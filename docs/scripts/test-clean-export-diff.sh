#!/usr/bin/env bash
# Boot each edit blueprint, open the editor path that creates global styles,
# and assert the export tree stays byte-identical until a real one-word edit.
set -euo pipefail

source "$(cd "$(dirname "$0")" && pwd)/kit-paths.sh"
ROOT="${KIT}"
HOST_ROOT="${HOST}"
CLI_PACKAGE="${PLAYGROUND_CLI_PACKAGE:-@wp-playground/cli@latest}"
WORK="$(mktemp -d)"
trap 'rm -rf "${WORK}"' EXIT

fail() {
	echo "FAIL $*" >&2
	exit 1
}

hash_tree() {
	local dir="$1"
	local out="$2"
	python3 - "$dir" "$out" << 'PY'
import hashlib, os, sys
root, dest = sys.argv[1], sys.argv[2]
rows = []
for dirpath, dirnames, filenames in os.walk(root):
    dirnames[:] = [name for name in dirnames if name not in ("output", "node_modules")]
    for name in filenames:
        path = os.path.join(dirpath, name)
        rel = os.path.relpath(path, root).replace(os.sep, "/")
        digest = hashlib.sha256(open(path, "rb").read()).hexdigest()
        rows.append(f"{digest}  {rel}")
rows.sort(key=lambda row: row.split("  ", 1)[1])
open(dest, "w").write("\n".join(rows) + ("\n" if rows else ""))
PY
}

assert_same_tree() {
	local before="$1"
	local after="$2"
	local label="$3"
	if ! diff -u "$before" "$after" > "${WORK}/${label}.hash.diff"; then
		echo "Export tree changed during ${label}:" >&2
		cat "${WORK}/${label}.hash.diff" >&2
		fail "${label} export tree is not byte-identical"
	fi
	echo "PASS ${label} export tree is byte-identical"
}

assert_one_line_diff() {
	local before="$1"
	local after="$2"
	local label="$3"
	local diff_file="${WORK}/${label}.diff"
	diff -u "$before" "$after" > "$diff_file" || true
	python3 - "$diff_file" "$label" << 'PY'
import sys
path, label = sys.argv[1], sys.argv[2]
lines = open(path).read().splitlines()
changed = [line for line in lines if line.startswith(("+", "-")) and not line.startswith(("+++", "---"))]
if len(changed) != 2 or not changed[0].startswith("-") or not changed[1].startswith("+"):
    print(f"FAIL {label} diff is not a single changed line", file=sys.stderr)
    print("\n".join(lines), file=sys.stderr)
    sys.exit(1)
print(f"PASS {label} diff is one line")
print(changed[0])
print(changed[1])
PY
}

prepare_blueprint() {
	local config="$1"
	local blueprint="$2"
	local dest="$3"
	python3 - "$config" "$blueprint" "$dest" << 'PY'
import json, sys
config_path, blueprint_path, dest = sys.argv[1:]
config = json.loads(open(config_path).read())
blueprint = json.loads(open(blueprint_path).read())
steps = []
for step in blueprint.get("steps", []):
    kind = step.get("step")
    if kind in ("unzip", "installTheme"):
        continue
    if kind == "runPHP" and "/repo/" in step.get("code", ""):
        continue
    plugin = (step.get("pluginData") or {})
    if kind == "installPlugin" and str(plugin.get("path", "")).endswith("plugins/docs-markdown"):
        continue
    if kind == "writeFile" and step.get("path") == "/site-plugins.json":
        continue
    steps.append(step)
steps.insert(0, {
    "step": "runPHP",
    "code": "<?php require '/wordpress/wp-load.php'; require_once ABSPATH . 'wp-admin/includes/plugin.php'; switch_theme('playground-docs'); activate_plugin('docs-markdown/docs-markdown.php');",
})
blueprint["steps"] = steps
open(dest, "w").write(json.dumps(blueprint))
print(config.get("playgroundThemeRoot", ""))
PY
}

run_site() {
	local name="$1"
	local config="$2"
	local blueprint="$3"
	local probe="$4"
	local site_work="${WORK}/${name}"
	mkdir -p "${site_work}/out" "${site_work}/theme"
	prepare_blueprint "$config" "$blueprint" "${site_work}/edit.json" > "${site_work}/theme-root.txt"
	python3 - "${site_work}/edit.json" << 'PY'
import json, sys
path = sys.argv[1]
blueprint = json.loads(open(path).read())
blueprint["steps"].append({"step": "runPHP", "code": "<?php require '/probe.php';"})
open(path, "w").write(json.dumps(blueprint))
PY

	local mounts=()
	local theme_dir theme_root
	theme_dir="${HOST_ROOT}/$(php -r '$c=json_decode(file_get_contents($argv[1]), true); echo $c["themeDir"];' "$config")"
	theme_root="$(php -r '$c=json_decode(file_get_contents($argv[1]), true); echo rtrim($c["playgroundThemeRoot"], "/");' "$config")"
	rm -rf "${site_work}/theme" "${site_work}/export-theme"
	mkdir -p "${site_work}/theme" "${site_work}/export-theme"
	cp -a "$theme_dir"/. "${site_work}/theme/"
	cp -a "$theme_dir"/. "${site_work}/export-theme/"

	python3 - "$config" "$HOST_ROOT" "$site_work" << 'PY' > "${site_work}/mounts.txt"
import json, os, shutil, sys
config = json.loads(open(sys.argv[1]).read())
host, work = sys.argv[2], sys.argv[3]
sections = config.get("sections") or [{
    "contentDir": config.get("contentDir"),
    "playgroundRoot": config.get("playgroundContentRoot"),
}]
for section in sections:
    src = os.path.join(host, section["contentDir"])
    dest = os.path.join(work, "content", section["id"] if "id" in section else "content")
    os.makedirs(os.path.dirname(dest), exist_ok=True)
    shutil.copytree(src, dest)
    print(f"{dest}:{section['playgroundRoot'].rstrip('/')}")
PY

	while IFS= read -r mount; do
		mounts+=(--mount="${mount}")
	done < "${site_work}/mounts.txt"

	cp "$config" "${site_work}/docs-site.json"
	npx --yes "${CLI_PACKAGE}" run-blueprint \
		--blueprint="${site_work}/edit.json" \
		--mount="${site_work}/theme:/wordpress/wp-content/themes/playground-docs" \
		--mount="${site_work}/export-theme:${theme_root}" \
		--mount="${ROOT}/plugins/docs-markdown:/wordpress/wp-content/plugins/docs-markdown" \
		--mount="${site_work}/docs-site.json:/docs-site.json" \
		--mount="${ROOT}/site-plugins.json:/site-plugins.json" \
		--mount="${probe}:/probe.php" \
		--mount="${site_work}/out:/out" \
		"${mounts[@]}" \
		--login
}

# Snapshot expected hashes from the repository copies used by each site.
snapshot_expected() {
	local name="$1"
	local config="$2"
	local site_work="${WORK}/${name}"
	mkdir -p "${site_work}/expected"
	python3 - "$config" "$HOST_ROOT" "$site_work" << 'PY'
import json, os, shutil, sys
config = json.loads(open(sys.argv[1]).read())
host, work = sys.argv[2], sys.argv[3]
expected = os.path.join(work, "expected")
theme_dir = os.path.join(host, config["themeDir"])
theme_root = config["playgroundThemeRoot"].strip("/")
shutil.copytree(theme_dir, os.path.join(expected, theme_root))
sections = config.get("sections") or [{
    "id": "content",
    "contentDir": config.get("contentDir"),
    "playgroundRoot": config.get("playgroundContentRoot"),
}]
for section in sections:
    dest = os.path.join(expected, section["playgroundRoot"].strip("/"))
    shutil.copytree(os.path.join(host, section["contentDir"]), dest)
PY
	hash_tree "${site_work}/expected" "${site_work}/expected.sha256"
}

collect_actual() {
	local name="$1"
	local config="$2"
	local site_work="${WORK}/${name}"
	mkdir -p "${site_work}/actual"
	python3 - "$config" "$site_work" << 'PY'
import json, os, shutil, sys
config = json.loads(open(sys.argv[1]).read())
work = sys.argv[2]
actual = os.path.join(work, "actual")
if os.path.isdir(actual):
    shutil.rmtree(actual)
theme_root = config["playgroundThemeRoot"].strip("/")
shutil.copytree(os.path.join(work, "export-theme"), os.path.join(actual, theme_root))
sections = config.get("sections") or [{
    "id": "content",
    "playgroundRoot": config.get("playgroundContentRoot"),
}]
for section in sections:
    section_id = section["id"] if "id" in section else "content"
    dest = os.path.join(actual, section["playgroundRoot"].strip("/"))
    shutil.copytree(os.path.join(work, "content", section_id), dest)
PY
	hash_tree "${site_work}/actual" "${site_work}/actual.sha256"
}

cat > "${WORK}/boot-probe.php" << 'EOF'
<?php
require '/wordpress/wp-load.php';
wp_set_current_user( 1 );
// The block editor asks the themes REST endpoint for the active theme.
// WordPress creates the user global-styles post while answering that request.
WP_Theme_JSON_Resolver::get_user_global_styles_post_id();
file_put_contents( '/out/boot.txt', "booted\n" );
EOF

cat > "${WORK}/edit-probe.php" << 'EOF'
<?php
require '/wordpress/wp-load.php';
wp_set_current_user( 1 );
WP_Theme_JSON_Resolver::get_user_global_styles_post_id();

function docs_test_find_page( $section_id, $relative ) {
	$pages = get_posts(
		array(
			'post_type'      => 'page',
			'post_status'    => 'publish',
			'posts_per_page' => -1,
		)
	);
	foreach ( $pages as $page ) {
		if ( $relative !== get_post_meta( $page->ID, '_docs_md_path', true ) ) {
			continue;
		}
		$section = docs_md_page_section( $page->ID );
		if ( ( $section['id'] ?? '' ) === $section_id ) {
			return $page;
		}
	}
	return null;
}

function docs_test_scope_urls( $content ) {
	$home = home_url( '/' );
	$content = str_replace( $home, '/scope:wyxc-jfzd-zhqd/', $content );
	$content = preg_replace( '#(href|src)="/(?!scope:)#', '$1="/scope:wyxc-jfzd-zhqd/', $content );
	return $content;
}

function docs_test_save_page( $section_id, $relative, $from, $to ) {
	$page = docs_test_find_page( $section_id, $relative );
	if ( ! $page ) {
		file_put_contents( '/out/edit-error.txt', "missing {$section_id} {$relative}\n", FILE_APPEND );
		return;
	}
	$content = docs_test_scope_urls( $page->post_content );
	if ( false === strpos( $content, $from ) ) {
		file_put_contents( '/out/edit-error.txt', "missing phrase {$from} in {$relative}\n", FILE_APPEND );
		return;
	}
	$content = preg_replace( '/' . preg_quote( $from, '/' ) . '/', $to, $content, 1 );
	wp_update_post(
		array(
			'ID'           => $page->ID,
			'post_content' => wp_slash( $content ),
		)
	);
}

docs_test_save_page( 'landing', 'index.md', 'pull request with the changed files', 'pull req__uest with the changed files' );
docs_test_save_page( 'docs', 'index.md', 'start from a template', 'start from a templates' );
docs_test_save_page( 'blog', 'docs-only.md', 'handbook model', 'handbook models' );
file_put_contents( '/out/boot.txt', "edited\n" );
EOF

echo "===== Marketing no-edit boot ====="
snapshot_expected marketing "${ROOT}/docs-site.json"
run_site marketing "${ROOT}/docs-site.json" "${ROOT}/blueprints/edit.json" "${WORK}/boot-probe.php"
collect_actual marketing "${ROOT}/docs-site.json"
assert_same_tree "${WORK}/marketing/expected.sha256" "${WORK}/marketing/actual.sha256" "marketing-boot"

echo "===== Marketing one-word edits ====="
# Fresh copy so the edit run starts from the repository bytes.
rm -rf "${WORK}/marketing/content" "${WORK}/marketing/theme" "${WORK}/marketing/export-theme" "${WORK}/marketing/out"
mkdir -p "${WORK}/marketing/out"
run_site marketing "${ROOT}/docs-site.json" "${ROOT}/blueprints/edit.json" "${WORK}/edit-probe.php"
if [ -f "${WORK}/marketing/out/edit-error.txt" ]; then
	cat "${WORK}/marketing/out/edit-error.txt" >&2
	fail "marketing edit probe could not save a page"
fi
assert_one_line_diff \
	"${HOST_ROOT}/docs/marketing/landing/index.md" \
	"${WORK}/marketing/content/landing/index.md" \
	"landing"
assert_one_line_diff \
	"${HOST_ROOT}/docs/marketing/docs/index.md" \
	"${WORK}/marketing/content/docs/index.md" \
	"docs"
assert_one_line_diff \
	"${HOST_ROOT}/docs/marketing/blog/docs-only.md" \
	"${WORK}/marketing/content/blog/docs-only.md" \
	"blog"

python3 - << PY
from pathlib import Path
landing = Path("${WORK}/marketing/content/landing/index.md").read_text()
assert "order: 0" not in landing, landing
assert "/scope:" not in landing, landing
assert "[read the quickstart](/docs/quickstart/)" in landing, landing
assert "pull req__uest with the changed files" in landing, landing
theme = Path("${WORK}/marketing/export-theme/theme.json").read_text()
repo = Path("${HOST_ROOT}/docs/marketing/theme/theme.json").read_text()
assert theme == repo, "theme.json changed during a page edit"
print("PASS landing kept authored front matter, links, and theme.json")
PY

# Other files in the marketing export must stay unchanged.
python3 - << PY
import hashlib, os
from pathlib import Path
repo = Path("${HOST_ROOT}/docs/marketing")
work_roots = {
    "landing": Path("${WORK}/marketing/content/landing"),
    "docs": Path("${WORK}/marketing/content/docs"),
    "blog": Path("${WORK}/marketing/content/blog"),
    "theme": Path("${WORK}/marketing/export-theme"),
}
allowed = {
    "landing/index.md",
    "docs/index.md",
    "blog/docs-only.md",
}
changed = []
for dirpath, dirnames, filenames in os.walk(repo):
    dirnames[:] = [name for name in dirnames if name not in ("output", "node_modules")]
    for name in filenames:
        path = Path(dirpath) / name
        rel = path.relative_to(repo).as_posix()
        section = rel.split("/", 1)[0]
        rest = rel.split("/", 1)[1] if "/" in rel else ""
        if section not in work_roots:
            continue
        current = work_roots[section] / rest
        if not current.is_file() or current.read_bytes() != path.read_bytes():
            changed.append(rel)
if sorted(changed) != sorted(allowed):
    raise SystemExit("unexpected marketing changes: " + ", ".join(changed))
print("PASS marketing edits touched only the three edited pages")
PY

for template in docs-only landing-docs landing-only mini-blog project-site; do
	echo "===== ${template} no-edit boot ====="
	config="${ROOT}/templates/${template}/docs-site.json"
	blueprint="${ROOT}/templates/${template}/blueprint/edit.json"
	snapshot_expected "$template" "$config"
	run_site "$template" "$config" "$blueprint" "${WORK}/boot-probe.php"
	collect_actual "$template" "$config"
	assert_same_tree "${WORK}/${template}/expected.sha256" "${WORK}/${template}/actual.sha256" "${template}-boot"
done

echo "Clean export diff checks passed."
