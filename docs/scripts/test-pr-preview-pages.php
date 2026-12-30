<?php
/**
 * Check pull request preview page mapping and comment text.
 */

$root = dirname( __DIR__, 2 );
$tmp  = sys_get_temp_dir() . '/docs-pr-preview-test';
if ( ! is_dir( $tmp ) ) {
	mkdir( $tmp, 0777, true );
}

function docs_preview_test_run( $root, $tmp, $files ) {
	$list = $tmp . '/changed.txt';
	file_put_contents( $list, implode( "\n", $files ) . "\n" );
	$blueprint = $tmp . '/preview-blueprint.json';
	$cmd       = 'php ' . escapeshellarg( $root . '/docs/scripts/pr-preview-pages.php' )
		. ' ' . escapeshellarg( $root . '/docs/docs-site.json' )
		. ' ' . escapeshellarg( $list )
		. ' testha'
		. ' ' . escapeshellarg( $blueprint );
	$json = shell_exec( $cmd );
	$data = json_decode( (string) $json, true );
	if ( ! is_array( $data ) ) {
		fwrite( STDERR, "Preview mapping did not return JSON for " . implode( ', ', $files ) . "\n" );
		exit( 1 );
	}
	return array( $data, $blueprint );
}

function docs_preview_test_comment( $root, $tmp, $data ) {
	$pages = $tmp . '/pages.json';
	file_put_contents( $pages, json_encode( $data ) );
	$cmd    = 'php ' . escapeshellarg( $root . '/docs/scripts/write-pr-preview-comment.php' ) . ' ' . escapeshellarg( $pages );
	$output = array();
	$code   = 0;
	exec( $cmd, $output, $code );
	return array( $code, implode( "\n", $output ) );
}

function docs_preview_test_fail( $message ) {
	fwrite( STDERR, $message . "\n" );
	exit( 1 );
}

list( $markdown ) = docs_preview_test_run( $root, $tmp, array( 'docs/marketing/docs/templates.md' ) );
if ( 1 !== count( $markdown['pages'] ) || 'Templates' !== $markdown['pages'][0]['title'] ) {
	docs_preview_test_fail( 'Markdown changes should preview the page title.' );
}
if ( false === strpos( $markdown['pages'][0]['preview'], 'mode=seamless' ) || false === strpos( $markdown['pages'][0]['preview'], 'login=no' ) ) {
	docs_preview_test_fail( 'Preview URLs should hide Playground chrome and stay logged out.' );
}
if ( false === strpos( $markdown['pages'][0]['preview'], '#' ) || false !== strpos( $markdown['pages'][0]['preview'], 'blueprint-url=' ) ) {
	docs_preview_test_fail( 'Preview URLs should carry the blueprint in the URL fragment.' );
}
if ( false === strpos( rawurldecode( $markdown['pages'][0]['preview'] ), 'testha' ) ) {
	docs_preview_test_fail( 'Preview URLs should pin the blueprint to the pull request head commit.' );
}
if ( false !== strpos( $markdown['pages'][0]['preview'], 'Edit in Playground' ) ) {
	docs_preview_test_fail( 'Preview URLs should not include an edit link.' );
}

list( $comment_code, $comment ) = docs_preview_test_comment( $root, $tmp, $markdown );
if ( 0 !== $comment_code || false === strpos( $comment, '## Preview' ) || false === strpos( $comment, '[Templates](' ) ) {
	docs_preview_test_fail( 'The sticky comment should use the page title as the link text.' );
}
if ( false === strpos( $comment, 'The preview takes a few seconds to load.' ) ) {
	docs_preview_test_fail( 'The sticky comment should say the preview takes a few seconds to load.' );
}
if ( false !== strpos( $comment, 'Edit in Playground' ) ) {
	docs_preview_test_fail( 'The sticky comment should not include Edit in Playground.' );
}

list( $page_template ) = docs_preview_test_run( $root, $tmp, array( 'docs/marketing/theme/templates/page.html' ) );
if ( 1 !== count( $page_template['pages'] ) || '/docs/' !== $page_template['pages'][0]['permalink'] ) {
	docs_preview_test_fail( 'page.html should preview a documentation page.' );
}

list( $blog_template ) = docs_preview_test_run( $root, $tmp, array( 'docs/marketing/theme/templates/blog.html' ) );
if ( 1 !== count( $blog_template['pages'] ) || '/blog/' !== $blog_template['pages'][0]['permalink'] ) {
	docs_preview_test_fail( 'blog.html should preview the blog.' );
}

list( $header ) = docs_preview_test_run( $root, $tmp, array( 'docs/marketing/theme/parts/header.html', 'docs/marketing/theme/theme.json' ) );
if ( 1 !== count( $header['pages'] ) || '/' !== $header['pages'][0]['permalink'] ) {
	docs_preview_test_fail( 'Header and theme.json changes should preview the home page.' );
}

list( $scripts ) = docs_preview_test_run( $root, $tmp, array( 'docs/scripts/roundtrip-test.sh', 'README.md' ) );
if ( ! empty( $scripts['pages'] ) ) {
	docs_preview_test_fail( 'Changes with no visible page should not produce preview links.' );
}
list( $empty_code ) = docs_preview_test_comment( $root, $tmp, $scripts );
if ( 2 !== $empty_code ) {
	docs_preview_test_fail( 'The comment writer should skip pull requests with no visible page.' );
}

$many = array( 'pages' => array() );
for ( $i = 1; $i <= 20; $i++ ) {
	$many['pages'][] = array(
		'title'   => 'Page ' . $i,
		'preview' => $markdown['pages'][0]['preview'],
	);
}
list( $many_code, $many_comment ) = docs_preview_test_comment( $root, $tmp, $many );
if ( 0 !== $many_code || strlen( $many_comment ) > 65536 ) {
	docs_preview_test_fail( 'The sticky comment should stay within GitHub comment length.' );
}
if ( false === strpos( $many_comment, 'more pages changed.' ) ) {
	docs_preview_test_fail( 'The sticky comment should say how many changed pages were omitted.' );
}
if ( substr_count( $many_comment, '](' ) >= 20 ) {
	docs_preview_test_fail( 'The sticky comment should omit pages that would exceed the comment length.' );
}

echo "Pull request preview mapping passed\n";
