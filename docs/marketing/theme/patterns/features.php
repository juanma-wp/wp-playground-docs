<?php
/**
 * Title: Features and config
 * Slug: playground-docs/features
 * Categories: playground-docs-kit
 */
?>
<!-- wp:group {"layout":{"type":"default"},"tagName":"section","className":"kit-row kit-head"} -->
<section class="wp-block-group kit-row kit-head">
<!-- wp:group {"layout":{"type":"default"},"className":"is-style-kit-cell kit-head-title"} -->
<div class="wp-block-group is-style-kit-cell kit-head-title">
<!-- wp:paragraph {"className":"is-style-kit-eyebrow","textColor":"primary"} -->
<p class="is-style-kit-eyebrow has-primary-color has-text-color">// what's inside</p>
<!-- /wp:paragraph -->
<!-- wp:heading {"fontSize":"headline"} -->
<h2 class="wp-block-heading has-headline-font-size">A whole project site in one folder.</h2>
<!-- /wp:heading -->
</div>
<!-- /wp:group -->
<!-- wp:group {"layout":{"type":"default"},"className":"is-style-kit-cell kit-head-copy"} -->
<div class="wp-block-group is-style-kit-cell kit-head-copy">
<!-- wp:paragraph {"textColor":"muted","fontSize":"lead"} -->
<p class="has-muted-color has-text-color has-lead-font-size">Copy docs/ into any repository. One config file decides what gets published and where.</p>
<!-- /wp:paragraph -->
</div>
<!-- /wp:group -->
</section>
<!-- /wp:group -->

<!-- wp:group {"layout":{"type":"default"},"tagName":"section","className":"kit-row kit-features"} -->
<section class="wp-block-group kit-row kit-features">
<!-- wp:group {"layout":{"type":"default"},"className":"kit-config","backgroundColor":"ink","textColor":"on-ink"} -->
<div class="wp-block-group kit-config has-on-ink-color has-text-color has-ink-background-color has-background">
<!-- wp:group {"layout":{"type":"default"},"className":"kit-node-head"} -->
<div class="wp-block-group kit-node-head">
<!-- wp:paragraph -->
<p><strong>docs-site.json</strong></p>
<!-- /wp:paragraph -->
<!-- wp:paragraph {"textColor":"ink-muted"} -->
<p class="has-ink-muted-color has-text-color">config</p>
<!-- /wp:paragraph -->
</div>
<!-- /wp:group -->
<!-- wp:code -->
<pre class="wp-block-code"><code>{
  "repository": "you/project",
  "branch": "main",
  "siteTitle": "My Project",
  "sections": [
    { "type": "landing", "path": "/" },
    { "type": "docs", "path": "/docs/" },
    { "type": "blog", "path": "/blog/" }
  ]
}</code></pre>
<!-- /wp:code -->
<!-- wp:paragraph {"className":"is-style-kit-arrow"} -->
<p class="is-style-kit-arrow"><a href="/docs/docs-site-json/">Read the config reference</a></p>
<!-- /wp:paragraph -->
</div>
<!-- /wp:group -->
<!-- wp:group {"layout":{"type":"default"},"className":"kit-feature-grid"} -->
<div class="wp-block-group kit-feature-grid">
<!-- wp:group {"layout":{"type":"default"},"className":"is-style-kit-cell kit-feature"} -->
<div class="wp-block-group is-style-kit-cell kit-feature">
<!-- wp:paragraph {"className":"is-style-kit-eyebrow","textColor":"primary"} -->
<p class="is-style-kit-eyebrow has-primary-color has-text-color">[sections]</p>
<!-- /wp:paragraph -->
<!-- wp:heading {"level":3} -->
<h3 class="wp-block-heading">Docs, landing, blog</h3>
<!-- /wp:heading -->
<!-- wp:paragraph {"textColor":"muted"} -->
<p class="has-muted-color has-text-color">Publish a handbook, a landing page, guides and search from one config.</p>
<!-- /wp:paragraph -->
</div>
<!-- /wp:group -->
<!-- wp:group {"layout":{"type":"default"},"className":"is-style-kit-cell kit-feature"} -->
<div class="wp-block-group is-style-kit-cell kit-feature">
<!-- wp:paragraph {"className":"is-style-kit-eyebrow","textColor":"primary"} -->
<p class="is-style-kit-eyebrow has-primary-color has-text-color">[static]</p>
<!-- /wp:paragraph -->
<!-- wp:heading {"level":3} -->
<h3 class="wp-block-heading">Host it anywhere</h3>
<!-- /wp:heading -->
<!-- wp:paragraph {"textColor":"muted"} -->
<p class="has-muted-color has-text-color">The export is plain HTML. Use GitHub Pages or any static host.</p>
<!-- /wp:paragraph -->
</div>
<!-- /wp:group -->
<!-- wp:group {"layout":{"type":"default"},"className":"is-style-kit-cell kit-feature"} -->
<div class="wp-block-group is-style-kit-cell kit-feature">
<!-- wp:paragraph {"className":"is-style-kit-eyebrow","textColor":"primary"} -->
<p class="is-style-kit-eyebrow has-primary-color has-text-color">[theme]</p>
<!-- /wp:paragraph -->
<!-- wp:heading {"level":3} -->
<h3 class="wp-block-heading">Editable design</h3>
<!-- /wp:heading -->
<!-- wp:paragraph {"textColor":"muted"} -->
<p class="has-muted-color has-text-color">Site Editor changes are written back into the theme files.</p>
<!-- /wp:paragraph -->
</div>
<!-- /wp:group -->
<!-- wp:group {"layout":{"type":"default"},"className":"is-style-kit-cell kit-feature"} -->
<div class="wp-block-group is-style-kit-cell kit-feature">
<!-- wp:paragraph {"className":"is-style-kit-eyebrow","textColor":"primary"} -->
<p class="is-style-kit-eyebrow has-primary-color has-text-color">[search]</p>
<!-- /wp:paragraph -->
<!-- wp:heading {"level":3} -->
<h3 class="wp-block-heading">Docs essentials</h3>
<!-- /wp:heading -->
<!-- wp:paragraph {"textColor":"muted"} -->
<p class="has-muted-color has-text-color">Cmd+K search, sidebar navigation, breadcrumbs and a table of contents.</p>
<!-- /wp:paragraph -->
</div>
<!-- /wp:group -->
</div>
<!-- /wp:group -->
</section>
<!-- /wp:group -->
