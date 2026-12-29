<?php
/**
 * Playground Docs theme.
 *
 * Adapted from adamziel/playground-docs-workflow (GPL-2.0-or-later).
 * Previous/next navigation follows the hierarchy and menu_order idea in
 * Automattic/docspress theme/inc/blocks.php (GPL-2.0-or-later). The markup
 * and ordering code here are a separate implementation.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_filter( 'render_block', 'playground_docs_rewrite_header_edit_link', 15, 2 );
/**
 * Point the header edit link at the current page in the block editor.
 *
 * @param string $content Block HTML.
 * @param array  $block   Parsed block.
 * @return string
 */
function playground_docs_rewrite_header_edit_link( $content, $block ) {
	if ( false === strpos( $content, 'docs-edit-docs' ) ) {
		return $content;
	}
	$post_id = get_the_ID();
	if ( ! $post_id || 'page' !== get_post_type( $post_id ) || ! function_exists( 'docs_md_page_markdown_path' ) ) {
		return $content;
	}
	$path = docs_md_page_markdown_path( $post_id );
	if ( ! $path ) {
		return $content;
	}
	$url = playground_docs_edit_url( $path );
	return preg_replace(
		'#(<a class="docs-edit-docs" href=")[^"]+(">)[^<]*(</a>)#',
		'$1' . esc_url( $url ) . '$2Edit this page$3',
		$content,
		1
	);
}

add_filter( 'render_block', 'playground_docs_wrap_doc_chrome', 20, 2 );
/**
 * Add breadcrumbs before the page body and previous/next links after it.
 *
 * @param string $content Block HTML.
 * @param array  $block   Parsed block.
 * @return string
 */
function playground_docs_wrap_doc_chrome( $content, $block ) {
	if ( empty( $block['blockName'] ) || 'core/post-content' !== $block['blockName'] ) {
		return $content;
	}
	$post_id = get_the_ID();
	if ( ! $post_id || 'page' !== get_post_type( $post_id ) ) {
		return $content;
	}
	if ( function_exists( 'docs_md_page_section' ) && 'landing' === docs_md_page_section( $post_id )['type'] ) {
		return $content;
	}
	static $wrapped = array();
	if ( isset( $wrapped[ $post_id ] ) ) {
		return $content;
	}
	$wrapped[ $post_id ] = true;

	return playground_docs_breadcrumbs( $post_id ) . $content . playground_docs_adjacent_navigation( $post_id );
}

/**
 * Breadcrumb trail from the docs root to the current page.
 *
 * @param int $post_id Page ID.
 * @return string
 */
function playground_docs_breadcrumbs( $post_id ) {
	$crumbs = array();
	foreach ( array_reverse( get_post_ancestors( $post_id ) ) as $ancestor_id ) {
		$crumbs[] = '<a href="' . esc_url( get_permalink( $ancestor_id ) ) . '">' . esc_html( get_the_title( $ancestor_id ) ) . '</a>';
	}
	if ( ! $crumbs ) {
		return '';
	}
	$crumbs[] = '<span>' . esc_html( get_the_title( $post_id ) ) . '</span>';
	return '<nav class="docs-breadcrumbs" aria-label="Breadcrumb">' . implode( ' <span aria-hidden="true">/</span> ', $crumbs ) . '</nav>';
}

/**
 * Previous and next links in sidebar order: menu_order, then title, depth first.
 *
 * @param int $post_id Page ID.
 * @return string
 */
function playground_docs_adjacent_navigation( $post_id ) {
	$ordered = playground_docs_ordered_pages();
	$index   = null;
	foreach ( $ordered as $position => $page ) {
		if ( (int) $page->ID === (int) $post_id ) {
			$index = $position;
			break;
		}
	}
	if ( null === $index ) {
		return '';
	}

	$previous = $index > 0 ? $ordered[ $index - 1 ] : null;
	$next     = isset( $ordered[ $index + 1 ] ) ? $ordered[ $index + 1 ] : null;
	if ( ! $previous && ! $next ) {
		return '';
	}

	$html = '<nav class="docs-pagination" aria-label="Documentation pages">';
	if ( $previous ) {
		$html .= '<a class="docs-pagination-previous" href="' . esc_url( get_permalink( $previous ) ) . '"><span>Previous</span><strong>' . esc_html( get_the_title( $previous ) ) . '</strong></a>';
	} else {
		$html .= '<span></span>';
	}
	if ( $next ) {
		$html .= '<a class="docs-pagination-next" href="' . esc_url( get_permalink( $next ) ) . '"><span>Next</span><strong>' . esc_html( get_the_title( $next ) ) . '</strong></a>';
	}
	$html .= '</nav>';
	return $html;
}

/**
 * Published pages in depth-first sidebar order.
 *
 * @return WP_Post[]
 */
function playground_docs_ordered_pages() {
	$pages = get_posts(
		array(
			'post_type'      => 'page',
			'post_status'    => 'publish',
			'posts_per_page' => -1,
			'orderby'        => array(
				'menu_order' => 'ASC',
				'title'      => 'ASC',
			),
		)
	);
	$by_parent = array();
	foreach ( $pages as $page ) {
		if ( function_exists( 'docs_md_page_section' ) && 'docs' !== docs_md_page_section( $page->ID )['type'] ) {
			continue;
		}
		$by_parent[ (int) $page->post_parent ][] = $page;
	}

	$ordered = array();
	$walk    = static function ( $parent_id ) use ( &$walk, &$ordered, $by_parent ) {
		if ( empty( $by_parent[ $parent_id ] ) ) {
			return;
		}
		foreach ( $by_parent[ $parent_id ] as $page ) {
			$ordered[] = $page;
			$walk( (int) $page->ID );
		}
	};
	$walk( 0 );
	return $ordered;
}

add_action( 'wp_enqueue_scripts', 'playground_docs_enqueue_assets' );
function playground_docs_enqueue_assets() {
	wp_enqueue_style(
		'playground-docs',
		get_template_directory_uri() . '/style.css',
		array(),
		'1.0.0'
	);
	wp_enqueue_script(
		'playground-docs-nav',
		get_template_directory_uri() . '/assets/nav.js',
		array(),
		'1.0.0',
		true
	);
}

/**
 * Build a Playground URL that loads this repository, opens the editor,
 * and pre-fills GitHub export so a PR contains only docs/ changes.
 */
function playground_docs_edit_url( $markdown_path ) {
	$config    = function_exists( 'docs_md_site_config' ) ? docs_md_site_config() : array();
	$repo      = ! empty( $config['repository'] ) ? $config['repository'] : '';
	$branch    = ! empty( $config['branch'] ) ? $config['branch'] : 'main';
	$content   = ! empty( $config['contentDir'] ) ? $config['contentDir'] : 'docs/content';
	$theme_dir = ! empty( $config['themeDir'] ) ? $config['themeDir'] : 'docs/theme';
	$kit_dir   = ! empty( $config['kitDir'] ) ? trim( $config['kitDir'], '/' ) : 'docs';
	$blueprint = 'https://raw.githubusercontent.com/' . $repo . '/' . $branch . '/' . $kit_dir . '/blueprints/edit.json';

	$export_paths = array( $content, $theme_dir );
	if ( function_exists( 'docs_md_site_sections' ) ) {
		foreach ( docs_md_site_sections() as $section ) {
			$export_paths[] = $section['contentDir'];
		}
	}
	$export_paths = array_values( array_unique( $export_paths ) );

	$params = array(
		'blueprint-url'              => $blueprint,
		'storage'                    => 'temp',
		'gh-ensure-auth'             => 'yes',
		'ghexport-repo-url'          => 'https://github.com/' . $repo,
		'ghexport-content-type'      => 'custom-paths',
		'ghexport-playground-root'   => '/',
		'ghexport-repo-root'         => '/',
		'ghexport-pr-action'         => 'create',
		'ghexport-commit-message'    => $markdown_path ? 'Docs: update ' . $markdown_path : 'Docs: update documentation',
		'url'                        => $markdown_path ? '/wp-admin/?docs_md_edit=' . rawurlencode( $markdown_path ) : '/wp-admin/edit.php?post_type=page',
		'ghexport-allow-include-zip' => 'no',
	);

	$url = 'https://playground.wordpress.net/?' . http_build_query( $params, '', '&', PHP_QUERY_RFC3986 );
	foreach ( $export_paths as $export_path ) {
		$url .= '&ghexport-path=' . rawurlencode( $export_path );
	}
	return $url;
}

add_filter( 'render_block', 'playground_docs_header_docs_link', 16, 2 );
/**
 * Point header section links at the paths in docs-site.json.
 *
 * The static export does not run this file, so cleanup-static-site.php
 * rewrites the same links to relative URLs after StillPress finishes.
 *
 * @param string $content Block HTML.
 * @param array  $block   Parsed block.
 * @return string
 */
function playground_docs_header_docs_link( $content, $block ) {
	if ( false === strpos( $content, 'docs-header-tools' ) || ! function_exists( 'docs_md_section_by_type' ) ) {
		return $content;
	}

	$labels = array(
		'docs' => 'Docs',
		'blog' => 'Templates',
	);
	foreach ( $labels as $type => $label ) {
		$section = docs_md_section_by_type( $type );
		$pattern = '#<a class="docs-section-link"(?: data-docs-section="' . preg_quote( $type, '#' ) . '")? href="[^"]*">' . preg_quote( $label, '#' ) . '</a>#';
		if ( ! $section ) {
			$content = preg_replace( $pattern, '', $content );
			continue;
		}
		$link = '<a class="docs-section-link" data-docs-section="' . esc_attr( $type ) . '" href="' . esc_url( home_url( $section['path'] ) ) . '">' . esc_html( $label ) . '</a>';
		if ( preg_match( $pattern, $content ) ) {
			$content = preg_replace( $pattern, $link, $content, 1 );
		} elseif ( 'docs' === $type && '/' !== $section['path'] ) {
			$content = preg_replace( '#(<div class="docs-header-tools">)#', '$1' . $link, $content, 1 );
		}
	}

	return $content;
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

/**
 * Playground Docs Kit additions.
 *
 * The static build switches themes after WordPress has loaded, so this file
 * does not run during export. Templates, parts and style.css must therefore
 * work without it.
 */
add_action( 'after_setup_theme', 'playground_docs_kit_setup' );
function playground_docs_kit_setup() {
	add_theme_support( 'editor-styles' );
	add_editor_style( 'style.css' );
}

add_action( 'init', 'playground_docs_kit_register' );
function playground_docs_kit_register() {
	register_block_pattern_category( 'playground-docs-kit', array( 'label' => 'Playground Docs Kit' ) );

	$styles = array(
		array( 'core/group', 'kit-cell', 'Ruled cell' ),
		array( 'core/group', 'kit-terminal', 'Terminal panel' ),
		array( 'core/paragraph', 'kit-eyebrow', 'Mono eyebrow' ),
		array( 'core/paragraph', 'kit-arrow', 'Arrow link' ),
		array( 'core/list', 'kit-links', 'Plain link list' ),
	);
	foreach ( $styles as $style ) {
		register_block_style( $style[0], array( 'name' => $style[1], 'label' => $style[2] ) );
	}
}
