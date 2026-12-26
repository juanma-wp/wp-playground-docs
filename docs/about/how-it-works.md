---
title: How it works
order: 16
slug: how-it-works
---

Markdown in `docs/` is the source of truth. WordPress is the editor and the renderer. GitHub Pages serves the static export.

## Edit path

1. A reader clicks **Edit this page** for one page, or **Edit the docs** in the header to open the Pages list.
2. WordPress Playground loads this repository with a blueprint.
3. The Markdown files become pages in the block editor.
4. Saving a page writes Markdown back to `docs/`. A new page becomes a new `.md` file.
5. Playground export opens a pull request that contains only `docs/`.

Use [Edit the docs](https://playground.wordpress.net/?blueprint-url=https%3A%2F%2Fraw.githubusercontent.com%2Fjuanma-wp%2Fwp-playground-docs%2Fmain%2Fblueprints%2Fedit.json&storage=temp&gh-ensure-auth=yes&ghexport-repo-url=https%3A%2F%2Fgithub.com%2Fjuanma-wp%2Fwp-playground-docs&ghexport-content-type=custom-paths&ghexport-playground-root=%2Fdocs&ghexport-repo-root=%2Fdocs&ghexport-path=.&ghexport-pr-action=create&ghexport-commit-message=Docs%3A%20update%20documentation&ghexport-allow-include-zip=no&url=%2Fwp-admin%2Fedit.php%3Fpost_type%3Dpage) to open the Pages list with every sample page loaded.

## Publish path

1. A push to `main` starts the Pages workflow.
2. Playground CLI imports `docs/` and renders the block theme.
3. StillPress exports static HTML with relative URLs.
4. Pagefind builds the search index.
5. The export writes `llms.txt` and a Markdown copy next to each HTML page.
6. GitHub Pages publishes the artifact at `/wp-playground-docs/`.

```text
docs/*.md -> Playground block editor -> pull request
main -> Playground CLI -> StillPress -> Pagefind -> GitHub Pages
```

The [Formatting reference](../showcase/index.md) records which Markdown survives a save.
