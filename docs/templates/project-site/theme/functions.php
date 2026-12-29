<?php
/**
 * Project-site template theme.
 *
 * Styles, fonts, logo, and scripts are copied from the owner-provided
 * production site so this template can match that visual design. Page text
 * in the template is fictional.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Load the same styles and fonts in the block editor canvas.
 */
add_action( 'after_setup_theme', 'northline_editor_styles' );
function northline_editor_styles() {
	add_theme_support( 'editor-styles' );
	add_editor_style( 'style.css' );
	add_editor_style( 'assets/site.css' );
	add_editor_style( 'assets/docs.css' );
	add_editor_style( 'assets/blog.css' );
	add_editor_style( 'assets/search.css' );
	add_editor_style( 'assets/compat.css' );
	add_editor_style( 'assets/page-actions.css' );
}

add_action( 'wp_enqueue_scripts', 'northline_enqueue' );
function northline_enqueue() {
	$uri = get_template_directory_uri();
	wp_enqueue_style( 'northline-site', $uri . '/assets/site.css', array(), '1.0.0' );
	wp_enqueue_script( 'northline-site', $uri . '/assets/site.js', array(), '1.0.0', true );
	if ( is_page() ) {
		$section = function_exists( 'docs_md_page_section' ) ? docs_md_page_section( get_queried_object_id() ) : array();
		if ( ( $section['type'] ?? '' ) === 'search' || ( $section['type'] ?? '' ) === 'blog' ) {
			wp_enqueue_script( 'northline-search', $uri . '/assets/search.js', array(), '1.0.0', true );
		}
		if ( ( $section['type'] ?? '' ) === 'docs' ) {
			wp_enqueue_script( 'northline-page-actions', $uri . '/assets/page-actions.js', array(), '1.0.0', true );
		}
	}
}

add_filter( 'render_block', 'northline_relativize_urls', 30, 2 );
/**
 * Turn root-relative theme links into paths that survive a subdirectory publish.
 *
 * @param string $content Block HTML.
 * @return string
 */
function northline_relativize_urls( $content ) {
	if ( false === strpos( $content, 'href="/' ) && false === strpos( $content, 'src="/' ) ) {
		return $content;
	}
	$prefix = northline_relative_prefix();
	$content = str_replace( array( 'href="/', 'src="/' ), array( 'href="' . $prefix, 'src="' . $prefix ), $content );
	return $content;
}

/**
 * Relative prefix from the current page back to the site root.
 *
 * @return string
 */
function northline_relative_prefix() {
	$path = wp_parse_url( $_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH );
	$path = is_string( $path ) ? trim( $path, '/' ) : '';
	if ( '' === $path ) {
		return './';
	}
	$depth = substr_count( $path, '/' ) + 1;
	return str_repeat( '../', $depth );
}

add_filter( 'render_block', 'northline_render_chrome', 20, 2 );
/**
 * Wrap docs, blog, and search pages in the production page chrome.
 *
 * @param string $content Block HTML.
 * @param array  $block   Parsed block.
 * @return string
 */
function northline_render_chrome( $content, $block ) {
	if ( ( $block['blockName'] ?? '' ) !== 'core/post-content' || ! function_exists( 'docs_md_page_section' ) ) {
		return $content;
	}
	$post_id = get_the_ID();
	if ( ! $post_id ) {
		return $content;
	}
	static $done = array();
	if ( isset( $done[ $post_id ] ) ) {
		return $content;
	}
	$done[ $post_id ] = true;
	$section = docs_md_page_section( $post_id );
	if ( 'docs' === $section['type'] ) {
		return northline_docs_nav() . '<article class="post doc">' . $content . '</article>';
	}
	if ( 'blog' === $section['type'] && 'index.md' === get_post_meta( $post_id, '_docs_md_path', true ) ) {
		return northline_blog_index();
	}
	if ( 'search' === $section['type'] ) {
		return northline_search_ui();
	}
	return $content;
}

/**
 * Documentation sidebar matching the production docs menu groups.
 *
 * @return string
 */
function northline_docs_nav() {
	$groups = array(
		'Getting started' => array( 'index.md' => 'Overview', 'try.md' => 'Try it locally', 'quick-start.md' => 'Quick start', 'agents.md' => 'Use with an AI agent' ),
		'API reference'   => array( 'endpoints.md' => 'Endpoints', 'credentials.md' => 'Credentials', 'errors.md' => 'Errors' ),
		'Concepts'        => array( 'cookies.md' => 'Cookies', 'refresh-tokens-and-rotation.md' => 'Refresh tokens and rotation', 'sessions.md' => 'Sessions' ),
		'Configuration'   => array( 'configuration.md' => 'Settings and constants', 'cors.md' => 'CORS', 'hooks.md' => 'Hooks and filters' ),
	);
	$current = (string) get_post_meta( get_the_ID(), '_docs_md_path', true );
	$html    = '<nav class="docs-nav" aria-label="Documentation"><details class="docs-menu" open><summary>Docs menu</summary><div class="docs-menu-body">';
	foreach ( $groups as $label => $items ) {
		$html .= '<p class="dn-label">' . esc_html( $label ) . '</p><ul>';
		foreach ( $items as $path => $title ) {
			$page = docs_md_find_page_by_path( 'docs/' . $path );
			if ( ! $page && 'index.md' === $path ) {
				$page = docs_md_find_page_by_path( 'docs/index.md' );
			}
			if ( ! $page ) {
				continue;
			}
			$current_attr = ( $current === $path ) ? ' aria-current="page"' : '';
			$html        .= '<li><a href="' . esc_url( get_permalink( $page ) ) . '"' . $current_attr . '>' . esc_html( $title ) . '</a></li>';
		}
		$html .= '</ul>';
	}
	$html .= '</div></details></nav>';
	return $html;
}

/**
 * Guides index cards.
 *
 * @return string
 */
function northline_blog_index() {
	$pages = get_posts(
		array(
			'post_type'      => 'page',
			'post_parent'    => get_the_ID(),
			'post_status'    => 'publish',
			'posts_per_page' => -1,
			'orderby'        => 'menu_order',
			'order'          => 'ASC',
		)
	);
	$html = '<div class="guide-cards" data-filter-list>';
	foreach ( $pages as $page ) {
		$html .= '<article class="guide-card"><p class="eyebrow">Guide</p><h2><a href="' . esc_url( get_permalink( $page ) ) . '">' . esc_html( get_the_title( $page ) ) . '</a></h2><p>' . esc_html( wp_trim_words( wp_strip_all_tags( $page->post_content ), 28 ) ) . '</p><a class="more" href="' . esc_url( get_permalink( $page ) ) . '">Read the guide →</a></article>';
	}
	$html .= '</div>';
	return $html;
}

/**
 * Search page controls. Results are filled by the copied search script.
 *
 * @return string
 */
function northline_search_ui() {
	return '<form class="search-form" id="search-form" role="search" action="" method="get">'
		. '<label class="sr-only" for="search-input">Search the documentation and guides</label>'
		. '<div class="search-field"><input id="search-input" type="search" name="q" placeholder="Search the docs and guides…" autocomplete="off" spellcheck="false"></div>'
		. '<div class="chips" id="search-kinds" role="group" aria-label="Filter results">'
		. '<button type="button" class="chip" data-kind="" aria-pressed="true">Everything</button>'
		. '<button type="button" class="chip" data-kind="Docs" aria-pressed="false">Docs</button>'
		. '<button type="button" class="chip" data-kind="Guide" aria-pressed="false">Guides</button>'
		. '</div><p class="search-count" id="search-count" role="status"></p></form>'
		. '<ul class="search-results" id="search-results"></ul>';
}

/**
 * Playground edit URL for a Markdown path. Required by the docs plugin footer link.
 *
 * @param string $markdown_path Public Markdown path.
 * @return string
 */
function playground_docs_edit_url( $markdown_path ) {
	$config  = function_exists( 'docs_md_site_config' ) ? docs_md_site_config() : array();
	$repo    = $config['repository'] ?? '';
	$branch  = $config['branch'] ?? 'main';
	$kit_dir = trim( $config['kitDir'] ?? 'docs', '/' );
	$blueprint = 'https://raw.githubusercontent.com/' . $repo . '/' . $branch . '/' . $kit_dir . '/blueprints/edit.json';
	return 'https://playground.wordpress.net/?blueprint-url=' . rawurlencode( $blueprint ) . '&url=' . rawurlencode( '/wp-admin/?docs_md_edit=' . $markdown_path );
}
