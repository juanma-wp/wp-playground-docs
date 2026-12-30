<?php
/**
 * Check that Playground scope rewriting stays stable across nested blocks.
 */

define( 'ABSPATH', sys_get_temp_dir() . '/' );

$GLOBALS['docs_scope_test_home'] = 'https://wpsandbox.wordpress.net/scope:eooy-krwy-jpkg/';

function home_url( $path = '' ) {
	$home = $GLOBALS['docs_scope_test_home'];
	if ( '' === $path || '/' === $path ) {
		return $home;
	}
	return untrailingslashit( $home ) . '/' . ltrim( $path, '/' );
}

function wp_parse_url( $url, $component = -1 ) {
	return parse_url( $url, $component );
}

function untrailingslashit( $value ) {
	return rtrim( (string) $value, '/\\' );
}

function add_filter() {}
function add_action() {}

$theme = isset( $argv[1] ) ? $argv[1] : dirname( __DIR__ ) . '/marketing/theme/functions.php';
require $theme;

function docs_scope_test_fail( $message ) {
	fwrite( STDERR, $message . "\n" );
	exit( 1 );
}

function docs_scope_test_assert( $expected, $actual, $label ) {
	if ( $expected !== $actual ) {
		docs_scope_test_fail( $label . "\nexpected: " . $expected . "\nactual:   " . $actual );
	}
}

$html = '<a href="/docs/quickstart/">Quickstart</a> <a href="/">Home</a> <img src="/docs-assets/logo.svg"> <a href="https://wpsandbox.wordpress.net/docs/quickstart/">read the quickstart</a> <a href="https://playground.wordpress.net/">Playground</a> <a href="//cdn.example/app.js">CDN</a>';

$once = playground_docs_scope_root_relative_urls( $html );
$twice = playground_docs_scope_root_relative_urls( $once );
$thrice = playground_docs_scope_root_relative_urls( $twice );

$expected = '<a href="/scope:eooy-krwy-jpkg/docs/quickstart/">Quickstart</a> <a href="/scope:eooy-krwy-jpkg/">Home</a> <img src="/scope:eooy-krwy-jpkg/docs-assets/logo.svg"> <a href="https://wpsandbox.wordpress.net/scope:eooy-krwy-jpkg/docs/quickstart/">read the quickstart</a> <a href="https://playground.wordpress.net/">Playground</a> <a href="//cdn.example/app.js">CDN</a>';

docs_scope_test_assert( $expected, $once, 'First rewrite should scope internal links once' );
docs_scope_test_assert( $expected, $twice, 'Second rewrite should leave scoped links unchanged' );
docs_scope_test_assert( $expected, $thrice, 'Third rewrite should leave scoped links unchanged' );

$repeated = '<a href="/scope:eooy-krwy-jpkg/scope:eooy-krwy-jpkg/scope:eooy-krwy-jpkg/docs/quickstart/">Quickstart</a>';
docs_scope_test_assert(
	'<a href="/scope:eooy-krwy-jpkg/docs/quickstart/">Quickstart</a>',
	playground_docs_scope_root_relative_urls( $repeated ),
	'Repeated scope prefixes should collapse to one'
);

$GLOBALS['docs_scope_test_home'] = 'https://example.test/';
docs_scope_test_assert( $html, playground_docs_scope_root_relative_urls( $html ), 'Unscoped sites should keep original URLs' );

echo "Playground scope URL checks passed.\n";
