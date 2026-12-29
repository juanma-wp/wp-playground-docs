---
title: Formatting reference
order: 14
slug: showcase
toc: true
---

This page is the formatting contract for the sample docs. It shows the Markdown elements used across the handbook, then records what an unchanged save and an edited save actually do.

The round-trip path is: Markdown → WordPress blocks → Markdown. Unchanged blocks are copied from the original file. A changed block is serialized again. Nearby blocks stay byte-identical.

## Elements that import cleanly

### Paragraphs and inline markup

A paragraph can use **bold**, *italic*, ~~strikethrough~~, and `inline code`.

### Headings and anchors

## A second-level heading

The heading above becomes an anchor named `a-second-level-heading`. Link to it from [this same page](index.md#a-second-level-heading) or from [the home page](../index.md).

### Lists

- Unordered item
- Another item
  - Nested unordered item
  - Second nested item

1. Ordered item
2. Second ordered item
   1. Nested ordered item

### Quote

> A quote can hold a [relative link](../getting-started/installation.md) and `inline code`.

### Callout style that this prototype supports

There is no dedicated admonition block. The supported callout is a blockquote with a bold label:

> **Note:** Lumen Desk is fictional. This callout is an ordinary blockquote.

> [!NOTE]
> A GitHub alert imports as a blockquote. An unchanged save keeps the `[!NOTE]` marker.

### Table

| Element | Import | Unchanged save |
| --- | --- | --- |
| Paragraph | Yes | Preserved |
| Table | Yes | Preserved if no block on the page changes |

### Code blocks

Fenced code opens in the editor as a Code Block Pro block. The fence language is kept. Theme, line numbers, and the copy button come from the site defaults, not from the Markdown. An unchanged save writes the same fence back.

```bash
bash scripts/build-static-site.sh
```

```php
<?php
echo 'Lumen Desk is fictional.';
```

```js
console.log('dummy desk');
```

```json
{
  "plugin": "lumen-desk",
  "fictional": true
}
```

```yaml
focus_mode: true
shelf_limit: 12
```

```php title="focus.php" {1-2}
<?php
echo 'Lumen Desk is fictional.';
```

### Embed

:::embed{src="https://www.youtube.com/watch?v=aqz-KE-bpKQ" caption="Big Buck Bunny"}
[Vídeo: Big Buck Bunny](https://www.youtube.com/watch?v=aqz-KE-bpKQ)
:::

### Image

![Lumen Desk mark used as a local documentation image.](../assets/lumen-mark.svg)

### Rule, links

---

Internal links use relative Markdown paths, including [Installation requirements](../getting-started/installation.md#requirements). External links stay absolute, such as [WordPress Playground](https://playground.wordpress.net/).

### Details

<details>
<summary>Where drafts live</summary>

The shelf keeps drafts on this browser only.

</details>

## What the round-trip does

These notes come from importing a showcase file and saving it.

| Element | Unchanged save | After a different block on the page is edited |
| --- | --- | --- |
| YAML frontmatter | Preserved | `title`, `order`, and `slug` are updated in place |
| Paragraph, bold, italic, strike, inline code | Preserved | Preserved unless that paragraph is edited |
| Headings | Preserved | Preserved unless the heading itself is edited |
| Nested lists | Preserved | Nested items survive; ordered numbers stay sequential |
| Blockquote | Preserved | Preserved unless the quote itself is edited |
| `> [!NOTE]` alert | Preserved as source text | Stays a blockquote; the marker survives an unchanged save |
| `:::note` directive | Preserved as a paragraph | Stays a paragraph |
| Table | Preserved | Preserved unless the table itself is edited |
| Fenced code and language | Preserved | Language is kept |
| Fence `title` and `{lines}` | Imported as Code Block Pro header and highlights | Preserved unless that fence is edited |
| `:::embed` | Imported as an Embed block | Preserved unless the embed is edited |
| `toc` front matter | Controls the floating TOC | Left in front matter |
| Image | Preserved | Preserved unless the image itself is edited |
| Thematic break | Preserved | Preserved unless the rule itself is edited |
| `<details>` | Imported as a Details block | Preserved unless the details block is edited |
| Footnotes | Left as literal `[^1]` text | Still literal text |
| Task lists | Not imported as checkboxes | The list item can be lost |

## Unsupported or lossy on purpose

- Footnotes, task lists, and directive callouts are not part of the supported set.
- The editor only offers blocks that can be written as Markdown. There is no envelope for other WordPress blocks.
- Internal links may omit `.md`, point at a folder, or use a `/docs/` prefix. A save writes a changed link relative to the current file.
- Changing a page slug or parent renames or moves the `.md` file. A folder `index.md` stays in place, and the editor shows a warning if that folder page moves.
- Deleting a page deletes its `.md` file.

If you edit this page in Playground, change one sentence and leave the rest alone. The unchanged blocks should come back from the original Markdown.
