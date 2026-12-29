#!/usr/bin/env bash
# Build each site template so the examples stay publishable.
set -euo pipefail

source "$(cd "$(dirname "$0")" && pwd)/kit-paths.sh"
TEMPLATES="${KIT}/templates"

build_template() {
	local name="$1"
	local config="${TEMPLATES}/${name}/docs-site.json"
	local out="${KIT}/output/examples/${name}"
	local blueprints="${out}/blueprints"

	echo "===== Building template ${name} ====="
	DOCS_SITE_CONFIG="${config}" \
	DOCS_BLUEPRINT_DIR="${blueprints}" \
	DOCS_SITE_OUTPUT="${out}" \
	bash "${KIT}/scripts/build-static-site.sh"

	test -f "${out}/site/index.html"
}

build_template docs-only
grep -q 'docs-only template' "${KIT}/output/examples/docs-only/site/index.html"
test -f "${KIT}/output/examples/docs-only/site/getting-started/index.html"

build_template landing-docs
grep -q 'landing-hero' "${KIT}/output/examples/landing-docs/site/index.html"
grep -q 'quiet writing desk' "${KIT}/output/examples/landing-docs/site/index.html"
grep -q 'Read the docs' "${KIT}/output/examples/landing-docs/site/index.html"
test -f "${KIT}/output/examples/landing-docs/site/docs/index.html"
grep -q 'Lumen Desk documentation' "${KIT}/output/examples/landing-docs/site/docs/index.html"
test -f "${KIT}/output/examples/landing-docs/site/docs/getting-started/installation/index.html"

build_template landing-only
grep -q 'landing-hero' "${KIT}/output/examples/landing-only/site/index.html"
grep -q 'one-page project site' "${KIT}/output/examples/landing-only/site/index.html"
test ! -f "${KIT}/output/examples/landing-only/site/docs/index.html"

build_template mini-blog
grep -q 'guide site' "${KIT}/output/examples/mini-blog/site/index.html"
test -f "${KIT}/output/examples/mini-blog/site/blog/index.html"
test -f "${KIT}/output/examples/mini-blog/site/blog/focus-mode/index.html"

build_template project-site
grep -q 'Northline' "${KIT}/output/examples/project-site/site/index.html"
grep -q 'assets/site.css' "${KIT}/output/examples/project-site/site/index.html"
test -f "${KIT}/output/examples/project-site/site/docs/index.html"
test -f "${KIT}/output/examples/project-site/site/docs/quick-start/index.html"
test -f "${KIT}/output/examples/project-site/site/docs/index.md"
test -f "${KIT}/output/examples/project-site/site/blog/index.html"
test -f "${KIT}/output/examples/project-site/site/search/index.html"
python3 - "${KIT}/output/examples/project-site/site" << 'PY'
import json, sys
from pathlib import Path
site = Path(sys.argv[1])
entries = []
for path in sorted(site.rglob("index.html")):
    rel = path.relative_to(site).as_posix()
    if rel.startswith("docs/"):
        kind = "Docs"
    elif rel.startswith("blog/") and rel != "blog/index.html":
        kind = "Guide"
    else:
        continue
    text = path.read_text(errors="ignore")
    title = path.parent.name.replace("-", " ")
    if "<title>" in text:
        title = text.split("<title>", 1)[1].split("<", 1)[0]
    entries.append({
        "url": rel.replace("index.html", ""),
        "title": title,
        "kind": kind,
        "heading": title,
        "text": " ".join(text.split())[:500],
    })
payload = json.dumps({"entries": entries})
out = site / "assets" / "search-index.json"
out.parent.mkdir(parents=True, exist_ok=True)
out.write_text(payload)
# The static export rewrites the search script URL to this page-relative path.
(site / "search" / "search-index.json").write_text(payload)
print(f"Wrote {len(entries)} search entries")
PY
test -f "${KIT}/output/examples/project-site/site/assets/search-index.json"

echo "Example templates built."
