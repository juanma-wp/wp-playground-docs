---
title: Publishing
order: 9
slug: publishing
---

Publishing in this sample is an ordinary WordPress publish. Lumen Desk only adds a checklist.

## Checklist

1. Read the post once in focus mode.
2. Confirm the draft shelf can be ignored.
3. Publish.

The checklist is stored as post meta in the fiction:

```php
update_post_meta( $post_id, '_lumen_desk_checked', 1 );
```

Return to [Guides](index.md).
