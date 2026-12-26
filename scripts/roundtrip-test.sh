#!/usr/bin/env bash
# Import Markdown, change one sentence in the block editor model, write back, diff.
set -euo pipefail

ROOT="$(cd "$(dirname "$0")/.." && pwd)"
WORK="$(mktemp -d)"
CLI_PACKAGE="${PLAYGROUND_CLI_PACKAGE:-@wp-playground/cli@latest}"

cp -a "${ROOT}/docs" "${WORK}/docs"
mkdir -p "${WORK}/output"

npx --yes "${CLI_PACKAGE}" run-blueprint \
	--blueprint="${ROOT}/blueprints/roundtrip.json" \
	--mount="${WORK}/docs:/docs" \
	--mount="${ROOT}/theme:/wordpress/wp-content/themes/playground-docs" \
	--mount="${ROOT}/plugins/docs-markdown:/wordpress/wp-content/plugins/docs-markdown" \
	--mount="${WORK}/output:/output"

echo "===== Unchanged FAQ save (should be empty) ====="
diff -u "${WORK}/output/roundtrip-faq-before.md" "${WORK}/output/roundtrip-faq-after.md" || true

echo "===== Usage page after one sentence change ====="
diff -u "${WORK}/output/roundtrip-before.md" "${WORK}/output/roundtrip-after.md" || true

mkdir -p "${ROOT}/output"
cp "${WORK}/output/roundtrip-before.md" "${ROOT}/output/roundtrip-before.md"
cp "${WORK}/output/roundtrip-after.md" "${ROOT}/output/roundtrip-after.md"
diff -u "${WORK}/output/roundtrip-before.md" "${WORK}/output/roundtrip-after.md" > "${ROOT}/output/roundtrip.diff" || true

echo "Wrote ${ROOT}/output/roundtrip.diff"
rm -rf "${WORK}"
