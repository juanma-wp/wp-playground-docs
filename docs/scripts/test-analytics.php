<?php
/**
 * Check optional analytics snippet injection and isolation.
 *
 * Usage: php test-analytics.php [exported-site-dir]
 */

$kit  = dirname( __DIR__ );
$host = dirname( $kit );
require_once __DIR__ . '/analytics.php';

$failed = 0;
$marker = '<!-- docs-analytics-test -->';
$snippet = $marker . "\n" . '<script src="https://example.test/analytics.js" defer></script>';

function docs_analytics_test_fail( $message ) {
	global $failed;
	++$failed;
	fwrite( STDERR, $message . "\n" );
}

function docs_analytics_test_run( $args ) {
	$cmd = 'php';
	foreach ( $args as $arg ) {
		$cmd .= ' ' . escapeshellarg( $arg );
	}
	$output = array();
	$code   = 0;
	exec( $cmd . ' 2>&1', $output, $code );
	return array( $code, implode( "\n", $output ) );
}

function docs_analytics_public_pages( $site ) {
	$pages    = array();
	$iterator = new RecursiveIteratorIterator(
		new RecursiveDirectoryIterator( $site, FilesystemIterator::SKIP_DOTS )
	);
	foreach ( $iterator as $item ) {
		if ( ! $item->isFile() || 'html' !== strtolower( $item->getExtension() ) ) {
			continue;
		}
		$relative = str_replace( '\\', '/', substr( $item->getPathname(), strlen( rtrim( $site, '/' ) ) + 1 ) );
		if ( ! docs_analytics_is_public_page( $relative ) ) {
			continue;
		}
		$html = (string) file_get_contents( $item->getPathname() );
		if ( false === strpos( $html, '</body>' ) ) {
			continue;
		}
		$pages[ $relative ] = $html;
	}
	return $pages;
}

function docs_analytics_copy_dir( $src, $dst ) {
	$src      = rtrim( $src, '/' );
	$iterator = new RecursiveIteratorIterator(
		new RecursiveDirectoryIterator( $src, FilesystemIterator::SKIP_DOTS ),
		RecursiveIteratorIterator::SELF_FIRST
	);
	foreach ( $iterator as $item ) {
		$target = $dst . '/' . substr( $item->getPathname(), strlen( $src ) + 1 );
		if ( $item->isDir() ) {
			if ( ! is_dir( $target ) ) {
				mkdir( $target, 0777, true );
			}
		} else {
			$parent = dirname( $target );
			if ( ! is_dir( $parent ) ) {
				mkdir( $parent, 0777, true );
			}
			copy( $item->getPathname(), $target );
		}
	}
}

function docs_analytics_rmdir( $dir ) {
	if ( ! is_dir( $dir ) ) {
		return;
	}
	$iterator = new RecursiveIteratorIterator(
		new RecursiveDirectoryIterator( $dir, FilesystemIterator::SKIP_DOTS ),
		RecursiveIteratorIterator::CHILD_FIRST
	);
	foreach ( $iterator as $item ) {
		$item->isDir() ? rmdir( $item->getPathname() ) : unlink( $item->getPathname() );
	}
}

$tmp = sys_get_temp_dir() . '/docs-analytics-test';
docs_analytics_rmdir( $tmp );
if ( ! is_dir( $tmp ) ) {
	mkdir( $tmp, 0777, true );
}

$snippet_rel = 'docs/output/.analytics-test/snippet.html';
$snippet_abs = $host . '/' . $snippet_rel;
if ( ! is_dir( dirname( $snippet_abs ) ) ) {
	mkdir( dirname( $snippet_abs ), 0777, true );
}
file_put_contents( $snippet_abs, $snippet );

foreach ( array( null, '', '   ' ) as $empty ) {
	$config = array();
	if ( null !== $empty ) {
		$config['analytics'] = $empty;
	}
	if ( null !== docs_analytics_snippet( $config ) ) {
		docs_analytics_test_fail( 'Empty analytics value should disable the snippet.' );
	}
}
if ( null !== docs_analytics_snippet( array() ) ) {
	docs_analytics_test_fail( 'Missing analytics field should disable the snippet.' );
}

$missing_config = $tmp . '/missing.json';
file_put_contents( $missing_config, json_encode( array( 'analytics' => 'docs/output/.analytics-test/missing.html' ) ) );
list( $code, $output ) = docs_analytics_test_run( array( __DIR__ . '/analytics.php', 'validate', $missing_config ) );
if ( 0 === $code || false === stripos( $output, 'missing' ) ) {
	docs_analytics_test_fail( "Missing snippet file should fail the build.\n{$output}" );
}

$empty_rel = 'docs/output/.analytics-test/empty.html';
file_put_contents( $host . '/' . $empty_rel, "  \n" );
$empty_file_config = $tmp . '/empty-file.json';
file_put_contents( $empty_file_config, json_encode( array( 'analytics' => $empty_rel ) ) );
list( $code, $output ) = docs_analytics_test_run( array( __DIR__ . '/analytics.php', 'validate', $empty_file_config ) );
if ( 0 === $code || false === stripos( $output, 'empty' ) ) {
	docs_analytics_test_fail( "Empty snippet file should fail the build.\n{$output}" );
}

$fixture = $tmp . '/site';
mkdir( $fixture . '/docs/x', 0777, true );
$page = "<!DOCTYPE html>\n<html><head><link rel=\"canonical\" href=\"index.html\" /></head><body><p>Hi</p></body></html>\n";
file_put_contents( $fixture . '/index.html', $page );
file_put_contents( $fixture . '/docs/x/index.html', $page );
mkdir( $fixture . '/wp-content', 0777, true );
file_put_contents( $fixture . '/wp-content/skip.html', $page );
file_put_contents( $tmp . '/empty.json', json_encode( array( 'siteTitle' => 'Test' ) ) );
file_put_contents( $tmp . '/snippet.json', json_encode( array( 'analytics' => $snippet_rel ) ) );

docs_analytics_inject_site( $fixture, $tmp . '/empty.json' );
foreach ( docs_analytics_public_pages( $fixture ) as $relative => $html ) {
	if ( false !== strpos( $html, $marker ) ) {
		docs_analytics_test_fail( "Fixture {$relative} should have no analytics snippet without the field." );
	}
	if ( false === strpos( $html, 'href="index.html"' ) ) {
		docs_analytics_test_fail( "Fixture {$relative} canonical should stay unchanged without analytics." );
	}
}

docs_analytics_inject_site( $fixture, $tmp . '/snippet.json' );
foreach ( docs_analytics_public_pages( $fixture ) as $relative => $html ) {
	$count = substr_count( $html, $marker );
	if ( 1 !== $count ) {
		docs_analytics_test_fail( "Fixture {$relative} should have exactly one analytics snippet, found {$count}." );
	}
	$head_end = stripos( $html, '</head>' );
	$mark_at  = strpos( $html, $marker );
	if ( false === $head_end || false === $mark_at || $mark_at > $head_end ) {
		docs_analytics_test_fail( "Fixture {$relative} should insert the snippet before </head>." );
	}
	if ( false === strpos( $html, '<link rel="canonical" href="./" />' ) ) {
		docs_analytics_test_fail( "Fixture {$relative} should use a directory canonical URL." );
	}
}
$skipped = (string) file_get_contents( $fixture . '/wp-content/skip.html' );
if ( false !== strpos( $skipped, $marker ) ) {
	docs_analytics_test_fail( 'wp-content HTML should not receive the analytics snippet.' );
}

docs_analytics_inject_site( $fixture, $tmp . '/snippet.json' );
foreach ( docs_analytics_public_pages( $fixture ) as $relative => $html ) {
	if ( 1 !== substr_count( $html, $marker ) ) {
		docs_analytics_test_fail( "Fixture {$relative} should keep a single snippet if cleanup runs twice." );
	}
}

$blueprint_files = array(
	$kit . '/blueprints/edit.json',
	$kit . '/blueprints/preview.json',
	$kit . '/blueprints/serve.json',
	$kit . '/blueprints/build.json',
);
foreach ( glob( $kit . '/templates/*/blueprint/*.json' ) as $blueprint ) {
	$blueprint_files[] = $blueprint;
}
foreach ( $blueprint_files as $blueprint ) {
	if ( ! is_readable( $blueprint ) ) {
		docs_analytics_test_fail( "Missing blueprint {$blueprint}" );
		continue;
	}
	$text = (string) file_get_contents( $blueprint );
	if ( false !== strpos( $text, $marker ) || false !== strpos( $text, 'docs/analytics.html' ) ) {
		docs_analytics_test_fail( "{$blueprint} must not contain the analytics snippet." );
	}
}

$changed = $tmp . '/changed.txt';
file_put_contents( $changed, "docs/marketing/docs/docs-site-json.md\n" );
$preview_blueprint = $tmp . '/preview-blueprint.json';
list( $code, $preview_json ) = docs_analytics_test_run(
	array(
		$kit . '/scripts/pr-preview-pages.php',
		$kit . '/docs-site.json',
		$changed,
		'testsha',
		$preview_blueprint,
	)
);
if ( 0 !== $code ) {
	docs_analytics_test_fail( "Preview mapping failed.\n{$preview_json}" );
} else {
	$preview_text = $preview_json . ( is_readable( $preview_blueprint ) ? (string) file_get_contents( $preview_blueprint ) : '' );
	if ( false !== strpos( $preview_text, $marker ) || false !== strpos( $preview_text, $snippet ) ) {
		docs_analytics_test_fail( 'Preview output must not contain the analytics snippet.' );
	}
}

foreach ( array_merge( array( $kit . '/docs-site.json' ), glob( $kit . '/templates/*/docs-site.json' ) ) as $config_path ) {
	$config = json_decode( (string) file_get_contents( $config_path ), true );
	if ( is_array( $config ) && array_key_exists( 'analytics', $config ) && '' !== trim( (string) $config['analytics'] ) ) {
		docs_analytics_test_fail( "{$config_path} should leave analytics unset in this repository." );
	}
}

$site = $argv[1] ?? '';
if ( '' !== $site ) {
	if ( ! is_dir( $site ) ) {
		docs_analytics_test_fail( "Not a directory: {$site}" );
	} else {
		$pages = docs_analytics_public_pages( $site );
		if ( ! $pages ) {
			docs_analytics_test_fail( "No public HTML pages found in {$site}" );
		}
		foreach ( $pages as $relative => $html ) {
			if ( false !== strpos( $html, $marker ) ) {
				docs_analytics_test_fail( "{$relative} should have no analytics snippet when the config has no field." );
			}
		}

		$coded = $tmp . '/coded-site';
		docs_analytics_rmdir( $coded );
		mkdir( $coded, 0777, true );
		docs_analytics_copy_dir( $site, $coded );
		if ( is_dir( $coded . '/demos' ) ) {
			docs_analytics_rmdir( $coded . '/demos' );
			rmdir( $coded . '/demos' );
		}
		docs_analytics_inject_site( $coded, $tmp . '/snippet.json' );
		$coded_pages = docs_analytics_public_pages( $coded );
		if ( ! $coded_pages ) {
			docs_analytics_test_fail( 'Snippet export copy has no public HTML pages.' );
		}
		foreach ( $coded_pages as $relative => $html ) {
			$count = substr_count( $html, $marker );
			if ( 1 !== $count ) {
				docs_analytics_test_fail( "{$relative} should have exactly one analytics snippet with a test file, found {$count}." );
			}
			if ( false === strpos( $html, '<link rel="canonical" href="./" />' ) ) {
				docs_analytics_test_fail( "{$relative} should use a directory canonical URL when analytics is enabled." );
			}
		}
	}
}

docs_analytics_rmdir( $host . '/docs/output/.analytics-test' );

if ( $failed ) {
	fwrite( STDERR, "Analytics check failed ({$failed}).\n" );
	exit( 1 );
}

echo "Analytics check passed.\n";
exit( 0 );
