<?php

function docs_rt_path( $relative ) {
	$root = defined( 'DOCS_ROOT' ) ? DOCS_ROOT : '/docs/content';
	return rtrim( $root, '/' ) . '/' . ltrim( $relative, '/' );
}

/**
 * Round-trip checks executed inside Playground.
 *
 * Writes reports under /output. The shell wrapper fails if a FAIL line appears.
 */

require '/wordpress/wp-load.php';
require_once ABSPATH . 'wp-admin/includes/plugin.php';
require_once ABSPATH . 'wp-admin/includes/file.php';
require_once ABSPATH . 'wp-admin/includes/image.php';

switch_theme( 'playground-docs' );
activate_plugin( 'docs-markdown/docs-markdown.php' );
require '/scripts/install-site-plugins.php';
docs_md_import();

$report = array();

$page = get_page_by_path( 'getting-started/first-session' );
if ( ! $page ) {
	file_put_contents( '/output/roundtrip-assert.txt', "FAIL first-session page missing\n" );
	return;
}

$before = file_get_contents( docs_rt_path( 'getting-started/first-session.md' ) );
$edited = str_replace( 'What you should see', 'What the desk shows', $page->post_content );
wp_update_post(
	array(
		'ID'           => $page->ID,
		'post_content' => wp_slash( $edited ),
	)
);
file_put_contents( '/output/roundtrip-before.md', $before );
file_put_contents( '/output/roundtrip-after.md', file_get_contents( docs_rt_path( 'getting-started/first-session.md' ) ) );

$faq       = get_page_by_path( 'faq' );
$unchanged = file_get_contents( docs_rt_path( 'faq.md' ) );
wp_update_post(
	array(
		'ID'           => $faq->ID,
		'post_content' => wp_slash( $faq->post_content ),
	)
);
file_put_contents( '/output/roundtrip-faq-after.md', file_get_contents( docs_rt_path( 'faq.md' ) ) );
file_put_contents( '/output/roundtrip-faq-before.md', $unchanged );
$report[] = ( $unchanged === file_get_contents( docs_rt_path( 'faq.md' ) ) ) ? 'PASS unchanged faq' : 'FAIL unchanged faq';

$parent = get_page_by_path( 'guides/writing' );
$new_id = wp_insert_post(
	array(
		'post_title'   => 'Shelf limits',
		'post_name'    => 'shelf-limits',
		'post_content' => wp_slash( '<!-- wp:paragraph --><p>A new sample page.</p><!-- /wp:paragraph -->' ),
		'post_status'  => 'publish',
		'post_type'    => 'page',
		'post_parent'  => $parent ? $parent->ID : 0,
	)
);
$new_report  = 'new_id=' . $new_id . "\n";
$new_report .= 'path_meta=' . get_post_meta( $new_id, '_docs_md_path', true ) . "\n";
$new_report .= 'file_exists=' . ( is_readable( docs_rt_path( 'guides/writing/shelf-limits.md' ) ) ? 'yes' : 'no' ) . "\n";
if ( is_readable( docs_rt_path( 'guides/writing/shelf-limits.md' ) ) ) {
	$new_report .= file_get_contents( docs_rt_path( 'guides/writing/shelf-limits.md' ) );
}
file_put_contents( '/output/roundtrip-new-page.txt', $new_report );
$report[] = is_readable( docs_rt_path( 'guides/writing/shelf-limits.md' ) ) ? 'PASS new page file' : 'FAIL new page file';

$png    = base64_decode( 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg==' );
$upload = wp_upload_bits( 'desk-note.png', null, $png );
$asset_report = 'upload_error=' . $upload['error'] . "\n";
if ( empty( $upload['error'] ) ) {
	$attach_id = wp_insert_attachment(
		array(
			'post_mime_type' => 'image/png',
			'post_title'     => 'desk-note',
			'post_status'    => 'inherit',
		),
		$upload['file']
	);
	docs_md_store_uploaded_asset( $attach_id );
	$asset_report .= 'asset_copied=' . ( is_readable( docs_rt_path( 'assets/desk-note.png' ) ) ? 'yes' : 'no' ) . "\n";
	$img           = '<!-- wp:image --><figure class="wp-block-image size-full"><img alt="Desk note" src="' . esc_url( $upload['url'] ) . '"/></figure><!-- /wp:image -->';
	wp_update_post(
		array(
			'ID'           => $new_id,
			'post_content' => wp_slash( $img ),
		)
	);
	$asset_report .= file_get_contents( docs_rt_path( 'guides/writing/shelf-limits.md' ) );
}
file_put_contents( '/output/roundtrip-asset.txt', $asset_report );
$report[] = ( false !== strpos( $asset_report, '../../assets/desk-note.png' ) ) ? 'PASS uploaded image' : 'FAIL uploaded image';

$details_page   = docs_md_roundtrip_page_by_path( 'roundtrip-details.md' );
$details_before = is_readable( docs_rt_path( 'roundtrip-details.md' ) ) ? file_get_contents( docs_rt_path( 'roundtrip-details.md' ) ) : '';
$details_html   = $details_page ? $details_page->post_content : '';
file_put_contents( '/output/roundtrip-details.html', $details_html );
$report[] = ( $details_page && false !== strpos( $details_html, 'wp:details' ) && false !== strpos( $details_html, 'Where drafts live' ) && false === strpos( $details_html, 'docspress:block' ) ) ? 'PASS details imports as core/details' : 'FAIL details imports as core/details';
if ( $details_page ) {
	wp_update_post(
		array(
			'ID'           => $details_page->ID,
			'post_content' => wp_slash( $details_page->post_content ),
		)
	);
}
$details_unchanged = file_get_contents( docs_rt_path( 'roundtrip-details.md' ) );
file_put_contents( '/output/roundtrip-details-before.md', $details_before );
file_put_contents( '/output/roundtrip-details-unchanged.md', $details_unchanged );
$report[] = ( $details_before === $details_unchanged && false !== strpos( $details_unchanged, "<details>\n<summary>Where drafts live</summary>" ) && false !== strpos( $details_unchanged, "---\n" ) ) ? 'PASS details and separator unchanged save' : 'FAIL details and separator unchanged save';

$details_page = docs_md_roundtrip_page_by_path( 'roundtrip-details.md' );
if ( $details_page ) {
	$edited = str_replace( 'The shelf keeps drafts on this browser only.', 'The shelf keeps drafts on this device only.', $details_page->post_content );
	wp_update_post(
		array(
			'ID'           => $details_page->ID,
			'post_content' => wp_slash( $edited ),
		)
	);
}
$details_edited = file_get_contents( docs_rt_path( 'roundtrip-details.md' ) );
file_put_contents( '/output/roundtrip-details-edited.md', $details_edited );
$report[] = ( false !== strpos( $details_edited, 'The shelf keeps drafts on this device only.' ) && false !== strpos( $details_edited, '<summary>Where drafts live</summary>' ) && false !== strpos( $details_edited, "Keep this paragraph unchanged.\n" ) && false === strpos( $details_edited, 'docspress:block' ) && false === strpos( $details_edited, '```block' ) ) ? 'PASS edited details stays standard HTML' : 'FAIL edited details stays standard HTML';

$separator_page = docs_md_roundtrip_page_by_path( 'roundtrip-details.md' );
if ( $separator_page ) {
	$inserted = $separator_page->post_content . "\n<!-- wp:separator -->\n<hr class=\"wp-block-separator has-alpha-channel-opacity\"/>\n<!-- /wp:separator -->\n";
	wp_update_post(
		array(
			'ID'           => $separator_page->ID,
			'post_content' => wp_slash( $inserted ),
		)
	);
}
$separator_md = file_get_contents( docs_rt_path( 'roundtrip-details.md' ) );
file_put_contents( '/output/roundtrip-separator.md', $separator_md );
$report[] = ( substr_count( $separator_md, "\n---\n" ) >= 2 && false === strpos( $separator_md, 'docspress:block' ) ) ? 'PASS inserted separator writes ---' : 'FAIL inserted separator writes ---';

$home_page = docs_md_roundtrip_page_by_path( 'index.md' );
$allowed   = docs_md_allowed_block_types(
	true,
	(object) array(
		'post' => $home_page,
	)
);
$expected_allowed = array( 'core/paragraph', 'core/heading', 'core/list', 'core/list-item', 'core/quote', 'core/code', 'core/image', 'core/table', 'core/separator', 'core/details', 'kevinbatdorf/code-block-pro', 'core/embed', 'core/html' );
sort( $allowed );
sort( $expected_allowed );
file_put_contents( '/output/roundtrip-allowed-blocks.json', wp_json_encode( $allowed ) );
$report[] = ( $allowed === $expected_allowed ) ? 'PASS allowed block types' : 'FAIL allowed block types';
$template_allowed = docs_md_allowed_block_types( true, (object) array() );
$report[] = ( true === $template_allowed ) ? 'PASS site templates keep default blocks' : 'FAIL site templates keep default blocks';

$links_page = get_page_by_path( 'roundtrip-links' );
$links_html = $links_page ? $links_page->post_content : '';
file_put_contents( '/output/roundtrip-links.html', $links_html );
$report[] = ( false !== strpos( $links_html, 'getting-started/installation' ) && false !== strpos( $links_html, 'guides/writing' ) ) ? 'PASS extensionless links render' : 'FAIL extensionless links render';
$links_before = file_get_contents( docs_rt_path( 'roundtrip-links.md' ) );
if ( $links_page ) {
	wp_update_post(
		array(
			'ID'           => $links_page->ID,
			'post_content' => wp_slash( $links_page->post_content ),
		)
	);
}
$links_after = file_get_contents( docs_rt_path( 'roundtrip-links.md' ) );
file_put_contents( '/output/roundtrip-links-before.md', $links_before );
file_put_contents( '/output/roundtrip-links-after.md', $links_after );
$report[] = ( $links_before === $links_after ) ? 'PASS extensionless links unchanged save' : 'FAIL extensionless links unchanged save';

$callout_before = file_get_contents( docs_rt_path( 'roundtrip-callout.md' ) );
$callout_page   = get_page_by_path( 'roundtrip-callout' );
if ( $callout_page ) {
	wp_update_post(
		array(
			'ID'           => $callout_page->ID,
			'post_content' => wp_slash( $callout_page->post_content ),
		)
	);
}
$callout_after = file_get_contents( docs_rt_path( 'roundtrip-callout.md' ) );
file_put_contents( '/output/roundtrip-callout-before.md', $callout_before );
file_put_contents( '/output/roundtrip-callout-after.md', $callout_after );
$report[] = ( false !== strpos( $callout_after, '[!NOTE]' ) && $callout_before === $callout_after ) ? 'PASS callout note' : 'FAIL callout note';

$delete_id = wp_insert_post(
	array(
		'post_title'   => 'Delete me',
		'post_name'    => 'delete-me',
		'post_content' => wp_slash( '<!-- wp:paragraph --><p>Temporary.</p><!-- /wp:paragraph -->' ),
		'post_status'  => 'publish',
		'post_type'    => 'page',
	)
);
$delete_existed = is_readable( docs_rt_path( 'delete-me.md' ) );
wp_delete_post( $delete_id, true );
$report[] = ( $delete_existed && ! file_exists( docs_rt_path( 'delete-me.md' ) ) ) ? 'PASS page delete removes markdown' : 'FAIL page delete removes markdown';

$rename_id = wp_insert_post(
	array(
		'post_title'   => 'Rename me',
		'post_name'    => 'rename-me',
		'post_content' => wp_slash( '<!-- wp:paragraph --><p>Rename sample.</p><!-- /wp:paragraph -->' ),
		'post_status'  => 'publish',
		'post_type'    => 'page',
	)
);
wp_update_post(
	array(
		'ID'        => $rename_id,
		'post_name' => 'renamed-page',
	)
);
$report[] = ( ! file_exists( docs_rt_path( 'rename-me.md' ) ) && is_readable( docs_rt_path( 'renamed-page.md' ) ) ) ? 'PASS slug change renames markdown' : 'FAIL slug change renames markdown';

$code_page = get_page_by_path( 'roundtrip-code' );
$code_html = $code_page ? $code_page->post_content : '';
$report[]  = ( false !== strpos( $code_html, 'kevinbatdorf/code-block-pro' ) && false !== strpos( $code_html, '"language":"javascript"' ) && false !== strpos( $code_html, '"language":"php"' ) && false !== strpos( $code_html, 'shiki' ) ) ? 'PASS code blocks import as Code Block Pro' : 'FAIL code blocks import as Code Block Pro';
$code_before = file_get_contents( docs_rt_path( 'roundtrip-code.md' ) );
if ( $code_page ) {
	wp_update_post(
		array(
			'ID'           => $code_page->ID,
			'post_content' => wp_slash( $code_page->post_content ),
		)
	);
}
$code_after = file_get_contents( docs_rt_path( 'roundtrip-code.md' ) );
file_put_contents( '/output/roundtrip-code-before.md', $code_before );
file_put_contents( '/output/roundtrip-code-after.md', $code_after );
$report[] = ( $code_before === $code_after && false === strpos( $code_after, 'docspress:block' ) && false !== strpos( $code_after, '```js' ) && false !== strpos( $code_after, '```php' ) ) ? 'PASS code blocks unchanged save' : 'FAIL code blocks unchanged save';

if ( $code_page ) {
	$edited = str_replace( 'desk', 'shelf', $code_page->post_content );
	wp_update_post(
		array(
			'ID'           => $code_page->ID,
			'post_content' => wp_slash( $edited ),
		)
	);
}
$code_edited = file_get_contents( docs_rt_path( 'roundtrip-code.md' ) );
$report[]    = ( false !== strpos( $code_edited, '```js' ) && false !== strpos( $code_edited, "console.log('shelf');" ) && false === strpos( $code_edited, 'docspress:block' ) && false === strpos( $code_edited, 'kevinbatdorf' ) ) ? 'PASS edited code block stays a fence' : 'FAIL edited code block stays a fence';
if ( false === strpos( $code_edited, "console.log('shelf');" ) ) {
	file_put_contents( '/output/roundtrip-code-edited.md', $code_edited );
}

$home = docs_md_roundtrip_page_by_path( 'index.md' );
$home_before = file_get_contents( docs_rt_path( 'index.md' ) );
if ( $home ) {
	wp_update_post(
		array(
			'ID'           => $home->ID,
			'post_content' => wp_slash( docs_md_roundtrip_gutenberg_save( $home->post_content ) ),
		)
	);
}
$home_unchanged = file_get_contents( docs_rt_path( 'index.md' ) );
file_put_contents( '/output/roundtrip-home-unchanged-before.md', $home_before );
file_put_contents( '/output/roundtrip-home-unchanged-after.md', $home_unchanged );
$report[] = ( $home && $home_before === $home_unchanged ) ? 'PASS gutenberg unchanged home save' : 'FAIL gutenberg unchanged home save';

$home = docs_md_roundtrip_page_by_path( 'index.md' );
if ( $home ) {
	$edited = docs_md_roundtrip_gutenberg_save( $home->post_content );
	$edited = str_replace(
		'Lumen Desk is a fictional WordPress plugin used only as sample content for this documentation prototype. It does not exist as a real product.',
		'Lumen Desk is a fictional WordPress plugin used only as <strong>sample content</strong> for this documentation prototype. It does not exist as a real <em>product</em>.',
		$edited
	);
	$code_block = docs_md_roundtrip_code_block_pro_markup(
		"import {a, b} from base\nconst dummyvat = b(\"hello\");",
		'javascript'
	);
	$edited = preg_replace( '/<!-- \/wp:paragraph -->/', "<!-- /wp:paragraph -->\n\n" . $code_block, $edited, 1 );
	wp_update_post(
		array(
			'ID'           => $home->ID,
			'post_content' => wp_slash( $edited ),
		)
	);
}
$home_after = file_get_contents( docs_rt_path( 'index.md' ) );
file_put_contents( '/output/roundtrip-home-before.md', $home_before );
file_put_contents( '/output/roundtrip-home-after.md', $home_after );
$home_ok = $home
	&& false !== strpos( $home_after, '**sample content**' )
	&& false !== strpos( $home_after, '*product*' )
	&& false !== strpos( $home_after, "```javascript\nimport {a, b} from base\nconst dummyvat = b(\"hello\");\n```" )
	&& false !== strpos( $home_after, "*product*.\n\n```javascript\n" )
	&& false !== strpos( $home_after, "```\n\nThe plugin pretends" )
	&& false !== strpos( $home_after, "1. Read [Getting started](getting-started/index.md) if you want the install story.\n2. Open the [Guides](guides/index.md) for the writing workflow.\n3. Use [Reference](reference/index.md) for settings, hooks, and the command line.\n4. Check the [Formatting reference](showcase/index.md) to see which Markdown elements survive the editor.\n5. Read [About this prototype](about/index.md) for the architecture and the edit loop." )
	&& false !== strpos( $home_after, "> **Note:** Every product name, setting, and command in these pages is dummy content. The workflow around them is real.\n\n## What this sample is meant to show" )
	&& false === strpos( $home_after, "\n1. Open the [Guides]" )
	&& false === strpos( $home_after, "> \n" );
$report[] = $home_ok ? 'PASS pr13 home edit keeps untouched blocks' : 'FAIL pr13 home edit keeps untouched blocks';

$showcase = docs_md_roundtrip_page_by_path( 'showcase/index.md' );
$showcase_before = file_get_contents( docs_rt_path( 'showcase/index.md' ) );
if ( $showcase ) {
	$edited = docs_md_roundtrip_gutenberg_save( $showcase->post_content );
	$edited = str_replace(
		'This page is the formatting contract for the sample docs.',
		'This page is the formatting contract for the sample handbook.',
		$edited
	);
	wp_update_post(
		array(
			'ID'           => $showcase->ID,
			'post_content' => wp_slash( $edited ),
		)
	);
}
$showcase_after = file_get_contents( docs_rt_path( 'showcase/index.md' ) );
file_put_contents( '/output/roundtrip-showcase-before.md', $showcase_before );
file_put_contents( '/output/roundtrip-showcase-after.md', $showcase_after );
$showcase_ok = $showcase
	&& false !== strpos( $showcase_after, 'sample handbook.' )
	&& false !== strpos( $showcase_after, "1. Ordered item\n2. Second ordered item\n   1. Nested ordered item" )
	&& false !== strpos( $showcase_after, "> A quote can hold a [relative link](../getting-started/installation.md) and `inline code`.\n" )
	&& false !== strpos( $showcase_after, "> **Note:** Lumen Desk is fictional. This callout is an ordinary blockquote.\n" )
	&& false !== strpos( $showcase_after, "| Paragraph | Yes | Preserved |\n| Table | Yes | Preserved if no block on the page changes |" )
	&& false !== strpos( $showcase_after, "```js\nconsole.log('dummy desk');\n```" )
	&& false === strpos( $showcase_after, "\n1. Second ordered item" )
	&& false === strpos( $showcase_after, "> \n" );
$report[] = $showcase_ok ? 'PASS showcase edit keeps lists quotes tables' : 'FAIL showcase edit keeps lists quotes tables';

$showcase = docs_md_roundtrip_page_by_path( 'showcase/index.md' );
if ( $showcase ) {
	$edited = str_replace( 'Second ordered item', 'Second ordered item edited', $showcase->post_content );
	wp_update_post(
		array(
			'ID'           => $showcase->ID,
			'post_content' => wp_slash( $edited ),
		)
	);
}
$showcase_list = file_get_contents( docs_rt_path( 'showcase/index.md' ) );
file_put_contents( '/output/roundtrip-showcase-list.md', $showcase_list );
$report[] = ( false !== strpos( $showcase_list, "1. Ordered item\n2. Second ordered item edited\n   1. Nested ordered item" ) && false === strpos( $showcase_list, "\n1. Second ordered item edited" ) ) ? 'PASS edited ordered list keeps numbering' : 'FAIL edited ordered list keeps numbering';

$showcase = docs_md_roundtrip_page_by_path( 'showcase/index.md' );
if ( $showcase ) {
	$edited = str_replace( 'This callout is an ordinary blockquote.', 'This callout is still an ordinary blockquote.', $showcase->post_content );
	wp_update_post(
		array(
			'ID'           => $showcase->ID,
			'post_content' => wp_slash( $edited ),
		)
	);
}
$showcase_quote = file_get_contents( docs_rt_path( 'showcase/index.md' ) );
file_put_contents( '/output/roundtrip-showcase-quote.md', $showcase_quote );
$report[] = ( false !== strpos( $showcase_quote, '> **Note:** Lumen Desk is fictional. This callout is still an ordinary blockquote.' ) && false === strpos( $showcase_quote, "> \n" ) ) ? 'PASS edited blockquote has no trailing markers' : 'FAIL edited blockquote has no trailing markers';

$showcase = docs_md_roundtrip_page_by_path( 'showcase/index.md' );
if ( $showcase ) {
	$inserted = $showcase->post_content . "\n<!-- wp:paragraph -->\n<p>Inserted showcase paragraph.</p>\n<!-- /wp:paragraph -->\n";
	wp_update_post(
		array(
			'ID'           => $showcase->ID,
			'post_content' => wp_slash( $inserted ),
		)
	);
}
$showcase_inserted = file_get_contents( docs_rt_path( 'showcase/index.md' ) );
$report[] = ( false !== strpos( $showcase_inserted, "Inserted showcase paragraph.\n" ) && false !== strpos( $showcase_inserted, "1. Ordered item\n2. Second ordered item edited" ) ) ? 'PASS inserted paragraph keeps earlier blocks' : 'FAIL inserted paragraph keeps earlier blocks';

$showcase = docs_md_roundtrip_page_by_path( 'showcase/index.md' );
if ( $showcase ) {
	$deleted = str_replace( "\n<!-- wp:paragraph -->\n<p>Inserted showcase paragraph.</p>\n<!-- /wp:paragraph -->\n", "\n", $showcase->post_content );
	wp_update_post(
		array(
			'ID'           => $showcase->ID,
			'post_content' => wp_slash( $deleted ),
		)
	);
}
$showcase_deleted = file_get_contents( docs_rt_path( 'showcase/index.md' ) );
file_put_contents( '/output/roundtrip-showcase-deleted.md', $showcase_deleted );
$report[] = ( false === strpos( $showcase_deleted, 'Inserted showcase paragraph.' ) && false !== strpos( $showcase_deleted, "1. Ordered item\n2. Second ordered item edited" ) ) ? 'PASS deleted paragraph keeps earlier blocks' : 'FAIL deleted paragraph keeps earlier blocks';

$strike_page   = docs_md_roundtrip_page_by_path( 'roundtrip-strikethrough.md' );
$strike_before = file_get_contents( docs_rt_path( 'roundtrip-strikethrough.md' ) );
$strike_html   = $strike_page ? $strike_page->post_content : '';
file_put_contents( '/output/roundtrip-strikethrough.html', $strike_html );
$report[] = ( $strike_page && false !== strpos( $strike_html, '<s>this phrase</s>' ) && false !== strpos( $strike_before, '~~this phrase~~' ) ) ? 'PASS strikethrough imports as s' : 'FAIL strikethrough imports as s';

if ( $strike_page ) {
	wp_update_post(
		array(
			'ID'           => $strike_page->ID,
			'post_content' => wp_slash( $strike_page->post_content ),
		)
	);
}
$strike_unchanged = file_get_contents( docs_rt_path( 'roundtrip-strikethrough.md' ) );
file_put_contents( '/output/roundtrip-strikethrough-before.md', $strike_before );
file_put_contents( '/output/roundtrip-strikethrough-unchanged.md', $strike_unchanged );
$report[] = ( $strike_before === $strike_unchanged ) ? 'PASS strikethrough unchanged save' : 'FAIL strikethrough unchanged save';

$strike_page = docs_md_roundtrip_page_by_path( 'roundtrip-strikethrough.md' );
if ( $strike_page ) {
	$edited = str_replace( 'Leave this paragraph alone.', 'Leave this <s>paragraph</s> alone.', $strike_page->post_content );
	wp_update_post(
		array(
			'ID'           => $strike_page->ID,
			'post_content' => wp_slash( $edited ),
		)
	);
}
$strike_added = file_get_contents( docs_rt_path( 'roundtrip-strikethrough.md' ) );
file_put_contents( '/output/roundtrip-strikethrough-added.md', $strike_added );
$report[] = ( false !== strpos( $strike_added, '~~this phrase~~' ) && false !== strpos( $strike_added, 'Leave this ~~paragraph~~ alone.' ) ) ? 'PASS adding strikethrough writes tildes' : 'FAIL adding strikethrough writes tildes';

$strike_page = docs_md_roundtrip_page_by_path( 'roundtrip-strikethrough.md' );
if ( $strike_page ) {
	$edited = str_replace( '<s>this phrase</s>', 'this phrase', $strike_page->post_content );
	$edited = str_replace( '<s>paragraph</s>', 'paragraph', $edited );
	wp_update_post(
		array(
			'ID'           => $strike_page->ID,
			'post_content' => wp_slash( $edited ),
		)
	);
}
$strike_removed = file_get_contents( docs_rt_path( 'roundtrip-strikethrough.md' ) );
file_put_contents( '/output/roundtrip-strikethrough-removed.md', $strike_removed );
$report[] = ( false !== strpos( $strike_removed, "Keep this phrase marked.\n\nLeave this paragraph alone.\n" ) && false === strpos( $strike_removed, '~~' ) ) ? 'PASS removing strikethrough drops tildes' : 'FAIL removing strikethrough drops tildes';

$showcase = docs_md_roundtrip_page_by_path( 'showcase/index.md' );
$showcase_strike_before = file_get_contents( docs_rt_path( 'showcase/index.md' ) );
if ( $showcase ) {
	$edited = str_replace( 'sample handbook.', 'sample <s>handbook</s>.', $showcase->post_content );
	wp_update_post(
		array(
			'ID'           => $showcase->ID,
			'post_content' => wp_slash( $edited ),
		)
	);
}
$showcase_strike_after = file_get_contents( docs_rt_path( 'showcase/index.md' ) );
file_put_contents( '/output/roundtrip-showcase-strike-before.md', $showcase_strike_before );
file_put_contents( '/output/roundtrip-showcase-strike-after.md', $showcase_strike_after );
$report[] = ( false !== strpos( $showcase_strike_after, 'sample ~~handbook~~.' ) && false !== strpos( $showcase_strike_after, '~~strikethrough~~' ) && false !== strpos( $showcase_strike_after, "1. Ordered item\n2. Second ordered item edited" ) ) ? 'PASS showcase strikethrough edit keeps untouched blocks' : 'FAIL showcase strikethrough edit keeps untouched blocks';

$directive_page   = docs_md_roundtrip_page_by_path( 'roundtrip-directives.md' );
$directive_before = is_readable( docs_rt_path( 'roundtrip-directives.md' ) ) ? file_get_contents( docs_rt_path( 'roundtrip-directives.md' ) ) : '';
$directive_html   = $directive_page ? $directive_page->post_content : '';
file_put_contents( '/output/roundtrip-directives.html', $directive_html );
$report[] = ( $directive_page && false !== strpos( $directive_html, 'wp:embed' ) && false !== strpos( $directive_html, 'focus.php' ) && false !== strpos( $directive_html, ':::note' ) ) ? 'PASS directives import embed fence and unknown' : 'FAIL directives import embed fence and unknown';
$report[] = ( $directive_page && '0' === (string) get_post_meta( $directive_page->ID, '_docs_md_toc', true ) ) ? 'PASS toc false stored' : 'FAIL toc false stored';

if ( $directive_page ) {
	wp_update_post(
		array(
			'ID'           => $directive_page->ID,
			'post_content' => wp_slash( $directive_page->post_content ),
		)
	);
}
$directive_unchanged = file_get_contents( docs_rt_path( 'roundtrip-directives.md' ) );
file_put_contents( '/output/roundtrip-directives-before.md', $directive_before );
file_put_contents( '/output/roundtrip-directives-unchanged.md', $directive_unchanged );
$report[] = ( $directive_before === $directive_unchanged ) ? 'PASS directives unchanged save' : 'FAIL directives unchanged save';

$directive_page = docs_md_roundtrip_page_by_path( 'roundtrip-directives.md' );
if ( $directive_page ) {
	$edited = str_replace( 'https://www.youtube.com/watch?v=aqz-KE-bpKQ', 'https://www.youtube.com/watch?v=dQw4w9WgXcQ', $directive_page->post_content );
	$edited = str_replace( 'Big Buck Bunny', 'Edited video', $edited );
	wp_update_post(
		array(
			'ID'           => $directive_page->ID,
			'post_content' => wp_slash( $edited ),
		)
	);
}
$directive_edited = file_get_contents( docs_rt_path( 'roundtrip-directives.md' ) );
file_put_contents( '/output/roundtrip-directives-edited.md', $directive_edited );
$report[] = ( false !== strpos( $directive_edited, ':::embed{src="https://www.youtube.com/watch?v=dQw4w9WgXcQ"' ) && false !== strpos( $directive_edited, '[Vídeo: Edited video](https://www.youtube.com/watch?v=dQw4w9WgXcQ)' ) && false !== strpos( $directive_edited, "Keep this paragraph unchanged.\n" ) && false !== strpos( $directive_edited, "```php title=\"focus.php\" {1-2}" ) && false !== strpos( $directive_edited, ":::note\nUnknown directives stay verbatim.\n:::" ) ) ? 'PASS edited embed updates directive and fallback' : 'FAIL edited embed updates directive and fallback';

file_put_contents( '/output/roundtrip-assert.txt', implode( "\n", $report ) . "\n" );

/**
 * Find an imported page by its Markdown path.
 *
 * @param string $relative Markdown path under /docs.
 * @return WP_Post|null
 */
function docs_md_roundtrip_page_by_path( $relative ) {
	$pages = get_posts(
		array(
			'post_type'      => 'page',
			'post_status'    => 'publish',
			'posts_per_page' => -1,
		)
	);
	foreach ( $pages as $page ) {
		if ( $relative === get_post_meta( $page->ID, '_docs_md_path', true ) ) {
			return $page;
		}
	}
	return null;
}

/**
 * Apply the HTML changes Gutenberg writes when a page is saved in the editor.
 *
 * @param string $content Stored block markup.
 * @return string Editor-serialized block markup.
 */
function docs_md_roundtrip_gutenberg_save( $content ) {
	$content = str_replace( "<!-- /wp:list-item -->\n\n</ol>", '<!-- /wp:list-item --></ol>', $content );
	$content = str_replace( "<!-- /wp:list-item -->\n\n</ul>", '<!-- /wp:list-item --></ul>', $content );
	$content = str_replace( "<!-- /wp:paragraph -->\n\n</blockquote>", '<!-- /wp:paragraph --></blockquote>', $content );
	$content = str_replace( '<!-- wp:list {"ordered":false} -->', '<!-- wp:list -->', $content );
	$content = preg_replace_callback(
		'/<!-- wp:heading -->\s*<h([2-6]) class="wp-block-heading" id="([^"]+)">/',
		static function ( $match ) {
			return '<!-- wp:heading {"anchor":"' . $match[2] . '"} -->' . "\n" . '<h' . $match[1] . ' id="' . $match[2] . '" class="wp-block-heading">';
		},
		$content
	);
	$content = preg_replace(
		'/<figure class="wp-block-image size-full">\s*<img alt="([^"]*)" src="([^"]*)">\s*<\/figure>/',
		'<figure class="wp-block-image size-full"><img src="$2" alt="$1"/></figure>',
		$content
	);
	$content = str_replace( '<!-- wp:image -->', '<!-- wp:image {"className":"size-full"} -->', $content );
	return $content;
}

/**
 * Minimal Code Block Pro markup for round-trip saves.
 *
 * @param string $code     Code text.
 * @param string $language Language.
 * @return string Block markup.
 */
function docs_md_roundtrip_code_block_pro_markup( $code, $language ) {
	$attrs = wp_json_encode(
		array(
			'code'     => $code,
			'language' => $language,
		)
	);
	$escaped = htmlspecialchars( $code, ENT_QUOTES | ENT_HTML5, 'UTF-8' );
	return '<!-- wp:kevinbatdorf/code-block-pro ' . $attrs . ' -->' . "\n"
		. '<div class="wp-block-kevinbatdorf-code-block-pro"><pre class="shiki"><code>' . $escaped . '</code></pre></div>' . "\n"
		. '<!-- /wp:kevinbatdorf/code-block-pro -->';
}
