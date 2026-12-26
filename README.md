# wp-playground-docs

Prototype documentation workflow for [Juanma Floating TOC](https://github.com/juanma-wp/juanma-floating-toc).

Markdown in `docs/` is the source of truth. WordPress is both the editor and the renderer. The published site is static HTML on GitHub Pages.

## Architecture

```text
docs/*.md  --import-->  WordPress pages  --StillPress-->  static HTML
     ^                      |
     |                      | block editor save
     +---- MarkdownSourceDocument patch ----+
```

1. **Source.** Each page is a Markdown file with YAML frontmatter: `title`, `order`, `slug`. Folders are the hierarchy. `index.md` is the folder page. Images live in `docs/assets/`.
2. **Edit.** “Edit this page” opens [WordPress Playground](https://playground.wordpress.net/) with `blueprints/edit.json`. The blueprint loads `docs/`, `theme/`, and `plugins/docs-markdown/` with the `git:directory` resource (not github-proxy.com), imports the Markdown as pages, and opens the page list. GitHub export query parameters ask Playground to open a pull request that contains only `/docs`.
3. **Build.** GitHub Actions runs Playground CLI with `blueprints/build.json`, imports `docs/`, renders the `playground-docs` block theme, exports static HTML with relative URLs, runs Pagefind, and deploys with `actions/upload-pages-artifact` and `actions/deploy-pages`.

WordPress is the styling engine: the published HTML is what the block theme rendered, including block CSS.

## What was tried

`adamziel/wp-extensions` `markdown-editor` maps `.md` files onto `wp_posts` through a PHP.wasm SQLite extension. It was not used here:

- Frontmatter must be `key = value`, not YAML `title:`.
- Filenames need numeric IDs.
- It needs PHP 8.4, Node with JSPI, and a custom `php-extension` that Playground asks the visitor to approve.
- Saves rewrite frontmatter to `post_title` / `post_name` and can emit noisy diffs.

This repo instead uses a small plugin, `plugins/docs-markdown`, and php-toolkit’s `MarkdownSourceDocument`. Unchanged blocks are copied from the original Markdown bytes. Changed blocks are rewritten. An unchanged save produced an empty diff in the round-trip test.

StillPress (`plugins/stillpress`) is vendored from `adamziel/wp-extensions` and does the static export. The theme started from `playground-docs` in `adamziel/playground-docs-workflow` and is now a standalone block theme.

## Edit the docs

### In Playground

On the published site, click **Edit this page**. That opens a URL of this form:

```text
https://playground.wordpress.net/?blueprint-url=https://raw.githubusercontent.com/juanma-wp/wp-playground-docs/main/blueprints/edit.json
  &storage=temp
  &gh-ensure-auth=yes
  &ghexport-repo-url=https://github.com/juanma-wp/wp-playground-docs
  &ghexport-content-type=custom-paths
  &ghexport-playground-root=/docs
  &ghexport-repo-root=/docs
  &ghexport-path=.
  &ghexport-pr-action=create
```

The blueprint URL points at `main`. Until this prototype is merged, that raw URL returns 404. After merge, Playground can download it.

Then:

1. Approve GitHub auth if Playground asks.
2. Open **Pages**, edit a page in the block editor, and save.
3. Use Playground’s **Export to GitHub** control. The query parameters pre-fill a pull request whose paths are under `docs/`.

The blueprint loads repository files from `main` with `git:directory`. A pull request preview of unmerged docs needs the blueprint `ref` values pointed at that branch.

### Locally

Needs Node 24 (Playground CLI 3.1 currently asks for Node 24) :

```bash
bash scripts/serve-local.sh
```

Then open http://127.0.0.1:9400/. Playground may answer the first request with a login redirect; follow it with cookies.

Build the static site:

```bash
bash scripts/build-static-site.sh
python3 -m http.server 8080 --directory output/site
```

Round-trip check:

```bash
bash scripts/roundtrip-test.sh
```

## Repository layout

| Path | Role |
| --- | --- |
| `docs/` | Markdown source and `docs/assets/` |
| `theme/` | Block theme: sidebar page list, search mount, edit URL helper |
| `plugins/docs-markdown/` | Import Markdown, write saves back to `.md` |
| `plugins/stillpress/` | Vendored static exporter |
| `blueprints/edit.json` | Browser Playground edit session |
| `blueprints/build.json` | CLI static export |
| `blueprints/serve.json` | Local Playground server |
| `scripts/build-static-site.sh` | Export, cleanup, Pagefind |
| `.github/workflows/pages.yml` | Build and deploy on push to `main` |
| `.github/workflows/pr.yml` | Build artifact, round-trip diff, Playground preview button |

## Round-trip fidelity

The round-trip test imports `docs/`, changes one heading in the Usage page through `wp_update_post`, and diffs the Markdown file.

Observed result:

- Saving FAQ with unchanged block markup left `docs/faq.md` byte-identical.
- Changing `What visitors see` to `What readers see` changed only that heading line. Frontmatter, the code fence, and the rest of the page stayed as they were.

Known lossy cases:

- A block WordPress cannot map back to Markdown is stored as a fenced `block` literal.
- Image and link URLs are rewritten to site URLs while editing, then back to relative Markdown paths on save. A changed image block is re-serialized, so the surrounding Markdown syntax can change even when the URL stays relative.
- Renaming a page slug in WordPress updates frontmatter `slug` but does not rename the `.md` file.
- Creating a new page in Playground writes a new `.md` file. Deleting a page does not delete the file.
- php-toolkit may rewrite a relative URL such as `installation.md` to `http://installation.md` during Markdown-to-block conversion. The plugin detects that pattern and restores a relative docs URL.

## Static export notes

StillPress `--url-mode=relative` is what makes the site work under `/wp-playground-docs/`. The cleanup script:

- deletes leftover PHP from the export
- copies `docs/assets/` to `docs-assets/`
- injects Pagefind UI tags with a relative prefix
- injects the **Edit this page** link if the export omitted it

Pagefind indexes the seven documentation pages. Search result links use the Pagefind script path as `baseUrl`, so they stay under the project subpath.

## Manual steps

1. In the GitHub repository settings, enable **Pages** and set the source to **GitHub Actions**. This agent cannot change that setting. Until Pages is enabled, the deploy job on `main` will fail even if the build succeeds.
2. Merge this pull request to `main` before using **Edit this page** from the published site. The edit blueprint is loaded from `main`.
3. The first Playground edit session needs a GitHub login with permission to open a pull request on this repository.

## License

Original prototype code in this repository is available for Juanma to license with the project. Vendored pieces keep their upstream licenses:

- StillPress: GPL-2.0-or-later, Adam Zielinski, `adamziel/wp-extensions`
- php-toolkit Markdown stack: GPL-2.0-or-later, WordPress/php-toolkit
- Theme adapted from `adamziel/playground-docs-workflow`, GPL-2.0-or-later
