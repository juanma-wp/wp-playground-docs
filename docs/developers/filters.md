---
title: Filters
order: 7
slug: filters
---

Developers can hook these filters to change behaviour without forking the plugin.

## `aftoc_enabled`

Whether Juanma Floating TOC runs on the current request.

```php
add_filter( 'aftoc_enabled', function ( $enabled ) {
    if ( is_page( 'no-toc' ) ) {
        return false;
    }
    return $enabled;
} );
```

## `aftoc_label`

The TOC title. Receives the current title and the post ID. Useful for a per-post language (custom meta, Polylang, or WPML).

```php
add_filter( 'aftoc_label', function ( $label, $post_id ) {
    $custom = get_post_meta( $post_id, 'toc_title', true );
    return $custom ? $custom : $label;
}, 10, 2 );
```

## Other filters

| Filter | Purpose |
| --- | --- |
| `aftoc_min_sections` | Minimum number of `h2` headings required to show a TOC. |
| `aftoc_max_level` | Deepest heading level included in the TOC (`2`–`4`). |
| `aftoc_entries` | The list of TOC entries before markup is built. |
| `aftoc_disable_css` | Whether to skip enqueueing the default stylesheet. |
| `aftoc_float_layout` | `auto` (default) or `corner`. |
| `aftoc_removed_blocks` | Block names dropped when a hand-written TOC is hidden. |

Example: always use the corner button.

```php
add_filter( 'aftoc_float_layout', fn() => 'corner' );
```

Back to [Developers](index.md).
