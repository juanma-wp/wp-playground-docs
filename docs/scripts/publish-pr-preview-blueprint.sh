#!/usr/bin/env bash
# Publish a pinned preview blueprint and print its raw GitHub URL.
set -euo pipefail

if [ "$#" -lt 3 ]; then
	echo "Usage: publish-pr-preview-blueprint.sh <owner/repo> <head-sha> <blueprint.json>" >&2
	exit 1
fi

repo="$1"
sha="$2"
file="$3"
branch="playground-preview-blueprints"
path="${sha}.json"

if ! gh api "repos/${repo}/git/ref/heads/${branch}" >/dev/null 2>&1; then
	base="$(gh api "repos/${repo}/git/ref/heads/main" --jq .object.sha)"
	gh api "repos/${repo}/git/refs" -f ref="refs/heads/${branch}" -f sha="${base}" >/dev/null
fi

content="$(base64 -w 0 "${file}")"
existing="$(gh api "repos/${repo}/contents/${path}?ref=${branch}" --jq .sha 2>/dev/null || true)"
if [ -n "${existing}" ]; then
	gh api --method PUT "repos/${repo}/contents/${path}" \
		-f message="Pin Playground preview blueprint for ${sha}" \
		-f content="${content}" \
		-f branch="${branch}" \
		-f sha="${existing}" >/dev/null
else
	gh api --method PUT "repos/${repo}/contents/${path}" \
		-f message="Pin Playground preview blueprint for ${sha}" \
		-f content="${content}" \
		-f branch="${branch}" >/dev/null
fi

echo "https://raw.githubusercontent.com/${repo}/${branch}/${path}"
