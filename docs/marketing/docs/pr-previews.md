---
title: Pull request previews
slug: pr-previews
order: 4
---

Each pull request that changes the kit can publish a static preview of the whole site.

The preview URL looks like this:

```text
https://juanma-wp.github.io/wp-playground-docs/pr-preview/pr-12/
```

Relative URLs in the export keep working under that folder, including on a project Pages site.

## What the workflow does

1. Copy `docs/workflows/pr-preview.yml` to `.github/workflows/pr-preview.yml`.
2. Keep `docs/workflows/pages.yml` as the Pages deploy. That workflow builds `main` and then copies active previews from the `pr-previews` branch into `pr-preview/`.
3. On a same-repository pull request, the preview workflow builds the site, stores it at `pr-preview/pr-N/` on `pr-previews`, asks the Pages workflow on `main` to republish, and posts one sticky comment.
4. The comment includes the preview URL, the Playground preview link, and each changed page with a preview link and a production link.
5. When the pull request closes, the workflow deletes that preview and republishes Pages.

Fork pull requests are built by the existing checks. They are not published. The workflow token stays read-only, and untrusted HTML is not deployed to the production Pages site.

## Configuration

`docs-site.json` can set:

| Field | Meaning |
| --- | --- |
| `preview.pathPrefix` | Folder under the published site. Default `pr-preview`. |
| `preview.branch` | Branch that stores preview builds. Default `pr-previews`. |
| `preview.baseUrl` | Public site URL. If omitted, it is derived from `repository`. |

## GitHub Pages environment

Pages deployments stay on GitHub Actions. The `github-pages` environment must allow the workflow that deploys. This repository currently allows deployments from `main` only, so the preview workflow asks the Pages workflow on `main` to republish after the preview branch changes.

If that `main` workflow has not yet learned to assemble previews, add `pr-previews` to the environment branch allowlist only when a deploy must run from that branch. Do not switch the Pages source away from GitHub Actions.

## Other hosts

Netlify and Cloudflare Pages already create deploy previews for pull requests. Point those hosts at `docs/output/site` after `bash docs/scripts/build-pages-site.sh`. Their preview URL is the host's deploy preview, not `pr-preview/pr-N/`. The sticky comment script can still list changed pages if a host workflow writes the preview URL into the comment.
