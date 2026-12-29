---
title: Settings
order: 11
slug: settings
---

All dummy options live under **Settings → Lumen Desk**.

| Setting | Default | Description |
| --- | --- | --- |
| Focus mode | on | Start new editor sessions with the focus column. |
| Word count | on | Show the word-count chip. |
| Shelf limit | `12` | Maximum local snapshots per post. |
| Desk label | empty | Leave empty to use the translated label “Desk”. |

The stored option is YAML-shaped in this sample, even though WordPress would store an array:

```yaml
focus_mode: true
word_count: true
shelf_limit: 12
desk_label: ""
```

Hooks that override these values are listed in [Hooks](hooks.md).
