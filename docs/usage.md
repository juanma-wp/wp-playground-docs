---
title: Usage
order: 3
slug: usage
---

After activation, open a published post that has at least three `h2` headings. The plugin inserts the TOC when the content is rendered.

## What visitors see

The in-content card uses the title from settings, or the translated default “On this page”. Nested `h3` and `h4` entries appear when those levels are enabled.

On a wide screen, the floating copy sits in a column beside the text. On a smaller screen, it becomes a corner button. The current section is highlighted as you scroll.

## What the plugin does not do

- It does not write a block or shortcode into the post.
- It does not call third-party APIs.
- It does not depend on a particular theme or page builder. It hooks into the Post Content block and inherits typography and colors.

## Local preview of the plugin itself

The plugin repository can serve a demo site with Playground CLI:

```bash
npm run wp:start
```

That command is for plugin development. These documentation pages are a separate static site.

See [Settings](settings.md) for the options that change when a TOC appears, and [FAQ](faq.md) for common questions.
