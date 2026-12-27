---
title: Focus mode
order: 7
slug: focus-mode
---

Focus mode hides the desk chrome and leaves the current block in the center of the canvas.

## Turn it on

```js
wp.data.dispatch('lumen-desk/editor').setFocusMode(true);
```

Press the same control again to leave focus mode. The plugin does not `store` this choice on the server.

## Nested checklist

- Before you start
  - Save the post
  - Close unused panels
- While you write
  - Keep one heading in view
  - Use the word-count chip if you need a target

> Focus mode is a display preference. It does not change the saved blocks.

Back to [Writing](index.md).
