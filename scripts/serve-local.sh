#!/usr/bin/env bash
# Serve the WordPress documentation site locally with Playground CLI.
set -euo pipefail

ROOT="$(cd "$(dirname "$0")/.." && pwd)"
CLI_PACKAGE="${PLAYGROUND_CLI_PACKAGE:-@wp-playground/cli@latest}"

npx --yes "${CLI_PACKAGE}" server \
	--blueprint="${ROOT}/blueprints/serve.json" \
	--mount="${ROOT}/docs:/docs" \
	--mount="${ROOT}/theme:/wordpress/wp-content/themes/playground-docs" \
	--mount="${ROOT}/plugins/docs-markdown:/wordpress/wp-content/plugins/docs-markdown" \
	--login
