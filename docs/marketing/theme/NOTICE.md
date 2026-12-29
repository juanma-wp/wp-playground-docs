# Playground Docs theme

Adapted from the `playground-docs` block theme in
[adamziel/playground-docs-workflow](https://github.com/adamziel/playground-docs-workflow)
(GPL-2.0-or-later).

This version is a standalone block theme (no Twenty Twenty-Four parent) with a
page-list sidebar, Pagefind search modal, breadcrumbs, previous/next links,
an Edit this page link, a mobile hamburger drawer for the sidebar, and a desktop contents column.

Previous/next navigation is inspired by the adjacent navigation in
Automattic/docspress `theme/inc/blocks.php` (GPL-2.0-or-later). The theme
code in this repository is a separate implementation.

## Fonts

The theme bundles these fonts under the SIL Open Font License 1.1. Each
license is in the font's folder under `assets/fonts/`.

- Bricolage Grotesque
- Instrument Sans
- JetBrains Mono

## Integration notes

- The static build switches to this theme after WordPress has loaded, so
  `functions.php` and registered patterns are not available during export.
  Templates and parts carry their full markup; `patterns/` offers the same
  sections in the inserter.
- `style.min.css` must stay identical to `style.css`, because the static build
  links to the `.min.css` name.
- The header keeps the original `core/html` tools block, and `main` keeps
  `data-pagefind-body`. `scripts/cleanup-static-site.php` and Pagefind depend on them.
- Root-relative links such as `/docs/` are rewritten by the static exporter.
- Dark mode follows `prefers-color-scheme` and overrides the palette variables
  at the end of `style.css`.
