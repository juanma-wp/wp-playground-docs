<?php
/**
 * Keep Markdown files aligned with page delete, slug, and parent changes.
 *
 * @package DocsMarkdown
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Delete the Markdown file when its page is permanently deleted.
 *
 * @param int $post_id Page ID.
 */
function docs_md_delete_page_file( $post_id ) {
	if ( ! empty( $GLOBALS['docs_md_importing'] ) ) {
		return;
	}
	$post = get_post( $post_id );
	if ( ! $post || 'page' !== $post->post_type ) {
		return;
	}
	$relative = get_post_meta( $post_id, DOCS_MD_PATH_META, true );
	if ( ! is_string( $relative ) || '' === $relative ) {
		return;
	}
	$absolute = docs_md_page_root( $post_id ) . '/' . $relative;
	if ( is_file( $absolute ) ) {
		unlink( $absolute );
	}
}
add_action( 'before_delete_post', 'docs_md_delete_page_file' );

/**
 * Also remove the file when the editor moves a page to the trash.
 *
 * A later import would otherwise recreate the page from the leftover file.
 *
 * @param int $post_id Page ID.
 */
function docs_md_trash_page_file( $post_id ) {
	docs_md_delete_page_file( $post_id );
}
add_action( 'wp_trash_post', 'docs_md_trash_page_file' );

/**
 * Move or rename the Markdown file after a slug or parent change.
 *
 * Folder index files stay named index.md. If the destination already exists,
 * the old file is left in place and a warning is stored for the editor.
 *
 * @param WP_Post $post     Saved page.
 * @param string  $relative Current Markdown path.
 * @return string Path that should be written.
 */
function docs_md_relocate_page_file( $post, $relative ) {
	if ( 'index.md' === basename( $relative ) ) {
		$folder          = docs_md_dirname( $relative );
		$expected_parent = docs_md_expected_parent_dir( $post );
		$current_parent  = '' === $folder ? '' : docs_md_dirname( $folder );
		if ( 'index.md' !== $relative && $expected_parent !== $current_parent ) {
			docs_md_store_warning( $post->ID, 'This folder page still uses ' . $relative . '. Moving a folder index is not automatic.' );
		}
		return $relative;
	}

	$desired = docs_md_desired_relative_path( $post );
	if ( $desired === $relative ) {
		return $relative;
	}

	$root = docs_md_page_root( $post->ID );
	$from = $root . '/' . $relative;
	$to   = $root . '/' . $desired;
	if ( is_readable( $to ) ) {
		docs_md_store_warning( $post->ID, 'Could not move ' . $relative . ' to ' . $desired . ' because that file already exists.' );
		return $relative;
	}

	docs_md_mkdir_for_file( $to );
	if ( is_readable( $from ) ) {
		rename( $from, $to );
	}
	update_post_meta( $post->ID, DOCS_MD_PATH_META, $desired );
	return $desired;
}

/**
 * Destination path for a non-index page from its current slug and parent.
 *
 * @param WP_Post $post Page.
 * @return string Relative Markdown path.
 */
function docs_md_desired_relative_path( $post ) {
	$slug = $post->post_name ? $post->post_name : sanitize_title( $post->post_title );
	if ( '' === $slug ) {
		$slug = 'page-' . (int) $post->ID;
	}
	$dir = docs_md_expected_parent_dir( $post );
	return ( '' !== $dir ? $dir . '/' : '' ) . $slug . '.md';
}

/**
 * Folder that should contain a child of this page's parent.
 *
 * @param WP_Post $post Page.
 * @return string Relative folder, or empty for the docs root.
 */
function docs_md_expected_parent_dir( $post ) {
	if ( ! $post->post_parent ) {
		return '';
	}
	$parent_path = (string) get_post_meta( $post->post_parent, DOCS_MD_PATH_META, true );
	return $parent_path ? docs_md_dirname( $parent_path ) : '';
}

/**
 * Remember a relocation warning for this page.
 *
 * @param int    $post_id Page ID.
 * @param string $message Warning text.
 */
function docs_md_store_warning( $post_id, $message ) {
	update_post_meta( $post_id, '_docs_md_warning', $message );
}

/**
 * Show relocation warnings in the editor.
 */
function docs_md_admin_warning() {
	$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
	if ( ! $screen || 'page' !== $screen->id ) {
		return;
	}
	$post_id = isset( $_GET['post'] ) ? (int) $_GET['post'] : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	$message = $post_id ? get_post_meta( $post_id, '_docs_md_warning', true ) : '';
	if ( ! $message ) {
		return;
	}
	echo '<div class="notice notice-warning"><p>' . esc_html( $message ) . '</p></div>';
}
add_action( 'admin_notices', 'docs_md_admin_warning' );
