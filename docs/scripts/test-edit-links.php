<?php
/**
 * Check that every built edit link opens a page the linked blueprint loads,
 * and that the GitHub export root is fully present in that Playground session.
 *
 * Usage:
 *   php test-edit-links.php [site-root]
 */

$host = dirname( __DIR__, 2 );
$kit  = $host . '/docs';
$site = $argv[1] ?? ( $kit . '/output/site' );

if ( ! is_dir( $site ) ) {
	fwrite( STDERR, "Built site {$site} is missing. Run bash docs/scripts/build-pages-site.sh first.\n" );
	exit( 1 );
}

$sites = array(
	array(
		'name'   => 'marketing',
		'config' => $kit . '/docs-site.json',
		'root'   => $site,
	),
);

foreach ( glob( $kit . '/templates/*/docs-site.json' ) as $config_path ) {
	$name = basename( dirname( $config_path ) );
	$demo = $site . '/demos/' . $name;
	if ( ! is_dir( $demo ) ) {
		fwrite( STDERR, "Built demo {$demo} is missing.\n" );
		exit( 1 );
	}
	$sites[] = array(
		'name'   => $name,
		'config' => $config_path,
		'root'   => $demo,
	);
}

$failed = 0;
foreach ( $sites as $entry ) {
	$errors = docs_edit_link_errors( $host, $entry['config'], $entry['root'] );
	if ( $errors ) {
		++$failed;
		fwrite( STDERR, $entry['name'] . "\n- " . implode( "\n- ", $errors ) . "\n" );
	} else {
		echo $entry['name'] . " edit links match the loaded blueprint\n";
	}
}

exit( $failed ? 1 : 0 );

/**
 * @param string $host        Repository root.
 * @param string $config_path Site config path.
 * @param string $site_root   Built HTML root.
 * @return array<int,string>
 */
function docs_edit_link_errors( $host, $config_path, $site_root ) {
	$config = json_decode( (string) file_get_contents( $config_path ), true );
	if ( ! is_array( $config ) ) {
		return array( "Could not read {$config_path}" );
	}

	$errors = array();
	$links  = docs_edit_link_collect( $site_root );
	if ( ! $links ) {
		return array( "No edit links found under {$site_root}" );
	}

	$seen_blueprints = array();
	foreach ( $links as $link ) {
		$blueprint_path = docs_edit_link_blueprint_path( $link['blueprint'] );
		if ( '' === $blueprint_path ) {
			$errors[] = 'Edit link has no repository blueprint path: ' . $link['href'];
			continue;
		}
		if ( ! isset( $seen_blueprints[ $blueprint_path ] ) ) {
			$seen_blueprints[ $blueprint_path ] = docs_edit_link_blueprint_files( $host, $blueprint_path );
		}
		$loaded = $seen_blueprints[ $blueprint_path ];
		if ( isset( $loaded['error'] ) ) {
			$errors[] = $loaded['error'];
			continue;
		}

		$markdown = docs_edit_link_markdown_file( $config, $link['edit'] );
		if ( '' === $markdown ) {
			$errors[] = 'Could not map docs_md_edit=' . $link['edit'] . ' to a content file';
			continue;
		}
		if ( empty( $loaded['files'][ $markdown ] ) ) {
			$errors[] = $link['page'] . ' edits ' . $link['edit'] . ', but ' . $blueprint_path . ' does not load ' . $markdown;
		}

		$export_root = ltrim( (string) $link['export_root'], '/' );
		if ( '' === $export_root ) {
			$errors[] = $link['page'] . ' has no export root';
			continue;
		}
		foreach ( docs_edit_link_tracked_files( $host, $export_root ) as $tracked ) {
			if ( empty( $loaded['files'][ $tracked ] ) ) {
				$errors[] = $link['page'] . ' exports /' . $export_root . ', but ' . $blueprint_path . ' does not load ' . $tracked;
				break;
			}
		}
	}

	return array_values( array_unique( $errors ) );
}

/**
 * @param string $site_root Built HTML root.
 * @return array<int,array<string,string>>
 */
function docs_edit_link_collect( $site_root ) {
	$links    = array();
	$iterator = new RecursiveIteratorIterator(
		new RecursiveDirectoryIterator( $site_root, FilesystemIterator::SKIP_DOTS )
	);
	foreach ( $iterator as $item ) {
		if ( ! $item->isFile() || 'html' !== strtolower( $item->getExtension() ) ) {
			continue;
		}
		$html = (string) file_get_contents( $item->getPathname() );
		if ( ! preg_match_all( '#href="(https://playground\.wordpress\.net/\?[^"]+)"#', $html, $matches ) ) {
			continue;
		}
		$page = substr( $item->getPathname(), strlen( $site_root ) + 1 );
		if ( str_starts_with( $page, 'demos/' ) || str_starts_with( $page, 'wp-content/' ) ) {
			continue;
		}
		foreach ( $matches[1] as $href ) {
			$href  = html_entity_decode( $href, ENT_QUOTES );
			$query = array();
			parse_str( (string) parse_url( $href, PHP_URL_QUERY ), $query );
			$edit_url = (string) ( $query['url'] ?? '' );
			$edit     = '';
			if ( preg_match( '/(?:\?|&)docs_md_edit=([^&]+)/', $edit_url, $edit_match ) ) {
				$edit = rawurldecode( $edit_match[1] );
			}
			if ( '' === $edit ) {
				continue;
			}
			$links[] = array(
				'page'        => $page,
				'href'        => $href,
				'blueprint'   => (string) ( $query['blueprint-url'] ?? '' ),
				'edit'        => $edit,
				'export_root' => (string) ( $query['ghexport-playground-root'] ?? '' ),
			);
		}
	}
	return $links;
}

/**
 * @param string $blueprint_url Raw GitHub blueprint URL.
 * @return string
 */
function docs_edit_link_blueprint_path( $blueprint_url ) {
	if ( preg_match( '#raw\.githubusercontent\.com/[^/]+/[^/]+/[^/]+/(.+)$#', $blueprint_url, $match ) ) {
		return $match[1];
	}
	return '';
}

/**
 * Files the edit blueprint copies into the Playground filesystem.
 *
 * @param string $host           Repository root.
 * @param string $blueprint_path Repository path of the blueprint.
 * @return array<string,mixed>
 */
function docs_edit_link_blueprint_files( $host, $blueprint_path ) {
	$full = $host . '/' . $blueprint_path;
	if ( ! is_readable( $full ) ) {
		return array( 'error' => "Blueprint {$blueprint_path} is missing" );
	}
	$blueprint = json_decode( (string) file_get_contents( $full ), true );
	if ( ! is_array( $blueprint ) ) {
		return array( 'error' => "Could not read blueprint {$blueprint_path}" );
	}

	$prefixes = array();
	foreach ( $blueprint['steps'] ?? array() as $step ) {
		if ( ( $step['step'] ?? '' ) !== 'runPHP' || empty( $step['code'] ) ) {
			continue;
		}
		$code = (string) $step['code'];
		if ( preg_match_all( "/'from' => '([^']+)'/", $code, $matches ) ) {
			foreach ( $matches[1] as $from ) {
				$prefixes[] = trim( $from, '/' );
			}
		}
		if ( preg_match( "/\\\$export = '([^']*)'/", $code, $match ) && '' !== $match[1] ) {
			$prefixes[] = trim( $match[1], '/' );
		}
	}
	$prefixes = array_values( array_unique( array_filter( $prefixes ) ) );
	if ( ! $prefixes ) {
		return array( 'error' => "Blueprint {$blueprint_path} does not copy repository content" );
	}

	$files = array();
	foreach ( $prefixes as $prefix ) {
		foreach ( docs_edit_link_tracked_files( $host, $prefix ) as $tracked ) {
			if ( preg_match( '#/(output|node_modules)(/|$)#', $tracked ) ) {
				continue;
			}
			$files[ $tracked ] = true;
		}
	}
	return array( 'files' => $files );
}

/**
 * @param string $host   Repository root.
 * @param string $prefix Directory or file path.
 * @return array<int,string>
 */
function docs_edit_link_tracked_files( $host, $prefix ) {
	$prefix = trim( $prefix, '/' );
	$cmd    = 'git -C ' . escapeshellarg( $host ) . ' ls-files -- ' . escapeshellarg( $prefix );
	$output = array();
	exec( $cmd, $output );
	return $output;
}

/**
 * @param array<string,mixed> $config Site config.
 * @param string              $edit   docs_md_edit value.
 * @return string
 */
function docs_edit_link_markdown_file( array $config, $edit ) {
	$edit = ltrim( str_replace( '\\', '/', (string) $edit ), '/' );
	if ( '' === $edit || false !== strpos( $edit, '..' ) ) {
		return '';
	}

	$sections = array();
	if ( ! empty( $config['sections'] ) && is_array( $config['sections'] ) ) {
		foreach ( $config['sections'] as $section ) {
			if ( ! is_array( $section ) || empty( $section['contentDir'] ) ) {
				continue;
			}
			$type = (string) ( $section['type'] ?? '' );
			$id   = ! empty( $section['id'] ) ? (string) $section['id'] : $type;
			$sections[] = array(
				'id'         => $id,
				'contentDir' => trim( (string) $section['contentDir'], '/' ),
			);
		}
	}
	if ( ! $sections ) {
		return trim( (string) ( $config['contentDir'] ?? 'docs/content' ), '/' ) . '/' . $edit;
	}
	if ( 1 === count( $sections ) ) {
		return $sections[0]['contentDir'] . '/' . $edit;
	}

	$parts = explode( '/', $edit, 2 );
	if ( count( $parts ) < 2 ) {
		return '';
	}
	foreach ( $sections as $section ) {
		if ( $section['id'] === $parts[0] ) {
			return $section['contentDir'] . '/' . $parts[1];
		}
	}
	return '';
}
