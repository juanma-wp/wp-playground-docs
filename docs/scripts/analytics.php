<?php
/**
 * Optional analytics snippet for the published static HTML.
 *
 * Reads docs-site.json field "analytics": a repository path, relative to the
 * repo root, of an HTML snippet file. Missing or empty means disabled.
 * The snippet contents are inserted as-is and are not parsed.
 */

/**
 * Load docs-site.json.
 *
 * @param string|null $config_path Optional config path.
 * @return array<string,mixed>
 */
function docs_analytics_config( $config_path = null ) {
	if ( null === $config_path || '' === $config_path ) {
		$config_path = getenv( 'DOCS_SITE_CONFIG' ) ?: ( dirname( __DIR__ ) . '/docs-site.json' );
	}
	if ( ! is_readable( $config_path ) ) {
		docs_analytics_fail( "Could not read {$config_path}" );
	}
	$config = json_decode( (string) file_get_contents( $config_path ), true );
	if ( ! is_array( $config ) ) {
		docs_analytics_fail( "Could not read {$config_path}" );
	}
	return $config;
}

/**
 * Print a clear error and exit.
 *
 * @param string $message Error text.
 */
function docs_analytics_fail( $message ) {
	fwrite( STDERR, $message . "\n" );
	exit( 1 );
}

/**
 * Repository root that analytics paths are relative to.
 *
 * @return string
 */
function docs_analytics_host() {
	return dirname( __DIR__, 2 );
}

/**
 * Load the optional analytics snippet.
 *
 * @param array<string,mixed> $config Site config.
 * @return string|null Snippet HTML, or null when disabled.
 */
function docs_analytics_snippet( array $config ) {
	if ( ! array_key_exists( 'analytics', $config ) ) {
		return null;
	}
	$value = $config['analytics'];
	if ( null === $value ) {
		return null;
	}
	if ( ! is_string( $value ) ) {
		docs_analytics_fail( 'Invalid analytics value in docs-site.json: expected a repository path to an HTML snippet file.' );
	}
	$value = trim( $value );
	if ( '' === $value ) {
		return null;
	}
	if ( str_starts_with( $value, '/' ) || preg_match( '#(^|/)\.\.(/|$)#', $value ) ) {
		docs_analytics_fail( 'Invalid analytics value in docs-site.json: "' . $value . '". Use a repository path such as "docs/analytics.html".' );
	}

	$path = docs_analytics_host() . '/' . $value;
	if ( ! is_readable( $path ) || ! is_file( $path ) ) {
		docs_analytics_fail( 'Analytics snippet file is missing: ' . $value );
	}
	$snippet = (string) file_get_contents( $path );
	if ( '' === trim( $snippet ) ) {
		docs_analytics_fail( 'Analytics snippet file is empty: ' . $value );
	}
	return $snippet;
}

/**
 * Inject the analytics snippet into published HTML pages.
 *
 * Also points each page canonical at the directory URL so /docs/x/ and
 * /docs/x/index.html count as one readable path. Does nothing when the
 * field is missing or empty.
 *
 * @param string      $site        Export directory.
 * @param string|null $config_path Optional config path.
 * @return int Number of pages updated.
 */
function docs_analytics_inject_site( $site, $config_path = null ) {
	$snippet = docs_analytics_snippet( docs_analytics_config( $config_path ) );
	if ( null === $snippet ) {
		return 0;
	}

	$site    = rtrim( $site, '/' );
	$updated = 0;
	$iterator = new RecursiveIteratorIterator(
		new RecursiveDirectoryIterator( $site, FilesystemIterator::SKIP_DOTS )
	);
	foreach ( $iterator as $item ) {
		if ( ! $item->isFile() || 'html' !== strtolower( $item->getExtension() ) ) {
			continue;
		}
		$path     = $item->getPathname();
		$relative = str_replace( '\\', '/', substr( $path, strlen( $site ) + 1 ) );
		if ( ! docs_analytics_is_public_page( $relative ) ) {
			continue;
		}
		$html = file_get_contents( $path );
		if ( false === $html || false === strpos( $html, '</head>' ) || false === strpos( $html, '</body>' ) ) {
			continue;
		}
		$next = docs_analytics_normalize_canonical( $html );
		if ( false === strpos( $next, $snippet ) ) {
			$next = preg_replace( '#</head>#i', $snippet . "\n</head>", $next, 1 );
		}
		if ( is_string( $next ) && $next !== $html ) {
			file_put_contents( $path, $next );
			++$updated;
		}
	}
	return $updated;
}

/**
 * Whether an exported HTML file is a public page.
 *
 * @param string $relative Path under the export directory.
 * @return bool
 */
function docs_analytics_is_public_page( $relative ) {
	foreach ( array( 'wp-content/', 'wp-includes/', 'pagefind/', 'wp-admin/' ) as $prefix ) {
		if ( str_starts_with( $relative, $prefix ) ) {
			return false;
		}
	}
	return true;
}

/**
 * Make the canonical URL a directory path.
 *
 * StillPress rewrites WordPress canonical links to href="index.html", which
 * would record /index.html instead of /. A relative "./" canonical keeps
 * /docs/x/ and /docs/x/index.html on the same readable path.
 *
 * @param string $html Page HTML.
 * @return string
 */
function docs_analytics_normalize_canonical( $html ) {
	$replacement = '<link rel="canonical" href="./" />';
	if ( preg_match( '#<link\s[^>]*rel=["\']canonical["\'][^>]*>#i', $html ) ) {
		$updated = preg_replace( '#<link\s[^>]*rel=["\']canonical["\'][^>]*>#i', $replacement, $html, 1 );
		return is_string( $updated ) ? $updated : $html;
	}
	if ( false !== stripos( $html, '</head>' ) ) {
		return preg_replace( '#</head>#i', $replacement . "\n</head>", $html, 1 );
	}
	return $html;
}

if ( isset( $argv[0] ) && realpath( (string) $argv[0] ) === realpath( __FILE__ ) ) {
	$command = $argv[1] ?? '';
	if ( 'validate' === $command ) {
		docs_analytics_snippet( docs_analytics_config( $argv[2] ?? null ) );
		exit( 0 );
	}
	if ( 'inject' === $command ) {
		if ( empty( $argv[2] ) ) {
			docs_analytics_fail( 'Usage: php analytics.php inject <site-dir> [docs-site.json]' );
		}
		docs_analytics_inject_site( $argv[2], $argv[3] ?? null );
		exit( 0 );
	}
	docs_analytics_fail( 'Usage: php analytics.php validate [docs-site.json] | inject <site-dir> [docs-site.json]' );
}
