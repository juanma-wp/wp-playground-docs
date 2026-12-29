<?php
/**
 * Title: Hero with edit-loop diagram
 * Slug: playground-docs/hero
 * Categories: playground-docs-kit
 */
?>
<!-- wp:group {"layout":{"type":"default"},"tagName":"section","className":"kit-row kit-hero"} -->
<section class="wp-block-group kit-row kit-hero">
<!-- wp:group {"layout":{"type":"default"},"className":"is-style-kit-cell kit-hero-copy"} -->
<div class="wp-block-group is-style-kit-cell kit-hero-copy">
<!-- wp:paragraph {"className":"is-style-kit-eyebrow","textColor":"primary"} -->
<p class="is-style-kit-eyebrow has-primary-color has-text-color">## A drop-in docs/ folder</p>
<!-- /wp:paragraph -->
<!-- wp:heading {"level":1,"fontSize":"display"} -->
<h1 class="wp-block-heading has-display-font-size">Write docs in Git. <mark style="background-color:rgba(0, 0, 0, 0)" class="has-inline-color has-primary-color">Edit them in WordPress.</mark></h1>
<!-- /wp:heading -->
<!-- wp:paragraph {"textColor":"muted","fontSize":"lead","className":"kit-lead"} -->
<p class="kit-lead has-muted-color has-text-color has-lead-font-size">Markdown in your repo stays the source of truth. Anyone can edit a page in the block editor, propose a pull request, and publish static HTML to any host.</p>
<!-- /wp:paragraph -->
<!-- wp:buttons -->
<div class="wp-block-buttons"><!-- wp:button -->
<div class="wp-block-button"><a class="wp-block-button__link wp-element-button" href="/docs/quickstart/">Add to your project</a></div>
<!-- /wp:button -->
<!-- wp:button {"className":"is-style-outline"} -->
<div class="wp-block-button is-style-outline"><a class="wp-block-button__link wp-element-button" href="https://playground.wordpress.net/?blueprint-url=https://raw.githubusercontent.com/juanma-wp/wp-playground-docs/main/docs/blueprints/edit.json">Try in Playground</a></div>
<!-- /wp:button --></div>
<!-- /wp:buttons -->
</div>
<!-- /wp:group -->
<!-- wp:group {"layout":{"type":"default"},"className":"kit-hero-diagram","backgroundColor":"ink","textColor":"on-ink"} -->
<div class="wp-block-group kit-hero-diagram has-on-ink-color has-text-color has-ink-background-color has-background">
<!-- wp:group {"layout":{"type":"default"},"className":"kit-node"} -->
<div class="wp-block-group kit-node">
<!-- wp:group {"layout":{"type":"default"},"className":"kit-node-head"} -->
<div class="wp-block-group kit-node-head">
<!-- wp:paragraph -->
<p><strong>01</strong> Markdown</p>
<!-- /wp:paragraph -->
<!-- wp:paragraph {"textColor":"ink-muted"} -->
<p class="has-ink-muted-color has-text-color">docs/install.md</p>
<!-- /wp:paragraph -->
</div>
<!-- /wp:group -->
<!-- wp:code -->
<pre class="wp-block-code"><code>---
title: Installation
---

## Requirements
You need Node 18.</code></pre>
<!-- /wp:code -->
</div>
<!-- /wp:group -->
<!-- wp:group {"layout":{"type":"default"},"className":"kit-node"} -->
<div class="wp-block-group kit-node">
<!-- wp:group {"layout":{"type":"default"},"className":"kit-node-head"} -->
<div class="wp-block-group kit-node-head">
<!-- wp:paragraph -->
<p><strong>02</strong> WordPress block editor</p>
<!-- /wp:paragraph -->
<!-- wp:paragraph {"textColor":"ink-muted"} -->
<p class="has-ink-muted-color has-text-color">Playground</p>
<!-- /wp:paragraph -->
</div>
<!-- /wp:group -->
<!-- wp:group {"layout":{"type":"default"},"className":"kit-editor"} -->
<div class="wp-block-group kit-editor">
<!-- wp:paragraph {"className":"kit-editor-h"} -->
<p class="kit-editor-h">Requirements</p>
<!-- /wp:paragraph -->
<!-- wp:paragraph {"className":"kit-editor-sel"} -->
<p class="kit-editor-sel">You need Node 22.</p>
<!-- /wp:paragraph -->
</div>
<!-- /wp:group -->
</div>
<!-- /wp:group -->
<!-- wp:group {"layout":{"type":"default"},"className":"kit-node"} -->
<div class="wp-block-group kit-node">
<!-- wp:group {"layout":{"type":"default"},"className":"kit-node-head"} -->
<div class="wp-block-group kit-node-head">
<!-- wp:paragraph -->
<p><strong>03</strong> Pull request</p>
<!-- /wp:paragraph -->
<!-- wp:paragraph {"textColor":"ink-muted"} -->
<p class="has-ink-muted-color has-text-color">+1 −1</p>
<!-- /wp:paragraph -->
</div>
<!-- /wp:group -->
<!-- wp:code {"className":"kit-diff"} -->
<pre class="wp-block-code kit-diff"><code>- You need Node 18.
+ You need Node 22.</code></pre>
<!-- /wp:code -->
</div>
<!-- /wp:group -->
</div>
<!-- /wp:group -->
</section>
<!-- /wp:group -->
