# StillPress

Vendored from [adamziel/wp-extensions `static-site-generator`](https://github.com/adamziel/wp-extensions/tree/main/static-site-generator).

Compared with `adamziel/wp-extensions` `main` at commit `a51d4b0081bbab0a45b157b49f9d699c86ca5179`.

License: GPL-2.0-or-later
Author: Adam Zielinski

Tests, package docs, and demo assets were left out.

The vendored plugin code differs from that upstream tree in one file:

- `includes/class-static-exporter.php`: `reset_frontend_asset_state()` keeps the previous script and style registries, then calls `restore_registered_assets()`. That method copies scripts and styles registered on `init` onto the fresh registries, because a reset drops those handles and `wp_enqueue_style()` ignores handles that are not registered.

The other vendored plugin files match upstream.
