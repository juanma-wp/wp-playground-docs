---
title: Draft shelf
order: 8
slug: draft-shelf
---

The draft shelf keeps a short list of local snapshots for the current post.

## Shelf rules

| Rule | Dummy default |
| --- | --- |
| Storage | Browser only |
| Limit | 12 snapshots |
| Cleared | When site data is cleared |

A snapshot is a plain object:

```json
{
  "postId": 42,
  "savedAt": "2026-04-02T09:15:00Z",
  "words": 318
}
```

Restore copies the snapshot back into the editor. It does not create a WordPress revision.

See [Focus mode](focus-mode.md) for the matching display preference.
