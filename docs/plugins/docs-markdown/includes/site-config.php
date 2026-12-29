<?php
/**
 * Site layout config for content, theme, and GitHub export paths.
 *
 * The values live in docs-site.json so a host project can later place the
 * same folders under a subfolder without changing the export code.
 *
 * @package DocsMarkdown
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Load the docs site config.
 *
 * @return array<string,string>
 */
function docs_md_site_config() {
	static $config = null;
	if ( null !== $config ) {
		return $config;
	}

	$defaults = array(
		'repository'              => '',
		'branch'                  => 'main',
		'kitDir'                  => 'docs',
		'contentDir'              => 'docs/content',
		'themeDir'                => 'docs/theme',
		'playgroundContentRoot'   => '/docs/content',
		'playgroundThemeRoot'     => '/docs/theme',
		'siteTitle'               => 'Documentation',
		'pagesBasePath'           => '/',
	);

	$candidates = array();
	if ( defined( 'DOCS_SITE_CONFIG' ) ) {
		$candidates[] = DOCS_SITE_CONFIG;
	}
	$candidates[] = '/docs-site.json';
	$candidates[] = dirname( __DIR__, 3 ) . '/docs-site.json';
	$candidates[] = dirname( __DIR__, 4 ) . '/docs-site.json';

	foreach ( $candidates as $path ) {
		if ( ! is_readable( $path ) ) {
			continue;
		}
		$decoded = json_decode( (string) file_get_contents( $path ), true );
		if ( is_array( $decoded ) ) {
			$config = array_merge( $defaults, $decoded );
			return $config;
		}
	}

	$config = $defaults;
	return $config;
}

require_once __DIR__ . '/sections.php';

/**
 * One config value.
 *
 * @param string $key Config key.
 * @return string
 */
function docs_md_site_config_value( $key ) {
	$config = docs_md_site_config();
	return isset( $config[ $key ] ) ? (string) $config[ $key ] : '';
}
