#!/usr/bin/env bash
# Browser-driven Playground saves. Each case asserts the full export diff.
set -euo pipefail

source "$(cd "$(dirname "$0")" && pwd)/kit-paths.sh"
ROOT="${KIT}"
HOST_ROOT="${HOST}"
CLI_PACKAGE="${PLAYGROUND_CLI_PACKAGE:-@wp-playground/cli@latest}"
WORK="$(mktemp -d)"
trap 'stop_server; rm -rf "${WORK}"' EXIT

fail() {
	echo "FAIL $*" >&2
	exit 1
}

CHROME="${CHROME_PATH:-}"
if [ -z "${CHROME}" ]; then
	for candidate in /usr/bin/google-chrome /usr/bin/chromium /usr/bin/chromium-browser /usr/local/bin/google-chrome; do
		if [ -x "${candidate}" ]; then
			CHROME="${candidate}"
			break
		fi
	done
fi
[ -n "${CHROME}" ] || fail "Chrome is required for the editor export tests."

CACHE="${ROOT}/.cache/theme-blocks"
if [ ! -d "${CACHE}/node_modules/puppeteer-core" ]; then
	npm install --prefix "${CACHE}" puppeteer-core --no-fund --no-audit
fi

SERVER_PID=""
stop_server() {
	if [ -n "${SERVER_PID}" ]; then
		kill -- "-${SERVER_PID}" 2>/dev/null || true
		wait "${SERVER_PID}" 2>/dev/null || true
		SERVER_PID=""
	fi
}

assert_only_diff() {
	local before_root="$1"
	local after_root="$2"
	local expected_file="$3"
	local label="$4"
	python3 - "$before_root" "$after_root" "$expected_file" "$label" << 'PY'
import os, sys, difflib
before_root, after_root, expected_file, label = sys.argv[1:]
changed = []
for dirpath, dirnames, filenames in os.walk(before_root):
    dirnames[:] = [name for name in dirnames if name not in ("output", "node_modules")]
    for name in filenames:
        src = os.path.join(dirpath, name)
        rel = os.path.relpath(src, before_root).replace(os.sep, "/")
        dst = os.path.join(after_root, rel)
        before = open(src, "rb").read()
        after = open(dst, "rb").read() if os.path.isfile(dst) else None
        if after != before:
            changed.append(rel)
if changed != [expected_file]:
    print(f"FAIL {label} changed {changed}, expected only {expected_file}", file=sys.stderr)
    sys.exit(1)
before = open(os.path.join(before_root, expected_file), encoding="utf-8").read().splitlines()
after = open(os.path.join(after_root, expected_file), encoding="utf-8").read().splitlines()
diff = [line for line in difflib.unified_diff(before, after, lineterm="") if line.startswith(("+", "-")) and not line.startswith(("+++", "---"))]
if len(diff) != 2:
    print(f"FAIL {label} diff is not one line", file=sys.stderr)
    print("\n".join(diff), file=sys.stderr)
    sys.exit(1)
print(f"PASS {label}")
print(diff[0])
print(diff[1])
PY
}

snapshot_tree() {
	local src="$1"
	local dest="$2"
	rm -rf "${dest}"
	mkdir -p "${dest}"
	cp -a "${src}/." "${dest}/"
}

start_site() {
	local name="$1"
	local config="$2"
	local blueprint="$3"
	local port="$4"
	stop_server
	local site="${WORK}/${name}"
	rm -rf "${site}"
	mkdir -p "${site}/theme" "${site}/export-theme" "${site}/plugins" "${site}/log"
	local theme_dir theme_root
	theme_dir="${HOST_ROOT}/$(php -r '$c=json_decode(file_get_contents($argv[1]), true); echo $c["themeDir"];' "${config}")"
	theme_root="$(php -r '$c=json_decode(file_get_contents($argv[1]), true); echo rtrim($c["playgroundThemeRoot"], "/");' "${config}")"
	cp -a "${theme_dir}/." "${site}/theme/"
	cp -a "${theme_dir}/." "${site}/export-theme/"
	cp -a "${ROOT}/plugins/docs-markdown" "${site}/plugins/docs-markdown"
	cp "${config}" "${site}/docs-site.json"

	python3 - "${config}" "${HOST_ROOT}" "${site}" << 'PY'
import json, os, shutil, sys
config = json.loads(open(sys.argv[1]).read())
host, site = sys.argv[2], sys.argv[3]
sections = config.get("sections") or [{
    "id": "content",
    "contentDir": config.get("contentDir"),
    "playgroundRoot": config.get("playgroundContentRoot"),
}]
mounts = []
for section in sections:
    section_id = section.get("id", "content")
    dest = os.path.join(site, "content", section_id)
    shutil.copytree(os.path.join(host, section["contentDir"]), dest)
    mounts.append(dest + ":" + section["playgroundRoot"].rstrip("/"))
open(os.path.join(site, "mounts.txt"), "w").write("\n".join(mounts) + "\n")
PY

	python3 - "${blueprint}" "${site}/edit.json" << 'PY'
import json, sys
blueprint = json.loads(open(sys.argv[1]).read())
steps = []
for step in blueprint.get("steps", []):
    kind = step.get("step")
    if kind in ("unzip", "installTheme"):
        continue
    if kind == "runPHP" and "/repo/" in step.get("code", ""):
        continue
    plugin = step.get("pluginData") or {}
    if kind == "installPlugin" and str(plugin.get("path", "")).endswith("plugins/docs-markdown"):
        continue
    if kind == "writeFile" and step.get("path") == "/site-plugins.json":
        continue
    steps.append(step)
steps.insert(0, {"step": "runPHP", "code": "<?php require '/wordpress/wp-load.php'; require_once ABSPATH . 'wp-admin/includes/plugin.php'; switch_theme('playground-docs'); activate_plugin('docs-markdown/docs-markdown.php');"})
blueprint["steps"] = steps
open(sys.argv[2], "w").write(json.dumps(blueprint))
PY

	local mount_args=()
	while IFS= read -r mount; do
		mount_args+=(--mount="${mount}")
	done < "${site}/mounts.txt"

	setsid npx --yes "${CLI_PACKAGE}" server \
		--port="${port}" \
		--login \
		--blueprint="${site}/edit.json" \
		--mount="${site}/theme:/wordpress/wp-content/themes/playground-docs" \
		--mount="${site}/export-theme:${theme_root}" \
		--mount="${site}/plugins/docs-markdown:/wordpress/wp-content/plugins/docs-markdown" \
		--mount="${site}/docs-site.json:/docs-site.json" \
		--mount="${ROOT}/site-plugins.json:/site-plugins.json" \
		--workers=1 \
		"${mount_args[@]}" \
		> "${site}/log/server.log" 2>&1 &
	SERVER_PID=$!

	for _ in $(seq 1 90); do
		if curl -sf -o /dev/null "http://127.0.0.1:${port}/wp-admin/site-editor.php"; then
			return 0
		fi
		sleep 1
	done
	cat "${site}/log/server.log" >&2
	fail "${name} Playground did not start"
}

run_case() {
	NODE_PATH="${CACHE}/node_modules" node "${ROOT}/scripts/editor-export-cases.cjs" \
		--url "http://127.0.0.1:$1" \
		--chrome "${CHROME}" \
		"${@:2}"
}

PORT=9500

echo "===== Marketing editor saves ====="
start_site marketing "${ROOT}/docs-site.json" "${ROOT}/blueprints/edit.json" "${PORT}"
SITE="${WORK}/marketing"

snapshot_tree "${SITE}/export-theme" "${SITE}/before-hero"
run_case "${PORT}" --action bold-landing-hero
assert_only_diff "${SITE}/before-hero" "${SITE}/export-theme" "templates/landing.html" "landing-hero-bold"
grep -q '<strong>Markdown in your repo stays the source of truth</strong>' "${SITE}/export-theme/templates/landing.html"

snapshot_tree "${SITE}/export-theme" "${SITE}/before-header"
run_case "${PORT}" --action edit-header
assert_only_diff "${SITE}/before-header" "${SITE}/export-theme" "parts/header.html" "header-text"

snapshot_tree "${SITE}/export-theme" "${SITE}/before-color"
run_case "${PORT}" --action change-background
assert_only_diff "${SITE}/before-color" "${SITE}/export-theme" "theme.json" "global-styles-color"
grep -q '"background": "#ffffff"' "${SITE}/export-theme/theme.json"

# Markdown bold uses the page editor, then the Markdown file is the export.
snapshot_tree "${SITE}/content/docs" "${SITE}/before-docs"
run_case "${PORT}" --action bold-markdown --slug quickstart --phrase "Copy the"
assert_only_diff "${SITE}/before-docs" "${SITE}/content/docs" "quickstart.md" "markdown-bold"

declare -A KIT_EDIT=(
	[docs-only]="page|Contents|Contentz|templates/page.html"
	[landing-docs]="page|Contents|Contentz|templates/page.html"
	[landing-only]="page|Contents|Contentz|templates/page.html"
	[mini-blog]="page|Contents|Contentz|templates/page.html"
	[project-site]="landing|Northline Key is sample content|Northline Key is sample copy|templates/landing.html"
)

for template in docs-only landing-docs landing-only mini-blog project-site; do
	echo "===== ${template} template edit ====="
	PORT=$((PORT + 1))
	start_site "${template}" "${ROOT}/templates/${template}/docs-site.json" "${ROOT}/templates/${template}/blueprint/edit.json" "${PORT}"
	IFS='|' read -r slug from to relative <<< "${KIT_EDIT[$template]}"
	site="${WORK}/${template}"
	snapshot_tree "${site}/export-theme" "${site}/before"
	run_case "${PORT}" --action edit-template-text --slug "${slug}" --from "${from}" --to "${to}"
	assert_only_diff "${site}/before" "${site}/export-theme" "${relative}" "${template}-template"
done

stop_server
echo "Editor export diff checks passed."
