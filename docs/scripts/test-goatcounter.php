<?php
/**
 * Check optional GoatCounter injection, validation, and isolation.
 *
 * Usage: php test-goatcounter.php [exported-site-dir]
 */

$kit  = dirname( __DIR__ );
$host = dirname( $kit );
require_once __DIR__ . '/goatcounter.php';

$failed = 0;

function docs_gc_test_fail( $message ) {
	global $failed;
	++$failed;
	fwrite( STDERR, $message . "\n" );
}

function docs_gc_test_run( $args ) {
	$cmd = 'php';
	foreach ( $args as $arg ) {
		$cmd .= ' ' . escapeshellarg( $arg );
	}
	$output = array();
	$code   = 0;
	exec( $cmd . ' 2>&1', $output, $code );
	return array( $code, implode( "\n", $output ) );
}

function docs_gc_public_pages( $site ) {
	$pages    = array();
	$iterator = new RecursiveIteratorIterator(
		new RecursiveDirectoryIterator( $site, FilesystemIterator::SKIP_DOTS )
	);
	foreach ( $iterator as $item ) {
		if ( ! $item->isFile() || 'html' !== strtolower( $item->getExtension() ) ) {
			continue;
		}
		$relative = str_replace( '\\', '/', substr( $item->getPathname(), strlen( rtrim( $site, '/' ) ) + 1 ) );
		if ( ! docs_goatcounter_is_public_page( $relative ) ) {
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

function docs_gc_script_count( $html ) {
	return preg_match_all( '#<script\b[^>]*\bdata-goatcounter=#i', $html );
}

function docs_gc_copy_dir( $src, $dst ) {
	$src = rtrim( $src, '/' );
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

$valid = array(
	'mysite'                                 => array( 'https://mysite.goatcounter.com/count', 'https://gc.zgo.at/count.js' ),
	'MySite'                                 => array( 'https://mysite.goatcounter.com/count', 'https://gc.zgo.at/count.js' ),
	'https://mysite.goatcounter.com/count'   => array( 'https://mysite.goatcounter.com/count', 'https://gc.zgo.at/count.js' ),
	'https://stats.example.com/count'        => array( 'https://stats.example.com/count', 'https://stats.example.com/count.js' ),
	'https://stats.example.com'              => array( 'https://stats.example.com/count', 'https://stats.example.com/count.js' ),
	'https://example.com/gc/count'           => array( 'https://example.com/gc/count', 'https://example.com/gc/count.js' ),
);
foreach ( $valid as $value => $expected ) {
	$resolved = docs_goatcounter_resolve( array( 'goatcounter' => $value ) );
	if ( $resolved['endpoint'] !== $expected[0] || $resolved['script'] !== $expected[1] ) {
		docs_gc_test_fail( "Unexpected resolve for {$value}: " . json_encode( $resolved ) );
	}
}

foreach ( array( null, '', '   ' ) as $empty ) {
	$config = array();
	if ( null !== $empty ) {
		$config['goatcounter'] = $empty;
	}
	if ( null !== docs_goatcounter_resolve( $config ) ) {
		docs_gc_test_fail( 'Empty goatcounter value should disable the script.' );
	}
}
if ( null !== docs_goatcounter_resolve( array() ) ) {
	docs_gc_test_fail( 'Missing goatcounter field should disable the script.' );
}

$invalid = array(
	'http://stats.example.com/count',
	'javascript:alert(1)',
	'mysite.goatcounter.com',
	'https://',
	'not a code',
	'https://stats.example.com/other',
	'https://user:pass@stats.example.com/count',
);
$tmp = sys_get_temp_dir() . '/docs-goatcounter-test';
if ( ! is_dir( $tmp ) ) {
	mkdir( $tmp, 0777, true );
}
foreach ( $invalid as $value ) {
	$config_path = $tmp . '/invalid.json';
	file_put_contents( $config_path, json_encode( array( 'goatcounter' => $value ) ) );
	list( $code, $output ) = docs_gc_test_run( array( __DIR__ . '/goatcounter.php', 'validate', $config_path ) );
	if ( 0 === $code || false === stripos( $output, 'Invalid goatcounter value' ) ) {
		docs_gc_test_fail( "Malformed value should fail the build: {$value}\n{$output}" );
	}
}

$fixture = $tmp . '/site';
if ( is_dir( $fixture ) ) {
	$iterator = new RecursiveIteratorIterator(
		new RecursiveDirectoryIterator( $fixture, FilesystemIterator::SKIP_DOTS ),
		RecursiveIteratorIterator::CHILD_FIRST
	);
	foreach ( $iterator as $item ) {
		$item->isDir() ? rmdir( $item->getPathname() ) : unlink( $item->getPathname() );
	}
}
mkdir( $fixture . '/docs/x', 0777, true );
$page = "<!DOCTYPE html>\n<html><head><link rel=\"canonical\" href=\"index.html\" /></head><body><p>Hi</p></body></html>\n";
file_put_contents( $fixture . '/index.html', $page );
file_put_contents( $fixture . '/docs/x/index.html', $page );
file_put_contents( $tmp . '/empty.json', json_encode( array( 'siteTitle' => 'Test' ) ) );
file_put_contents( $tmp . '/code.json', json_encode( array( 'goatcounter' => 'testdocs' ) ) );

docs_goatcounter_inject_site( $fixture, $tmp . '/empty.json' );
foreach ( docs_gc_public_pages( $fixture ) as $relative => $html ) {
	if ( 0 !== docs_gc_script_count( $html ) ) {
		docs_gc_test_fail( "Fixture {$relative} should have no GoatCounter script without a code." );
	}
	if ( false === strpos( $html, 'href="index.html"' ) ) {
		docs_gc_test_fail( "Fixture {$relative} canonical should stay unchanged without a code." );
	}
}

docs_goatcounter_inject_site( $fixture, $tmp . '/code.json' );
foreach ( docs_gc_public_pages( $fixture ) as $relative => $html ) {
	if ( 1 !== docs_gc_script_count( $html ) ) {
		docs_gc_test_fail( "Fixture {$relative} should have exactly one GoatCounter script." );
	}
	if ( false === strpos( $html, 'data-goatcounter="https://testdocs.goatcounter.com/count"' ) ) {
		docs_gc_test_fail( "Fixture {$relative} is missing the hosted endpoint." );
	}
	if ( false === strpos( $html, 'src="https://gc.zgo.at/count.js"' ) ) {
		docs_gc_test_fail( "Fixture {$relative} is missing count.js." );
	}
	if ( false === strpos( $html, '<link rel="canonical" href="./" />' ) ) {
		docs_gc_test_fail( "Fixture {$relative} should use a directory canonical URL." );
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
		docs_gc_test_fail( "Missing blueprint {$blueprint}" );
		continue;
	}
	$text = (string) file_get_contents( $blueprint );
	if ( preg_match( '/goatcounter|gc\.zgo\.at|data-goatcounter|count\.js/i', $text ) ) {
		docs_gc_test_fail( "{$blueprint} must not contain GoatCounter." );
	}
}

$source_roots = array(
	$kit . '/content',
	$kit . '/marketing/landing',
	$kit . '/marketing/docs',
	$kit . '/marketing/blog',
	$kit . '/marketing/theme',
	$kit . '/theme',
	$kit . '/templates',
);
foreach ( $source_roots as $root ) {
	if ( ! is_dir( $root ) ) {
		continue;
	}
	$iterator = new RecursiveIteratorIterator(
		new RecursiveDirectoryIterator( $root, FilesystemIterator::SKIP_DOTS )
	);
	foreach ( $iterator as $item ) {
		if ( ! $item->isFile() ) {
			continue;
		}
		$ext = strtolower( $item->getExtension() );
		if ( ! in_array( $ext, array( 'md', 'html', 'php', 'js', 'json', 'css' ), true ) ) {
			continue;
		}
		$text = (string) file_get_contents( $item->getPathname() );
		if ( preg_match( '/data-goatcounter|<script\b[^>]*count\.js/i', $text ) ) {
			docs_gc_test_fail( $item->getPathname() . ' must not contain the GoatCounter script.' );
		}
	}
}

foreach ( array_merge( array( $kit . '/docs-site.json' ), glob( $kit . '/templates/*/docs-site.json' ) ) as $config_path ) {
	$config = json_decode( (string) file_get_contents( $config_path ), true );
	if ( is_array( $config ) && array_key_exists( 'goatcounter', $config ) && '' !== trim( (string) $config['goatcounter'] ) ) {
		docs_gc_test_fail( "{$config_path} should leave goatcounter unset in this repository." );
	}
}

$site = $argv[1] ?? '';
if ( '' !== $site ) {
	if ( ! is_dir( $site ) ) {
		docs_gc_test_fail( "Not a directory: {$site}" );
	} else {
		$pages = docs_gc_public_pages( $site );
		if ( ! $pages ) {
			docs_gc_test_fail( "No public HTML pages found in {$site}" );
		}
		foreach ( $pages as $relative => $html ) {
			if ( 0 !== docs_gc_script_count( $html ) ) {
				docs_gc_test_fail( "{$relative} should have no GoatCounter script when the config has no code." );
			}
		}

		$coded = $tmp . '/coded-site';
		if ( is_dir( $coded ) ) {
			$iterator = new RecursiveIteratorIterator(
				new RecursiveDirectoryIterator( $coded, FilesystemIterator::SKIP_DOTS ),
				RecursiveIteratorIterator::CHILD_FIRST
			);
			foreach ( $iterator as $item ) {
				$item->isDir() ? rmdir( $item->getPathname() ) : unlink( $item->getPathname() );
			}
		}
		mkdir( $coded, 0777, true );
		docs_gc_copy_dir( $site, $coded );
		if ( is_dir( $coded . '/demos' ) ) {
			$iterator = new RecursiveIteratorIterator(
				new RecursiveDirectoryIterator( $coded . '/demos', FilesystemIterator::SKIP_DOTS ),
				RecursiveIteratorIterator::CHILD_FIRST
			);
			foreach ( $iterator as $item ) {
				$item->isDir() ? rmdir( $item->getPathname() ) : unlink( $item->getPathname() );
			}
			rmdir( $coded . '/demos' );
		}
		docs_goatcounter_inject_site( $coded, $tmp . '/code.json' );
		$coded_pages = docs_gc_public_pages( $coded );
		if ( ! $coded_pages ) {
			docs_gc_test_fail( 'Coded export copy has no public HTML pages.' );
		}
		foreach ( $coded_pages as $relative => $html ) {
			$count = docs_gc_script_count( $html );
			if ( 1 !== $count ) {
				docs_gc_test_fail( "{$relative} should have exactly one GoatCounter script with a test code, found {$count}." );
			}
			if ( false === strpos( $html, '<link rel="canonical" href="./" />' ) ) {
				docs_gc_test_fail( "{$relative} should use a directory canonical URL when GoatCounter is enabled." );
			}
		}
	}
}

if ( $failed ) {
	fwrite( STDERR, "GoatCounter check failed ({$failed}).\n" );
	exit( 1 );
}

echo "GoatCounter check passed.\n";
exit( 0 );
