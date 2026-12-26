---
title: Juanma Floating TOC
order: 1
slug: home
---

Juanma Floating TOC builds a table of contents from post headings and keeps a floating copy on screen while you read.

When a post has enough headings, the plugin inserts a TOC before the first section. As that in-content card scrolls away, a floating copy stays with you: a column beside the text on wide screens, or a compact button in the corner on smaller ones. The current section is highlighted.

The TOC is generated when the content is rendered. Nothing is written back into the post, so you can switch the plugin off without leftover shortcodes or blocks.

![Document icon with a yellow table-of-contents card, beside the prompt “~/ Juanma Floating TOC” and the line “a floating table of contents that follows you”.](assets/readme-header.png)

## What you get

- Automatic TOC from `h2` headings, and optionally `h3` / `h4`.
- Existing heading IDs are kept; missing IDs are added at render time.
- Floating copy with scroll highlighting, keyboard-friendly controls, and respect for `prefers-reduced-motion`.
- Optional hiding of a hand-written “Table of Contents” heading, a list of in-page links, or a core Table of Contents block.
- Settings for minimum headings, levels, title, post types, the floating copy, and whether to load the default CSS.
- Developer filters for per-post control and theming.
- No remote services: the plugin does not call out to third-party APIs.

The default title is translatable (“On this page”). For a per-post language that is not the site locale, use the [`aftoc_label` filter](developers/filters.md).

Continue with [Installation](installation.md), [Usage](usage.md), or [Settings](settings.md).

Source: [juanma-wp/juanma-floating-toc](https://github.com/juanma-wp/juanma-floating-toc).
