<?php
/**
 * Map changed kit files to Playground preview links.
 *
 * Usage:
 *   php pr-preview-pages.php <docs-site.json> <changed-files.txt> <head-sha>
 */

if ( $argc < 4 ) {
	fwrite( STDERR, "Usage: php pr-preview-pages.php <docs-site.json> <changed-files.txt> <head-sha>\n" );
	exit( 1 );
}

$config  = json_decode( (string) file_get_contents( $argv[1] ), true );
$changed = array_values( array_filter( array_map( 'trim', file( $argv[2] ) ?: array() ) ) );
$sha     = $argv[3];
if ( ! is_array( $config ) ) {
	fwrite( STDERR, "Could not read {$argv[1]}\n" );
	exit( 1 );
}

$repo    = (string) ( $config['repository'] ?? '' );
$branch  = (string) ( $config['branch'] ?? 'main' );
$kit_dir = trim( (string) ( $config['kitDir'] ?? 'docs' ), '/' );
$theme   = trim( (string) ( $config['themeDir'] ?? 'docs/theme' ), '/' );
$blueprint_path = dirname( $argv[1] ) . '/blueprints/preview.json';
$preview_blueprint = docs_preview_pin_blueprint( $blueprint_path, $repo, $branch, $sha );
$edit_blueprint    = 'https://raw.githubusercontent.com/' . $repo . '/' . $sha . '/' . $kit_dir . '/blueprints/edit.json';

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

$pages     = array();
$theme_hit = false;
foreach ( $changed as $file ) {
	$file = str_replace( '\\', '/', $file );
	if ( $theme && ( $file === $theme || str_starts_with( $file, $theme . '/' ) ) ) {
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
		$public   = docs_preview_markdown_permalink( $section['path'], $relative );
		$pages[ $public ] = array(
			'title'     => docs_preview_page_title( $file, $public ),
			'permalink' => $public,
			'preview'   => docs_preview_playground_url( $preview_blueprint, $public ),
		);
	}
}

if ( $theme_hit && ! $pages ) {
	$pages['/'] = array(
		'title'     => 'Home',
		'permalink' => '/',
		'preview'   => docs_preview_playground_url( $preview_blueprint, '/' ),
	);
	foreach ( $sections as $section ) {
		if ( 'docs' !== $section['type'] ) {
			continue;
		}
		$permalink = '' === $section['path'] ? '/' : '/' . trim( $section['path'], '/' ) . '/';
		$pages[ $permalink ] = array(
			'title'     => 'Documentation',
			'permalink' => $permalink,
			'preview'   => docs_preview_playground_url( $preview_blueprint, $permalink ),
		);
		break;
	}
}

if ( ! $pages ) {
	$pages['/'] = array(
		'title'     => 'Home',
		'permalink' => '/',
		'preview'   => docs_preview_playground_url( $preview_blueprint, '/' ),
	);
}

echo json_encode(
	array(
		'editUrl' => 'https://playground.wordpress.net/?blueprint-url=' . rawurlencode( $edit_blueprint ),
		'pages'   => array_values( $pages ),
	),
	JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES
) . "\n";

function docs_preview_pin_blueprint( $path, $repo, $branch, $sha ) {
	$blueprint = json_decode( (string) file_get_contents( $path ), true );
	if ( ! is_array( $blueprint ) ) {
		fwrite( STDERR, "Could not read {$path}\n" );
		exit( 1 );
	}
	$json = json_encode( $blueprint, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE );
	$repo_name = basename( $repo );
	$json = str_replace(
		array(
			'https://github.com/' . $repo . '/archive/refs/heads/' . $branch . '.zip',
			'https://github.com/' . $repo . '/archive/' . $sha . '.zip',
			'/repo/' . $repo_name . '-' . $branch,
			'/repo/' . $repo_name . '-' . $sha,
			'https://raw.githubusercontent.com/' . $repo . '/' . $branch . '/',
			'"ref":"' . $branch . '"',
			'"refType":"branch"',
		),
		array(
			'https://github.com/' . $repo . '/archive/' . $sha . '.zip',
			'https://github.com/' . $repo . '/archive/' . $sha . '.zip',
			'/repo/' . $repo_name . '-' . $sha,
			'/repo/' . $repo_name . '-' . $sha,
			'https://raw.githubusercontent.com/' . $repo . '/' . $sha . '/',
			'"ref":"' . $sha . '"',
			'"refType":"commit"',
		),
		$json
	);
	return $json;
}

function docs_preview_playground_url( $blueprint, $permalink ) {
	return 'https://playground.wordpress.net/?login=no&storage=temp&url=' . rawurlencode( $permalink )
		. '#' . rawurlencode( $blueprint );
}

function docs_preview_public_prefix( $path ) {
	$path = trim( $path, '/' );
	return '' === $path ? '' : $path . '/';
}

function docs_preview_markdown_permalink( $section_path, $relative ) {
	$relative = str_replace( '\\', '/', $relative );
	if ( 'index.md' === $relative ) {
		$path = $section_path;
	} elseif ( str_ends_with( $relative, '/index.md' ) ) {
		$path = $section_path . substr( $relative, 0, -strlen( 'index.md' ) );
	} else {
		$path = $section_path . preg_replace( '/\.md$/', '/', $relative );
	}
	return '' === $path ? '/' : '/' . trim( $path, '/' ) . '/';
}

function docs_preview_page_title( $file, $permalink ) {
	if ( is_readable( $file ) ) {
		$text = (string) file_get_contents( $file );
		if ( preg_match( '/^title:\s*(.+)$/m', $text, $match ) ) {
			return trim( $match[1], " \t\"'" );
		}
	}
	return '/' === $permalink ? 'Home' : $permalink;
}
