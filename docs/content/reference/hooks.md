---
title: Hooks
order: 12
slug: hooks
---

These filters are fictional. They exist so the reference section can show PHP samples.

## `lumen_desk_enabled`

Whether the desk loads on the current editor screen.

```php
add_filter( 'lumen_desk_enabled', function ( $enabled ) {
	if ( ! current_user_can( 'edit_posts' ) ) {
		return false;
	}
	return $enabled;
} );
```

## `lumen_desk_shelf_limit`

Maximum number of local snapshots.

```php
add_filter( 'lumen_desk_shelf_limit', function () {
	return 6;
} );
```

## Other hooks

| Hook | Purpose |
| --- | --- |
| `lumen_desk_label` | Change the desk label. |
| `lumen_desk_word_count` | Replace the displayed word count. |

See [Settings](settings.md) for the matching defaults.
