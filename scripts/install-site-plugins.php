<?php
/**
 * Install and configure the frontend plugins listed in site-plugins.json.
 *
 * Used by the edit, serve, and build blueprints so the Playground editor and
 * the static export load the same plugins.
 *
 * Config path: /site-plugins.json
 */

if ( ! defined( 'ABSPATH' ) ) {
	require '/wordpress/wp-load.php';
}

require_once ABSPATH . 'wp-admin/includes/plugin.php';
require_once ABSPATH . 'wp-admin/includes/file.php';

/**
 * Read the plugin list.
 *
 * @return array
 */
function docs_site_plugins_config() {
	$path = '/site-plugins.json';
	if ( ! is_readable( $path ) ) {
		throw new RuntimeException( 'site-plugins.json was not found at /site-plugins.json.' );
	}

	$config = json_decode( (string) file_get_contents( $path ), true );
	if ( ! is_array( $config ) || empty( $config['plugins'] ) || ! is_array( $config['plugins'] ) ) {
		throw new RuntimeException( 'site-plugins.json must contain a plugins array.' );
	}

	return $config['plugins'];
}

/**
 * Download a URL body.
 *
 * @param string $url URL.
 * @return string
 */
function docs_site_plugins_download( $url ) {
	$response = wp_remote_get(
		$url,
		array(
			'timeout'     => 60,
			'redirection' => 5,
			'headers'     => array(
				'User-Agent' => 'wp-playground-docs-site-plugins',
				'Accept'     => 'application/vnd.github+json, application/zip, */*',
			),
		)
	);

	if ( is_wp_error( $response ) ) {
		throw new RuntimeException( $response->get_error_message() );
	}

	$code = (int) wp_remote_retrieve_response_code( $response );
	if ( 200 !== $code ) {
		throw new RuntimeException( 'Download failed with HTTP ' . $code . ' for ' . $url );
	}

	return (string) wp_remote_retrieve_body( $response );
}

/**
 * Resolve the zip URL for one plugin entry.
 *
 * @param array $plugin Plugin config.
 * @return string
 */
function docs_site_plugins_zip_url( array $plugin ) {
	$source = isset( $plugin['source'] ) && is_array( $plugin['source'] ) ? $plugin['source'] : array();
	$type   = isset( $source['type'] ) ? (string) $source['type'] : '';

	if ( 'zip' === $type ) {
		if ( empty( $source['url'] ) ) {
			throw new RuntimeException( 'Zip plugin source needs a url.' );
		}
		return (string) $source['url'];
	}

	if ( 'wordpress.org' === $type ) {
		$slug = ! empty( $source['slug'] ) ? (string) $source['slug'] : (string) $plugin['slug'];
		return 'https://downloads.wordpress.org/plugin/' . rawurlencode( $slug ) . '.latest-stable.zip';
	}

	if ( 'github' === $type ) {
		if ( ! empty( $source['releaseZip'] ) ) {
			return (string) $source['releaseZip'];
		}

		if ( empty( $source['repo'] ) ) {
			throw new RuntimeException( 'GitHub plugin source needs a repo.' );
		}

		$repo = (string) $source['repo'];
		if ( ! empty( $source['release'] ) && 'latest' !== $source['release'] ) {
			throw new RuntimeException( 'GitHub release installs need releaseZip, or release set to latest.' );
		}

		if ( empty( $source['ref'] ) ) {
			$release = json_decode( docs_site_plugins_download( 'https://api.github.com/repos/' . $repo . '/releases/latest' ), true );
			if ( is_array( $release ) && ! empty( $release['assets'] ) && is_array( $release['assets'] ) ) {
				foreach ( $release['assets'] as $asset ) {
					if ( ! empty( $asset['browser_download_url'] ) && preg_match( '/\.zip$/i', (string) $asset['name'] ) ) {
						return (string) $asset['browser_download_url'];
					}
				}
			}
		}

		$ref = ! empty( $source['ref'] ) ? (string) $source['ref'] : 'main';
		return 'https://github.com/' . $repo . '/archive/refs/heads/' . rawurlencode( $ref ) . '.zip';
	}

	throw new RuntimeException( 'Unknown plugin source type: ' . $type );
}

/**
 * Find the directory that contains the plugin bootstrap file.
 *
 * @param string $root Extracted directory.
 * @return string
 */
function docs_site_plugins_find_root( $root ) {
	$candidates = array( $root );
	$children   = glob( trailingslashit( $root ) . '*', GLOB_ONLYDIR );
	if ( is_array( $children ) ) {
		$candidates = array_merge( $candidates, $children );
	}

	foreach ( $candidates as $dir ) {
		$php_files = glob( trailingslashit( $dir ) . '*.php' );
		if ( ! is_array( $php_files ) ) {
			continue;
		}
		foreach ( $php_files as $file ) {
			$headers = get_file_data( $file, array( 'Name' => 'Plugin Name' ) );
			if ( ! empty( $headers['Name'] ) ) {
				return $dir;
			}
		}
	}

	throw new RuntimeException( 'The downloaded zip does not contain a WordPress plugin.' );
}

/**
 * Copy a directory.
 *
 * @param string $from Source.
 * @param string $to   Destination.
 */
function docs_site_plugins_copy_dir( $from, $to ) {
	wp_mkdir_p( $to );
	$iterator = new RecursiveIteratorIterator(
		new RecursiveDirectoryIterator( $from, FilesystemIterator::SKIP_DOTS ),
		RecursiveIteratorIterator::SELF_FIRST
	);

	foreach ( $iterator as $item ) {
		$target = $to . substr( $item->getPathname(), strlen( $from ) );
		if ( $item->isDir() ) {
			wp_mkdir_p( $target );
		} else {
			wp_mkdir_p( dirname( $target ) );
			copy( $item->getPathname(), $target );
		}
	}
}

/**
 * Delete a directory.
 *
 * @param string $dir Directory.
 */
function docs_site_plugins_rmdir( $dir ) {
	if ( ! is_dir( $dir ) ) {
		return;
	}

	$iterator = new RecursiveIteratorIterator(
		new RecursiveDirectoryIterator( $dir, FilesystemIterator::SKIP_DOTS ),
		RecursiveIteratorIterator::CHILD_FIRST
	);

	foreach ( $iterator as $item ) {
		if ( $item->isDir() ) {
			rmdir( $item->getPathname() );
		} else {
			unlink( $item->getPathname() );
		}
	}

	rmdir( $dir );
}

/**
 * Plugin basename for an installed slug.
 *
 * @param string $slug Plugin folder.
 * @return string
 */
function docs_site_plugins_basename( $slug ) {
	$dir = trailingslashit( WP_PLUGIN_DIR ) . $slug;
	if ( file_exists( $dir . '/' . $slug . '.php' ) ) {
		return $slug . '/' . $slug . '.php';
	}

	$php_files = glob( $dir . '/*.php' );
	if ( is_array( $php_files ) ) {
		foreach ( $php_files as $file ) {
			$headers = get_file_data( $file, array( 'Name' => 'Plugin Name' ) );
			if ( ! empty( $headers['Name'] ) ) {
				return $slug . '/' . basename( $file );
			}
		}
	}

	throw new RuntimeException( 'Installed plugin ' . $slug . ' has no bootstrap file.' );
}

/**
 * Install one plugin if it is not already present.
 *
 * @param array $plugin Plugin config.
 */
function docs_site_plugins_install( array $plugin ) {
	$slug = isset( $plugin['slug'] ) ? sanitize_key( (string) $plugin['slug'] ) : '';
	if ( '' === $slug ) {
		throw new RuntimeException( 'Each plugin needs a slug.' );
	}

	$target = trailingslashit( WP_PLUGIN_DIR ) . $slug;
	if ( ! is_dir( $target ) ) {
		if ( ! class_exists( 'ZipArchive' ) ) {
			throw new RuntimeException( 'ZipArchive is required to install site plugins.' );
		}

		$zip_url  = docs_site_plugins_zip_url( $plugin );
		$tmp_zip  = wp_tempnam( $slug . '.zip' );
		$tmp_dir  = trailingslashit( get_temp_dir() ) . 'site-plugin-' . $slug . '-' . wp_generate_password( 8, false );
		file_put_contents( $tmp_zip, docs_site_plugins_download( $zip_url ) );
		wp_mkdir_p( $tmp_dir );

		$zip = new ZipArchive();
		if ( true !== $zip->open( $tmp_zip ) ) {
			throw new RuntimeException( 'Could not open plugin zip for ' . $slug );
		}
		$zip->extractTo( $tmp_dir );
		$zip->close();

		$root = docs_site_plugins_find_root( $tmp_dir );
		docs_site_plugins_copy_dir( $root, $target );
		docs_site_plugins_rmdir( $tmp_dir );
		unlink( $tmp_zip );
	}

	$activate = ! isset( $plugin['activate'] ) || (bool) $plugin['activate'];
	if ( $activate ) {
		wp_clean_plugins_cache();
		$basename = docs_site_plugins_basename( $slug );
		$result   = activate_plugin( $basename );
		if ( is_wp_error( $result ) ) {
			throw new RuntimeException( $result->get_error_message() );
		}
		docs_site_plugins_boot_after_init( $basename );
	}

	if ( ! empty( $plugin['options'] ) && is_array( $plugin['options'] ) ) {
		foreach ( $plugin['options'] as $option => $value ) {
			update_option( (string) $option, $value );
		}
	}
}

/**
 * Blueprint PHP runs after WordPress init. A plugin activated here misses
 * init hooks, so register Code Block Pro immediately when that happens.
 *
 * @param string $basename Plugin basename.
 */
function docs_site_plugins_boot_after_init( $basename ) {
	if ( ! did_action( 'init' ) ) {
		return;
	}

	$plugin_file = WP_PLUGIN_DIR . '/' . $basename;
	if ( is_readable( $plugin_file ) ) {
		include_once $plugin_file;
	}

	if ( 'code-block-pro/code-block-pro.php' === $basename && ! WP_Block_Type_Registry::get_instance()->is_registered( 'kevinbatdorf/code-block-pro' ) ) {
		register_block_type( WP_PLUGIN_DIR . '/code-block-pro/build' );
		wp_set_script_translations( 'kevinbatdorf/code-block-pro', 'code-block-pro' );
		wp_add_inline_script(
			'kevinbatdorf-code-block-pro-view-script',
			'window.codeBlockPro = ' . wp_json_encode(
				array(
					'pluginUrl' => esc_url_raw( plugin_dir_url( $plugin_file ) ),
				)
			) . ';'
		);
	}
}

foreach ( docs_site_plugins_config() as $plugin ) {
	if ( ! is_array( $plugin ) ) {
		throw new RuntimeException( 'Each plugins entry must be an object.' );
	}
	try {
		docs_site_plugins_install( $plugin );
	} catch ( Throwable $e ) {
		$slug = isset( $plugin['slug'] ) ? (string) $plugin['slug'] : 'unknown';
		error_log( 'Site plugin install failed for ' . $slug . ': ' . $e->getMessage() );
		if ( defined( 'DOCS_SITE_PLUGINS_STRICT' ) && DOCS_SITE_PLUGINS_STRICT ) {
			throw $e;
		}
	}
}
