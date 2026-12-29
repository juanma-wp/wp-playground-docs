#!/usr/bin/env bash
# Copy the kit into a scratch repository with a different name and build it there.
set -euo pipefail

source "$(cd "$(dirname "$0")" && pwd)/kit-paths.sh"
SCRATCH="$(mktemp -d)"
trap 'rm -rf "${SCRATCH}"' EXIT

mkdir -p "${SCRATCH}/docs"
cp -a "${KIT}/." "${SCRATCH}/docs/"
python3 - << PY
import json
from pathlib import Path
path = Path("${SCRATCH}/docs/docs-site.json")
config = json.loads(path.read_text())
config["repository"] = "example-owner/example-docs"
config["siteTitle"] = "Example Docs"
path.write_text(json.dumps(config, indent=2) + "\n")
PY

git -C "${SCRATCH}" init -q
bash "${SCRATCH}/docs/scripts/build-pages-site.sh"
test -f "${SCRATCH}/docs/output/site/index.html"
test -f "${SCRATCH}/docs/output/site/demos/docs-only/index.html"
grep -q 'Markdown in your repo' "${SCRATCH}/docs/output/site/index.html"
bash "${SCRATCH}/docs/scripts/roundtrip-test.sh"
echo "Portability check passed for example-owner/example-docs"
