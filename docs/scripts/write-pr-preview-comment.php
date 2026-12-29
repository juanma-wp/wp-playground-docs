<?php
/**
 * Write the sticky pull request preview comment body.
 *
 * Usage:
 *   php write-pr-preview-comment.php <pages.json> [closed]
 */

if ( $argc < 2 ) {
	fwrite( STDERR, "Usage: php write-pr-preview-comment.php <pages.json> [closed]\n" );
	exit( 1 );
}

$data   = json_decode( (string) file_get_contents( $argv[1] ), true );
$closed = isset( $argv[2] ) && 'closed' === $argv[2];
if ( ! is_array( $data ) ) {
	fwrite( STDERR, "Could not read preview page data\n" );
	exit( 1 );
}

echo "<!-- playground-docs-pr-preview -->\n";
echo "## Documentation preview\n\n";
if ( $closed ) {
	echo "This pull request is closed, so its static preview was removed.\n";
	exit( 0 );
}

echo '- Static preview: ' . $data['previewUrl'] . "\n";
echo '- Playground preview: ' . $data['playgroundUrl'] . "\n";
echo '- Production: ' . $data['productionUrl'] . "\n\n";
echo "### Changed pages\n\n";
foreach ( $data['pages'] as $page ) {
	$title = $page['title'] !== '' ? $page['title'] : 'Home';
	echo '- ' . $title . ': [preview](' . $page['preview'] . ') · [production](' . $page['production'] . ")\n";
}
