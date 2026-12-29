<?php
/**
 * Autoload the vendored php-toolkit Markdown stack.
 *
 * Markdown's patched CommonMark/YAML libraries ship a Composer autoloader.
 * DataLiberation's patched URL libraries are not needed for page conversion,
 * so they are left unloaded.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$docs_md_toolkit = __DIR__ . '/php-toolkit';

require_once $docs_md_toolkit . '/Markdown/vendor-patched/autoload.php';

spl_autoload_register(
	static function ( $class ) use ( $docs_md_toolkit ) {
		$prefixes = array(
			'WordPress\\Markdown\\'       => $docs_md_toolkit . '/Markdown/',
			'WordPress\\DataLiberation\\' => $docs_md_toolkit . '/DataLiberation/',
			'WordPress\\Filesystem\\'     => $docs_md_toolkit . '/Filesystem/',
			'WordPress\\ByteStream\\'     => $docs_md_toolkit . '/ByteStream/',
			'WordPress\\HttpClient\\'     => $docs_md_toolkit . '/HttpClient/',
			'WordPress\\XML\\'            => $docs_md_toolkit . '/XML/',
			'WordPress\\Encoding\\'       => $docs_md_toolkit . '/Encoding/',
		);

		$relative = null;
		$base     = null;
		foreach ( $prefixes as $prefix => $dir ) {
			if ( str_starts_with( $class, $prefix ) ) {
				$relative = substr( $class, strlen( $prefix ) );
				$base     = $dir;
				break;
			}
		}
		if ( null === $relative ) {
			return;
		}

		$parts = explode( '\\', $relative );
		$short = array_pop( $parts );
		$subdir = $parts ? implode( '/', $parts ) . '/' : '';
		$slug   = strtolower( str_replace( '_', '-', $short ) );

		$candidates = array(
			$base . $subdir . 'class-' . $slug . '.php',
			$base . $subdir . 'class-' . strtolower( $short ) . '.php',
			$base . $subdir . 'interface-' . $slug . '.php',
		);

		$iface_aliases = array(
			'DataFormatConsumer' => 'interface-data-format-consumer.php',
			'DataFormatProducer' => 'interface-data-format-producer.php',
			'EntityReader'       => 'interface-entity-reader.php',
			'EntityWriter'       => 'interface-entity-writer.php',
			'Filesystem'         => 'interface-filesystem.php',
		);
		if ( isset( $iface_aliases[ $short ] ) ) {
			$candidates[] = $base . $subdir . $iface_aliases[ $short ];
		}

		foreach ( $candidates as $file ) {
			if ( is_readable( $file ) ) {
				require_once $file;
				return;
			}
		}
	}
);
