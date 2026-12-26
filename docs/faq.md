---
title: FAQ
order: 5
slug: faq
---

## Why is there no TOC on my post?

The plugin inserts a TOC only when the content has at least the configured number of top-level `h2` headings (3 by default). Check **Settings → Juanma Floating TOC**, and confirm the post type is enabled.

## Does the plugin edit my post content?

No. The TOC is generated when the content is rendered. Switching the plugin off leaves the post unchanged.

## Can I use this with a classic theme?

Yes. The plugin is designed to work with block themes and classic themes. It hooks into the Post Content block, uses inherited typography and colors, and does not depend on a page builder.

## How do I change the title on one post?

Leave the default title empty to use the translated “On this page”, or set a site-wide title in settings. For a per-post language, use the [`aftoc_label` filter](developers/filters.md).

## Where do I report a bug?

Open an issue on [juanma-wp/juanma-floating-toc](https://github.com/juanma-wp/juanma-floating-toc/issues).
