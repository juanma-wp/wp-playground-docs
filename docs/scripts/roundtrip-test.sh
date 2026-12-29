#!/usr/bin/env bash
# Import Markdown, change one sentence in the block editor model, write back, diff.
set -euo pipefail

source "$(cd "$(dirname "$0")" && pwd)/kit-paths.sh"
ROOT="${KIT}"
WORK="$(mktemp -d)"
CLI_PACKAGE="${PLAYGROUND_CLI_PACKAGE:-@wp-playground/cli@latest}"

cp -a "${CONTENT_DIR}" "${WORK}/content"
mkdir -p "${WORK}/output"
python3 - << PY
import json
from pathlib import Path
config = json.loads(Path("${ROOT}/docs-site.json").read_text())
config.pop("sections", None)
config["contentDir"] = "docs/content"
config["playgroundContentRoot"] = "${CONTENT_ROOT}"
Path("${WORK}/docs-site.json").write_text(json.dumps(config))
PY

cat > "${WORK}/content/roundtrip-callout.md" << 'EOF'
---
title: Round-trip callout
order: 90
slug: roundtrip-callout
---

> [!NOTE]
> Desk lights stay local.
EOF

cat > "${WORK}/content/roundtrip-code.md" << 'EOF'
---
title: Round-trip code
order: 92
slug: roundtrip-code
---

```bash
bash scripts/build-static-site.sh
```

```php
<?php
echo 'desk';
```

```js
console.log('desk');
```

```json
{ "ok": true }
```

```yaml
focus_mode: true
```

```text
plain sample
```
EOF

cat > "${WORK}/content/roundtrip-strikethrough.md" << 'EOF'
---
title: Round-trip strikethrough
order: 93
slug: roundtrip-strikethrough
---

Keep ~~this phrase~~ marked.

Leave this paragraph alone.
EOF

cat > "${WORK}/content/roundtrip-details.md" << 'EOF'
---
title: Round-trip details
order: 94
slug: roundtrip-details
---

Keep this paragraph unchanged.

<details>
<summary>Where drafts live</summary>

The shelf keeps drafts on this browser only.

</details>

---

After the rule.
EOF

cat > "${WORK}/content/roundtrip-directives.md" << 'EOF'
---
title: Round-trip directives
order: 95
slug: roundtrip-directives
toc: false
---

Keep this paragraph unchanged.

:::embed{src="https://www.youtube.com/watch?v=aqz-KE-bpKQ" caption="Big Buck Bunny"}
[Vídeo: Big Buck Bunny](https://www.youtube.com/watch?v=aqz-KE-bpKQ)
:::

```php title="focus.php" {1-2}
echo 'desk';
```

:::note
Unknown directives stay verbatim.
:::
EOF

cat > "${WORK}/content/roundtrip-links.md" << 'EOF'
---
title: Round-trip links
order: 91
slug: roundtrip-links
---

Open [Installation](getting-started/installation) and the [Writing](guides/writing) folder. The docs-prefixed form is [FAQ](/docs/faq.md#questions).
EOF

SHIKI_DIR="${ROOT}/.cache/shiki"
if [ ! -d "${SHIKI_DIR}/node_modules/shiki" ]; then
	npm install --prefix "${SHIKI_DIR}" shiki@0.14.7
fi
SHIKI_MODULE="${SHIKI_DIR}/node_modules/shiki" node "${ROOT}/scripts/highlight-code-blocks.mjs" "${WORK}/content" "${WORK}/output/code-highlights.json"

python3 - << PY
import json
from pathlib import Path
path = Path("${ROOT}/blueprints/roundtrip.json")
blueprint = json.loads(path.read_text())
for step in blueprint["steps"]:
    if step.get("step") == "defineWpConfigConsts":
        step["consts"]["DOCS_ROOT"] = "${CONTENT_ROOT}"
        step["consts"]["DOCS_SITE_CONFIG"] = "/docs-site.json"
Path("${WORK}/roundtrip.json").write_text(json.dumps(blueprint))
PY

npx --yes "${CLI_PACKAGE}" run-blueprint \
	--blueprint="${WORK}/roundtrip.json" \
	--mount="${WORK}/content:${CONTENT_ROOT}" \
	--mount="${WORK}/docs-site.json:/docs-site.json" \
	--mount="${THEME_DIR}:/wordpress/wp-content/themes/playground-docs" \
	--mount="${ROOT}/plugins/docs-markdown:/wordpress/wp-content/plugins/docs-markdown" \
	--mount="${ROOT}/scripts:/scripts" \
	--mount="${ROOT}/site-plugins.json:/site-plugins.json" \
	--mount="${WORK}/output/code-highlights.json:/code-highlights.json" \
	--mount="${WORK}/output:/output"

echo "===== Unchanged FAQ save (should be empty) ====="
diff -u "${WORK}/output/roundtrip-faq-before.md" "${WORK}/output/roundtrip-faq-after.md" || true

echo "===== First session page after one sentence change ====="
diff -u "${WORK}/output/roundtrip-before.md" "${WORK}/output/roundtrip-after.md" || true

echo "===== New page written under the parent folder ====="
cat "${WORK}/output/roundtrip-new-page.txt"

echo "===== Uploaded image copied into docs/assets ====="
cat "${WORK}/output/roundtrip-asset.txt"

echo "===== Details unchanged save ====="
diff -u "${WORK}/output/roundtrip-details-before.md" "${WORK}/output/roundtrip-details-unchanged.md" || true

echo "===== Details edited ====="
diff -u "${WORK}/output/roundtrip-details-before.md" "${WORK}/output/roundtrip-details-edited.md" || true

echo "===== Inserted separator ====="
cat "${WORK}/output/roundtrip-separator.md"

echo "===== Allowed blocks ====="
cat "${WORK}/output/roundtrip-allowed-blocks.json"

echo "===== Extensionless link save ====="
diff -u "${WORK}/output/roundtrip-links-before.md" "${WORK}/output/roundtrip-links-after.md" || true

echo "===== Callout save ====="
diff -u "${WORK}/output/roundtrip-callout-before.md" "${WORK}/output/roundtrip-callout-after.md" || true

echo "===== Gutenberg unchanged home save ====="
diff -u "${WORK}/output/roundtrip-home-unchanged-before.md" "${WORK}/output/roundtrip-home-unchanged-after.md" || true

echo "===== PR 13 home edit ====="
diff -u "${WORK}/output/roundtrip-home-before.md" "${WORK}/output/roundtrip-home-after.md" || true

echo "===== Showcase edit ====="
diff -u "${WORK}/output/roundtrip-showcase-before.md" "${WORK}/output/roundtrip-showcase-after.md" || true

echo "===== Strikethrough unchanged save ====="
diff -u "${WORK}/output/roundtrip-strikethrough-before.md" "${WORK}/output/roundtrip-strikethrough-unchanged.md" || true

echo "===== Strikethrough added ====="
diff -u "${WORK}/output/roundtrip-strikethrough-before.md" "${WORK}/output/roundtrip-strikethrough-added.md" || true

echo "===== Strikethrough removed ====="
cat "${WORK}/output/roundtrip-strikethrough-removed.md"

echo "===== Directives unchanged save ====="
diff -u "${WORK}/output/roundtrip-directives-before.md" "${WORK}/output/roundtrip-directives-unchanged.md" || true

echo "===== Directives edited embed ====="
diff -u "${WORK}/output/roundtrip-directives-before.md" "${WORK}/output/roundtrip-directives-edited.md" || true

echo "===== Assertions ====="
cat "${WORK}/output/roundtrip-assert.txt"

mkdir -p "${ROOT}/output"
cp "${WORK}/output/roundtrip-before.md" "${ROOT}/output/roundtrip-before.md"
cp "${WORK}/output/roundtrip-after.md" "${ROOT}/output/roundtrip-after.md"
diff -u "${WORK}/output/roundtrip-before.md" "${WORK}/output/roundtrip-after.md" > "${ROOT}/output/roundtrip.diff" || true
cp "${WORK}/output/roundtrip-new-page.txt" "${ROOT}/output/roundtrip-new-page.txt"
cp "${WORK}/output/roundtrip-asset.txt" "${ROOT}/output/roundtrip-asset.txt"
cp "${WORK}/output/roundtrip-details-edited.md" "${ROOT}/output/roundtrip-details-edited.md"
cp "${WORK}/output/roundtrip-assert.txt" "${ROOT}/output/roundtrip-assert.txt"
cp "${WORK}/output/roundtrip-home-before.md" "${ROOT}/output/roundtrip-home-before.md"
cp "${WORK}/output/roundtrip-home-after.md" "${ROOT}/output/roundtrip-home-after.md"
diff -u "${WORK}/output/roundtrip-home-before.md" "${WORK}/output/roundtrip-home-after.md" > "${ROOT}/output/roundtrip-home.diff" || true

echo "Wrote ${ROOT}/output/roundtrip.diff"
rm -rf "${WORK}"

if grep -q '^FAIL ' "${ROOT}/output/roundtrip-assert.txt"; then
	echo "Round-trip assertions failed." >&2
	exit 1
fi
