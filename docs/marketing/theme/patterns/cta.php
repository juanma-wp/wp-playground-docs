<?php
/**
 * Title: Closing call to action
 * Slug: playground-docs/cta
 * Categories: playground-docs-kit
 */
?>
<!-- wp:group {"layout":{"type":"default"},"tagName":"section","className":"kit-row kit-cta","backgroundColor":"primary","textColor":"surface"} -->
<section class="wp-block-group kit-row kit-cta has-surface-color has-text-color has-primary-background-color has-background">
<!-- wp:group {"layout":{"type":"default"},"className":"kit-cta-copy"} -->
<div class="wp-block-group kit-cta-copy">
<!-- wp:paragraph {"className":"is-style-kit-eyebrow","textColor":"lime"} -->
<p class="is-style-kit-eyebrow has-lime-color has-text-color">$ get started</p>
<!-- /wp:paragraph -->
<!-- wp:heading {"fontSize":"headline"} -->
<h2 class="wp-block-heading has-headline-font-size">Put your docs where your code lives.</h2>
<!-- /wp:heading -->
<!-- wp:buttons -->
<div class="wp-block-buttons"><!-- wp:button {"className":"kit-btn-lime"} -->
<div class="wp-block-button kit-btn-lime"><a class="wp-block-button__link wp-element-button" href="/docs/quickstart/">Follow the quickstart</a></div>
<!-- /wp:button -->
<!-- wp:button {"className":"kit-btn-ghost"} -->
<div class="wp-block-button kit-btn-ghost"><a class="wp-block-button__link wp-element-button" href="https://github.com/juanma-wp/wp-playground-docs">View on GitHub</a></div>
<!-- /wp:button --></div>
<!-- /wp:buttons -->
</div>
<!-- /wp:group -->
<!-- wp:group {"layout":{"type":"default"},"className":"is-style-kit-terminal"} -->
<div class="wp-block-group is-style-kit-terminal">
<!-- wp:paragraph {"className":"kit-term-bar"} -->
<p class="kit-term-bar">~/my-project</p>
<!-- /wp:paragraph -->
<!-- wp:code -->
<pre class="wp-block-code"><code># 1. Copy the kit into docs/
# 2. Edit docs/docs-site.json
php docs/scripts/generate-blueprints.php

# 3. Build the static site
bash docs/scripts/build-static-site.sh</code></pre>
<!-- /wp:code -->
</div>
<!-- /wp:group -->
</section>
<!-- /wp:group -->
