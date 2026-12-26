---
title: Edit this page
order: 17
slug: edit-this-page
---

Every published page has **Edit this page** in the header and again at the bottom. Both links open that same page in the WordPress Playground block editor. On the home page they open `docs/index.md`.

## Try it

1. Click **Edit this page**.
2. If Playground asks, allow the blueprint and sign in to GitHub.
3. Edit the page in the block editor and save. Saving writes the Markdown file. It does not create a pull request yet.

![Focus mode open in the Playground block editor, with Propose these changes in the admin bar.](../assets/playground-page-editor.png)

4. Click **Propose these changes** in the WordPress admin bar, or use the notice above the editor.

![Propose these changes screen with the Open Export to GitHub button and the Dock steps.](../assets/playground-propose-changes.png)

5. Click **Open Export to GitHub**. If that cannot reach the Playground toolbar, open the Dock at the bottom of the browser, click **Export**, then **Export to GitHub**.

![Playground Export pane with Download as zip, Copy original setup link, and Export to GitHub.](../assets/playground-export-pane.png)

6. If Playground asks, click **Connect your GitHub account**. The access token is not stored, so a refresh asks again.

![Export to GitHub asking to connect a GitHub account.](../assets/playground-github-connect.png)

7. Confirm the form is creating a pull request on `juanma-wp/wp-playground-docs`, exporting from `/docs` in Playground to `/docs` in the repository.
8. Click **Create pull request**. The pull request should contain only files under `docs/`.

To add a page, open **Pages**, create it, set its parent, and publish it. Then propose the change the same way.

Exporting needs a GitHub account that can open pull requests on this repository. If the account cannot write to the repository, Playground may fall back to a fork when that account is allowed to create one.

The blueprint URL points at `main`.

## What the link asks Playground to do

- Load `docs/`, the theme, and the Markdown plugin from GitHub.
- Open the current page in the block editor.
- Prefill GitHub export from `/docs` in Playground to `/docs` in the repository.
- Create a pull request.

`modal=github-export` opens the Export to GitHub window. The edit links leave that window closed so you can edit first. **Propose these changes** adds that parameter when the Playground frame allows it.

Local editing is described in the repository README. The architecture is on [How it works](how-it-works.md).
