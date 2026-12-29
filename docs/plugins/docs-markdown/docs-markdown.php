<?php
/**
 * Plugin Name: Docs Markdown
 * Description: Imports docs/*.md into WordPress pages and writes block-editor saves back to Markdown.
 * Version: 0.1.0
 * Requires at least: 6.5
 * Requires PHP: 7.4
 * Author: juanma-wp
 * License: GPL-2.0-or-later
 *
 * Source of truth is the Markdown tree. WordPress is the editor and the
 * renderer. MarkdownSourceDocument from php-toolkit keeps unchanged blocks
 * byte-identical on save.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once __DIR__ . '/includes/site-config.php';

if ( ! defined( 'DOCS_ROOT' ) ) {
	define( 'DOCS_ROOT', docs_md_site_config_value( 'playgroundContentRoot' ) ?: '/docs/content' );
}

require_once __DIR__ . '/lib/autoload.php';
require_once __DIR__ . '/includes/details.php';
require_once __DIR__ . '/includes/extensions.php';
require_once __DIR__ . '/includes/directives.php';
require_once __DIR__ . '/includes/code-blocks.php';
require_once __DIR__ . '/includes/lifecycle.php';
require_once __DIR__ . '/includes/propose.php';
require_once __DIR__ . '/includes/theme-save.php';

const DOCS_MD_PATH_META   = '_docs_md_path';
const DOCS_MD_SOURCE_META = '_docs_md_source';
const DOCS_MD_READY_OPTION = 'docs_md_imported';

/**
 * Import once WordPress is ready. Blueprints can also call docs_md_import().
 */
add_action( 'init', 'docs_md_maybe_import', 20 );
function docs_md_maybe_import() {
	if ( ! empty( $GLOBALS['docs_md_importing'] ) || get_option( DOCS_MD_READY_OPTION ) ) {
		return;
	}
	if ( ! is_dir( DOCS_ROOT ) ) {
		return;
	}
	docs_md_import();
}

/**
 * Permalink setup, assets, and the docs theme.
 */
add_action( 'init', 'docs_md_configure_site', 5 );
function docs_md_configure_site() {
	if ( '/%postname%/' !== get_option( 'permalink_structure' ) ) {
		update_option( 'permalink_structure', '/%postname%/' );
		flush_rewrite_rules( false );
	}
}

add_action( 'after_setup_theme', 'docs_md_after_setup_theme' );
function docs_md_after_setup_theme() {
	add_theme_support( 'title-tag' );
	add_theme_support( 'post-thumbnails' );
}

/**
 * Limit docs pages to blocks that round-trip to Markdown.
 *
 * Site and theme templates keep the default block list.
 *
 * @param bool|string[]           $allowed_block_types Allowed blocks.
 * @param WP_Block_Editor_Context $context             Editor context.
 * @return bool|string[]
 */
add_filter( 'allowed_block_types_all', 'docs_md_allowed_block_types', 10, 2 );
function docs_md_allowed_block_types( $allowed_block_types, $context ) {
	if ( empty( $context->post ) || 'page' !== $context->post->post_type ) {
		return $allowed_block_types;
	}

	$allowed = array(
		'core/paragraph',
		'core/heading',
		'core/list',
		'core/list-item',
		'core/quote',
		'core/code',
		'core/image',
		'core/table',
		'core/separator',
		'core/details',
	);

	if ( function_exists( 'docs_md_code_block_pro_active' ) && docs_md_code_block_pro_active() ) {
		$allowed[] = 'kevinbatdorf/code-block-pro';
	}

	if ( function_exists( 'docs_markdown_directive_block_names' ) ) {
		$allowed = array_merge( $allowed, docs_markdown_directive_block_names() );
	}

	return array_values( array_unique( $allowed ) );
}

/**
 * Import every Markdown page under DOCS_ROOT.
 *
 * Folders become parent pages. index.md is the folder page.
 * docs/assets is copied to wp-content/docs-assets so images resolve.
 */
function docs_md_import() {
	if ( ! is_dir( DOCS_ROOT ) ) {
		return new WP_Error( 'docs_md_missing', 'DOCS_ROOT is not a directory: ' . DOCS_ROOT );
	}
	if ( ! empty( $GLOBALS['docs_md_importing'] ) ) {
		return true;
	}

	$GLOBALS['docs_md_importing'] = true;

	// Blueprint imports run before a logged-in user exists. KSES would otherwise
	// strip Code Block Pro styles and SVG from the saved block HTML.
	$restore_kses = ! current_user_can( 'unfiltered_html' );
	if ( $restore_kses ) {
		kses_remove_filters();
	}

	docs_md_copy_assets();
	docs_md_delete_imported_pages();
	docs_md_delete_default_posts();

	$files = docs_md_list_markdown_files( DOCS_ROOT );
	usort(
		$files,
		static function ( $a, $b ) {
			return substr_count( $a, '/' ) <=> substr_count( $b, '/' );
		}
	);

	$index_ids = array();
	$front_id  = 0;

	// Create folder index pages first so children can attach to them.
	foreach ( $files as $relative ) {
		if ( 'index.md' !== basename( $relative ) ) {
			continue;
		}
		$parsed  = docs_md_parse_file( DOCS_ROOT . '/' . $relative, $relative );
		$dir     = docs_md_dirname( $relative );
		$parent  = 0;
		if ( '' !== $dir ) {
			$parent_dir = docs_md_dirname( $dir );
			$parent     = ( '' !== $parent_dir && isset( $index_ids[ $parent_dir ] ) ) ? $index_ids[ $parent_dir ] : 0;
		}
		$post_id = docs_md_insert_page( $parsed, $parent );
		if ( is_wp_error( $post_id ) ) {
			continue;
		}
		$index_ids[ $dir ] = $post_id;
		if ( 'index.md' === $relative ) {
			$front_id = $post_id;
		}
	}

	foreach ( $files as $relative ) {
		if ( 'index.md' === basename( $relative ) ) {
			continue;
		}
		$parsed  = docs_md_parse_file( DOCS_ROOT . '/' . $relative, $relative );
		$dir     = docs_md_dirname( $relative );
		// Root pages stay top-level. Nested files attach to their folder index.
		$parent  = ( '' !== $dir && isset( $index_ids[ $dir ] ) ) ? $index_ids[ $dir ] : 0;
		docs_md_insert_page( $parsed, $parent );
	}

	if ( $front_id ) {
		update_option( 'show_on_front', 'page' );
		update_option( 'page_on_front', $front_id );
	}

	update_option( DOCS_MD_READY_OPTION, 1 );
	if ( $restore_kses ) {
		kses_init();
	}
	$GLOBALS['docs_md_importing'] = false;
	return true;
}

/**
 * Write a saved page back to its Markdown file.
 */
add_action( 'save_post_page', 'docs_md_save_page', 20, 2 );
function docs_md_save_page( $post_id, $post ) {
	static $saving = false;
	if ( $saving || wp_is_post_revision( $post_id ) || wp_is_post_autosave( $post_id ) ) {
		return;
	}
	$saving = true;
	if ( ! empty( $GLOBALS['docs_md_importing'] ) || ! get_option( DOCS_MD_READY_OPTION ) || 'publish' !== $post->post_status ) {
		$saving = false;
		return;
	}

	$relative = get_post_meta( $post_id, DOCS_MD_PATH_META, true );
	if ( ! $relative ) {
		if ( '' === trim( (string) $post->post_title ) ) {
			$saving = false;
			return;
		}
		if ( ! (int) $post->menu_order ) {
			$order = docs_md_next_order( $post->post_parent );
			wp_update_post(
				array(
					'ID'         => $post_id,
					'menu_order' => $order,
				)
			);
			$post->menu_order = $order;
		}
		$relative = docs_md_new_relative_path( $post );
		update_post_meta( $post_id, DOCS_MD_PATH_META, $relative );
	} else {
		$relative = docs_md_relocate_page_file( $post, $relative );
	}

	$absolute = DOCS_ROOT . '/' . $relative;
	$original = get_post_meta( $post_id, DOCS_MD_SOURCE_META, true );
	if ( ! is_string( $original ) || '' === $original ) {
		$original = is_readable( $absolute ) ? (string) file_get_contents( $absolute ) : '';
	}

	docs_md_collect_uploaded_assets( $post->post_content );
	$blocks = docs_md_blocks_to_relative_urls( $post->post_content, $relative );
	$blocks = docs_md_prefer_original_hrefs( $blocks, $original, $relative );
	$blocks = docs_md_code_block_pro_to_core( $blocks, $original );
	$next   = docs_md_patch_markdown( $original, $blocks, $post, $relative );
	$next   = docs_md_restore_fence_meta( $next, $post->post_content );
	docs_markdown_apply_front_matter_features( $post_id, docs_md_front_matter_from_markdown( $next ) );

	docs_md_mkdir_for_file( $absolute );
	file_put_contents( $absolute, $next );
	update_post_meta( $post_id, DOCS_MD_SOURCE_META, $next );
	$saving = false;
}

/**
 * Convert stored Markdown to blocks when the editor or the front end reads a page.
 */
add_filter( 'the_content', 'docs_md_render_content', 0 );
add_filter( 'the_content', 'docs_md_append_edit_link', 30 );
function docs_md_render_content( $content ) {
	$post = get_post();
	if ( ! $post || 'page' !== $post->post_type ) {
		return $content;
	}
	$content  = docs_md_markdown_or_blocks_to_blocks( $content, $post );
	$relative = get_post_meta( $post->ID, DOCS_MD_PATH_META, true );
	if ( $relative ) {
		$content = docs_md_blocks_to_site_urls( $content, $relative );
	}
	return $content;
}

/**
 * Append the Playground edit link. The theme also adds this link; the static
 * export has been observed to drop theme-only markup, so the plugin owns it.
 */
function docs_md_append_edit_link( $content ) {
	$post = get_post();
	if ( ! $post || 'page' !== $post->post_type ) {
		return $content;
	}
	if ( false !== strpos( $content, 'class="docs-edit-link"' ) ) {
		return $content;
	}
	$path = docs_md_page_markdown_path( $post->ID );
	if ( ! $path || ! function_exists( 'playground_docs_edit_url' ) ) {
		return $content;
	}
	$url = playground_docs_edit_url( $path );
	return $content . '<p class="docs-edit-link"><a href="' . esc_url( $url ) . '">Edit this page</a></p>';
}

add_filter( 'rest_prepare_page', 'docs_md_rest_prepare_page', 10, 2 );
function docs_md_rest_prepare_page( $response, $post ) {
	$data = $response->get_data();
	if ( isset( $data['content']['raw'] ) ) {
		$data['content']['raw'] = docs_md_markdown_or_blocks_to_blocks( $data['content']['raw'], $post );
		$response->set_data( $data );
	}
	return $response;
}

/**
 * Keep the public site quiet: no comments, no default posts in the sidebar.
 */
add_action( 'pre_get_posts', 'docs_md_pre_get_posts' );
function docs_md_pre_get_posts( $query ) {
	if ( is_admin() || ! $query->is_main_query() ) {
		return;
	}
}

add_filter( 'comments_open', '__return_false', 20 );
add_filter( 'pings_open', '__return_false', 20 );

/**
 * Serve copied documentation assets.
 */
add_action( 'init', 'docs_md_register_asset_route' );
function docs_md_register_asset_route() {
	add_rewrite_rule( '^docs-assets/(.+)$', 'index.php?docs_md_asset=$matches[1]', 'top' );
}
add_filter( 'query_vars', 'docs_md_query_vars' );
function docs_md_query_vars( $vars ) {
	$vars[] = 'docs_md_asset';
	return $vars;
}
add_action( 'template_redirect', 'docs_md_serve_asset' );
function docs_md_serve_asset() {
	$asset = get_query_var( 'docs_md_asset' );
	if ( ! $asset ) {
		return;
	}
	$asset = str_replace( '..', '', $asset );
	$file  = ABSPATH . 'docs-assets/' . $asset;
	if ( ! is_readable( $file ) ) {
		status_header( 404 );
		exit;
	}
	$mime = wp_check_filetype( $file );
	header( 'Content-Type: ' . ( $mime['type'] ? $mime['type'] : 'application/octet-stream' ) );
	readfile( $file );
	exit;
}

/* -------------------------------------------------------------------------
 * Import helpers
 * ---------------------------------------------------------------------- */

function docs_md_list_markdown_files( $root ) {
	$files = array();
	$iterator = new RecursiveIteratorIterator(
		new RecursiveDirectoryIterator( $root, FilesystemIterator::SKIP_DOTS )
	);
	foreach ( $iterator as $file ) {
		if ( ! $file->isFile() || 'md' !== strtolower( $file->getExtension() ) ) {
			continue;
		}
		$absolute = $file->getPathname();
		$relative = ltrim( str_replace( '\\', '/', substr( $absolute, strlen( $root ) ) ), '/' );
		if ( str_starts_with( $relative, 'assets/' ) ) {
			continue;
		}
		$files[] = $relative;
	}
	sort( $files );
	return $files;
}

function docs_md_parse_file( $absolute, $relative ) {
	$raw      = (string) file_get_contents( $absolute );
	$document = \WordPress\Markdown\MarkdownSourceDocument::from_markdown( $raw );
	$meta     = $document->get_all_metadata();

	$title = docs_md_meta_value( $meta, 'title' );
	if ( '' === $title ) {
		$title = docs_md_fallback_title( $relative );
	}
	$slug = docs_md_meta_value( $meta, 'slug' );
	if ( '' === $slug ) {
		$slug = docs_md_fallback_slug( $relative );
	}
	$order = docs_md_meta_value( $meta, 'order' );
	if ( '' === $order ) {
		$order = docs_md_meta_value( $meta, 'sidebar_position' );
	}

	$blocks = $document->get_block_markup();
	$blocks = docs_md_blocks_to_site_urls( $blocks, $relative );
	$blocks = docs_md_blocks_to_code_block_pro( $blocks );
	$blocks = docs_md_apply_fence_enhancers( $blocks, $raw );

	return array(
		'relative' => $relative,
		'raw'      => $raw,
		'title'    => $title,
		'slug'     => sanitize_title( $slug ),
		'order'    => '' === $order ? 0 : (int) $order,
		'meta'     => $meta,
		'blocks'   => $blocks,
	);
}

function docs_md_insert_page( array $parsed, $parent_id ) {
	$post_id = wp_insert_post(
		array(
			'post_title'   => $parsed['title'],
			'post_name'    => $parsed['slug'],
			'post_content' => wp_slash( $parsed['blocks'] ),
			'post_status'  => 'publish',
			'post_type'    => 'page',
			'post_parent'  => (int) $parent_id,
			'menu_order'   => (int) $parsed['order'],
		),
		true
	);
	if ( is_wp_error( $post_id ) ) {
		return $post_id;
	}
	update_post_meta( $post_id, DOCS_MD_PATH_META, $parsed['relative'] );
	update_post_meta( $post_id, DOCS_MD_SOURCE_META, $parsed['raw'] );
	if ( ! empty( $parsed['meta'] ) && is_array( $parsed['meta'] ) ) {
		docs_markdown_apply_front_matter_features( $post_id, $parsed['meta'] );
	}
	return $post_id;
}

function docs_md_delete_imported_pages() {
	$pages = get_posts(
		array(
			'post_type'      => 'page',
			'post_status'    => 'any',
			'posts_per_page' => -1,
		)
	);
	foreach ( $pages as $page ) {
		wp_delete_post( $page->ID, true );
	}
}

function docs_md_delete_default_posts() {
	$posts = get_posts(
		array(
			'post_type'      => 'post',
			'post_status'    => 'any',
			'posts_per_page' => -1,
		)
	);
	foreach ( $posts as $post ) {
		wp_delete_post( $post->ID, true );
	}
}

function docs_md_copy_assets() {
	$source = DOCS_ROOT . '/assets';
	$target = ABSPATH . 'docs-assets';
	if ( ! is_dir( $source ) ) {
		return;
	}
	wp_mkdir_p( $target );
	$iterator = new RecursiveIteratorIterator(
		new RecursiveDirectoryIterator( $source, FilesystemIterator::SKIP_DOTS ),
		RecursiveIteratorIterator::SELF_FIRST
	);
	foreach ( $iterator as $item ) {
		$relative = ltrim( str_replace( '\\', '/', substr( $item->getPathname(), strlen( $source ) ) ), '/' );
		$dest     = $target . '/' . $relative;
		if ( $item->isDir() ) {
			wp_mkdir_p( $dest );
		} else {
			wp_mkdir_p( dirname( $dest ) );
			copy( $item->getPathname(), $dest );
		}
	}
}

/* -------------------------------------------------------------------------
 * Markdown conversion
 * ---------------------------------------------------------------------- */

function docs_md_markdown_or_blocks_to_blocks( $content, $post ) {
	if ( false !== strpos( (string) $content, '<!-- wp:' ) ) {
		return $content;
	}
	$relative = get_post_meta( $post->ID, DOCS_MD_PATH_META, true );
	$document = \WordPress\Markdown\MarkdownSourceDocument::from_markdown( (string) $content );
	$blocks   = $document->get_block_markup();
	if ( $relative ) {
		$blocks = docs_md_blocks_to_site_urls( $blocks, $relative );
	}
	$blocks = docs_md_blocks_to_code_block_pro( $blocks );
	return docs_md_apply_fence_enhancers( $blocks, (string) $content );
}

function docs_md_patch_markdown( $original, $blocks, $post, $relative ) {
	if ( '' === trim( (string) $original ) ) {
		$producer = new \WordPress\Markdown\MarkdownProducer(
			new \WordPress\DataLiberation\DataFormatConsumer\BlocksWithMetadata( $blocks, array() )
		);
		$body = $producer->produce();
		return docs_md_build_frontmatter( $post, $relative ) . $body;
	}

	$document = \WordPress\Markdown\MarkdownSourceDocument::from_markdown( $original );
	$patched  = $document->patch_markdown( $blocks );
	return docs_md_update_frontmatter( $patched, $post, $relative );
}

function docs_md_build_frontmatter( $post, $relative ) {
	$slug = $post->post_name ? $post->post_name : docs_md_fallback_slug( $relative );
	return "---\n"
		. 'title: ' . docs_md_yaml_scalar( $post->post_title ) . "\n"
		. 'order: ' . (int) $post->menu_order . "\n"
		. 'slug: ' . docs_md_yaml_scalar( $slug ) . "\n"
		. "---\n\n";
}

function docs_md_update_frontmatter( $markdown, $post, $relative ) {
	if ( ! preg_match( '/^---\r?\n(.*?)\r?\n---\r?\n/s', $markdown, $match ) ) {
		return docs_md_build_frontmatter( $post, $relative ) . ltrim( $markdown );
	}

	$front = $match[1];
	$front = docs_md_upsert_frontmatter_key( $front, 'title', $post->post_title );
	$front = docs_md_upsert_frontmatter_key( $front, 'order', (string) (int) $post->menu_order, true );
	$slug  = $post->post_name ? $post->post_name : docs_md_fallback_slug( $relative );
	$front = docs_md_upsert_frontmatter_key( $front, 'slug', $slug );

	return "---\n" . $front . "\n---\n" . substr( $markdown, strlen( $match[0] ) );
}

function docs_md_upsert_frontmatter_key( $front, $key, $value, $numeric = false ) {
	$rendered = $numeric ? $value : docs_md_yaml_scalar( $value );
	$pattern  = '/^' . preg_quote( $key, '/' ) . '\s*:.*$/m';
	if ( preg_match( $pattern, $front ) ) {
		return preg_replace( $pattern, $key . ': ' . $rendered, $front, 1 );
	}
	return rtrim( $front ) . "\n" . $key . ': ' . $rendered;
}

function docs_md_yaml_scalar( $value ) {
	$value = (string) $value;
	if ( '' === $value || preg_match( '/[:#\'"\n]/', $value ) ) {
		return '"' . str_replace( array( '\\', '"' ), array( '\\\\', '\\"' ), $value ) . '"';
	}
	return $value;
}

function docs_md_meta_value( array $meta, $key ) {
	if ( ! isset( $meta[ $key ] ) ) {
		return '';
	}
	$value = $meta[ $key ];
	if ( is_array( $value ) ) {
		$value = reset( $value );
	}
	if ( is_bool( $value ) ) {
		return $value ? '1' : '0';
	}
	return trim( (string) $value );
}

/* -------------------------------------------------------------------------
 * URL rewriting between repo-relative Markdown and site URLs
 * ---------------------------------------------------------------------- */

function docs_md_blocks_to_site_urls( $blocks, $relative ) {
	return docs_md_rewrite_urls(
		$blocks,
		static function ( $url ) use ( $relative ) {
			return docs_md_markdown_url_to_site( $url, $relative );
		}
	);
}

function docs_md_blocks_to_relative_urls( $blocks, $relative ) {
	return docs_md_rewrite_urls(
		$blocks,
		static function ( $url ) use ( $relative ) {
			return docs_md_site_url_to_markdown( $url, $relative );
		}
	);
}

function docs_md_rewrite_urls( $content, $callback ) {
	return preg_replace_callback(
		'#(href|src)=["\']([^"\']+)["\']#i',
		static function ( $match ) use ( $callback ) {
			$rewritten = $callback( $match[2] );
			// esc_url() turns a bare relative path into http://path. Keep
			// relative results unchanged; absolute site URLs are safe to escape.
			if ( ! preg_match( '#^(https?:)?//#i', $rewritten ) && ! str_starts_with( $rewritten, '/' ) ) {
				return $match[1] . '="' . esc_attr( $rewritten ) . '"';
			}
			return $match[1] . '="' . esc_url( $rewritten ) . '"';
		},
		$content
	);
}

function docs_md_markdown_url_to_site( $url, $relative ) {
	$url = docs_md_unmangle_relative_url( $url );
	if ( docs_md_is_external_url( $url ) ) {
		return $url;
	}

	$suffix   = docs_md_url_suffix( $url );
	$resolved = docs_md_resolve_relative_path( $relative, $url );
	if ( str_starts_with( $resolved, 'assets/' ) || str_starts_with( $resolved, 'docs/assets/' ) ) {
		$asset = str_starts_with( $resolved, 'docs/assets/' ) ? substr( $resolved, strlen( 'docs/' ) ) : $resolved;
		return home_url( '/docs-assets/' . substr( $asset, strlen( 'assets/' ) ) ) . $suffix;
	}
	$markdown_path = docs_md_find_markdown_target( $resolved );
	if ( $markdown_path ) {
		return docs_md_markdown_path_to_permalink( $markdown_path ) . $suffix;
	}
	return $url;
}

function docs_md_site_url_to_markdown( $url, $relative ) {
	$url  = docs_md_unmangle_relative_url( $url );
	$home = home_url( '/' );
	$path = $url;
	if ( str_starts_with( $url, $home ) ) {
		$path = substr( $url, strlen( $home ) );
	} elseif ( str_starts_with( $url, '/' ) ) {
		$path = ltrim( $url, '/' );
	} elseif ( docs_md_is_external_url( $url ) ) {
		return $url;
	} else {
		$path = $url;
	}

	$suffix = docs_md_url_suffix( $path );
	$path   = strtok( $path, '?#' );
	$path   = trim( (string) $path, '/' );

	$uploaded = docs_md_uploaded_asset_relative_path( $url, $path );
	if ( $uploaded ) {
		return docs_md_relative_href( $relative, $uploaded ) . $suffix;
	}

	if ( str_starts_with( $path, 'docs-assets/' ) ) {
		$target = 'assets/' . substr( $path, strlen( 'docs-assets/' ) );
		return docs_md_relative_href( $relative, $target ) . $suffix;
	}
	if ( str_starts_with( $path, 'wp-content/docs-assets/' ) ) {
		$target = 'assets/' . substr( $path, strlen( 'wp-content/docs-assets/' ) );
		return docs_md_relative_href( $relative, $target ) . $suffix;
	}

	$markdown_path = docs_md_permalink_to_markdown_path( $path );
	if ( ! $markdown_path ) {
		$markdown_path = docs_md_find_markdown_target( $path );
	}
	if ( $markdown_path ) {
		return docs_md_relative_href( $relative, $markdown_path ) . $suffix;
	}
	return $url;
}

function docs_md_url_suffix( $url ) {
	if ( preg_match( '/([?#].*)$/', $url, $match ) ) {
		return $match[1];
	}
	return '';
}

function docs_md_markdown_path_to_permalink( $markdown_path ) {
	$markdown_path = ltrim( $markdown_path, '/' );
	if ( 'index.md' === $markdown_path ) {
		return home_url( '/' );
	}
	if ( str_ends_with( $markdown_path, '/index.md' ) ) {
		return home_url( '/' . substr( $markdown_path, 0, -strlen( '/index.md' ) ) . '/' );
	}
	return home_url( '/' . preg_replace( '/\.md$/', '', $markdown_path ) . '/' );
}

function docs_md_permalink_to_markdown_path( $path ) {
	return docs_md_find_markdown_target( $path );
}

/**
 * Find the Markdown file for a docs path.
 *
 * Accepts extensionless paths, .md paths, folders, index.md, README.md,
 * and a leading docs/ prefix.
 *
 * @param string $path Path from a link or permalink.
 * @return string Relative Markdown path, or empty when nothing matches.
 */
/**
 * Keep an author's original href when a save still points at the same file.
 *
 * Import turns extensionless and docs-prefixed links into permalinks. Writing
 * those back as `.md` paths would dirty an otherwise unchanged paragraph.
 *
 * @param string $blocks   Block markup with relative URLs.
 * @param string $original Original Markdown source.
 * @param string $relative Current Markdown path.
 * @return string Block markup.
 */
function docs_md_prefer_original_hrefs( $blocks, $original, $relative ) {
	$original_hrefs = array();
	if ( preg_match_all( '/\[[^\]]*\]\(([^)]+)\)/', (string) $original, $matches ) ) {
		foreach ( $matches[1] as $href ) {
			$target = docs_md_link_target_key( $href, $relative );
			if ( $target && ! isset( $original_hrefs[ $target ] ) ) {
				$original_hrefs[ $target ] = $href;
			}
		}
	}
	if ( ! $original_hrefs ) {
		return $blocks;
	}

	return docs_md_rewrite_urls(
		$blocks,
		static function ( $url ) use ( $original_hrefs, $relative ) {
			$target = docs_md_link_target_key( $url, $relative );
			return ( $target && isset( $original_hrefs[ $target ] ) ) ? $original_hrefs[ $target ] : $url;
		}
	);
}

/**
 * Stable key for an internal docs link: markdown path plus query or anchor.
 *
 * @param string $url      Link href.
 * @param string $relative Current Markdown path.
 * @return string Empty when the link is not an internal docs file.
 */
function docs_md_link_target_key( $url, $relative ) {
	$url = docs_md_unmangle_relative_url( $url );
	if ( docs_md_is_external_url( $url ) ) {
		return '';
	}
	$suffix   = docs_md_url_suffix( $url );
	$resolved = docs_md_resolve_relative_path( $relative, $url );
	$target   = docs_md_find_markdown_target( $resolved );
	return $target ? $target . $suffix : '';
}

function docs_md_find_markdown_target( $path ) {
	$path = rawurldecode( trim( (string) $path, '/' ) );
	$content_prefix = trim( docs_md_site_config_value( 'contentDir' ), '/' ) . '/';
	if ( str_starts_with( $path, $content_prefix ) ) {
		$path = substr( $path, strlen( $content_prefix ) );
	} elseif ( str_starts_with( $path, 'docs/' ) ) {
		$path = substr( $path, strlen( 'docs/' ) );
	}
	if ( '' === $path || 'docs' === $path ) {
		return is_readable( DOCS_ROOT . '/index.md' ) ? 'index.md' : '';
	}

	$candidates = array( $path );
	if ( ! str_ends_with( strtolower( $path ), '.md' ) ) {
		$candidates[] = $path . '.md';
		$candidates[] = $path . '/index.md';
		$candidates[] = $path . '/README.md';
		$candidates[] = $path . '/readme.md';
	} else {
		$without_ext  = preg_replace( '/\.md$/i', '', $path );
		$candidates[] = $without_ext . '/index.md';
		$candidates[] = $without_ext . '/README.md';
	}

	foreach ( $candidates as $candidate ) {
		$candidate = ltrim( str_replace( '\\', '/', $candidate ), '/' );
		if ( '' !== $candidate && is_readable( DOCS_ROOT . '/' . $candidate ) && str_ends_with( strtolower( $candidate ), '.md' ) ) {
			return $candidate;
		}
	}
	return '';
}

function docs_md_resolve_relative_path( $from_file, $url ) {
	$url = preg_replace( '/[?#].*$/', '', $url );
	if ( str_starts_with( $url, '/' ) ) {
		$path = ltrim( $url, '/' );
		$prefix = trim( docs_md_site_config_value( 'contentDir' ), '/' ) . '/';
		if ( str_starts_with( $path, $prefix ) ) {
			$path = substr( $path, strlen( $prefix ) );
		} elseif ( str_starts_with( $path, 'docs/' ) ) {
			$path = substr( $path, strlen( 'docs/' ) );
		}
		return $path;
	}
	$base  = docs_md_dirname( $from_file );
	$parts = array();
	foreach ( explode( '/', ( $base ? $base . '/' : '' ) . $url ) as $part ) {
		if ( '' === $part || '.' === $part ) {
			continue;
		}
		if ( '..' === $part ) {
			array_pop( $parts );
			continue;
		}
		$parts[] = $part;
	}
	return implode( '/', $parts );
}

function docs_md_relative_href( $from_file, $target ) {
	$from = explode( '/', docs_md_dirname( $from_file ) );
	$to   = explode( '/', $target );
	if ( '' === $from[0] ) {
		$from = array();
	}
	while ( $from && $to && $from[0] === $to[0] ) {
		array_shift( $from );
		array_shift( $to );
	}
	return str_repeat( '../', count( $from ) ) . implode( '/', $to );
}

function docs_md_is_external_url( $url ) {
	return (bool) preg_match( '#^(https?:)?//#i', $url ) || str_starts_with( $url, 'mailto:' ) || str_starts_with( $url, '#' );
}

/**
 * Markdown rendering (or esc_url) sometimes turns "assets/x.png" into
 * "http://assets/x.png". Treat a host with no dot as a relative path.
 */
function docs_md_unmangle_relative_url( $url ) {
	if ( ! preg_match( '~^https?://([^/?#]+)(/[^?#]*)?([?#].*)?$~i', $url, $match ) ) {
		return $url;
	}
	$host = $match[1];
	$host_is_filename = (bool) preg_match( '/\.(md|png|jpe?g|gif|svg|webp|css|js)$/i', $host );
	$host_is_dotdot   = ( '.' === $host || '..' === $host );
	if ( ( str_contains( $host, '.' ) && ! $host_is_filename && ! $host_is_dotdot ) || 'localhost' === strtolower( $host ) ) {
		return $url;
	}
	$path   = isset( $match[2] ) ? $match[2] : '';
	$suffix = isset( $match[3] ) ? $match[3] : '';
	return $host . $path . $suffix;
}

/* -------------------------------------------------------------------------
 * Small path helpers
 * ---------------------------------------------------------------------- */

function docs_md_dirname( $path ) {
	$dir = str_replace( '\\', '/', dirname( $path ) );
	return ( '.' === $dir ) ? '' : $dir;
}

function docs_md_fallback_title( $relative ) {
	$base = basename( $relative, '.md' );
	if ( 'index' === $base ) {
		$dir = docs_md_dirname( $relative );
		$base = $dir ? basename( $dir ) : 'Home';
	}
	return ucwords( str_replace( array( '-', '_' ), ' ', $base ) );
}

function docs_md_fallback_slug( $relative ) {
	$base = basename( $relative, '.md' );
	if ( 'index' === $base ) {
		$dir = docs_md_dirname( $relative );
		return $dir ? basename( $dir ) : 'home';
	}
	return $base;
}

function docs_md_new_relative_path( $post ) {
	$slug = $post->post_name ? $post->post_name : sanitize_title( $post->post_title );
	if ( '' === $slug ) {
		$slug = 'page-' . (int) $post->ID;
	}

	$dir = '';
	if ( $post->post_parent ) {
		$parent_path = (string) get_post_meta( $post->post_parent, DOCS_MD_PATH_META, true );
		if ( $parent_path ) {
			// Children live in the same folder as the parent page file.
			// A folder index such as guides/writing/index.md therefore owns guides/writing/.
			$dir = docs_md_dirname( $parent_path );
		}
	}

	$relative = ( '' !== $dir ? $dir . '/' : '' ) . $slug . '.md';
	$counter  = 2;
	while ( is_readable( DOCS_ROOT . '/' . $relative ) ) {
		$relative = ( '' !== $dir ? $dir . '/' : '' ) . $slug . '-' . $counter . '.md';
		++$counter;
	}
	return $relative;
}

/**
 * Next sidebar order among pages that share a parent.
 */
function docs_md_next_order( $parent_id ) {
	$siblings = get_posts(
		array(
			'post_type'      => 'page',
			'post_parent'    => (int) $parent_id,
			'post_status'    => 'any',
			'posts_per_page' => -1,
		)
	);
	$max = 0;
	foreach ( $siblings as $sibling ) {
		$max = max( $max, (int) $sibling->menu_order );
	}
	return $max + 1;
}

function docs_md_mkdir_for_file( $absolute ) {
	$dir = dirname( $absolute );
	if ( ! is_dir( $dir ) ) {
		wp_mkdir_p( $dir );
	}
}

/**
 * Copy a newly uploaded image into docs/assets so the Markdown tree stays complete.
 */
add_action( 'add_attachment', 'docs_md_store_uploaded_asset' );
function docs_md_store_uploaded_asset( $attachment_id ) {
	if ( ! get_option( DOCS_MD_READY_OPTION ) ) {
		return;
	}
	$file = get_attached_file( $attachment_id );
	if ( ! $file || ! is_readable( $file ) ) {
		return;
	}
	$mime = get_post_mime_type( $attachment_id );
	if ( ! is_string( $mime ) || ! str_starts_with( $mime, 'image/' ) ) {
		return;
	}

	$target_dir = DOCS_ROOT . '/assets';
	wp_mkdir_p( $target_dir );
	$basename = sanitize_file_name( wp_basename( $file ) );
	$target   = $target_dir . '/' . $basename;
	$counter  = 2;
	while ( file_exists( $target ) && md5_file( $target ) !== md5_file( $file ) ) {
		$info     = pathinfo( $basename );
		$target   = $target_dir . '/' . $info['filename'] . '-' . $counter . '.' . $info['extension'];
		++$counter;
	}
	if ( ! file_exists( $target ) ) {
		copy( $file, $target );
	}
	update_post_meta( $attachment_id, '_docs_md_asset', 'assets/' . wp_basename( $target ) );
}

/**
 * If post content references an upload, make sure that file is in docs/assets.
 */
function docs_md_collect_uploaded_assets( $content ) {
	if ( ! preg_match_all( '#https?://[^"\']+/wp-content/uploads/[^"\']+#', (string) $content, $matches ) ) {
		return;
	}
	foreach ( array_unique( $matches[0] ) as $url ) {
		$attachment_id = attachment_url_to_postid( $url );
		if ( $attachment_id ) {
			docs_md_store_uploaded_asset( $attachment_id );
		}
	}
}

/**
 * Map an upload URL or path back to docs/assets when that file was copied there.
 */
function docs_md_uploaded_asset_relative_path( $url, $path ) {
	$attachment_id = attachment_url_to_postid( $url );
	if ( $attachment_id ) {
		$stored = get_post_meta( $attachment_id, '_docs_md_asset', true );
		if ( is_string( $stored ) && '' !== $stored ) {
			return $stored;
		}
	}

	$path = ltrim( (string) $path, '/' );
	if ( ! str_starts_with( $path, 'wp-content/uploads/' ) ) {
		return '';
	}
	$basename = wp_basename( $path );
	if ( is_readable( DOCS_ROOT . '/assets/' . $basename ) ) {
		return 'assets/' . $basename;
	}
	return '';
}

/**
 * Path of the Markdown file for a page, used by the Edit this page link.
 */
function docs_md_page_markdown_path( $post_id = 0 ) {
	$post_id = $post_id ? $post_id : get_the_ID();
	$path    = get_post_meta( $post_id, DOCS_MD_PATH_META, true );
	return $path ? $path : '';
}
