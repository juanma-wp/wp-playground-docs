---
title: docs-site.json
slug: docs-site-json
order: 2
---

`docs-site.json` is the site config.

| Field | Meaning |
| --- | --- |
| `repository` | GitHub `owner/name` used by Playground and edit links |
| `branch` | Branch Playground loads |
| `kitDir` | Folder that contains the kit |
| `contentDir` | Default Markdown folder |
| `themeDir` | Block theme folder |
| `playgroundContentRoot` | Where Playground mounts the default content. Use the same path as `contentDir`, with a leading slash, so GitHub export can read the saved Markdown. |
| `playgroundThemeRoot` | Where Playground mounts the theme. Use the same path as `themeDir`, with a leading slash. |
| `siteTitle` | Site title |
| `pagesBasePath` | Public base path |
| `sections` | Optional list of site sections |
| `goatcounter` | Optional GoatCounter site code or self-hosted `https` URL |

Omit `sections` and the site stays docs-only: `contentDir` is published at `/`.

Each section has `type`, `path`, `contentDir`, and `playgroundRoot`. `type` is `landing`, `docs`, `blog`, or `search`. `id` is optional and defaults to the type. `path` is the URL prefix. Set `playgroundRoot` to `/` plus `contentDir` so the editor writes Markdown where the GitHub export reads it.

## Visit statistics

GitHub Pages does not provide visit statistics of its own. Set `goatcounter` to add GoatCounter to every page of the published static HTML.

`"goatcounter": "mysite"` uses the hosted service: the published pages load GoatCounter `count.js` from `https://gc.zgo.at/count.js` and send page views to `https://mysite.goatcounter.com/count`. A full `https` URL is for a self-hosted instance, for example `"https://stats.example.com/count"`, and `count.js` is loaded from that host. Omit the field, or leave it empty, and the export stays unchanged. A malformed value fails the build with a clear message.

Sign up at [https://www.goatcounter.com/signup](https://www.goatcounter.com/signup) to get a code. The account name is the site code.

The script is added only to the published static HTML. It does not appear in the Playground editor, in pull request previews, in Markdown, or in theme files. The published site also copies each template into `demos/<template>/`. Each demo is built from its own `docs-site.json`, so demos stay without the script unless that demo config sets `goatcounter`.

GoatCounter records the canonical path when the page has a canonical link. The export already emits one; when `goatcounter` is set, the build points it at the directory URL so `/docs/x/` and `/docs/x/index.html` are counted as one page.

GoatCounter's [privacy policy](https://www.goatcounter.com/help/privacy) says it does not store information in the browser with cookies or similar methods. GoatCounter's [GDPR notes](https://www.goatcounter.com/help/gdpr) say a consent notice is probably unnecessary, and that those notes are not legal advice.
