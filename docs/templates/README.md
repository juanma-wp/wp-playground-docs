# Site templates

Each folder is a starting point for a project site. The kit, theme, plugins, and scripts stay in `docs/`. A template only supplies `docs-site.json` and the Markdown for that site shape.

| Template | Site shape |
| --- | --- |
| [`docs-only`](docs-only/) | Documentation at `/`, the current model |
| [`landing-docs`](landing-docs/) | Landing page at `/`, documentation under `/docs/` |
| [`landing-only`](landing-only/) | Landing page at `/` |
| [`mini-blog`](mini-blog/) | Landing page at `/`, guides under `/blog/` |
| [`project-site`](project-site/) | Landing at `/`, docs at `/docs/`, guides at `/blog/`, search at `/search/` |

## Start a project from a template

1. Copy the `docs/` kit into the project, including `docs/templates/`.
2. Copy the template's `docs-site.json` to `docs/docs-site.json`, or point the build at the template config.
3. Edit `repository`, `branch`, `siteTitle`, and the section `contentDir` values so they match the folders you keep. If the copied config still has `editBlueprint`, remove that field so edit links use `docs/blueprints/edit.json`.
4. Move or copy the template Markdown into those content folders.
5. Run `php docs/scripts/generate-blueprints.php`.
6. Build with `bash docs/scripts/build-static-site.sh`, or preview with `bash docs/scripts/serve-local.sh`.

To build a template in this repository without changing the published docs site:

```bash
DOCS_SITE_CONFIG="$PWD/docs/templates/landing-docs/docs-site.json" \
DOCS_BLUEPRINT_DIR="$PWD/docs/output/landing-docs-blueprints" \
DOCS_SITE_OUTPUT="$PWD/docs/output/landing-docs" \
bash docs/scripts/build-static-site.sh
```

`bash docs/scripts/build-examples.sh` builds every template.

## `sections`

Omit `sections` and the config stays docs-only: Markdown in `contentDir` is published at `/`.

When `sections` is present, each entry is one part of the site:

```json
{
  "sections": [
    {
      "id": "landing",
      "type": "landing",
      "path": "/",
      "contentDir": "docs/templates/landing-docs/landing",
      "playgroundRoot": "/docs/templates/landing-docs/landing"
    },
    {
      "id": "docs",
      "type": "docs",
      "path": "/docs/",
      "contentDir": "docs/templates/landing-docs/content",
      "playgroundRoot": "/docs/templates/landing-docs/content"
    }
  ]
}
```

- `type` is `landing`, `docs`, `blog`, or `search`.
- `path` is the URL prefix. `/` is the site root.
- `contentDir` is the Markdown folder, relative to the repository root.
- `playgroundRoot` is where Playground mounts that folder.
- `id` is optional. It defaults to the type. Multi-section edit links prefix the Markdown path with this id.

A landing page is a Markdown file with front matter. `template: landing` selects the landing template. `cta` and `ctaHref` add the call to action. The page uses the same allowed blocks and directives as docs pages, and saving writes the Markdown file back through the same pull request flow.

## Project-site visual design

`project-site` copies the production stylesheets, self-hosted fonts, logo, and scripts from the owner’s reference site so the template can match that visual design. The page text is fictional. JetBrains Mono and Space Grotesk are bundled under the SIL Open Font License; the license files sit next to the font files.

The reference site is a static host with its own search index and a platform script. This template keeps the kit build: WordPress renders the pages, and search reads an index written after the static export. Absolute links from the reference scripts are resolved relative to the published folder so the demo can live under a subdirectory.
