<?php
/**
 * Write the sticky pull request Playground preview comment.
 *
 * Usage:
 *   php write-pr-preview-comment.php <pages.json>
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

echo "<!-- playground-docs-pr-preview -->\n";
echo "## Playground preview\n\n";
echo 'Edit in Playground: ' . $data['editUrl'] . "\n\n";
echo "### Changed pages\n\n";
foreach ( $data['pages'] as $page ) {
	$title = $page['title'] !== '' ? $page['title'] : 'Home';
	echo '- ' . $title . ': [preview](' . $page['preview'] . ")\n";
}
