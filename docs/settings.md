---
title: Settings
order: 4
slug: settings
---

All options live under **Settings → Juanma Floating TOC**. They are stored in the `aftoc_settings` option and are removed on uninstall.

| Setting | Default | Description |
| --- | --- | --- |
| Minimum headings | `3` | The TOC is inserted only when the content has at least this many top-level `h2` headings (1–20). |
| Heading levels | `h2` and `h3` | Include `h2` only, `h2` and `h3`, or `h2`, `h3` and `h4`. |
| Default title | empty | Leave empty to use the translated default (“On this page”). |
| Floating copy | on | Show a floating copy of the TOC once the in-content card has scrolled away. |
| Hide hand-written TOCs | on | Hide a “Table of Contents” heading, lists of in-page links, or a core Table of Contents block when the automatic TOC is shown. |
| Post types | `post` | Public post types on which the TOC may appear (pages and custom types can be enabled). |
| Disable default CSS | off | Do not load the plugin stylesheet. Use this if the theme provides its own styles. |

## CSS custom properties

The default stylesheet uses the active block theme’s `theme.json` variables when they exist. You can override these in your theme, or disable the default CSS and write your own:

- `--aftoc-border`, `--aftoc-accent`, `--aftoc-muted`
- `--aftoc-bg`
- `--aftoc-radius`
- `--aftoc-font-family`
- `--aftoc-font-size`
- `--aftoc-pad` and `--aftoc-gap`
- `--aftoc-shadow`
- `--aftoc-float-bg` and `--aftoc-float-fg`

The in-content card is capped at `--wp--style--global--content-size`. The floating column is positioned in script beside the text.

Developers can change the same behaviour with [filters](developers/filters.md).
