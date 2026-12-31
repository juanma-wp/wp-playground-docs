---
title: docs-site.json
slug: docs-site-json
order: 2
---

`docs-site.json` is the site config.

| Field | Meaning |
| --- | --- |
| `repository` | GitHub `owner/name` used by Playground and edit links |
| `branch` | Branch Playground loads |
| `kitDir` | Folder that contains the kit |
| `contentDir` | Default Markdown folder |
| `themeDir` | Block theme folder |
| `playgroundContentRoot` | Where Playground mounts the default content. Use the same path as `contentDir`, with a leading slash, so GitHub export can read the saved Markdown. |
| `playgroundThemeRoot` | Where Playground mounts the theme. Use the same path as `themeDir`, with a leading slash. |
| `siteTitle` | Site title |
| `pagesBasePath` | Public base path |
| `editBlueprint` | Optional repository path of the edit blueprint. Defaults to `<kitDir>/blueprints/edit.json`. |
| `sections` | Optional list of site sections |

Omit `sections` and the site stays docs-only: `contentDir` is published at `/`.

Each section has `type`, `path`, `contentDir`, and `playgroundRoot`. `type` is `landing`, `docs`, `blog`, or `search`. `id` is optional and defaults to the type. `path` is the URL prefix. Set `playgroundRoot` to `/` plus `contentDir` so the editor writes Markdown where the GitHub export reads it.

The published **Edit this page** links load `editBlueprint`. The kit templates set that field to their own `docs/templates/<name>/blueprint/edit.json`. If you copy a template config into your project, remove `editBlueprint` or point it at the blueprint `generate-blueprints.php` writes, then run that script.
