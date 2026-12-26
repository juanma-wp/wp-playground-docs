<?php
/**
 * Playground Docs theme.
 *
 * Adapted from adamziel/playground-docs-workflow (GPL-2.0-or-later).
 * Adds a documentation stylesheet, Pagefind search mount, and an
 * "Edit this page" link that opens WordPress Playground.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action( 'wp_enqueue_scripts', 'playground_docs_enqueue_assets' );
function playground_docs_enqueue_assets() {
	wp_enqueue_style(
		'playground-docs',
		get_template_directory_uri() . '/assets/docs.css',
		array(),
		'0.1.0'
	);
}

add_filter( 'render_block', 'playground_docs_append_edit_link', 20, 2 );
function playground_docs_append_edit_link( $content, $block ) {
	if ( empty( $block['blockName'] ) || 'core/post-content' !== $block['blockName'] ) {
		return $content;
	}
	if ( ! is_page() ) {
		return $content;
	}
	static $appended = array();
	$post_id = get_the_ID();
	if ( isset( $appended[ $post_id ] ) ) {
		return $content;
	}
	$appended[ $post_id ] = true;

	$path = function_exists( 'docs_md_page_markdown_path' ) ? docs_md_page_markdown_path() : '';
	if ( ! $path ) {
		return $content;
	}

	$url = playground_docs_edit_url( $path );
	$link = '<p class="docs-edit-link"><a href="' . esc_url( $url ) . '">Edit this page</a></p>';
	return $content . $link;
}

/**
 * Build a Playground URL that loads this repository, opens the editor,
 * and pre-fills GitHub export so a PR contains only docs/ changes.
 */
function playground_docs_edit_url( $markdown_path ) {
	$repo      = 'juanma-wp/wp-playground-docs';
	$branch    = 'main';
	$blueprint = 'https://raw.githubusercontent.com/' . $repo . '/' . $branch . '/blueprints/edit.json';

	$params = array(
		'blueprint-url'              => $blueprint,
		'storage'                    => 'temp',
		'gh-ensure-auth'             => 'yes',
		'ghexport-repo-url'          => 'https://github.com/' . $repo,
		'ghexport-content-type'      => 'custom-paths',
		'ghexport-playground-root'   => '/docs',
		'ghexport-repo-root'         => '/docs',
		'ghexport-path'              => '.',
		'ghexport-pr-action'         => 'create',
		'ghexport-commit-message'    => 'Docs: update ' . $markdown_path,
		'ghexport-allow-include-zip' => 'no',
	);

	return 'https://playground.wordpress.net/?' . http_build_query( $params, '', '&', PHP_QUERY_RFC3986 );
}

// Pagefind tags are injected by scripts/cleanup-static-site.php after the
// static export. Playground itself does not ship the search index.

/**
 * Relative prefix from the current request path back to the site root.
 * Works for pretty permalinks in Playground and for nested static folders.
 */
function playground_docs_relative_root() {
	$path = wp_parse_url( $_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH );
	$path = is_string( $path ) ? $path : '/';
	$path = trim( $path, '/' );
	if ( '' === $path ) {
		return './';
	}
	$depth = substr_count( $path, '/' ) + 1;
	// /installation/ is one segment but the file is installation/index.html, so
	// assets at the site root are one level up. A trailing slash means a folder.
	if ( str_ends_with( (string) ( $_SERVER['REQUEST_URI'] ?? '' ), '/' ) || ! str_contains( basename( $path ), '.' ) ) {
		return str_repeat( '../', $depth );
	}
	return str_repeat( '../', max( 0, $depth - 1 ) );
}
