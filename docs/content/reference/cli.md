---
title: Command line
order: 13
slug: cli
---

The fictional WP-CLI command reports desk status. It does not ship with this repository.

```bash
wp lumen-desk doctor
wp lumen-desk shelf --post=42 --format=json
```

A successful doctor run prints a short report:

```text
focus_mode: on
word_count: on
shelf_limit: 12
```

Configuration can also be shown as JSON:

```json
{
  "command": "lumen-desk doctor",
  "ok": true
}
```

Back to [Reference](index.md).
