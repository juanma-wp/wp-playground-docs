<?php
/**
 * Write Playground blueprints from docs-site.json.
 *
 * Blueprints are static JSON fetched by Playground, so repository URLs and
 * folder paths are generated here instead of being edited by hand.
 */

$kit = dirname( __DIR__ );
$config_path = $kit . '/docs-site.json';
$config = json_decode( (string) file_get_contents( $config_path ), true );
if ( ! is_array( $config ) ) {
	fwrite( STDERR, "Could not read {$config_path}\n" );
	exit( 1 );
}

$repository = getenv( 'GITHUB_REPOSITORY' ) ?: ( $config['repository'] ?? '' );
$branch     = getenv( 'DOCS_SITE_BRANCH' ) ?: ( $config['branch'] ?? 'main' );
$content    = $config['playgroundContentRoot'] ?? '/docs/content';
$theme      = $config['playgroundThemeRoot'] ?? '/docs/theme';
$kit_dir    = trim( (string) ( $config['kitDir'] ?? 'docs' ), '/' );
$title      = $config['siteTitle'] ?? 'Documentation';
$repo_url   = 'https://github.com/' . $repository;
$zip_name   = basename( $repository ) . '-' . $branch;
$raw        = 'https://raw.githubusercontent.com/' . $repository . '/' . $branch;

$disable_welcome = ' $admin = get_user_by( "login", "admin" ); if ( $admin ) { $prefs = get_user_meta( $admin->ID, "wp_persisted_preferences", true ); if ( ! is_array( $prefs ) ) { $prefs = array(); } foreach ( array( "core", "core/edit-post", "core/edit-site" ) as $scope ) { if ( empty( $prefs[ $scope ] ) || ! is_array( $prefs[ $scope ] ) ) { $prefs[ $scope ] = array(); } $prefs[ $scope ]["welcomeGuide"] = false; $prefs[ $scope ]["welcomeGuideTemplate"] = false; } update_user_meta( $admin->ID, "wp_persisted_preferences", $prefs ); }';

$edit = array(
	'$schema'           => 'https://playground.wordpress.net/blueprint-schema.json',
	'landingPage'       => '/wp-admin/edit.php?post_type=page',
	'login'             => true,
	'preferredVersions' => array(
		'wp'  => 'latest',
		'php' => '8.3',
	),
	'steps'             => array(
		array(
			'step'   => 'defineWpConfigConsts',
			'consts' => array(
				'DOCS_ROOT'                      => $content,
				'DOCS_SITE_CONFIG'               => '/docs-site.json',
				'WP_DEBUG'                       => true,
				'WP_DEBUG_LOG'                   => true,
				'WP_DEBUG_DISPLAY'               => true,
				'WP_DISABLE_FATAL_ERROR_HANDLER' => true,
			),
		),
		array(
			'step'          => 'unzip',
			'zipFile'       => array(
				'resource' => 'url',
				'url'      => $repo_url . '/archive/refs/heads/' . $branch . '.zip',
			),
			'extractToPath' => '/repo',
		),
		array(
			'step' => 'runPHP',
			'code' => '<?php $kit = "/repo/' . $zip_name . '/' . $kit_dir . '"; $from = $kit . "/content"; $to = "' . $content . '"; $iterator = new RecursiveIteratorIterator( new RecursiveDirectoryIterator( $from, FilesystemIterator::SKIP_DOTS ), RecursiveIteratorIterator::SELF_FIRST ); foreach ( $iterator as $item ) { $target = $to . substr( $item->getPathname(), strlen( $from ) ); if ( $item->isDir() ) { if ( ! is_dir( $target ) ) { mkdir( $target, 0777, true ); } } else { $parent = dirname( $target ); if ( ! is_dir( $parent ) ) { mkdir( $parent, 0777, true ); } copy( $item->getPathname(), $target ); } } if ( is_readable( $kit . "/docs-site.json" ) ) { copy( $kit . "/docs-site.json", "/docs-site.json" ); }',
		),
		array(
			'step'      => 'installTheme',
			'themeData' => array(
				'resource' => 'git:directory',
				'url'      => $repo_url,
				'ref'      => $branch,
				'refType'  => 'branch',
				'path'     => trim( (string) ( $config['themeDir'] ?? 'docs/theme' ), '/' ),
			),
			'options'   => array(
				'activate'         => true,
				'targetFolderName' => 'playground-docs',
			),
		),
		array(
			'step'       => 'installPlugin',
			'pluginData' => array(
				'resource' => 'git:directory',
				'url'      => $repo_url,
				'ref'      => $branch,
				'refType'  => 'branch',
				'path'     => $kit_dir . '/plugins/docs-markdown',
			),
			'options'    => array(
				'activate'         => true,
				'targetFolderName' => 'docs-markdown',
			),
		),
		array(
			'step'       => 'installPlugin',
			'pluginData' => array(
				'resource' => 'wordpress.org/plugins',
				'slug'     => 'create-block-theme',
			),
			'options'    => array( 'activate' => true ),
		),
		array(
			'step' => 'writeFile',
			'path' => '/site-plugins.json',
			'data' => array(
				'resource' => 'url',
				'url'      => $raw . '/' . $kit_dir . '/site-plugins.json',
			),
		),
		array(
			'step' => 'runPHP',
			'code' => '<?php require "/wordpress/wp-load.php"; try { if ( is_readable( "/site-plugins.json" ) ) { $config = json_decode( (string) file_get_contents( "/site-plugins.json" ), true ); if ( is_array( $config ) && ! empty( $config["plugins"] ) ) { foreach ( $config["plugins"] as $plugin ) { if ( empty( $plugin["options"] ) || ! is_array( $plugin["options"] ) ) { continue; } foreach ( $plugin["options"] as $option => $value ) { update_option( (string) $option, $value ); } } } } update_option( "blogname", ' . var_export( $title, true ) . ' ); update_option( "permalink_structure", "/%postname%/" ); docs_md_import(); if ( function_exists( "docs_md_mirror_theme_export_copy" ) ) { docs_md_mirror_theme_export_copy( get_stylesheet_directory() ); }' . $disable_welcome . ' flush_rewrite_rules(); } catch ( Throwable $e ) { echo "Edit setup failed: " . $e->getMessage(); throw $e; }',
		),
	),
);

$build = array(
	'$schema'           => 'https://playground.wordpress.net/blueprint-schema.json',
	'landingPage'       => '/',
	'login'             => false,
	'preferredVersions' => array(
		'wp'  => 'latest',
		'php' => '8.3',
	),
	'steps'             => array(
		array(
			'step'   => 'defineWpConfigConsts',
			'consts' => array(
				'DOCS_ROOT'        => $content,
				'DOCS_SITE_CONFIG' => '/docs-site.json',
				'WP_DEBUG'         => false,
			),
		),
		array(
			'step' => 'runPHP',
			'code' => '<?php require "/wordpress/wp-load.php"; require_once ABSPATH . "wp-admin/includes/plugin.php"; switch_theme("playground-docs"); activate_plugin("docs-markdown/docs-markdown.php"); activate_plugin("stillpress/static-site-generator.php"); define("DOCS_SITE_PLUGINS_STRICT", true); require "/install-site-plugins.php"; update_option("blogname", ' . var_export( $title, true ) . '); update_option("blogdescription", "Documentation"); update_option("permalink_structure", "/%postname%/"); docs_md_import(); flush_rewrite_rules(); $exporter = new SSGWP_Static_Exporter(); $result = $exporter->export_to_directory("/output/site", array("url_mode" => "relative", "fetch_mode" => "internal", "copy_plugins" => true, "generate_sitemap" => true, "include_manifest" => false)); file_put_contents("/output/export-summary.json", json_encode($result));',
		),
	),
);

$serve = array(
	'$schema'           => 'https://playground.wordpress.net/blueprint-schema.json',
	'landingPage'       => '/',
	'login'             => true,
	'preferredVersions' => array(
		'wp'  => 'latest',
		'php' => '8.3',
	),
	'steps'             => array(
		array(
			'step'   => 'defineWpConfigConsts',
			'consts' => array(
				'DOCS_ROOT'        => $content,
				'DOCS_SITE_CONFIG' => '/docs-site.json',
			),
		),
		array(
			'step' => 'runPHP',
			'code' => '<?php require "/wordpress/wp-load.php"; require_once ABSPATH . "wp-admin/includes/plugin.php"; switch_theme("playground-docs"); activate_plugin("docs-markdown/docs-markdown.php"); require "/install-site-plugins.php"; update_option("blogname", ' . var_export( $title, true ) . '); update_option("permalink_structure", "/%postname%/"); docs_md_import();' . $disable_welcome . ' flush_rewrite_rules();',
		),
	),
);

$site_plugins = json_decode( (string) file_get_contents( $kit . '/site-plugins.json' ), true );
$plugin_steps = array();
if ( is_array( $site_plugins ) && ! empty( $site_plugins['plugins'] ) ) {
	foreach ( $site_plugins['plugins'] as $plugin ) {
		$source = $plugin['source'] ?? array();
		if ( ( $source['type'] ?? '' ) === 'github' && ! empty( $source['releaseZip'] ) ) {
			$plugin_steps[] = array(
				'step'       => 'installPlugin',
				'pluginData' => array(
					'resource' => 'url',
					'url'      => $source['releaseZip'],
				),
				'options'    => array( 'activate' => ! empty( $plugin['activate'] ) ),
			);
		} elseif ( ( $source['type'] ?? '' ) === 'wordpress.org' && ! empty( $source['slug'] ) ) {
			$plugin_steps[] = array(
				'step'       => 'installPlugin',
				'pluginData' => array(
					'resource' => 'wordpress.org/plugins',
					'slug'     => $source['slug'],
				),
				'options'    => array( 'activate' => ! empty( $plugin['activate'] ) ),
			);
		}
	}
}
$insert_at = 0;
foreach ( $edit['steps'] as $index => $step ) {
	if ( ( $step['step'] ?? '' ) === 'installPlugin' && ( ( $step['pluginData']['path'] ?? '' ) === $kit_dir . '/plugins/docs-markdown' ) ) {
		$insert_at = $index + 1;
		break;
	}
}
array_splice( $edit['steps'], $insert_at, 0, $plugin_steps );

$flags = JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE;
file_put_contents( $kit . '/blueprints/edit.json', json_encode( $edit, $flags ) . "\n" );
file_put_contents( $kit . '/blueprints/build.json', json_encode( $build, $flags ) . "\n" );
file_put_contents( $kit . '/blueprints/serve.json', json_encode( $serve, $flags ) . "\n" );
echo "Wrote blueprints from docs-site.json\n";
