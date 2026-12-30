# wp-playground-docs

This repository is an example host project. The drop-in kit lives in [`docs/`](docs/). Copy that folder into another project to publish a WordPress-generated documentation site and edit it in Playground.

The sample handbook describes **Lumen Desk**, a fictional WordPress plugin.

Published site: [https://juanma-wp.github.io/wp-playground-docs/](https://juanma-wp.github.io/wp-playground-docs/)

## Add to your project

1. Copy the `docs/` folder into the other repository.
2. Edit `docs/docs-site.json`: set `repository`, `branch`, `siteTitle`, and the folder paths if the kit does not live at `docs/`.
3. Run `php docs/scripts/generate-blueprints.php` so the Playground blueprints match that config.
4. Copy `docs/workflows/pages.yml` to `.github/workflows/pages.yml`.
5. Copy `docs/workflows/pr-preview.yml` to `.github/workflows/pr-preview.yml` to comment on same-repository pull requests with one Playground preview link per changed page.
6. Enable GitHub Pages with source **GitHub Actions**.

The build writes a plain folder of HTML with relative URLs at `docs/output/site`. The same folder can be published to GitHub Pages, Netlify, Cloudflare Pages, or S3. Point the host at that directory. No server runtime is required.

Kit details, local commands, and the edit flow are in [`docs/README.md`](docs/README.md). Site shapes for a docs-only site, a landing page plus docs, or a landing page alone are in [`docs/templates/`](docs/templates/README.md).
