#!/usr/bin/env bash
# Store or remove one pull request preview on the preview branch.
# Usage:
#   publish-pr-preview.sh publish <pr-number> <site-dir>
#   publish-pr-preview.sh remove <pr-number>
set -euo pipefail

action="${1:-}"
pr="${2:-}"
site="${3:-}"
branch="${PREVIEW_BRANCH:-pr-previews}"
prefix="${PREVIEW_PATH_PREFIX:-pr-preview}"

if [ -z "${action}" ] || [ -z "${pr}" ]; then
	echo "Usage: publish-pr-preview.sh publish|remove <pr-number> [site-dir]" >&2
	exit 1
fi

root="$(git rev-parse --show-toplevel)"
work="$(mktemp -d)"
cleanup() { rm -rf "${work}"; }
trap cleanup EXIT

git -C "${root}" fetch origin "${branch}" >/dev/null 2>&1 || true
if git -C "${root}" rev-parse --verify "origin/${branch}" >/dev/null 2>&1; then
	git -C "${root}" worktree add -B "${branch}" "${work}" "origin/${branch}"
else
	git -C "${root}" worktree add --detach "${work}" HEAD
	git -C "${work}" checkout --orphan "${branch}"
	git -C "${work}" rm -rf . >/dev/null 2>&1 || true
	find "${work}" -mindepth 1 -maxdepth 1 ! -name .git -exec rm -rf {} +
	printf '%s\n' '# Pull request previews' '' 'Built documentation previews for open pull requests.' > "${work}/README.md"
fi

dest="${work}/${prefix}/pr-${pr}"
if [ "${action}" = "publish" ]; then
	if [ -z "${site}" ] || [ ! -f "${site}/index.html" ]; then
		echo "Preview site is missing index.html" >&2
		exit 1
	fi
	rm -rf "${dest}"
	mkdir -p "${dest}"
	cp -a "${site}/." "${dest}/"
	touch "${dest}/.nojekyll"
elif [ "${action}" = "remove" ]; then
	rm -rf "${dest}"
else
	echo "Unknown action: ${action}" >&2
	exit 1
fi

git -C "${work}" add -A
if git -C "${work}" diff --cached --quiet; then
	echo "Preview branch already up to date"
else
	git -C "${work}" -c user.name='github-actions[bot]' -c user.email='41898282+github-actions[bot]@users.noreply.github.com' \
		commit -m "preview: ${action} pr-${pr}"
	git -C "${work}" push origin "HEAD:${branch}"
fi

git -C "${root}" worktree remove --force "${work}"
trap - EXIT
rm -rf "${work}"
