#!/usr/bin/env bash
# Build the marketing site and copy each template demo into demos/.
set -euo pipefail

source "$(cd "$(dirname "$0")" && pwd)/kit-paths.sh"

bash "${KIT}/scripts/build-static-site.sh"
bash "${KIT}/scripts/build-examples.sh"

for name in docs-only landing-docs landing-only mini-blog project-site; do
	dest="${KIT}/output/site/demos/${name}"
	rm -rf "${dest}"
	mkdir -p "${dest}"
	cp -a "${KIT}/output/examples/${name}/site/." "${dest}/"
	test -f "${dest}/index.html"
done

echo "Pages site with demos written to ${KIT}/output/site"
