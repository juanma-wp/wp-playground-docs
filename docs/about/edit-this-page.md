---
title: Edit this page
order: 17
slug: edit-this-page
---

Every published page ends with **Edit this page**. The header also has **Edit the docs**, which opens the Pages list with every sample page loaded. Both links open WordPress Playground with this repository’s edit blueprint and the same GitHub export settings.

## Try it

1. Click **Edit the docs** in the header, or **Edit this page** at the bottom of this page.
2. If Playground asks, allow the blueprint and sign in to GitHub.
3. Open **Pages**, edit a page, and save. To add a page, create it, set its parent, and publish it.
4. Use Playground’s GitHub export control. The pull request should contain only files under `docs/`.

Exporting that pull request needs a GitHub account that can open pull requests on this repository. If the account cannot write to the repository, Playground may fall back to a fork when that account is allowed to create one.

The blueprint URL points at `main`. Until this prototype is merged, that file is not on `main` yet.

## What the link asks Playground to do

- Load `docs/`, the theme, and the Markdown plugin from GitHub.
- Export from `/docs` in Playground to `/docs` in the repository.
- Create a pull request.

Local editing is described in the repository README. The architecture is on [How it works](how-it-works.md).
