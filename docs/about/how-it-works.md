---
title: How it works
order: 16
slug: how-it-works
---

Markdown in `docs/` is the source of truth. WordPress is the editor and the renderer. GitHub Pages serves the static export.

## Edit path

1. A reader clicks **Edit this page**. The header link and the link at the bottom of the page open the same Markdown page in the block editor.
2. WordPress Playground loads this repository with a blueprint.
3. The Markdown files become pages in the block editor.
4. Saving a page writes Markdown back to `docs/`. A new page becomes a new `.md` file.
5. **Propose these changes** opens Playground’s Export to GitHub window. The pull request contains only `docs/`.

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
