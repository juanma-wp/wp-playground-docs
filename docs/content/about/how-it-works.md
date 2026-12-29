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
5. After saving, the editor guide points to Playground’s **Export**, then **Export to GitHub**. The pull request can contain `docs/` and `theme/`.
6. In the same Playground, **Appearance → Editor** changes global styles, templates, template parts, and patterns. Save writes those changes into `theme/`.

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

## Frontend plugins

Optional frontend plugins are listed in `site-plugins.json`. The edit blueprint and the build blueprint both install that list, so the Playground preview matches the published site.

A plugin fits this site when its public output is rendered while the page is built, and its CSS, JavaScript, and other assets are ordinary files. Juanma Floating TOC is one example: it adds the heading list while the page is rendered, then the floating copy runs in the browser from the exported stylesheet and script.

Code Block Pro is the other example. A fenced block such as ` ```php ` opens in the editor as a Code Block Pro block with that language. The theme, line numbers, and copy button come from the site defaults. Saving writes a plain fence with the language again. The static export keeps the highlighted HTML, the stylesheet, and the copy-button script.

These plugins do not fit a static GitHub Pages export, because the published site has no PHP:

- Forms that post to WordPress
- AJAX or REST requests
- Comments
- Login
- Search that depends on a PHP endpoint

The docs search on this site is Pagefind, which runs in the browser against the static export.

To add a compatible plugin, add an entry to `site-plugins.json` with a slug, a source, and any options. The source can be a wordpress.org slug, a GitHub repository with a release zip, or a zip URL. Rebuild the site and check that the exported HTML still works with relative URLs under `/wp-playground-docs/`.
