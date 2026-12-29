---
title: Pull request previews
slug: pr-previews
order: 4
---

Each pull request that changes the kit can open the changed pages in WordPress Playground.

The preview is the frontend a visitor sees. It is read-only and it is not the editor.

## What the workflow does

1. Copy `docs/workflows/pr-preview.yml` to `.github/workflows/pr-preview.yml`.
2. Leave the Pages deploy workflow unchanged.
3. On a same-repository pull request, the workflow pins `docs/blueprints/preview.json` to the pull request content and posts one sticky comment.
4. The comment lists each changed Markdown page with a Playground link. The link loads the read-only preview blueprint and opens that page with the `url` query parameter.
5. The comment also has one **Edit in Playground** link to the edit blueprint.

For a theme-only change, the comment links the home page and a documentation page.

Fork pull requests are skipped. Their workflow token is read-only, so the comment is not posted.

## Blueprint

`php docs/scripts/generate-blueprints.php` writes `preview.json` with the other blueprints. The preview blueprint installs the theme and plugins, imports the Markdown, and lands on `/` without logging in. Set `DOCS_SITE_REF` to a commit SHA to pin the repository archive and theme to that commit.
