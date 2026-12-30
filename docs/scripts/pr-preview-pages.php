<?php
/**
 * Map changed kit files to Playground preview links.
 *
 * Usage:
 *   php pr-preview-pages.php <docs-site.json> <changed-files.txt> <head-sha> [blueprint-out.json]
 *
 * Writes a pinned preview blueprint when blueprint-out.json is given.
 * Set PREVIEW_BLUEPRINT_URL to a hosted copy of that file to emit short links.
 */

if ( $argc < 4 ) {
	fwrite( STDERR, "Usage: php pr-preview-pages.php <docs-site.json> <changed-files.txt> <head-sha> [blueprint-out.json]\n" );
	exit( 1 );
}

$config  = json_decode( (string) file_get_contents( $argv[1] ), true );
$changed = array_values( array_filter( array_map( 'trim', file( $argv[2] ) ?: array() ) ) );
$sha     = $argv[3];
if ( ! is_array( $config ) ) {
	fwrite( STDERR, "Could not read {$argv[1]}\n" );
	exit( 1 );
}

$repo           = (string) ( $config['repository'] ?? '' );
$branch         = (string) ( $config['branch'] ?? 'main' );
$kit_dir        = trim( (string) ( $config['kitDir'] ?? 'docs' ), '/' );
$theme          = trim( (string) ( $config['themeDir'] ?? 'docs/theme' ), '/' );
$blueprint_path = dirname( $argv[1] ) . '/blueprints/preview.json';
$preview_json   = docs_preview_pin_blueprint( $blueprint_path, $repo, $branch, $sha );
if ( isset( $argv[4] ) && '' !== $argv[4] ) {
	file_put_contents( $argv[4], $preview_json );
}

$hosted_blueprint = getenv( 'PREVIEW_BLUEPRINT_URL' ) ?: '';
$sections         = docs_preview_sections( $config );
$pages            = array();
$visible_runtime  = false;

foreach ( $changed as $file ) {
	$file = str_replace( '\\', '/', $file );
	foreach ( $sections as $section ) {
		if ( $file !== $section['contentDir'] && ! str_starts_with( $file, $section['contentDir'] . '/' ) ) {
			continue;
		}
		if ( ! str_ends_with( $file, '.md' ) ) {
			continue;
		}
		$relative = substr( $file, strlen( $section['contentDir'] ) + 1 );
		$public   = docs_preview_markdown_permalink( $section['path'], $relative );
		docs_preview_add_page( $pages, $public, docs_preview_page_title( $file, $public, $sections ) );
	}

	if ( $theme && ( $file === $theme || str_starts_with( $file, $theme . '/' ) ) ) {
		foreach ( docs_preview_theme_permalinks( $file, $theme, $sections ) as $permalink ) {
			docs_preview_add_page( $pages, $permalink, docs_preview_page_title( '', $permalink, $sections ) );
		}
	}

	if ( docs_preview_is_runtime_file( $file, $kit_dir ) ) {
		$visible_runtime = true;
	}
}

if ( $visible_runtime && ! $pages ) {
	docs_preview_add_page( $pages, '/', docs_preview_page_title( '', '/', $sections ) );
	$docs = docs_preview_section_by_type( $sections, 'docs' );
	if ( $docs ) {
		$permalink = '' === $docs['path'] ? '/' : '/' . trim( $docs['path'], '/' ) . '/';
		docs_preview_add_page( $pages, $permalink, docs_preview_page_title( '', $permalink, $sections ) );
	}
}

foreach ( $pages as $permalink => $page ) {
	$pages[ $permalink ]['preview'] = docs_preview_playground_url( $hosted_blueprint, $preview_json, $permalink );
}

echo json_encode(
	array(
		'pages' => array_values( $pages ),
	),
	JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES
) . "\n";

function docs_preview_sections( $config ) {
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
	return $sections;
}

function docs_preview_section_by_type( $sections, $type ) {
	foreach ( $sections as $section ) {
		if ( $type === $section['type'] ) {
			return $section;
		}
	}
	return null;
}

function docs_preview_section_permalink( $section ) {
	return '' === $section['path'] ? '/' : '/' . trim( $section['path'], '/' ) . '/';
}

function docs_preview_add_page( &$pages, $permalink, $title ) {
	if ( isset( $pages[ $permalink ] ) ) {
		return;
	}
	$pages[ $permalink ] = array(
		'title'     => $title,
		'permalink' => $permalink,
	);
}

function docs_preview_theme_permalinks( $file, $theme, $sections ) {
	$relative = $file === $theme ? '' : substr( $file, strlen( $theme ) + 1 );
	$docs     = docs_preview_section_by_type( $sections, 'docs' );
	$blog     = docs_preview_section_by_type( $sections, 'blog' );
	$landing  = docs_preview_section_by_type( $sections, 'landing' );
	$home     = $landing ? docs_preview_section_permalink( $landing ) : '/';

	if ( preg_match( '#(?:^|/)templates/landing\.html$#', $relative ) ) {
		return array( $home );
	}
	if ( preg_match( '#(?:^|/)templates/page\.html$#', $relative ) ) {
		return array( $docs ? docs_preview_section_permalink( $docs ) : $home );
	}
	if ( preg_match( '#(?:^|/)templates/blog\.html$#', $relative ) ) {
		return array( $blog ? docs_preview_section_permalink( $blog ) : $home );
	}
	if ( preg_match( '#(?:^|/)templates/search\.html$#', $relative ) ) {
		$search = docs_preview_section_by_type( $sections, 'search' );
		return array( $search ? docs_preview_section_permalink( $search ) : ( $docs ? docs_preview_section_permalink( $docs ) : $home ) );
	}

	return array( $home );
}

function docs_preview_is_runtime_file( $file, $kit_dir ) {
	$prefixes = array(
		$kit_dir . '/plugins/docs-markdown/',
		$kit_dir . '/site-plugins.json',
		$kit_dir . '/blueprints/preview.json',
		$kit_dir . '/docs-site.json',
	);
	foreach ( $prefixes as $prefix ) {
		if ( $file === rtrim( $prefix, '/' ) || str_starts_with( $file, $prefix ) ) {
			return true;
		}
	}
	return false;
}

function docs_preview_pin_blueprint( $path, $repo, $branch, $sha ) {
	$blueprint = json_decode( (string) file_get_contents( $path ), true );
	if ( ! is_array( $blueprint ) ) {
		fwrite( STDERR, "Could not read {$path}\n" );
		exit( 1 );
	}
	$json      = json_encode( $blueprint, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE );
	$repo_name = basename( $repo );
	$json      = str_replace(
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

function docs_preview_playground_url( $hosted_blueprint, $blueprint_json, $permalink ) {
	$query = 'https://playground.wordpress.net/?mode=seamless&login=no&storage=temp&url=' . rawurlencode( $permalink );
	if ( '' !== $hosted_blueprint ) {
		return $query . '&blueprint-url=' . rawurlencode( $hosted_blueprint );
	}
	return $query . '#' . rawurlencode( $blueprint_json );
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

function docs_preview_page_title( $file, $permalink, $sections ) {
	if ( $file && is_readable( $file ) ) {
		$title = docs_preview_title_from_markdown( $file );
		if ( '' !== $title ) {
			return $title;
		}
	}
	foreach ( $sections as $section ) {
		$section_permalink = docs_preview_section_permalink( $section );
		if ( $permalink !== $section_permalink ) {
			continue;
		}
		$index = $section['contentDir'] . '/index.md';
		$title = docs_preview_title_from_markdown( $index );
		if ( '' !== $title ) {
			return $title;
		}
	}
	if ( '/' === $permalink ) {
		foreach ( $sections as $section ) {
			if ( 'landing' !== $section['type'] ) {
				continue;
			}
			$title = docs_preview_title_from_markdown( $section['contentDir'] . '/index.md' );
			if ( '' !== $title ) {
				return $title;
			}
		}
		return 'Home';
	}
	return $permalink;
}

function docs_preview_title_from_markdown( $file ) {
	if ( ! is_readable( $file ) ) {
		return '';
	}
	$text = (string) file_get_contents( $file );
	if ( preg_match( '/^title:\s*(.+)$/m', $text, $match ) ) {
		return trim( $match[1], " \t\"'" );
	}
	return '';
}
