<?php
/**
 * Check that GitHub export URLs point at a Playground directory that exists
 * for the marketing site and every kit template.
 */

$kit  = dirname( __DIR__ );
$host = dirname( $kit );
require_once $kit . '/plugins/docs-markdown/includes/export-url.php';

$configs = array( $kit . '/docs-site.json' );
foreach ( glob( $kit . '/templates/*/docs-site.json' ) as $config_path ) {
	$configs[] = $config_path;
}

$failed = 0;
foreach ( $configs as $config_path ) {
	$config = json_decode( (string) file_get_contents( $config_path ), true );
	if ( ! is_array( $config ) ) {
		fwrite( STDERR, "Could not read {$config_path}\n" );
		exit( 1 );
	}
	$root = docs_md_export_root_from_config( $config );
	$url  = docs_md_github_export_url( $config, 'index.md' );
	$query = array();
	parse_str( (string) parse_url( $url, PHP_URL_QUERY ), $query );
	$errors = array();
	if ( '' === $root || ! is_dir( $host . '/' . $root ) ) {
		$errors[] = "export root {$root} is missing from the repository";
	}
	if ( ( $query['ghexport-playground-root'] ?? '' ) !== '/' . $root ) {
		$errors[] = 'playground root does not match the export directory';
	}
	if ( ( $query['ghexport-repo-root'] ?? '' ) !== '/' . $root ) {
		$errors[] = 'repository root does not match the export directory';
	}
	if ( ( $query['ghexport-path'] ?? '' ) !== '.' ) {
		$errors[] = 'export path should be the export directory itself';
	}
	$kit_dir = trim( (string) ( $config['kitDir'] ?? 'docs' ), '/' );
	$expected_blueprint = ! empty( $config['editBlueprint'] ) ? trim( (string) $config['editBlueprint'], '/' ) : $kit_dir . '/blueprints/edit.json';
	$blueprint_url = (string) ( $query['blueprint-url'] ?? '' );
	if ( false === strpos( $blueprint_url, '/' . $expected_blueprint ) ) {
		$errors[] = "edit link should load {$expected_blueprint}";
	}
	if ( $expected_blueprint && ! is_readable( $host . '/' . $expected_blueprint ) ) {
		$errors[] = "edit blueprint {$expected_blueprint} is missing";
	}
	if ( false !== strpos( $url, 'ghexport-path=docs%2Fcontent' ) && 'docs/content' !== trim( (string) ( $config['contentDir'] ?? '' ), '/' ) && empty( $config['sections'] ) ) {
		$errors[] = 'export still names docs/content';
	}
	$theme = trim( (string) ( $config['themeDir'] ?? '' ), '/' );
	if ( $theme && 0 !== strpos( $theme, $root . '/' ) && $theme !== $root ) {
		$errors[] = "theme {$theme} is outside export root {$root}";
	}
	if ( $theme && ! is_dir( $host . '/' . $theme ) ) {
		$errors[] = "theme directory {$theme} is missing";
	}
	foreach ( $config['sections'] ?? array() as $section ) {
		$dir = trim( (string) ( $section['contentDir'] ?? '' ), '/' );
		if ( $dir && ! is_dir( $host . '/' . $dir ) ) {
			$errors[] = "section directory {$dir} is missing";
		}
		$playground = rtrim( (string) ( $section['playgroundRoot'] ?? '' ), '/' );
		if ( $dir && $playground !== '/' . $dir ) {
			$errors[] = "playground root {$playground} does not match {$dir}";
		}
	}
	if ( $errors ) {
		++$failed;
		fwrite( STDERR, $config_path . "\n- " . implode( "\n- ", $errors ) . "\n" );
	} else {
		echo $config_path . " exports /{$root}\n";
	}
}

exit( $failed ? 1 : 0 );
