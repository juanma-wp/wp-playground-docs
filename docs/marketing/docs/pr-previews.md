---
title: Pull request previews
slug: pr-previews
order: 4
---

Each pull request that changes a visible page can open that page in WordPress Playground.

The preview is the frontend a visitor sees. It is read-only, logged out, and it is not the editor.

## What the workflow does

1. Copy `docs/workflows/pr-preview.yml` to `.github/workflows/pr-preview.yml`.
2. Leave the Pages deploy workflow unchanged.
3. On a same-repository pull request, the workflow posts one sticky comment when the change is visible on the site.
4. The comment has one short heading and one link per changed page. The link text is the page title.
5. Theme and template changes link the pages where the change shows: `landing.html` opens the home page, `page.html` opens a documentation page, `blog.html` opens the blog, and header, footer, or `theme.json` open the home page.
6. Each link hides the Playground browser chrome with `mode=seamless`, stays logged out, and lands on that page. The preview blueprint is pinned to the pull request head commit and carried in the Playground URL fragment.
7. If the pull request changes no visible page, the workflow posts no comment and removes an outdated one.

The comment also says that the preview takes a few seconds to load.

Fork pull requests are skipped. Their workflow token is read-only, so the comment is not posted.

## Blueprint

`php docs/scripts/generate-blueprints.php` writes `preview.json` with the other blueprints. The preview blueprint installs the theme, the Markdown plugin, and the frontend site plugins, imports the Markdown, and lands on `/` without logging in. Each page opens in its assigned template. Set `DOCS_SITE_REF` to a commit SHA to pin the repository archive and theme to that commit.

The preview workflow rewrites that blueprint to the pull request commit and puts it in each Playground link. If many pages change, the comment lists the first links that fit GitHub's comment length and says how many more pages changed. Search uses Pagefind on the published site. In Playground the Pagefind index is missing, so search falls back to WordPress page search.
