---
title: Installation
order: 2
slug: installation
---

Juanma Floating TOC requires WordPress 6.3 or later and PHP 7.4 or later.

## Install the plugin

1. Upload the `juanma-floating-toc` folder to `/wp-content/plugins/`, or install the plugin from the WordPress Plugins screen once it is in the directory.
2. Activate **Juanma Floating TOC**.
3. Optional: go to **Settings → Juanma Floating TOC** to change heading levels, the title, or the post types.

The table of contents appears automatically on the front end when a matching post has enough headings. You do not need to add a shortcode or a block.

## Try it in Playground

These links load a blueprint from the plugin repository:

- [Open in Playground with Twenty Twenty-Five](https://playground.wordpress.net/?blueprint-url=https://raw.githubusercontent.com/juanma-wp/juanma-floating-toc/main/playground/blueprint-tt5.json)
- [Open in Playground with Twenty Twenty-Four](https://playground.wordpress.net/?blueprint-url=https://raw.githubusercontent.com/juanma-wp/juanma-floating-toc/main/playground/blueprint-tt4.json)

Each public demo installs the plugin from `main`, activates the theme, logs you in, and opens a long sample post so you can see the in-content TOC and the floating copy.

For local work, mount a working copy:

```bash
npx @wp-playground/cli@latest server --auto-mount --blueprint=playground/blueprint-local.json
```

You can also mount the folder explicitly:

```bash
npx @wp-playground/cli@latest server --mount=.:/wordpress/wp-content/plugins/juanma-floating-toc --blueprint=playground/blueprint-local.json
```

Next: [Usage](usage.md).
