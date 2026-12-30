<?php
/**
 * Write the sticky pull request Playground preview comment.
 *
 * Usage:
 *   php write-pr-preview-comment.php <pages.json>
 *
 * Exits 2 when the pull request changes no visible page.
 */

if ( $argc < 2 ) {
	fwrite( STDERR, "Usage: php write-pr-preview-comment.php <pages.json>\n" );
	exit( 1 );
}

$data = json_decode( (string) file_get_contents( $argv[1] ), true );
if ( ! is_array( $data ) ) {
	fwrite( STDERR, "Could not read preview page data\n" );
	exit( 1 );
}

$pages = isset( $data['pages'] ) && is_array( $data['pages'] ) ? $data['pages'] : array();
if ( ! $pages ) {
	exit( 2 );
}

echo "<!-- playground-docs-pr-preview -->\n";
echo "## Preview\n\n";
echo "The preview takes a few seconds to load.\n\n";
foreach ( $pages as $page ) {
	$title = ! empty( $page['title'] ) ? $page['title'] : 'Home';
	echo '- [' . $title . '](' . $page['preview'] . ")\n";
}
