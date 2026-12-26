---
title: Installation
order: 3
slug: installation
---

Lumen Desk pretends to require WordPress 6.5 or later and PHP 7.4 or later.

## Requirements

| Requirement | Dummy value |
| --- | --- |
| WordPress | 6.5 or later |
| PHP | 7.4 or later |
| Browser | A current Chromium, Firefox, or Safari |

## Install the plugin

1. Copy the fictional `lumen-desk` folder into `wp-content/plugins/`.
2. Activate **Lumen Desk**.
3. Open any post and look for the desk panel.

You can also pretend to install it with WP-CLI:

```bash
wp plugin install lumen-desk --activate
wp lumen-desk doctor
```

## What activation writes

Activation stores a single option. The sample value looks like this:

```json
{
  "focus_mode": true,
  "word_count": true,
  "shelf_limit": 12
}
```

Continue with [your first desk session](first-session.md).
