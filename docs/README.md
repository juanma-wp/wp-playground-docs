# wp-playground-docs

Reference prototype for a documentation site whose source is Markdown, whose editor and renderer are WordPress, and whose published form is static HTML on GitHub Pages.

The sample handbook describes **Lumen Desk**, a fictional WordPress plugin. It is dummy content. The workflow around it is real.

Published site: [https://juanma-wp.github.io/wp-playground-docs/](https://juanma-wp.github.io/wp-playground-docs/)

## Architecture

```text
docs/*.md  --import-->  WordPress pages  --StillPress-->  static HTML
     ^                      |
     |                      | block editor save
     +---- MarkdownSourceDocument patch ----+
```

1. **Source.** Each page is a Markdown file with YAML frontmatter: `title`, `order`, `slug`. Folders are the hierarchy. `index.md` is the folder page. Images live in `content/assets/`. Paths come from `docs-site.json`. A config without `sections` publishes that Markdown at the site root. Optional `sections` can add a landing page at `/` and publish the docs under `/docs/`. See [`templates/README.md`](templates/README.md).
2. **Edit.** “Edit this page” opens the current page in Playground’s block editor, inside its template. Header, sidebar, footer, and landing design stay locked, and only the content is editable. After saving, “Propose these changes” opens Playground’s Export to GitHub window. The Site Editor can change global styles, templates, template parts, and patterns. Saving there writes those changes into the configured theme folder. The edit blueprint and export paths are generated from `docs-site.json`.
3. **Build.** On push to `main`, or when run by hand, GitHub Actions runs `docs/scripts/build-static-site.sh`, which imports the content folder, renders the block theme, exports static HTML with relative URLs, and runs Pagefind.

The published HTML is what the block theme rendered. Relative URLs let the same export work at `/` and under `/wp-playground-docs/`.

## Sample content

The handbook is arranged to show the prototype:

- Getting started, guides, reference, FAQ, a formatting reference, and an about section.
- Three folder levels, for example `guides/writing/focus-mode.md`.
- Sidebar order from the `order` frontmatter field.
- Code blocks, tables, lists, quotes, local SVG images, and internal links.

Start with [docs/index.md](docs/index.md) or the [formatting reference](docs/showcase/index.md).

## What was tried

`adamziel/wp-extensions` `markdown-editor` maps `.md` files onto `wp_posts` through a PHP.wasm SQLite extension. It was not used here:

- Frontmatter must be `key = value`, not YAML `title:`.
- Filenames need numeric IDs.
- It needs PHP 8.4, Node with JSPI, and a custom `php-extension` that Playground asks the visitor to approve.
- Saves rewrite frontmatter to `post_title` / `post_name` and can emit noisy diffs.

This repo instead uses `plugins/docs-markdown` and php-toolkit’s `MarkdownSourceDocument`. Unchanged blocks are copied from the original Markdown bytes. Changed blocks are rewritten.

StillPress (`plugins/stillpress`) is vendored from `adamziel/wp-extensions` and does the static export. The theme started from `playground-docs` in `adamziel/playground-docs-workflow` and is now a standalone block theme.

## Frontend plugins

`site-plugins.json` lists optional frontend plugins. `blueprints/edit.json`, `blueprints/serve.json`, and `blueprints/build.json` all install from that file through `scripts/install-site-plugins.php`.

Each entry needs a `slug` and a `source`:

- `wordpress.org`: `{ "type": "wordpress.org", "slug": "plugin-slug" }`
- GitHub: `{ "type": "github", "repo": "owner/name", "releaseZip": "https://github.com/owner/name/releases/download/v1.0.0/plugin.zip" }`
- Zip URL: `{ "type": "zip", "url": "https://example.com/plugin.zip" }`

`activate` defaults to true. `options` is a map of WordPress option names to values written after activation.

A compatible plugin renders its public HTML while the page is built and ships static CSS and JavaScript.

[Juanma Floating TOC](https://github.com/juanma-wp/juanma-floating-toc) is installed from the v1.0.3 release zip. It is enabled for pages, so docs pages with at least three `h2` headings get an in-page list and a floating copy. The docs sidebar stays the site navigation. On a narrow screen the floating copy is a corner button, and it hides while the hamburger drawer is open.

[Code Block Pro](https://wordpress.org/plugins/code-block-pro/) is installed from wordpress.org. Fenced Markdown opens as `kevinbatdorf/code-block-pro` with the fence language. The default theme is GitHub Light, with line numbers and a copy button. Those settings are global. Saving writes a plain fence with the language. The CLI build highlights each fence with Shiki before import, and the static export keeps that HTML plus the plugin stylesheet and copy-button script.

Plugins that need PHP on each request do not work on the published site: forms, AJAX, REST, comments, login, and search that calls a PHP endpoint. StillPress copies the active plugin assets into the export, and the cleanup script removes leftover PHP.

## Edit the docs

### In Playground

On the published site, click **Edit this page**. The header link and the footer link open the current page in the block editor. The URL looks like this:

```text
https://playground.wordpress.net/?blueprint-url=https://raw.githubusercontent.com/juanma-wp/wp-playground-docs/main/blueprints/edit.json
  &storage=temp
  &gh-ensure-auth=yes
  &ghexport-repo-url=https://github.com/juanma-wp/wp-playground-docs
  &ghexport-content-type=custom-paths
  &ghexport-playground-root=/docs/marketing
  &ghexport-repo-root=/docs/marketing
  &ghexport-path=.
  &ghexport-pr-action=create
```

Then:

1. Approve GitHub auth if Playground asks.
2. Edit the current page in the block editor. The canvas shows the page inside its template: header, sidebar or contents, footer, and theme fonts and colors. Only the page content is editable. The guide above the canvas names the Markdown file and the two steps: save, then open a pull request. On the homepage, the hero, diagram, and feature strip stay locked. Change those design parts with **Edit template** in the Site Editor.
3. Click **Save**. Saving writes the Markdown file. It does not create the pull request yet.
4. To add a page, create it in the editor, set its parent if it belongs in a folder, and publish it. The plugin writes a new `.md` file named from the slug, with YAML `title` and `order`, in the folder of the parent page.
5. In the Playground bar at the bottom of the browser, click **Export**, then **Export to GitHub**. Connect GitHub if asked. The form is already filled in: leave the paths and options as they are, edit the commit message if you want, then click **Create pull request**.
6. To change the theme, open **Appearance → Editor** in that same Playground. Change colors, typography, templates, template parts, or patterns, then click **Save**. The edit blueprint installs Create Block Theme only for this editor. Save writes the Site Editor changes into `theme/theme.json`, `theme/templates/`, `theme/parts/`, and `theme/patterns/`, then clears the database copies so the files stay the source of truth. The guide in the Site Editor uses the same two steps: save, then Export to GitHub. The static build reads `theme/` after the pull request is merged. Export paths, the content folder, and the theme folder come from `docs-site.json`.

Exporting that pull request needs a GitHub account that can open pull requests on this repository. If the account cannot write to the repository, Playground may fall back to a fork and open the pull request from there, when the signed-in account is allowed to create that fork. A fork pull request is not the same as a branch on `juanma-wp/wp-playground-docs`.

The blueprint loads repository files from `main` with `git:directory`. A pull request preview of unmerged docs needs the blueprint `ref` values pointed at that branch.

### Locally

Needs Node 24:

```bash
bash docs/scripts/serve-local.sh
```

Then open http://127.0.0.1:9400/. Playground may answer the first request with a login redirect; follow it with cookies.

Build the static site:

```bash
bash docs/scripts/build-static-site.sh
python3 -m http.server 8080 --directory docs/output/site
```

Round-trip check:

```bash
bash docs/scripts/roundtrip-test.sh
```

Theme templates, parts, and patterns should stay in the block editor's serialized form. A host project with its own theme can rewrite them, or check them in CI, with Chrome and the Playground CLI:

```bash
bash docs/scripts/normalize-theme-blocks.sh
bash docs/scripts/normalize-theme-blocks.sh --check
```

The script loads the editor serializer from Playground, keeps each file's trailing newline, and leaves pattern PHP headers unchanged. Saving in the Site Editor then writes only the files that actually changed.

## Repository layout

| Path | Role |
| --- | --- |
| `docs/docs-site.json` | Repository, branch, content folder, theme folder, Playground roots, site title, optional `sections`, and optional `goatcounter` |
| `docs/templates/` | Starting configs for docs-only, landing-plus-docs, and landing-only sites |
| `docs/content/` | Markdown source and `content/assets/` |
| `docs/theme/` | Block theme: sidebar page list, mobile hamburger drawer, search mount, edit URL helper |
| `docs/plugins/docs-markdown/` | Import Markdown, write saves back to `.md` |
| `docs/plugins/stillpress/` | Vendored static exporter |
| `docs/site-plugins.json` | Frontend plugins installed in Playground and in the static export |
| `docs/blueprints/edit.json` | Browser Playground edit session, generated from `docs-site.json` |
| `docs/blueprints/build.json` | CLI static export, generated from `docs-site.json` |
| `docs/blueprints/serve.json` | Local Playground server, generated from `docs-site.json` |
| `docs/blueprints/preview.json` | Read-only Playground preview of the frontend, generated from `docs-site.json` |
| `docs/scripts/generate-blueprints.php` | Writes the blueprints from `docs-site.json` |
| `docs/scripts/build-static-site.sh` | Export, cleanup, Pagefind, `.nojekyll` |
| `docs/workflows/pages.yml` | Template workflow for a host repository |
| `docs/workflows/pr-preview.yml` | Template workflow that comments with Playground preview links |
| `.github/workflows/pages.yml` | Host workflow that builds and deploys Pages |
| `.github/workflows/pr-preview.yml` | Comments on same-repository pull requests with Playground preview links |

## Round-trip fidelity

The round-trip test imports `docs/`, changes one heading in the First session page through `wp_update_post`, and diffs the Markdown file. It also publishes a new child page and checks that `docs/guides/writing/shelf-limits.md` is written with `title` and `order`. A PNG upload is copied to `docs/assets/` and referenced relatively. WordPress rejected an SVG upload in that test, so SVG files already in `docs/assets/` render, while a new editor upload should be a format WordPress allows, such as PNG.

An unchanged save of a page with only ordinary Markdown should leave the file byte-identical. A one-line edit should change only that line when the surrounding blocks stay unchanged.

Known lossy cases are listed on the [formatting reference](docs/showcase/index.md). In short:

- Footnotes stay literal text. Task lists are not imported as checkboxes.
- `:::note` is not a first-class callout. A `> [!NOTE]` alert imports as a blockquote, and an unchanged save keeps the marker.
- The editor only offers blocks that map to Markdown: paragraphs, headings, lists, quotes, code, images, tables, separators, details, and registered directive blocks such as embeds.
- A `<details><summary>` region imports as a Details block and saves back as the same HTML.
- Editing one block leaves untouched blocks byte-identical.
- A changed image or link block is serialized again. Relative URLs are restored when the rewrite succeeds.
- Renaming a page slug or changing its parent renames or moves the `.md` file. A folder `index.md` is left in place and the editor shows a warning.
- Deleting a page deletes its `.md` file.
- Creating and publishing a new page writes a new `.md` file. The filename is the page slug. The folder follows the parent page: a child of the Writing index is written under `docs/guides/writing/`. Frontmatter includes `title`, `order`, and `slug`.
- An image uploaded in the editor is copied to `docs/assets/` when the page is saved, and the Markdown reference is rewritten to a relative `assets/` path when that copy succeeds.
- The static export includes `llms.txt` and a Markdown copy next to each HTML page.
- Each page shows breadcrumbs and previous/next links from the page hierarchy and `menu_order`.

## Adding your own directive

`plugins/docs-markdown` keeps ordinary Markdown and GFM as the default. Optional syntax is registered in PHP.

```php
docs_markdown_register_directive(
	'embed',
	array(
		'block'       => 'core/embed',
		'to_block'    => 'docs_md_embed_directive_to_block',
		'to_markdown' => 'docs_md_embed_block_to_markdown',
	)
);
```

A container directive looks like this in the Markdown file:

```markdown
:::embed{src="https://www.youtube.com/watch?v=aqz-KE-bpKQ" caption="Big Buck Bunny"}
[Vídeo: Big Buck Bunny](https://www.youtube.com/watch?v=aqz-KE-bpKQ)
:::
```

The inner link is the fallback on GitHub and for LLM readers. The editor opens the directive as its registered block. Registered directive blocks are added to the docs-page allowlist automatically. An unknown directive such as `:::note` stays verbatim Markdown.

Fence enhancers read the info string after the language:

```php
docs_markdown_register_fence_enhancer(
	'code-block-pro',
	array(
		'to_block'    => 'docs_md_code_pro_fence_to_attrs',
		'to_markdown' => 'docs_md_code_pro_attrs_to_fence',
	)
);
```

````markdown
```php title="focus.php" {1-2}
echo 'desk';
```
````

Front-matter features run on import and save, without adding a body block:

```php
docs_markdown_register_front_matter_feature(
	'toc',
	array(
		'apply' => 'docs_md_apply_toc_front_matter',
	)
);
```

`toc: true` turns the floating TOC on for that page. `toc: false` turns it off. The same registries are available through the `docs_markdown_directives`, `docs_markdown_fence_enhancers`, and `docs_markdown_front_matter_features` filters.

## Static export and Pages

StillPress exports relative URLs, which is what makes the site work under `/wp-playground-docs/`. The cleanup script:

- deletes leftover PHP from the export
- copies `docs/assets/` to `docs-assets/`
- injects Pagefind UI tags with a relative prefix
- injects the **Edit this page** link if the export omitted it
- writes `llms.txt` and a Markdown copy beside each exported HTML page
- adds the GoatCounter script when `docs-site.json` sets `goatcounter`

The Pages workflow writes `.nojekyll` into the artifact.

## Visit statistics

GitHub Pages does not provide visit statistics of its own. Set optional `goatcounter` in `docs-site.json` to add [GoatCounter](https://www.goatcounter.com/) to the published static HTML.

Use a site code, or a full `https` URL for a self-hosted instance:

```json
"goatcounter": "mysite"
```

`"mysite"` loads `https://gc.zgo.at/count.js` and sends page views to `https://mysite.goatcounter.com/count`. A self-hosted URL such as `"https://stats.example.com/count"` loads `count.js` from that host. A missing or empty value leaves the export unchanged. A malformed value fails the build.

Create a code by signing up at [https://www.goatcounter.com/signup](https://www.goatcounter.com/signup). The account name is the site code.

The script is added only during the static export. It is not part of the Markdown, the Playground editor, pull request previews, or the theme files. Each demo under `demos/` is built from that template's own `docs-site.json`, so a demo stays without the script unless its own config sets `goatcounter`.

GoatCounter's script uses the page canonical URL when one is present. The export already writes a canonical link; with `goatcounter` set, cleanup points that link at the directory URL so `/docs/x/` and `/docs/x/index.html` count as one readable path.

GoatCounter's [privacy policy](https://www.goatcounter.com/help/privacy) says it does not store information in the browser with cookies or similar methods. GoatCounter's [GDPR notes](https://www.goatcounter.com/help/gdpr) say a consent notice is probably unnecessary, and that those notes are not legal advice.

Pull request previews open the changed pages in Playground on the frontend, using a read-only blueprint pinned to the pull request content. The preview workflow posts one sticky comment with one link per visible page. The links hide the Playground chrome, stay logged out, and carry the pinned preview blueprint in the URL fragment. Fork pull requests are skipped. If a pull request changes no visible page, the workflow posts no comment. See the marketing docs page on pull request previews.

`actions/configure-pages` runs with `enablement: true`. The default workflow token often cannot create a Pages site. That step is allowed to fail so the static build still runs. The deploy step still needs Pages to be enabled with source **GitHub Actions**.

## Manual steps

1. GitHub Pages is enabled for this repository, with source **GitHub Actions** and URL [https://juanma-wp.github.io/wp-playground-docs/](https://juanma-wp.github.io/wp-playground-docs/).
2. Set the repository homepage to [https://juanma-wp.github.io/wp-playground-docs/](https://juanma-wp.github.io/wp-playground-docs/) if it is still empty. This environment can read the repository but cannot change that setting.
3. The Pages workflow runs on `main`. It can also be started by hand with **workflow_dispatch**.
4. The first Playground edit session needs a GitHub login with permission to open a pull request on this repository.

## License

Vendored pieces keep their upstream licenses:

- StillPress: GPL-2.0-or-later, Adam Zielinski, `adamziel/wp-extensions`
- php-toolkit Markdown stack: GPL-2.0-or-later, WordPress/php-toolkit
- Theme adapted from `adamziel/playground-docs-workflow`, GPL-2.0-or-later
- Previous/next navigation and the static `llms.txt` export follow ideas from the DocsPress theme and blocks plugin, both GPL-2.0-or-later. The PHP here is a separate implementation. DocsPress `src/` is GPL-3.0 and was not copied.

The repository license is GPL-2.0-or-later. See [LICENSE](LICENSE).
