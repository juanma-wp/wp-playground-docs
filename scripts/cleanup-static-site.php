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

docs_cleanup_inject_search( $site );
docs_cleanup_inject_nav( $site );
docs_cleanup_inject_edit_links( $site );

$assets_src = dirname( __DIR__ ) . '/docs/assets';
$assets_dst = $site . '/docs-assets';
if ( is_dir( $assets_src ) ) {
	docs_cleanup_copy_dir( $assets_src, $assets_dst );
}

echo "Removed {$removed} source/runtime files; rewrote {$rewritten} text files.\n";

function docs_cleanup_edit_url( $markdown_path ) {
	$repo      = 'juanma-wp/wp-playground-docs';
	$blueprint = 'https://raw.githubusercontent.com/' . $repo . '/main/blueprints/edit.json';
	$params    = array(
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

function docs_cleanup_html_to_markdown_path( $relative_html ) {
	$relative_html = str_replace( '\\', '/', $relative_html );
	if ( 'index.html' === $relative_html ) {
		return 'index.md';
	}
	if ( str_ends_with( $relative_html, '/index.html' ) ) {
		$dir = substr( $relative_html, 0, -strlen( '/index.html' ) );
		$as_index = $dir . '/index.md';
		$as_file  = $dir . '.md';
		$docs     = dirname( __DIR__ ) . '/docs/';
		if ( is_readable( $docs . $as_file ) ) {
			return $as_file;
		}
		if ( is_readable( $docs . $as_index ) ) {
			return $as_index;
		}
	}
	return '';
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
		if ( false === strpos( $html, 'id="docs-search"' ) || false !== strpos( $html, 'pagefind/pagefind-ui.js' ) ) {
			continue;
		}
		$relative = substr( $path, strlen( $site ) + 1 );
		$depth    = substr_count( str_replace( '\\', '/', $relative ), '/' );
		$root     = 0 === $depth ? './' : str_repeat( '../', $depth );
		$tags     = '<link rel="stylesheet" href="' . $root . 'pagefind/pagefind-ui.css">' . "\n"
			. '<script src="' . $root . 'pagefind/pagefind-ui.js" defer></script>' . "\n"
			. '<script src="' . $root . 'wp-content/themes/playground-docs/assets/search.js" defer></script>' . "\n"
			. '<script src="' . $root . 'wp-content/themes/playground-docs/assets/nav.js" defer></script>' . "\n";
		$html = str_replace( '</body>', $tags . '</body>', $html );
		file_put_contents( $path, $html );
	}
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
