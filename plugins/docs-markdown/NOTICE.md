# Third-party code

This plugin vendors a subset of [WordPress php-toolkit](https://github.com/WordPress/php-toolkit)
(GPL-2.0-or-later) for Markdown ↔ block conversion:

- `Markdown` (includes patched CommonMark / Symfony YAML / FrontMatter)
- `DataLiberation`
- `Filesystem`, `ByteStream`, `HttpClient`, `XML`, `Encoding`

`MarkdownSourceDocument::patch_markdown()` is what keeps unchanged blocks
byte-identical when a page is saved.

The Markdown editor experiment in adamziel/wp-extensions was evaluated and
not used: it expects `key = value` frontmatter and numeric filename IDs,
which does not match this repository’s YAML `title` / `order` / `slug` files.

Block envelopes use the public `docspress:block` comment shape. The PHP in
`includes/envelopes.php` is an independent implementation and does not include
DocsPress `src/` code, which is GPL-3.0.
