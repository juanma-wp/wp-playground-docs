<?php
/**
 * Optional GoatCounter visit statistics for the published static HTML.
 *
 * Reads docs-site.json field "goatcounter". Missing or empty means disabled.
 * A site code such as "mysite" maps to https://mysite.goatcounter.com/count.
 * A full https URL is used for a self-hosted instance.
 */

/**
 * Load docs-site.json.
 *
 * @param string|null $config_path Optional config path.
 * @return array<string,mixed>
 */
function docs_goatcounter_config( $config_path = null ) {
	if ( null === $config_path || '' === $config_path ) {
		$config_path = getenv( 'DOCS_SITE_CONFIG' ) ?: ( dirname( __DIR__ ) . '/docs-site.json' );
	}
	if ( ! is_readable( $config_path ) ) {
		docs_goatcounter_fail( "Could not read {$config_path}" );
	}
	$config = json_decode( (string) file_get_contents( $config_path ), true );
	if ( ! is_array( $config ) ) {
		docs_goatcounter_fail( "Could not read {$config_path}" );
	}
	return $config;
}

/**
 * Print a clear error and exit.
 *
 * @param string $message Error text.
 */
function docs_goatcounter_fail( $message ) {
	fwrite( STDERR, $message . "\n" );
	exit( 1 );
}

/**
 * Resolve the optional goatcounter field.
 *
 * @param array<string,mixed> $config Site config.
 * @return array{endpoint:string,script:string}|null Settings, or null when disabled.
 */
function docs_goatcounter_resolve( array $config ) {
	if ( ! array_key_exists( 'goatcounter', $config ) ) {
		return null;
	}
	$value = $config['goatcounter'];
	if ( null === $value ) {
		return null;
	}
	if ( ! is_string( $value ) ) {
		docs_goatcounter_fail( 'Invalid goatcounter value in docs-site.json: expected a site code or an https URL.' );
	}
	$value = trim( $value );
	if ( '' === $value ) {
		return null;
	}

	if ( docs_goatcounter_is_site_code( $value ) ) {
		$code = strtolower( $value );
		return array(
			'endpoint' => 'https://' . $code . '.goatcounter.com/count',
			'script'   => 'https://gc.zgo.at/count.js',
		);
	}

	if ( preg_match( '#^https://#i', $value ) ) {
		return docs_goatcounter_resolve_url( $value );
	}

	docs_goatcounter_fail(
		'Invalid goatcounter value in docs-site.json: "' . $value . '". Use a site code such as "mysite", or an https URL such as "https://stats.example.com/count".'
	);
}

/**
 * Whether a value is a GoatCounter site code.
 *
 * @param string $value Config value.
 * @return bool
 */
function docs_goatcounter_is_site_code( $value ) {
	return (bool) preg_match( '/^[A-Za-z0-9](?:[A-Za-z0-9-]{0,61}[A-Za-z0-9])?$/', $value );
}

/**
 * Resolve a full https GoatCounter URL.
 *
 * @param string $value Config URL.
 * @return array{endpoint:string,script:string}
 */
function docs_goatcounter_resolve_url( $value ) {
	$parts = parse_url( $value );
	if ( ! is_array( $parts ) || empty( $parts['scheme'] ) || empty( $parts['host'] ) ) {
		docs_goatcounter_fail(
			'Invalid goatcounter value in docs-site.json: "' . $value . '". Use a site code such as "mysite", or an https URL such as "https://stats.example.com/count".'
		);
	}
	if ( 'https' !== strtolower( (string) $parts['scheme'] ) ) {
		docs_goatcounter_fail(
			'Invalid goatcounter value in docs-site.json: "' . $value . '". The URL must use https.'
		);
	}
	if ( isset( $parts['user'] ) || isset( $parts['pass'] ) || isset( $parts['query'] ) || isset( $parts['fragment'] ) ) {
		docs_goatcounter_fail(
			'Invalid goatcounter value in docs-site.json: "' . $value . '". Use an https URL without credentials, a query, or a fragment.'
		);
	}

	$host = strtolower( (string) $parts['host'] );
	$port = isset( $parts['port'] ) ? ':' . (int) $parts['port'] : '';
	$path = isset( $parts['path'] ) ? (string) $parts['path'] : '';
	$path = '/' . trim( $path, '/' );
	if ( '/' === $path ) {
		$path = '/count';
	}
	if ( ! preg_match( '#/count$#', $path ) ) {
		docs_goatcounter_fail(
			'Invalid goatcounter value in docs-site.json: "' . $value . '". The URL path must be /count, or omit the path.'
		);
	}

	$origin   = 'https://' . $host . $port;
	$endpoint = $origin . $path;
	$script   = $origin . substr( $path, 0, -strlen( 'count' ) ) . 'count.js';

	if ( preg_match( '/^[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?\.goatcounter\.com$/', $host ) && '/count' === $path && '' === $port ) {
		$script = 'https://gc.zgo.at/count.js';
	}

	return array(
		'endpoint' => $endpoint,
		'script'   => $script,
	);
}

/**
 * HTML script tag for the resolved GoatCounter settings.
 *
 * @param array{endpoint:string,script:string} $resolved Resolved settings.
 * @return string
 */
function docs_goatcounter_script_tag( array $resolved ) {
	return '<script data-goatcounter="' . htmlspecialchars( $resolved['endpoint'], ENT_QUOTES ) . '" async src="' . htmlspecialchars( $resolved['script'], ENT_QUOTES ) . '"></script>';
}

/**
 * Inject GoatCounter into published HTML pages.
 *
 * Also points each page canonical at the directory URL so /docs/x/ and
 * /docs/x/index.html count as one readable path. Does nothing when the
 * field is missing or empty.
 *
 * @param string      $site        Export directory.
 * @param string|null $config_path Optional config path.
 * @return int Number of pages updated.
 */
function docs_goatcounter_inject_site( $site, $config_path = null ) {
	$resolved = docs_goatcounter_resolve( docs_goatcounter_config( $config_path ) );
	if ( null === $resolved ) {
		return 0;
	}

	$site = rtrim( $site, '/' );
	$tag  = docs_goatcounter_script_tag( $resolved );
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
		if ( ! docs_goatcounter_is_public_page( $relative ) ) {
			continue;
		}
		$html = file_get_contents( $path );
		if ( false === $html || false === strpos( $html, '</body>' ) ) {
			continue;
		}
		$next = docs_goatcounter_normalize_canonical( $html );
		if ( false === strpos( $next, 'data-goatcounter=' ) ) {
			$next = str_replace( '</body>', $tag . "\n</body>", $next );
		}
		if ( $next !== $html ) {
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
function docs_goatcounter_is_public_page( $relative ) {
	foreach ( array( 'wp-content/', 'wp-includes/', 'pagefind/', 'wp-admin/' ) as $prefix ) {
		if ( str_starts_with( $relative, $prefix ) ) {
			return false;
		}
	}
	return true;
}

/**
 * Make the canonical URL a directory path count.js can use.
 *
 * StillPress rewrites WordPress canonical links to href="index.html", which
 * would record /index.html instead of /. A relative "./" canonical keeps
 * /docs/x/ and /docs/x/index.html on the same readable path.
 *
 * @param string $html Page HTML.
 * @return string
 */
function docs_goatcounter_normalize_canonical( $html ) {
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
		docs_goatcounter_resolve( docs_goatcounter_config( $argv[2] ?? null ) );
		exit( 0 );
	}
	if ( 'inject' === $command ) {
		if ( empty( $argv[2] ) ) {
			docs_goatcounter_fail( 'Usage: php goatcounter.php inject <site-dir> [docs-site.json]' );
		}
		docs_goatcounter_inject_site( $argv[2], $argv[3] ?? null );
		exit( 0 );
	}
	docs_goatcounter_fail( 'Usage: php goatcounter.php validate [docs-site.json] | inject <site-dir> [docs-site.json]' );
}
