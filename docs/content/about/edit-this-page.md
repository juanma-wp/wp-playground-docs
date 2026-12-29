---
title: Edit this page
order: 17
slug: edit-this-page
---

Every published page has **Edit this page** in the header and again at the bottom. Both links open that same page in the WordPress Playground block editor. On the home page they open `docs/index.md`.

## Try it

1. Click **Edit this page**.
2. If Playground asks, allow the blueprint and sign in to GitHub.
3. Edit the page in the block editor. The canvas shows the page inside its template, with the header, sidebar, and footer locked around the content. The guide above the canvas names the Markdown file, for example `docs/guides/writing/focus-mode.md`.
4. Click **Save**. The guide confirms that the Markdown file is updated. Saving does not create a pull request yet.

![Focus mode open in the Playground block editor.](../assets/playground-page-editor.png)

5. In the Playground bar at the bottom of the browser, click **Export**, then **Export to GitHub**.

![Playground Export pane with Download as zip, Copy original setup link, and Export to GitHub.](../assets/playground-export-pane.png)

6. If Playground asks, click **Connect your GitHub account**. The access token is not stored, so a refresh asks again.

![Export to GitHub asking to connect a GitHub account.](../assets/playground-github-connect.png)

7. The form is already filled in: specific paths, `/docs` and `/theme` in Playground to `docs` and `theme` in the repository, and a new pull request. Leave those fields as they are. You can edit the commit message.
8. Click **Create pull request**. The pull request can contain files under `docs/` and `theme/`.

To add a page, open **Pages**, create it, set its parent, and publish it. Then propose the change the same way.

Exporting needs a GitHub account that can open pull requests on this repository. If the account cannot write to the repository, Playground may fall back to a fork when that account is allowed to create one.

The blueprint URL points at `main`.

## What the link asks Playground to do

- Load `docs/`, the theme, and the Markdown plugin from GitHub.
- Open the current page in the block editor.
- Prefill GitHub export from `/docs` and `/theme` in Playground to `docs` and `theme` in the repository.
- Create a pull request.

The editor frame cannot open Playground’s Export to GitHub window, because that window belongs to the Playground toolbar outside the frame. The guide in the editor points to **Export**, then **Export to GitHub**.

Local editing is described in the repository README. The architecture is on [How it works](how-it-works.md).
