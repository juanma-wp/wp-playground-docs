#!/usr/bin/env bash
# Rewrite theme templates, parts, and patterns to the block editor serializer form.
# Pass --check to fail when a file is not already in that form.
set -euo pipefail

source "$(cd "$(dirname "$0")" && pwd)/kit-paths.sh"
ROOT="${KIT}"
HOST_ROOT="${HOST}"
CLI_PACKAGE="${PLAYGROUND_CLI_PACKAGE:-@wp-playground/cli@latest}"
CHECK=0
if [ "${1:-}" = "--check" ]; then
	CHECK=1
fi

CHROME="${CHROME_PATH:-}"
if [ -z "${CHROME}" ]; then
	for candidate in /usr/bin/google-chrome /usr/bin/chromium /usr/bin/chromium-browser /usr/local/bin/google-chrome; do
		if [ -x "${candidate}" ]; then
			CHROME="${candidate}"
			break
		fi
	done
fi
if [ -z "${CHROME}" ]; then
	echo "Chrome is required to run the block editor serializer." >&2
	exit 1
fi

CACHE="${ROOT}/.cache/theme-blocks"
if [ ! -d "${CACHE}/node_modules/puppeteer-core" ]; then
	npm install --prefix "${CACHE}" puppeteer-core --no-fund --no-audit
fi

mapfile -t FILES < <(python3 - "${HOST_ROOT}" << 'PY'
import os, sys
host = sys.argv[1]
roots = [
    os.path.join(host, "docs/theme"),
    os.path.join(host, "docs/marketing/theme"),
]
templates = os.path.join(host, "docs/templates")
if os.path.isdir(templates):
    for name in sorted(os.listdir(templates)):
        theme = os.path.join(templates, name, "theme")
        if os.path.isdir(theme):
            roots.append(theme)
for root in roots:
    for folder in ("templates", "parts", "patterns"):
        directory = os.path.join(root, folder)
        if not os.path.isdir(directory):
            continue
        for dirpath, _, filenames in os.walk(directory):
            for filename in sorted(filenames):
                if filename.endswith((".html", ".php")):
                    print(os.path.join(dirpath, filename))
PY
)

if [ "${#FILES[@]}" -eq 0 ]; then
	echo "No theme templates, parts, or patterns found." >&2
	exit 1
fi

WORK="$(mktemp -d)"
PORT="${THEME_BLOCK_PORT:-9468}"
cleanup() {
	if [ -n "${SERVER_PID:-}" ]; then
		kill "${SERVER_PID}" 2>/dev/null || true
		wait "${SERVER_PID}" 2>/dev/null || true
	fi
	rm -rf "${WORK}"
}
trap cleanup EXIT

cat > "${WORK}/blueprint.json" << 'EOF'
{
  "landingPage": "/wp-admin/site-editor.php",
  "login": true,
  "preferredVersions": { "wp": "latest", "php": "8.3" },
  "steps": [
    {
      "step": "runPHP",
      "code": "<?php require '/wordpress/wp-load.php'; switch_theme('playground-docs');"
    }
  ]
}
EOF

npx --yes "${CLI_PACKAGE}" server \
	--port="${PORT}" \
	--login \
	--blueprint="${WORK}/blueprint.json" \
	--mount="${HOST_ROOT}/docs/theme:/wordpress/wp-content/themes/playground-docs" \
	--workers=1 \
	> "${WORK}/server.log" 2>&1 &
SERVER_PID=$!

for _ in $(seq 1 60); do
	if curl -sf -o /dev/null "http://127.0.0.1:${PORT}/"; then
		break
	fi
	sleep 1
done
if ! curl -sf -o /dev/null "http://127.0.0.1:${PORT}/"; then
	echo "Playground did not start." >&2
	cat "${WORK}/server.log" >&2
	exit 1
fi

NODE_PATH="${CACHE}/node_modules" node "${ROOT}/scripts/theme-block-serializer.cjs" \
	--url "http://127.0.0.1:${PORT}" \
	--chrome "${CHROME}" \
	$( [ "${CHECK}" = "1" ] && echo --check ) \
	"${FILES[@]}"
