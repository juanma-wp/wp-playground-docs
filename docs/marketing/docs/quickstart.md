---
title: Quickstart
slug: quickstart
order: 1
---

1. Copy the `docs/` folder into the project.
2. Edit `docs/docs-site.json`.
3. Run `php docs/scripts/generate-blueprints.php`.
4. Copy `docs/workflows/pages.yml` to `.github/workflows/pages.yml`.
5. Copy `docs/workflows/pr-preview.yml` to `.github/workflows/pr-preview.yml` if pull requests should comment with one Playground preview link per changed page.
6. Build with `bash docs/scripts/build-static-site.sh`.

The published folder is `docs/output/site`.
