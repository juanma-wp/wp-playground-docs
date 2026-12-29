<?php
/**
 * Map changed kit files to preview and production page URLs.
 *
 * Usage:
 *   php pr-preview-pages.php <docs-site.json> <changed-files.txt> <pr-number>
 *
 * Prints JSON with previewUrl, productionUrl, playgroundUrl, and pages.
 */

if ( $argc < 4 ) {
	fwrite( STDERR, "Usage: php pr-preview-pages.php <docs-site.json> <changed-files.txt> <pr-number>\n" );
	exit( 1 );
}

$config_path = $argv[1];
$changed     = array_values( array_filter( array_map( 'trim', file( $argv[2] ) ?: array() ) ) );
$pr_number   = (int) $argv[3];
$config      = json_decode( (string) file_get_contents( $config_path ), true );
if ( ! is_array( $config ) ) {
	fwrite( STDERR, "Could not read {$config_path}\n" );
	exit( 1 );
}

$preview_cfg = ( isset( $config['preview'] ) && is_array( $config['preview'] ) ) ? $config['preview'] : array();
$prefix      = trim( (string) ( $preview_cfg['pathPrefix'] ?? 'pr-preview' ), '/' );
$repo        = (string) ( $config['repository'] ?? '' );
$branch      = (string) ( $config['branch'] ?? 'main' );
$kit_dir     = trim( (string) ( $config['kitDir'] ?? 'docs' ), '/' );
$base        = docs_preview_base_url( $config, $preview_cfg );
$production  = $base;
$preview     = $base . $prefix . '/pr-' . $pr_number . '/';

$sections = array();
if ( ! empty( $config['sections'] ) && is_array( $config['sections'] ) ) {
	foreach ( $config['sections'] as $section ) {
		if ( ! is_array( $section ) || empty( $section['contentDir'] ) ) {
			continue;
		}
		$sections[] = array(
			'path'       => docs_preview_public_prefix( (string) ( $section['path'] ?? '/' ) ),
			'contentDir' => trim( (string) $section['contentDir'], '/' ),
			'type'       => (string) ( $section['type'] ?? 'docs' ),
		);
	}
}
if ( ! $sections ) {
	$sections[] = array(
		'path'       => '',
		'contentDir' => trim( (string) ( $config['contentDir'] ?? 'docs/content' ), '/' ),
		'type'       => 'docs',
	);
}

$pages      = array();
$theme_hit  = false;
$theme_dir  = trim( (string) ( $config['themeDir'] ?? 'docs/theme' ), '/' );
foreach ( $changed as $file ) {
	$file = str_replace( '\\', '/', $file );
	if ( $theme_dir && ( $file === $theme_dir || str_starts_with( $file, $theme_dir . '/' ) ) ) {
		$theme_hit = true;
	}
	if ( ! str_ends_with( $file, '.md' ) ) {
		continue;
	}
	foreach ( $sections as $section ) {
		if ( $file !== $section['contentDir'] && ! str_starts_with( $file, $section['contentDir'] . '/' ) ) {
			continue;
		}
		$relative = substr( $file, strlen( $section['contentDir'] ) + 1 );
		$public   = docs_preview_markdown_public_path( $section['path'], $relative );
		$pages[ $public ] = array(
			'title'      => docs_preview_page_title( $file, $public ),
			'path'       => $public,
			'preview'    => $preview . $public,
			'production' => $production . $public,
		);
	}
}

if ( $theme_hit || ! $pages ) {
	foreach ( $sections as $section ) {
		$public = $section['path'];
		if ( isset( $pages[ $public ] ) ) {
			continue;
		}
		$pages[ $public ] = array(
			'title'      => $theme_hit ? 'Theme change: ' . ( $public === '' ? 'home' : $public ) : ( $public === '' ? 'Home' : $public ),
			'path'       => $public,
			'preview'    => $preview . $public,
			'production' => $production . $public,
		);
	}
	if ( ! $pages ) {
		$pages[''] = array(
			'title'      => 'Home',
			'path'       => '',
			'preview'    => $preview,
			'production' => $production,
		);
	}
}

ksort( $pages );

$ref       = getenv( 'PREVIEW_HEAD_SHA' ) ?: $branch;
$blueprint = 'https://raw.githubusercontent.com/' . $repo . '/' . $ref . '/' . $kit_dir . '/blueprints/edit.json';

echo json_encode(
	array(
		'previewUrl'     => $preview,
		'productionUrl'  => $production,
		'playgroundUrl'  => 'https://playground.wordpress.net/?blueprint-url=' . rawurlencode( $blueprint ),
		'pages'          => array_values( $pages ),
	),
	JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES
) . "\n";

function docs_preview_base_url( array $config, array $preview_cfg ) {
	if ( ! empty( $preview_cfg['baseUrl'] ) ) {
		return trailingslashit_compat( (string) $preview_cfg['baseUrl'] );
	}
	$repo = (string) ( $config['repository'] ?? '' );
	if ( ! str_contains( $repo, '/' ) ) {
		return '/';
	}
	list( $owner, $name ) = explode( '/', $repo, 2 );
	if ( strtolower( $name ) === strtolower( $owner ) . '.github.io' ) {
		return 'https://' . $owner . '.github.io/';
	}
	return 'https://' . $owner . '.github.io/' . $name . '/';
}

function trailingslashit_compat( $url ) {
	return rtrim( $url, '/' ) . '/';
}

function docs_preview_public_prefix( $path ) {
	$path = trim( $path, '/' );
	return '' === $path ? '' : $path . '/';
}

function docs_preview_markdown_public_path( $section_path, $relative ) {
	$relative = str_replace( '\\', '/', $relative );
	if ( 'index.md' === $relative ) {
		return $section_path;
	}
	if ( str_ends_with( $relative, '/index.md' ) ) {
		return $section_path . substr( $relative, 0, -strlen( 'index.md' ) );
	}
	return $section_path . preg_replace( '/\.md$/', '/', $relative );
}

function docs_preview_page_title( $file, $public ) {
	if ( is_readable( $file ) ) {
		$text = (string) file_get_contents( $file );
		if ( preg_match( '/^title:\s*(.+)$/m', $text, $match ) ) {
			return trim( $match[1], " \t\"'" );
		}
	}
	return '' === $public ? 'Home' : $public;
}
