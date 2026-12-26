<?php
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

$before = file_get_contents( '/docs/getting-started/first-session.md' );
$edited = str_replace( 'What you should see', 'What the desk shows', $page->post_content );
wp_update_post(
	array(
		'ID'           => $page->ID,
		'post_content' => wp_slash( $edited ),
	)
);
file_put_contents( '/output/roundtrip-before.md', $before );
file_put_contents( '/output/roundtrip-after.md', file_get_contents( '/docs/getting-started/first-session.md' ) );

$faq       = get_page_by_path( 'faq' );
$unchanged = file_get_contents( '/docs/faq.md' );
wp_update_post(
	array(
		'ID'           => $faq->ID,
		'post_content' => wp_slash( $faq->post_content ),
	)
);
file_put_contents( '/output/roundtrip-faq-after.md', file_get_contents( '/docs/faq.md' ) );
file_put_contents( '/output/roundtrip-faq-before.md', $unchanged );
$report[] = ( $unchanged === file_get_contents( '/docs/faq.md' ) ) ? 'PASS unchanged faq' : 'FAIL unchanged faq';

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
$new_report .= 'file_exists=' . ( is_readable( '/docs/guides/writing/shelf-limits.md' ) ? 'yes' : 'no' ) . "\n";
if ( is_readable( '/docs/guides/writing/shelf-limits.md' ) ) {
	$new_report .= file_get_contents( '/docs/guides/writing/shelf-limits.md' );
}
file_put_contents( '/output/roundtrip-new-page.txt', $new_report );
$report[] = is_readable( '/docs/guides/writing/shelf-limits.md' ) ? 'PASS new page file' : 'FAIL new page file';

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
	$asset_report .= 'asset_copied=' . ( is_readable( '/docs/assets/desk-note.png' ) ? 'yes' : 'no' ) . "\n";
	$img           = '<!-- wp:image --><figure class="wp-block-image size-full"><img alt="Desk note" src="' . esc_url( $upload['url'] ) . '"/></figure><!-- /wp:image -->';
	wp_update_post(
		array(
			'ID'           => $new_id,
			'post_content' => wp_slash( $img ),
		)
	);
	$asset_report .= file_get_contents( '/docs/guides/writing/shelf-limits.md' );
}
file_put_contents( '/output/roundtrip-asset.txt', $asset_report );
$report[] = ( false !== strpos( $asset_report, '../../assets/desk-note.png' ) ) ? 'PASS uploaded image' : 'FAIL uploaded image';

$buttons = '<!-- wp:buttons --><div class="wp-block-buttons"><!-- wp:button --><div class="wp-block-button"><a class="wp-block-button__link wp-element-button">Open the desk</a></div><!-- /wp:button --></div><!-- /wp:buttons -->';
$block_id = wp_insert_post(
	array(
		'post_title'   => 'Button sample',
		'post_name'    => 'button-sample',
		'post_content' => wp_slash( $buttons ),
		'post_status'  => 'publish',
		'post_type'    => 'page',
	)
);
$block_file = '/docs/button-sample.md';
$block_md   = is_readable( $block_file ) ? file_get_contents( $block_file ) : '';
file_put_contents( '/output/roundtrip-block.md', $block_md );
$report[] = ( false !== strpos( $block_md, '<!-- docspress:block' ) && false === strpos( $block_md, '```block' ) && false !== strpos( $block_md, 'core/buttons' ) ) ? 'PASS unsupported block envelope' : 'FAIL unsupported block envelope';

$reparsed = docs_md_parse_file( $block_file, 'button-sample.md' );
$report[] = ( false !== strpos( $reparsed['blocks'], 'wp:buttons' ) && false !== strpos( $reparsed['blocks'], 'Open the desk' ) ) ? 'PASS unsupported block restore' : 'FAIL unsupported block restore';

$links_page = get_page_by_path( 'roundtrip-links' );
$links_html = $links_page ? $links_page->post_content : '';
file_put_contents( '/output/roundtrip-links.html', $links_html );
$report[] = ( false !== strpos( $links_html, 'getting-started/installation' ) && false !== strpos( $links_html, 'guides/writing' ) ) ? 'PASS extensionless links render' : 'FAIL extensionless links render';
$links_before = file_get_contents( '/docs/roundtrip-links.md' );
if ( $links_page ) {
	wp_update_post(
		array(
			'ID'           => $links_page->ID,
			'post_content' => wp_slash( $links_page->post_content ),
		)
	);
}
$links_after = file_get_contents( '/docs/roundtrip-links.md' );
file_put_contents( '/output/roundtrip-links-before.md', $links_before );
file_put_contents( '/output/roundtrip-links-after.md', $links_after );
$report[] = ( $links_before === $links_after ) ? 'PASS extensionless links unchanged save' : 'FAIL extensionless links unchanged save';

$callout_before = file_get_contents( '/docs/roundtrip-callout.md' );
$callout_page   = get_page_by_path( 'roundtrip-callout' );
if ( $callout_page ) {
	wp_update_post(
		array(
			'ID'           => $callout_page->ID,
			'post_content' => wp_slash( $callout_page->post_content ),
		)
	);
}
$callout_after = file_get_contents( '/docs/roundtrip-callout.md' );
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
$delete_existed = is_readable( '/docs/delete-me.md' );
wp_delete_post( $delete_id, true );
$report[] = ( $delete_existed && ! file_exists( '/docs/delete-me.md' ) ) ? 'PASS page delete removes markdown' : 'FAIL page delete removes markdown';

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
$report[] = ( ! file_exists( '/docs/rename-me.md' ) && is_readable( '/docs/renamed-page.md' ) ) ? 'PASS slug change renames markdown' : 'FAIL slug change renames markdown';

$code_page = get_page_by_path( 'roundtrip-code' );
$code_html = $code_page ? $code_page->post_content : '';
$report[]  = ( false !== strpos( $code_html, 'kevinbatdorf/code-block-pro' ) && false !== strpos( $code_html, '"language":"javascript"' ) && false !== strpos( $code_html, '"language":"php"' ) && false !== strpos( $code_html, 'shiki' ) ) ? 'PASS code blocks import as Code Block Pro' : 'FAIL code blocks import as Code Block Pro';
$code_before = file_get_contents( '/docs/roundtrip-code.md' );
if ( $code_page ) {
	wp_update_post(
		array(
			'ID'           => $code_page->ID,
			'post_content' => wp_slash( $code_page->post_content ),
		)
	);
}
$code_after = file_get_contents( '/docs/roundtrip-code.md' );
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
$code_edited = file_get_contents( '/docs/roundtrip-code.md' );
$report[]    = ( false !== strpos( $code_edited, '```js' ) && false !== strpos( $code_edited, "console.log('shelf');" ) && false === strpos( $code_edited, 'docspress:block' ) && false === strpos( $code_edited, 'kevinbatdorf' ) ) ? 'PASS edited code block stays a fence' : 'FAIL edited code block stays a fence';
if ( false === strpos( $code_edited, "console.log('shelf');" ) ) {
	file_put_contents( '/output/roundtrip-code-edited.md', $code_edited );
}

file_put_contents( '/output/roundtrip-assert.txt', implode( "\n", $report ) . "\n" );
