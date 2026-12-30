<?php
/**
 * Write the sticky pull request Playground preview comment.
 *
 * Usage:
 *   php write-pr-preview-comment.php <pages.json>
 *
 * Exits 2 when the pull request changes no visible page.
 * GitHub rejects comments longer than 65,536 characters, so extra pages
 * are omitted and counted when the inline preview links would overflow.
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

$limit  = 65536;
$header = "<!-- playground-docs-pr-preview -->\n## Preview\n\nThe preview takes a few seconds to load.\n\n";
$body   = $header;
$shown  = 0;
$total  = count( $pages );

foreach ( $pages as $page ) {
	$title = ! empty( $page['title'] ) ? $page['title'] : 'Home';
	$line  = '- [' . $title . '](' . $page['preview'] . ")\n";
	$left  = $total - $shown - 1;
	$note  = $left > 0 ? "\n" . $left . ' more page' . ( 1 === $left ? '' : 's' ) . " changed.\n" : '';
	if ( strlen( $body . $line . $note ) > $limit ) {
		break;
	}
	$body .= $line;
	$shown++;
}

$omitted = $total - $shown;
if ( $omitted > 0 ) {
	$note = "\n" . $omitted . ' more page' . ( 1 === $omitted ? '' : 's' ) . " changed.\n";
	if ( strlen( $body . $note ) <= $limit ) {
		$body .= $note;
	}
}

echo $body;
