<?php
/**
 * Clean a StillPress export for GitHub Pages.
 *
 * Removes theme/plugin PHP, leftover local Playground URLs, and dynamic
 * WordPress endpoints that cannot work on a static host.
 */

if ( $argc < 2 ) {
	fwrite( STDERR, "Usage: php cleanup-static-site.php <site-dir>\n" );
	exit( 1 );
}

$site = rtrim( $argv[1], '/' );
if ( ! is_dir( $site ) ) {
	fwrite( STDERR, "Not a directory: {$site}\n" );
	exit( 1 );
}

$removed = 0;
$rewritten = 0;

$iterator = new RecursiveIteratorIterator(
	new RecursiveDirectoryIterator( $site, FilesystemIterator::SKIP_DOTS ),
	RecursiveIteratorIterator::CHILD_FIRST
);

foreach ( $iterator as $item ) {
	$path = $item->getPathname();
	$relative = substr( $path, strlen( $site ) + 1 );

	if ( $item->isDir() ) {
		continue;
	}

	$ext = strtolower( pathinfo( $path, PATHINFO_EXTENSION ) );
	$basename = $item->getBasename();

	if ( in_array( $ext, array( 'php', 'phar' ), true ) ) {
		unlink( $path );
		++$removed;
		continue;
	}

	if ( in_array( $basename, array( 'xmlrpc.php', 'wp-login.php', 'wp-cron.php' ), true ) ) {
		unlink( $path );
		++$removed;
		continue;
	}

	if ( ! in_array( $ext, array( 'html', 'htm', 'css', 'js', 'xml', 'txt', 'json' ), true ) ) {
		continue;
	}

	$original = file_get_contents( $path );
	$updated  = $original;
	$updated  = preg_replace( '#<link[^>]+(?:wp-json|xmlrpc\.php|EditURI|wlwmanifest)[^>]*>#i', '', $updated );
	$updated  = preg_replace( '#<link[^>]+(?:/feed/|application/rss\+xml|application/atom\+xml)[^>]*>#i', '', $updated );

	if ( $updated !== $original ) {
		file_put_contents( $path, $updated );
		++$rewritten;
	}
}

// Drop empty dynamic endpoint directories if StillPress created them.
foreach ( array( 'wp-json', 'feed', 'comments', 'wp-admin' ) as $dir ) {
	$target = $site . '/' . $dir;
	if ( is_dir( $target ) ) {
		docs_cleanup_rmdir( $target );
	}
}

docs_cleanup_fix_code_block_pro_plugin_url( $site );
docs_cleanup_mark_pagefind_body( $site );
docs_cleanup_inject_search( $site );
docs_cleanup_inject_nav( $site );
docs_cleanup_inject_doc_chrome( $site );
docs_cleanup_inject_edit_links( $site );
docs_cleanup_rewrite_header_edit_links( $site );
docs_cleanup_rewrite_header_section_links( $site );

$assets_dst = $site . '/docs-assets';
foreach ( docs_cleanup_sections() as $section ) {
	$assets_src = $section['root'] . '/assets';
	if ( is_dir( $assets_src ) ) {
		docs_cleanup_copy_dir( $assets_src, $assets_dst );
	}
}

docs_cleanup_write_markdown_copies( $site );

echo "Removed {$removed} source/runtime files; rewrote {$rewritten} text files.\n";

function docs_cleanup_config() {
	static $config = null;
	if ( null !== $config ) {
		return $config;
	}
	$config_path = getenv( 'DOCS_SITE_CONFIG' ) ?: ( dirname( __DIR__ ) . '/docs-site.json' );
	$config      = is_readable( $config_path ) ? json_decode( (string) file_get_contents( $config_path ), true ) : array();
	if ( ! is_array( $config ) ) {
		$config = array();
	}
	return $config;
}

/**
 * Section content roots for this build.
 *
 * @return array<int,array<string,string>>
 */
function docs_cleanup_sections() {
	$config   = docs_cleanup_config();
	$host     = dirname( dirname( __DIR__ ) );
	$sections = array();
	if ( ! empty( $config['sections'] ) && is_array( $config['sections'] ) ) {
		foreach ( $config['sections'] as $section ) {
			if ( ! is_array( $section ) || empty( $section['type'] ) || empty( $section['contentDir'] ) ) {
				continue;
			}
			$path = trim( (string) ( $section['path'] ?? '/' ), '/' );
			$sections[] = array(
				'id'   => ! empty( $section['id'] ) ? (string) $section['id'] : (string) $section['type'],
				'type' => (string) $section['type'],
				'path' => $path,
				'root' => $host . '/' . trim( (string) $section['contentDir'], '/' ),
			);
		}
	}
	if ( ! $sections ) {
		$sections[] = array(
			'id'   => 'docs',
			'type' => 'docs',
			'path' => '',
			'root' => dirname( __DIR__ ) . '/content',
		);
	}
	return $sections;
}

function docs_cleanup_docs_section() {
	foreach ( docs_cleanup_sections() as $section ) {
		if ( 'docs' === $section['type'] ) {
			return $section;
		}
	}
	return docs_cleanup_sections()[0];
}

function docs_cleanup_public_path( array $section, $relative ) {
	$sections = docs_cleanup_sections();
	if ( 1 === count( $sections ) && empty( docs_cleanup_config()['sections'] ) ) {
		return $relative;
	}
	if ( 1 === count( $sections ) ) {
		return $relative;
	}
	return $section['id'] . '/' . $relative;
}

function docs_cleanup_edit_url( $markdown_path ) {
	$config = docs_cleanup_config();
	$repo      = getenv( 'GITHUB_REPOSITORY' ) ?: ( $config['repository'] ?? '' );
	$branch    = ! empty( $config['branch'] ) ? $config['branch'] : 'main';
	$content   = ! empty( $config['contentDir'] ) ? $config['contentDir'] : 'docs/content';
	$theme_dir = ! empty( $config['themeDir'] ) ? $config['themeDir'] : 'docs/theme';
	$kit_dir   = ! empty( $config['kitDir'] ) ? trim( $config['kitDir'], '/' ) : 'docs';
	$blueprint = 'https://raw.githubusercontent.com/' . $repo . '/' . $branch . '/' . $kit_dir . '/blueprints/edit.json';
	$params    = array(
		'blueprint-url'              => $blueprint,
		'storage'                    => 'temp',
		'gh-ensure-auth'             => 'yes',
		'ghexport-repo-url'          => 'https://github.com/' . $repo,
		'ghexport-content-type'      => 'custom-paths',
		'ghexport-playground-root'   => '/',
		'ghexport-repo-root'         => '/',
		'ghexport-pr-action'         => 'create',
		'ghexport-commit-message'    => 'Docs: update ' . $markdown_path,
		'ghexport-allow-include-zip' => 'no',
		'url'                        => '/wp-admin/?docs_md_edit=' . $markdown_path,
	);
	$url = 'https://playground.wordpress.net/?' . http_build_query( $params, '', '&', PHP_QUERY_RFC3986 );
	$paths = array( $content, $theme_dir );
	foreach ( docs_cleanup_sections() as $section ) {
		$config_dir = '';
		foreach ( ( docs_cleanup_config()['sections'] ?? array() ) as $raw ) {
			$id = ! empty( $raw['id'] ) ? (string) $raw['id'] : (string) ( $raw['type'] ?? '' );
			if ( $id === $section['id'] && ! empty( $raw['contentDir'] ) ) {
				$config_dir = trim( (string) $raw['contentDir'], '/' );
			}
		}
		if ( '' !== $config_dir ) {
			$paths[] = $config_dir;
		}
	}
	foreach ( array_unique( $paths ) as $export_path ) {
		$url .= '&ghexport-path=' . rawurlencode( $export_path );
	}
	return $url;
}

function docs_cleanup_html_to_markdown_path( $relative_html ) {
	$relative_html = str_replace( '\\', '/', $relative_html );
	foreach ( docs_cleanup_sections() as $section ) {
		$prefix = '' === $section['path'] ? '' : $section['path'] . '/';
		if ( '' !== $prefix && ! str_starts_with( $relative_html, $prefix ) && $relative_html !== $section['path'] . '/index.html' && $relative_html !== 'index.html' ) {
			continue;
		}
		if ( '' !== $prefix && 'index.html' === $relative_html ) {
			continue;
		}
		$local = '' === $prefix ? $relative_html : substr( $relative_html, strlen( $prefix ) );
		if ( 'docs' === $section['type'] && '' !== $section['path'] && $relative_html === $section['path'] . '/index.html' ) {
			$local = 'index.html';
		}
		if ( 'landing' === $section['type'] && '' === $section['path'] && 'index.html' !== $relative_html && ! is_readable( $section['root'] . '/index.md' ) ) {
			continue;
		}
		$mapped = docs_cleanup_local_html_to_markdown( $local, $section['root'] );
		if ( '' !== $mapped ) {
			return docs_cleanup_public_path( $section, $mapped );
		}
	}
	return '';
}

function docs_cleanup_local_html_to_markdown( $relative_html, $docs ) {
	$docs = rtrim( $docs, '/' ) . '/';
	if ( 'index.html' === $relative_html ) {
		return is_readable( $docs . 'index.md' ) ? 'index.md' : '';
	}
	if ( str_ends_with( $relative_html, '/index.html' ) ) {
		$dir      = substr( $relative_html, 0, -strlen( '/index.html' ) );
		$as_index = $dir . '/index.md';
		$as_file  = $dir . '.md';
		if ( is_readable( $docs . $as_file ) ) {
			return $as_file;
		}
		if ( is_readable( $docs . $as_index ) ) {
			return $as_index;
		}
	}
	return '';
}

/**
 * Add breadcrumbs and previous/next links when the static export omitted them.
 *
 * @param string $site Site export directory.
 */
function docs_cleanup_inject_doc_chrome( $site ) {
	$docs_section = docs_cleanup_docs_section();
	$pages = docs_cleanup_ordered_export_pages( $docs_section['root'] );
	if ( '' !== $docs_section['path'] ) {
		foreach ( $pages as &$page ) {
			$page['html'] = $docs_section['path'] . '/' . $page['html'];
			foreach ( $page['crumbs'] as &$crumb ) {
				$crumb['html'] = $docs_section['path'] . '/' . $crumb['html'];
			}
			unset( $crumb );
		}
		unset( $page );
	}
	$by_html = array();
	foreach ( $pages as $index => $page ) {
		$by_html[ $page['html'] ] = $index;
	}

	foreach ( $pages as $index => $page ) {
		$path = $site . '/' . $page['html'];
		if ( ! is_readable( $path ) ) {
			continue;
		}
		$html = file_get_contents( $path );
		if ( false !== strpos( $html, 'class="docs-pagination"' ) || false === strpos( $html, 'wp-block-post-content' ) ) {
			continue;
		}

		$depth = substr_count( $page['html'], '/' );
		$root  = 0 === $depth ? './' : str_repeat( '../', $depth );
		$chrome = '';
		if ( ! empty( $page['crumbs'] ) ) {
			$bits = array();
			foreach ( $page['crumbs'] as $crumb ) {
				$bits[] = '<a href="' . htmlspecialchars( $root . $crumb['html'], ENT_QUOTES ) . '">' . htmlspecialchars( $crumb['title'], ENT_QUOTES ) . '</a>';
			}
			$bits[] = '<span>' . htmlspecialchars( $page['title'], ENT_QUOTES ) . '</span>';
			$chrome .= '<nav class="docs-breadcrumbs" aria-label="Breadcrumb">' . implode( ' <span aria-hidden="true">/</span> ', $bits ) . '</nav>';
		}

		$nav = '<nav class="docs-pagination" aria-label="Documentation pages">';
		if ( $index > 0 ) {
			$previous = $pages[ $index - 1 ];
			$nav     .= '<a class="docs-pagination-previous" href="' . htmlspecialchars( $root . $previous['html'], ENT_QUOTES ) . '"><span>Previous</span><strong>' . htmlspecialchars( $previous['title'], ENT_QUOTES ) . '</strong></a>';
		} else {
			$nav .= '<span></span>';
		}
		if ( isset( $pages[ $index + 1 ] ) ) {
			$next = $pages[ $index + 1 ];
			$nav .= '<a class="docs-pagination-next" href="' . htmlspecialchars( $root . $next['html'], ENT_QUOTES ) . '"><span>Next</span><strong>' . htmlspecialchars( $next['title'], ENT_QUOTES ) . '</strong></a>';
		}
		$nav .= '</nav>';

		if ( $chrome ) {
			$html = preg_replace( '#(<div class="entry-content wp-block-post-content[^"]*">)#', '$1' . $chrome, $html, 1 );
		}
		if ( false !== strpos( $html, '</main>' ) ) {
			$html = preg_replace( '#</main>#', $nav . '</main>', $html, 1 );
		}
		file_put_contents( $path, $html );
	}
}

/**
 * Docs pages in depth-first order, using frontmatter order within a folder.
 *
 * @param string $docs Markdown source directory.
 * @return array<int,array<string,mixed>>
 */
function docs_cleanup_ordered_export_pages( $docs ) {
	$entries = array();
	$iterator = new RecursiveIteratorIterator(
		new RecursiveDirectoryIterator( $docs, FilesystemIterator::SKIP_DOTS )
	);
	foreach ( $iterator as $file ) {
		if ( ! $file->isFile() || 'md' !== strtolower( $file->getExtension() ) ) {
			continue;
		}
		$relative = ltrim( str_replace( '\\', '/', substr( $file->getPathname(), strlen( $docs ) ) ), '/' );
		if ( str_starts_with( $relative, 'assets/' ) ) {
			continue;
		}
		$entries[ $relative ] = array(
			'relative' => $relative,
			'title'    => docs_cleanup_markdown_title( $file->getPathname() ),
			'order'    => docs_cleanup_markdown_order( $file->getPathname() ),
			'html'     => docs_cleanup_markdown_html_path( $relative ),
		);
	}

	$children = array();
	foreach ( $entries as $relative => $entry ) {
		if ( 'index.md' === $relative ) {
			continue;
		}
		$folder = dirname( $relative );
		$folder = ( '.' === $folder ) ? '' : $folder;
		if ( 'index.md' === basename( $relative ) ) {
			$folder = dirname( $folder );
			$folder = ( '.' === $folder ) ? '' : $folder;
		}
		$children[ $folder ][] = $relative;
	}
	foreach ( $children as &$group ) {
		usort(
			$group,
			static function ( $a, $b ) use ( $entries ) {
				$order = $entries[ $a ]['order'] <=> $entries[ $b ]['order'];
				return 0 !== $order ? $order : strcasecmp( $entries[ $a ]['title'], $entries[ $b ]['title'] );
			}
		);
	}
	unset( $group );

	$ordered = array();
	if ( isset( $entries['index.md'] ) ) {
		$entry           = $entries['index.md'];
		$entry['crumbs'] = array();
		$ordered[]       = $entry;
	}
	$walk = static function ( $folder ) use ( &$walk, &$ordered, $children, $entries ) {
		if ( empty( $children[ $folder ] ) ) {
			return;
		}
		foreach ( $children[ $folder ] as $relative ) {
			$entry           = $entries[ $relative ];
			$entry['crumbs'] = docs_cleanup_crumbs( $relative, $entries );
			$ordered[]       = $entry;
			if ( 'index.md' === basename( $relative ) ) {
				$child_folder = dirname( $relative );
				$walk( '.' === $child_folder ? '' : $child_folder );
			}
		}
	};
	$walk( '' );
	return $ordered;
}

function docs_cleanup_parent_markdown( $relative ) {
	if ( 'index.md' === $relative ) {
		return '';
	}
	if ( 'index.md' === basename( $relative ) ) {
		$parent_dir = dirname( dirname( $relative ) );
		return ( '.' === $parent_dir ) ? 'index.md' : $parent_dir . '/index.md';
	}
	$dir = dirname( $relative );
	return ( '.' === $dir ) ? 'index.md' : $dir . '/index.md';
}

function docs_cleanup_markdown_html_path( $relative ) {
	if ( 'index.md' === $relative ) {
		return 'index.html';
	}
	if ( str_ends_with( $relative, '/index.md' ) ) {
		return substr( $relative, 0, -strlen( 'index.md' ) ) . 'index.html';
	}
	return preg_replace( '/\.md$/', '/index.html', $relative );
}

function docs_cleanup_markdown_order( $absolute ) {
	$raw = (string) file_get_contents( $absolute );
	if ( preg_match( '/^order:\s*(\d+)/m', $raw, $match ) ) {
		return (int) $match[1];
	}
	return 0;
}

function docs_cleanup_crumbs( $relative, $entries ) {
	$crumbs = array();
	$parent = docs_cleanup_parent_markdown( $relative );
	while ( '' !== $parent && isset( $entries[ $parent ] ) ) {
		array_unshift(
			$crumbs,
			array(
				'title' => $entries[ $parent ]['title'],
				'html'  => $entries[ $parent ]['html'],
			)
		);
		if ( 'index.md' === $parent ) {
			break;
		}
		$parent = docs_cleanup_parent_markdown( $parent );
	}
	return $crumbs;
}

function docs_cleanup_section_by_type( $type ) {
	foreach ( docs_cleanup_sections() as $section ) {
		if ( $type === $section['type'] ) {
			return $section;
		}
	}
	return null;
}

function docs_cleanup_relative_section_href( $relative_html, $section_path ) {
	$relative_html = str_replace( '\\', '/', $relative_html );
	$depth         = substr_count( $relative_html, '/' );
	$root          = 0 === $depth ? '' : str_repeat( '../', $depth );
	if ( '' === $section_path ) {
		return '' === $root ? 'index.html' : $root . 'index.html';
	}
	return $root . $section_path . '/index.html';
}

/**
 * Rewrite Docs/Templates header links from docs-site.json to relative URLs.
 *
 * Template parts keep root-relative fallbacks because functions.php does not
 * run during the static export. This pass makes those links work under a
 * GitHub Pages subpath and when a host project uses different section paths.
 *
 * @param string $site Site export directory.
 */
function docs_cleanup_rewrite_header_section_links( $site ) {
	$labels = array(
		'docs' => 'Docs',
		'blog' => 'Templates',
	);
	$iterator = new RecursiveIteratorIterator(
		new RecursiveDirectoryIterator( $site, FilesystemIterator::SKIP_DOTS )
	);
	foreach ( $iterator as $item ) {
		if ( ! $item->isFile() || 'html' !== strtolower( $item->getExtension() ) ) {
			continue;
		}
		$path = $item->getPathname();
		$html = file_get_contents( $path );
		if ( false === strpos( $html, 'docs-section-link' ) ) {
			continue;
		}
		$relative = substr( $path, strlen( $site ) + 1 );
		foreach ( $labels as $type => $label ) {
			$section = docs_cleanup_section_by_type( $type );
			$pattern = '#<a class="docs-section-link"(?: data-docs-section="' . preg_quote( $type, '#' ) . '")? href="[^"]*">' . preg_quote( $label, '#' ) . '</a>#';
			if ( ! $section ) {
				$html = preg_replace( $pattern, '', $html );
				continue;
			}
			$href = htmlspecialchars( docs_cleanup_relative_section_href( $relative, $section['path'] ), ENT_QUOTES );
			$link = '<a class="docs-section-link" data-docs-section="' . htmlspecialchars( $type, ENT_QUOTES ) . '" href="' . $href . '">' . htmlspecialchars( $label, ENT_QUOTES ) . '</a>';
			$html = preg_replace( $pattern, $link, $html, 1 );
		}
		file_put_contents( $path, $html );
	}
}

function docs_cleanup_rewrite_header_edit_links( $site ) {
	$iterator = new RecursiveIteratorIterator(
		new RecursiveDirectoryIterator( $site, FilesystemIterator::SKIP_DOTS )
	);
	foreach ( $iterator as $item ) {
		if ( ! $item->isFile() || 'html' !== strtolower( $item->getExtension() ) ) {
			continue;
		}
		$path     = $item->getPathname();
		$html     = file_get_contents( $path );
		$relative = substr( $path, strlen( $site ) + 1 );
		$markdown = docs_cleanup_html_to_markdown_path( $relative );
		if ( '' === $markdown || false === strpos( $html, 'docs-edit-docs' ) ) {
			continue;
		}
		$href = htmlspecialchars( docs_cleanup_edit_url( $markdown ), ENT_QUOTES );
		$html = preg_replace(
			'#(<a class="docs-edit-docs" href=")[^"]+(">)[^<]*(</a>)#',
			'$1' . $href . '$2Edit this page$3',
			$html,
			1
		);
		file_put_contents( $path, $html );
	}
}

function docs_cleanup_inject_edit_links( $site ) {
	$iterator = new RecursiveIteratorIterator(
		new RecursiveDirectoryIterator( $site, FilesystemIterator::SKIP_DOTS )
	);
	foreach ( $iterator as $item ) {
		if ( ! $item->isFile() || 'html' !== strtolower( $item->getExtension() ) ) {
			continue;
		}
		$path = $item->getPathname();
		$html = file_get_contents( $path );
		if ( false !== strpos( $html, 'class="docs-edit-link"' ) ) {
			continue;
		}
		$relative = substr( $path, strlen( $site ) + 1 );
		$markdown = docs_cleanup_html_to_markdown_path( $relative );
		if ( '' === $markdown || false === strpos( $html, 'wp-block-post-content' ) ) {
			continue;
		}
		$link = '<p class="docs-edit-link"><a href="' . htmlspecialchars( docs_cleanup_edit_url( $markdown ), ENT_QUOTES ) . '">Edit this page</a></p>';
		if ( false !== strpos( $html, '</main>' ) ) {
			$html = preg_replace( '#</main>#', $link . '</main>', $html, 1 );
		} else {
			$html = str_replace( '</body>', $link . '</body>', $html );
		}
		file_put_contents( $path, $html );
	}
}

function docs_cleanup_inject_nav( $site ) {
	$iterator = new RecursiveIteratorIterator(
		new RecursiveDirectoryIterator( $site, FilesystemIterator::SKIP_DOTS )
	);
	foreach ( $iterator as $item ) {
		if ( ! $item->isFile() || 'html' !== strtolower( $item->getExtension() ) ) {
			continue;
		}
		$path = $item->getPathname();
		$html = file_get_contents( $path );
		if ( false === strpos( $html, 'docs-sidebar' ) || false !== strpos( $html, 'assets/nav.js' ) ) {
			continue;
		}
		$relative = substr( $path, strlen( $site ) + 1 );
		$depth    = substr_count( str_replace( '\\', '/', $relative ), '/' );
		$root     = 0 === $depth ? './' : str_repeat( '../', $depth );
		$tag      = '<script src="' . $root . 'wp-content/themes/playground-docs/assets/nav.js" defer></script>' . "\n";
		$html     = str_replace( '</body>', $tag . '</body>', $html );
		file_put_contents( $path, $html );
	}
}

/**
 * Mark the main content region for Pagefind.
 *
 * Templates omit data-pagefind-body so the block editor can validate the
 * group markup. The static export adds the attribute back before indexing.
 *
 * @param string $site Site export directory.
 */
function docs_cleanup_mark_pagefind_body( $site ) {
	$iterator = new RecursiveIteratorIterator(
		new RecursiveDirectoryIterator( $site, FilesystemIterator::SKIP_DOTS )
	);
	foreach ( $iterator as $item ) {
		if ( ! $item->isFile() || 'html' !== strtolower( $item->getExtension() ) ) {
			continue;
		}
		$path = $item->getPathname();
		$html = file_get_contents( $path );
		if ( false !== strpos( $html, 'data-pagefind-body' ) ) {
			continue;
		}
		$updated = preg_replace( '/<main\b(?![^>]*data-pagefind-body)/', '<main data-pagefind-body', $html, 1 );
		if ( is_string( $updated ) && $updated !== $html ) {
			file_put_contents( $path, $updated );
		}
	}
}

function docs_cleanup_inject_search( $site ) {
	$iterator = new RecursiveIteratorIterator(
		new RecursiveDirectoryIterator( $site, FilesystemIterator::SKIP_DOTS )
	);
	foreach ( $iterator as $item ) {
		if ( ! $item->isFile() || 'html' !== strtolower( $item->getExtension() ) ) {
			continue;
		}
		$path = $item->getPathname();
		$html = file_get_contents( $path );
		if ( false === strpos( $html, 'data-docs-search-open' ) || false !== strpos( $html, 'assets/search.js' ) ) {
			continue;
		}
		$relative = substr( $path, strlen( $site ) + 1 );
		$depth    = substr_count( str_replace( '\\', '/', $relative ), '/' );
		$root     = 0 === $depth ? './' : str_repeat( '../', $depth );
		$tags     = '<script src="' . $root . 'wp-content/themes/playground-docs/assets/search.js" data-pagefind-root="' . $root . '" defer></script>' . "\n"
			. '<script src="' . $root . 'wp-content/themes/playground-docs/assets/nav.js" defer></script>' . "\n";
		$html = str_replace( '</body>', $tags . '</body>', $html );
		file_put_contents( $path, $html );
	}
}

/**
 * Copy each Markdown page next to its HTML and write llms.txt.
 *
 * The index shape follows the public llms.txt idea used by DocsPress
 * theme/inc/llms.php (GPL-2.0-or-later). This function writes static files
 * and does not copy that theme code.
 *
 * @param string $site Site export directory.
 * @param string $docs Markdown source directory.
 */
function docs_cleanup_write_markdown_copies( $site ) {
	$config = docs_cleanup_config();
	$title  = ! empty( $config['siteTitle'] ) ? $config['siteTitle'] : 'Lumen Desk';
	$lines  = array(
		'# ' . $title,
		'',
		'> Fictional documentation published from Markdown.',
		'',
		'## Documentation',
		'',
	);

	foreach ( docs_cleanup_sections() as $section ) {
		$docs = $section['root'];
		if ( ! is_dir( $docs ) ) {
			continue;
		}
		$pages = array();
		$iterator = new RecursiveIteratorIterator(
			new RecursiveDirectoryIterator( $docs, FilesystemIterator::SKIP_DOTS )
		);
		foreach ( $iterator as $file ) {
			if ( ! $file->isFile() || 'md' !== strtolower( $file->getExtension() ) ) {
				continue;
			}
			$relative = ltrim( str_replace( '\\', '/', substr( $file->getPathname(), strlen( $docs ) ) ), '/' );
			if ( str_starts_with( $relative, 'assets/' ) ) {
				continue;
			}
			$pages[] = $relative;
		}
		sort( $pages );

		foreach ( $pages as $relative ) {
			$target = docs_cleanup_markdown_export_path( $relative );
			if ( '' !== $section['path'] ) {
				$target = $section['path'] . '/' . $target;
			}
			$dest = $site . '/' . $target;
			wp_mkdir_p_fallback( dirname( $dest ) );
			copy( $docs . '/' . $relative, $dest );
			$page_title = docs_cleanup_markdown_title( $docs . '/' . $relative );
			$lines[]    = '- [' . $page_title . '](' . $target . ')';
		}
	}

	file_put_contents( $site . '/llms.txt', implode( "\n", $lines ) . "\n" );
}

/**
 * HTML export path for a Markdown source file, with the copy named index.md
 * beside that HTML file.
 *
 * @param string $relative Source path under docs/.
 * @return string Export path.
 */
function docs_cleanup_markdown_export_path( $relative ) {
	if ( 'index.md' === $relative ) {
		return 'index.md';
	}
	if ( str_ends_with( $relative, '/index.md' ) ) {
		return $relative;
	}
	return preg_replace( '/\.md$/', '/index.md', $relative );
}

/**
 * Frontmatter title, or the filename.
 *
 * @param string $absolute Markdown file.
 * @return string
 */
function docs_cleanup_markdown_title( $absolute ) {
	$raw = (string) file_get_contents( $absolute );
	if ( preg_match( '/^title:\s*(.+)$/m', $raw, $match ) ) {
		return trim( $match[1], " \t\"'" );
	}
	return basename( $absolute, '.md' );
}

function docs_cleanup_copy_dir( $src, $dst ) {
	wp_mkdir_p_fallback( $dst );
	$items = new RecursiveIteratorIterator(
		new RecursiveDirectoryIterator( $src, FilesystemIterator::SKIP_DOTS ),
		RecursiveIteratorIterator::SELF_FIRST
	);
	foreach ( $items as $item ) {
		$target = $dst . '/' . substr( $item->getPathname(), strlen( $src ) + 1 );
		if ( $item->isDir() ) {
			wp_mkdir_p_fallback( $target );
		} else {
			wp_mkdir_p_fallback( dirname( $target ) );
			copy( $item->getPathname(), $target );
		}
	}
}

function wp_mkdir_p_fallback( $dir ) {
	if ( ! is_dir( $dir ) ) {
		mkdir( $dir, 0777, true );
	}
}

/**
 * StillPress rewrites a plugin directory URL to index.html. Code Block Pro
 * loads fonts from pluginUrl, so that URL must stay a directory.
 *
 * @param string $site Export directory.
 */
function docs_cleanup_fix_code_block_pro_plugin_url( $site ) {
	$iterator = new RecursiveIteratorIterator(
		new RecursiveDirectoryIterator( $site, FilesystemIterator::SKIP_DOTS )
	);
	foreach ( $iterator as $item ) {
		if ( ! $item->isFile() || 'html' !== strtolower( $item->getExtension() ) ) {
			continue;
		}
		$path     = $item->getPathname();
		$original = file_get_contents( $path );
		$updated  = str_replace(
			array(
				'wp-content/plugins/code-block-pro/index.html',
				'wp-content\\/plugins\\/code-block-pro\\/index.html',
			),
			array(
				'wp-content/plugins/code-block-pro/',
				'wp-content\\/plugins\\/code-block-pro\\/',
			),
			$original
		);
		if ( $updated !== $original ) {
			file_put_contents( $path, $updated );
		}
	}
}

function docs_cleanup_rmdir( $dir ) {
	$items = new RecursiveIteratorIterator(
		new RecursiveDirectoryIterator( $dir, FilesystemIterator::SKIP_DOTS ),
		RecursiveIteratorIterator::CHILD_FIRST
	);
	foreach ( $items as $item ) {
		$item->isDir() ? rmdir( $item->getPathname() ) : unlink( $item->getPathname() );
	}
	rmdir( $dir );
}
