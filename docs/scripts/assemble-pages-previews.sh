#!/usr/bin/env bash
# Copy active pull request previews into a production Pages export.
# Usage: assemble-pages-previews.sh <site-dir>
set -euo pipefail

site="${1:-}"
branch="${PREVIEW_BRANCH:-pr-previews}"
prefix="${PREVIEW_PATH_PREFIX:-pr-preview}"

if [ -z "${site}" ] || [ ! -d "${site}" ]; then
	echo "Usage: assemble-pages-previews.sh <site-dir>" >&2
	exit 1
fi

root="$(git rev-parse --show-toplevel)"
git -C "${root}" fetch origin "${branch}" >/dev/null 2>&1 || true
if ! git -C "${root}" rev-parse --verify "origin/${branch}" >/dev/null 2>&1; then
	echo "No preview branch ${branch}; publishing production only"
	exit 0
fi

tmp="$(mktemp -d)"
if git -C "${root}" cat-file -e "origin/${branch}:${prefix}" 2>/dev/null; then
	git -C "${root}" archive "origin/${branch}" "${prefix}" | tar -x -C "${tmp}"
fi
if [ -d "${tmp}/${prefix}" ]; then
	rm -rf "${site:?}/${prefix}"
	mkdir -p "${site}/${prefix}"
	cp -a "${tmp}/${prefix}/." "${site}/${prefix}/"
	echo "Assembled previews from ${branch} into ${site}/${prefix}"
else
	echo "Preview branch has no ${prefix}/ directory"
fi
rm -rf "${tmp}"
