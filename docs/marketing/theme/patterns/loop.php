<?php
/**
 * Title: The edit loop
 * Slug: playground-docs/loop
 * Categories: playground-docs-kit
 */
?>
<!-- wp:group {"layout":{"type":"default"},"tagName":"section","className":"kit-row kit-head"} -->
<section class="wp-block-group kit-row kit-head">
<!-- wp:group {"layout":{"type":"default"},"className":"is-style-kit-cell kit-head-title"} -->
<div class="wp-block-group is-style-kit-cell kit-head-title">
<!-- wp:paragraph {"className":"is-style-kit-eyebrow","textColor":"primary"} -->
<p class="is-style-kit-eyebrow has-primary-color has-text-color">// how it works</p>
<!-- /wp:paragraph -->
<!-- wp:heading {"fontSize":"headline"} -->
<h2 class="wp-block-heading has-headline-font-size">One loop, from file to live site.</h2>
<!-- /wp:heading -->
</div>
<!-- /wp:group -->
<!-- wp:group {"layout":{"type":"default"},"className":"is-style-kit-cell kit-head-copy"} -->
<div class="wp-block-group is-style-kit-cell kit-head-copy">
<!-- wp:paragraph {"textColor":"muted","fontSize":"lead"} -->
<p class="has-muted-color has-text-color has-lead-font-size">Writers get a visual editor. Maintainers keep review, history and CI. Nothing lives only in a database.</p>
<!-- /wp:paragraph -->
</div>
<!-- /wp:group -->
</section>
<!-- /wp:group -->

<!-- wp:group {"layout":{"type":"default"},"tagName":"section","className":"kit-row kit-steps"} -->
<section class="wp-block-group kit-row kit-steps">
<!-- wp:group {"layout":{"type":"default"},"className":"is-style-kit-cell kit-step"} -->
<div class="wp-block-group is-style-kit-cell kit-step">
<!-- wp:paragraph {"className":"is-style-kit-eyebrow","textColor":"primary"} -->
<p class="is-style-kit-eyebrow has-primary-color has-text-color">01 / write</p>
<!-- /wp:paragraph -->
<!-- wp:heading {"level":3} -->
<h3 class="wp-block-heading">Write Markdown</h3>
<!-- /wp:heading -->
<!-- wp:paragraph {"textColor":"muted"} -->
<p class="has-muted-color has-text-color">Pages stay files in the repository. Folders become the site hierarchy.</p>
<!-- /wp:paragraph -->
<!-- wp:paragraph {"className":"kit-step-code"} -->
<p class="kit-step-code"><code>docs/content/</code></p>
<!-- /wp:paragraph -->
</div>
<!-- /wp:group -->
<!-- wp:group {"layout":{"type":"default"},"className":"is-style-kit-cell kit-step"} -->
<div class="wp-block-group is-style-kit-cell kit-step">
<!-- wp:paragraph {"className":"is-style-kit-eyebrow","textColor":"primary"} -->
<p class="is-style-kit-eyebrow has-primary-color has-text-color">02 / edit</p>
<!-- /wp:paragraph -->
<!-- wp:heading {"level":3} -->
<h3 class="wp-block-heading">Edit in WordPress</h3>
<!-- /wp:heading -->
<!-- wp:paragraph {"textColor":"muted"} -->
<p class="has-muted-color has-text-color">Edit this page opens the block editor in Playground. Saving writes the Markdown back.</p>
<!-- /wp:paragraph -->
<!-- wp:paragraph {"className":"kit-step-code"} -->
<p class="kit-step-code"><code>wp-admin/post.php</code></p>
<!-- /wp:paragraph -->
</div>
<!-- /wp:group -->
<!-- wp:group {"layout":{"type":"default"},"className":"is-style-kit-cell kit-step"} -->
<div class="wp-block-group is-style-kit-cell kit-step">
<!-- wp:paragraph {"className":"is-style-kit-eyebrow","textColor":"primary"} -->
<p class="is-style-kit-eyebrow has-primary-color has-text-color">03 / propose</p>
<!-- /wp:paragraph -->
<!-- wp:heading {"level":3} -->
<h3 class="wp-block-heading">Open a pull request</h3>
<!-- /wp:heading -->
<!-- wp:paragraph {"textColor":"muted"} -->
<p class="has-muted-color has-text-color">Playground exports only the changed content and theme files for review.</p>
<!-- /wp:paragraph -->
<!-- wp:paragraph {"className":"kit-step-code"} -->
<p class="kit-step-code"><code>git diff --stat</code></p>
<!-- /wp:paragraph -->
</div>
<!-- /wp:group -->
<!-- wp:group {"layout":{"type":"default"},"className":"is-style-kit-cell kit-step"} -->
<div class="wp-block-group is-style-kit-cell kit-step">
<!-- wp:paragraph {"className":"is-style-kit-eyebrow","textColor":"primary"} -->
<p class="is-style-kit-eyebrow has-primary-color has-text-color">04 / publish</p>
<!-- /wp:paragraph -->
<!-- wp:heading {"level":3} -->
<h3 class="wp-block-heading">Publish static HTML</h3>
<!-- /wp:heading -->
<!-- wp:paragraph {"textColor":"muted"} -->
<p class="has-muted-color has-text-color">CI renders the site with WordPress and exports plain HTML with relative URLs.</p>
<!-- /wp:paragraph -->
<!-- wp:paragraph {"className":"kit-step-code"} -->
<p class="kit-step-code"><code>docs/output/site</code></p>
<!-- /wp:paragraph -->
</div>
<!-- /wp:group -->
</section>
<!-- /wp:group -->

<!-- wp:group {"layout":{"type":"default"},"tagName":"section","className":"kit-row kit-return"} -->
<section class="wp-block-group kit-row kit-return">
<!-- wp:paragraph -->
<p>Merged changes flow back into the repository, and the next build starts from them.</p>
<!-- /wp:paragraph -->
</section>
<!-- /wp:group -->
