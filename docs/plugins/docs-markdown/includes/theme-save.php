<?php
/**
 * Write Site Editor changes into the theme files.
 *
 * Create Block Theme is installed only in the edit blueprint. Saving global
 * styles, templates, template parts, or patterns calls its save routine, then
 * rewrites theme.json in the repository's existing format so the pull request
 * does not pick up formatting noise.
 *
 * @package DocsMarkdown
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Save Site Editor customizations after those records change.
 *
 * @param int     $post_id Post ID.
 * @param WP_Post $post    Saved post.
 */
function docs_md_maybe_save_theme_files( $post_id, $post ) {
	if ( ! $post instanceof WP_Post ) {
		return;
	}
	if ( ! in_array( $post->post_type, array( 'wp_global_styles', 'wp_template', 'wp_template_part', 'wp_block' ), true ) ) {
		return;
	}
	if ( wp_is_post_revision( $post_id ) || wp_is_post_autosave( $post_id ) ) {
		return;
	}
	// Opening the block editor creates an empty global-styles post. That is
	// not a Site Editor edit, and writing theme.json here dirties the export.
	if ( ! docs_md_theme_record_has_user_changes( $post ) ) {
		return;
	}
	docs_md_save_theme_files( 'wp_block' === $post->post_type );
}

/**
 * Whether a saved theme record contains a real Site Editor change.
 *
 * @param WP_Post $post Saved post.
 * @return bool
 */
function docs_md_theme_record_has_user_changes( $post ) {
	if ( 'wp_global_styles' === $post->post_type ) {
		return docs_md_global_styles_have_user_changes( $post->post_content );
	}
	if ( in_array( $post->post_type, array( 'wp_template', 'wp_template_part' ), true ) ) {
		return docs_md_template_differs_from_theme_file( $post );
	}
	return true;
}

/**
 * Whether user global styles contain customizations beyond the empty placeholder.
 *
 * @param string $content Post content JSON.
 * @return bool
 */
function docs_md_global_styles_have_user_changes( $content ) {
	$data = json_decode( (string) $content, true );
	if ( ! is_array( $data ) ) {
		return false;
	}
	foreach ( array( 'styles', 'settings' ) as $key ) {
		if ( ! empty( $data[ $key ] ) && is_array( $data[ $key ] ) ) {
			return true;
		}
	}
	return false;
}

/**
 * Whether a template or template part differs from the theme file.
 *
 * @param WP_Post $post Template post.
 * @return bool
 */
function docs_md_template_differs_from_theme_file( $post ) {
	$slug = (string) $post->post_name;
	if ( '' === $slug ) {
		return true;
	}
	$folder = 'wp_template_part' === $post->post_type ? 'parts' : 'templates';
	$path   = trailingslashit( get_stylesheet_directory() ) . $folder . '/' . $slug . '.html';
	if ( ! is_readable( $path ) ) {
		return true;
	}
	return docs_md_theme_markup_signature( $post->post_content ) !== docs_md_theme_markup_signature( (string) file_get_contents( $path ) );
}
add_action( 'save_post', 'docs_md_maybe_save_theme_files', 30, 2 );

/**
 * Persist database customizations into the active theme and the export copy.
 *
 * @return true|WP_Error
 */
function docs_md_save_theme_files( $save_patterns = false ) {
	static $saving = false;
	if ( $saving ) {
		return true;
	}
	if ( ! class_exists( 'CBT_Theme_JSON' ) || ! current_user_can( 'edit_theme_options' ) ) {
		return new WP_Error( 'docs_md_theme_save_unavailable', 'Create Block Theme is not available.' );
	}

	$saving    = true;
	$theme_dir = get_stylesheet_directory();
	$before    = docs_md_theme_file_snapshot( $theme_dir );

	try {
		if ( class_exists( 'CBT_Theme_Templates' ) ) {
			CBT_Theme_Templates::add_templates_to_local(
				'user',
				null,
				null,
				array(
					'localizeImages' => false,
				)
			);
			CBT_Theme_Templates::clear_user_templates_customizations();
			CBT_Theme_Templates::clear_user_template_parts_customizations();
		}
		CBT_Theme_JSON::add_theme_json_to_local( 'all' );
		if ( class_exists( 'CBT_Theme_Styles' ) ) {
			CBT_Theme_Styles::clear_user_styles_customizations();
		}
		docs_md_clear_user_global_styles();
		if ( $save_patterns && class_exists( 'CBT_Theme_Patterns' ) ) {
			CBT_Theme_Patterns::add_patterns_to_theme( array() );
		}
		docs_md_restore_unchanged_theme_files( $theme_dir, $before );
		docs_md_rewrite_theme_json( $theme_dir, isset( $before['theme.json'] ) ? $before['theme.json'] : '' );
		docs_md_mirror_theme_export_copy( $theme_dir );
		update_option( 'docs_md_theme_files_saved_at', time(), false );
		wp_cache_flush();
	} catch ( Throwable $error ) {
		$saving = false;
		return new WP_Error( 'docs_md_theme_save_failed', $error->getMessage() );
	}

	$saving = false;
	return true;
}

/**
 * Clear leftover Site Editor global styles after they have been written to theme.json.
 */
function docs_md_clear_user_global_styles() {
	$post_id = WP_Theme_JSON_Resolver::get_user_global_styles_post_id();
	if ( ! $post_id ) {
		return;
	}
	wp_update_post(
		array(
			'ID'           => $post_id,
			'post_content' => wp_slash(
				wp_json_encode(
					array(
						'version'                     => 3,
						'isGlobalStylesUserThemeJSON' => true,
					)
				)
			),
		)
	);
	WP_Theme_JSON_Resolver::clean_cached_data();
}

/**
 * Snapshot theme source files before a save.
 *
 * @param string $theme_dir Theme directory.
 * @return array<string,string>
 */
function docs_md_theme_file_snapshot( $theme_dir ) {
	$files = array();
	$root  = trailingslashit( $theme_dir );
	$iterator = new RecursiveIteratorIterator(
		new RecursiveDirectoryIterator( $theme_dir, FilesystemIterator::SKIP_DOTS )
	);
	foreach ( $iterator as $item ) {
		if ( ! $item->isFile() ) {
			continue;
		}
		$path = $item->getPathname();
		$relative = ltrim( str_replace( '\\', '/', substr( $path, strlen( $root ) ) ), '/' );
		if ( preg_match( '#^(theme\.json|templates/|parts/|patterns/)#', $relative ) ) {
			$files[ $relative ] = (string) file_get_contents( $path );
		}
	}
	return $files;
}

/**
 * Put back template files that Create Block Theme rewrote without a content change.
 *
 * @param string               $theme_dir Theme directory.
 * @param array<string,string> $before    Snapshot before the save.
 */
function docs_md_restore_unchanged_theme_files( $theme_dir, array $before ) {
	foreach ( $before as $relative => $contents ) {
		if ( 'theme.json' === $relative ) {
			continue;
		}
		$path = trailingslashit( $theme_dir ) . $relative;
		if ( ! is_readable( $path ) ) {
			continue;
		}
		$after = (string) file_get_contents( $path );
		// The editor serializer drops the trailing newline. Keep the repo newline
		// and leave files the user did not change byte-identical.
		$kept = docs_md_theme_file_with_repo_newline( $after, $contents );
		if ( $kept === $contents ) {
			if ( $after !== $contents ) {
				file_put_contents( $path, $contents );
			}
			continue;
		}
		if ( $after !== $kept ) {
			file_put_contents( $path, $kept );
		}
	}
}

/**
 * Keep the previous file's trailing newline on a rewritten theme file.
 *
 * @param string $after    Contents written by the editor or Create Block Theme.
 * @param string $before   Contents before the save.
 * @return string
 */
function docs_md_theme_file_with_repo_newline( $after, $before ) {
	$after = (string) $after;
	if ( str_ends_with( (string) $before, "\n" ) && ! str_ends_with( $after, "\n" ) ) {
		return $after . "\n";
	}
	return $after;
}

/**
 * Comparable signature for block template markup.
 *
 * @param string $markup Template HTML.
 * @return string
 */
function docs_md_theme_markup_signature( $markup ) {
	$markup = preg_replace( '/\s+/', ' ', (string) $markup );
	return trim( (string) $markup );
}

/**
 * Rewrite theme.json with the repository formatting and the previous schema URL.
 *
 * @param string $theme_dir Theme directory.
 * @param string $previous  theme.json before Create Block Theme wrote it.
 */
function docs_md_rewrite_theme_json( $theme_dir, $previous ) {
	$path = trailingslashit( $theme_dir ) . 'theme.json';
	if ( ! is_readable( $path ) ) {
		return;
	}
	$data = json_decode( (string) file_get_contents( $path ), true );
	if ( ! is_array( $data ) ) {
		return;
	}
	$old = json_decode( (string) $previous, true );
	if ( is_array( $old ) && ! empty( $old['$schema'] ) ) {
		$data['$schema'] = $old['$schema'];
	}
	if ( is_array( $old ) ) {
		$data = docs_md_order_theme_json( $data, $old );
		$data = docs_md_restore_theme_json_tokens( $data, $old );
	}
	$encoded = docs_md_encode_theme_json( $data, 0, is_array( $old ) ? $old : null ) . "\n";
	// A Site Editor save that did not change the authored theme.json must
	// leave the file byte-identical, including preset refs and key slashes.
	if ( is_string( $previous ) && '' !== $previous && docs_md_theme_json_equivalent( $encoded, $previous ) ) {
		file_put_contents( $path, $previous );
		return;
	}
	file_put_contents( $path, $encoded );
}

/**
 * Keep authored theme.json strings when WordPress rewrote them to CSS variables.
 *
 * @param mixed $data Current value.
 * @param mixed $old  Previous value.
 * @return mixed
 */
function docs_md_restore_theme_json_tokens( $data, $old ) {
	if ( is_string( $old ) && is_string( $data ) && docs_md_theme_json_token_matches( $old, $data ) ) {
		return $old;
	}
	if ( ! is_array( $data ) || ! is_array( $old ) ) {
		return $data;
	}
	foreach ( $data as $key => $value ) {
		if ( array_key_exists( $key, $old ) ) {
			$data[ $key ] = docs_md_restore_theme_json_tokens( $value, $old[ $key ] );
		}
	}
	return $data;
}

/**
 * Whether two theme.json strings are the same token in authored or CSS form.
 *
 * @param string $authored Previous string.
 * @param string $current  Current string.
 * @return bool
 */
function docs_md_theme_json_token_matches( $authored, $current ) {
	if ( $authored === $current ) {
		return true;
	}
	return docs_md_theme_json_preset_to_css( $authored ) === $current;
}

/**
 * Convert a theme.json preset reference to the CSS variable WordPress writes.
 *
 * @param string $value Theme.json string.
 * @return string
 */
function docs_md_theme_json_preset_to_css( $value ) {
	if ( ! is_string( $value ) || ! str_starts_with( $value, 'var:' ) ) {
		return $value;
	}
	return 'var(--wp--' . str_replace( '|', '--', substr( $value, 4 ) ) . ')';
}

/**
 * Whether two theme.json documents differ only by encoding or preset spelling.
 *
 * @param string $left  Encoded theme.json.
 * @param string $right Previous theme.json.
 * @return bool
 */
function docs_md_theme_json_equivalent( $left, $right ) {
	$left_data  = json_decode( (string) $left, true );
	$right_data = json_decode( (string) $right, true );
	if ( ! is_array( $left_data ) || ! is_array( $right_data ) ) {
		return false;
	}
	return docs_md_theme_json_normalize_tokens( $left_data ) === docs_md_theme_json_normalize_tokens( $right_data );
}

/**
 * Normalize preset refs and CSS variables for comparison.
 *
 * @param mixed $value Theme.json value.
 * @return mixed
 */
function docs_md_theme_json_normalize_tokens( $value ) {
	if ( is_string( $value ) ) {
		return docs_md_theme_json_preset_to_css( $value );
	}
	if ( ! is_array( $value ) ) {
		return $value;
	}
	foreach ( $value as $key => $item ) {
		$value[ $key ] = docs_md_theme_json_normalize_tokens( $item );
	}
	return $value;
}

/**
 * Keep the previous key order, then append new keys.
 *
 * @param array $data Current data.
 * @param array $old  Previous data.
 * @return array
 */
function docs_md_order_theme_json( array $data, array $old ) {
	$ordered = array();
	foreach ( $old as $key => $value ) {
		if ( ! array_key_exists( $key, $data ) ) {
			continue;
		}
		if ( is_array( $value ) && is_array( $data[ $key ] ) && docs_md_is_assoc( $value ) && docs_md_is_assoc( $data[ $key ] ) ) {
			$ordered[ $key ] = docs_md_order_theme_json( $data[ $key ], $value );
		} elseif ( is_array( $value ) && is_array( $data[ $key ] ) && ! docs_md_is_assoc( $data[ $key ] ) ) {
			$ordered[ $key ] = docs_md_order_theme_json_list( $data[ $key ], $value );
		} else {
			$ordered[ $key ] = $data[ $key ];
		}
	}
	foreach ( $data as $key => $value ) {
		if ( ! array_key_exists( $key, $ordered ) ) {
			$ordered[ $key ] = $value;
		}
	}
	return $ordered;
}

/**
 * Keep list item order and key order from the previous theme.json.
 *
 * @param array $data Current list.
 * @param array $old  Previous list.
 * @return array
 */
function docs_md_order_theme_json_list( array $data, array $old ) {
	$ordered = array();
	$used    = array();
	foreach ( $old as $old_item ) {
		$match = null;
		foreach ( $data as $index => $item ) {
			if ( isset( $used[ $index ] ) || ! is_array( $item ) || ! is_array( $old_item ) ) {
				continue;
			}
			$id_key = isset( $item['slug'] ) || isset( $old_item['slug'] ) ? 'slug' : 'name';
			if ( isset( $item[ $id_key ], $old_item[ $id_key ] ) && $item[ $id_key ] === $old_item[ $id_key ] ) {
				$match = $index;
				break;
			}
		}
		if ( null === $match ) {
			continue;
		}
		$used[ $match ] = true;
		$ordered[]      = docs_md_order_theme_json( $data[ $match ], $old_item );
	}
	foreach ( $data as $index => $item ) {
		if ( empty( $used[ $index ] ) ) {
			$ordered[] = $item;
		}
	}
	return $ordered;
}

/**
 * Whether an array uses string keys.
 *
 * @param array $value Array to inspect.
 * @return bool
 */
function docs_md_is_assoc( array $value ) {
	if ( array() === $value ) {
		return false;
	}
	return array_keys( $value ) !== range( 0, count( $value ) - 1 );
}

/**
 * Encode theme.json with tabs and compact scalar objects.
 *
 * @param mixed $value Value to encode.
 * @param int   $depth Indent depth.
 * @return string
 */
function docs_md_encode_theme_json( $value, $depth = 0, $previous = null ) {
	if ( ! is_array( $value ) ) {
		return wp_json_encode( $value, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE );
	}
	if ( array() === $value ) {
		return docs_md_is_assoc( $value ) ? '{}' : '[]';
	}
	$indent  = str_repeat( "\t", $depth );
	$inner   = str_repeat( "\t", $depth + 1 );
	$assoc   = docs_md_is_assoc( $value );
	$compact = false;
	if ( $compact ) {
		$parts = array();
		foreach ( $value as $key => $item ) {
			$encoded = docs_md_encode_theme_json( $item, 0 );
			$parts[] = $assoc ? wp_json_encode( (string) $key, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ) . ': ' . $encoded : $encoded;
		}
		return ( $assoc ? '{ ' : '[ ' ) . implode( ', ', $parts ) . ( $assoc ? ' }' : ' ]' );
	}
	$lines = array();
	foreach ( $value as $key => $item ) {
		$prev    = is_array( $previous ) && array_key_exists( $key, $previous ) ? $previous[ $key ] : null;
		$encoded = docs_md_encode_theme_json( $item, $depth + 1, $prev );
		$lines[] = $inner . ( $assoc ? wp_json_encode( (string) $key, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ) . ': ' : '' ) . $encoded;
	}
	return ( $assoc ? "{\n" : "[\n" ) . implode( ",\n", $lines ) . "\n" . $indent . ( $assoc ? '}' : ']' );
}

/**
 * Whether a previous theme.json value was written on one line.
 *
 * The previous tree is already decoded, so this treats a short scalar object
 * as compact only when every child is scalar and the object is small. Callers
 * that need the original line breaks compare against the previous value first.
 *
 * @param array $value Previous value.
 * @return bool
 */
function docs_md_theme_json_was_compact( array $value ) {
	return docs_md_theme_json_is_compact( $value );
}

/**
 * Whether a small scalar object or list should stay on one line.
 *
 * @param array $value Array to inspect.
 * @return bool
 */
function docs_md_theme_json_is_compact( array $value ) {
	if ( count( $value ) > 6 ) {
		return false;
	}
	foreach ( $value as $item ) {
		if ( is_array( $item ) ) {
			return false;
		}
	}
	$encoded = wp_json_encode( $value, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE );
	return is_string( $encoded ) && strlen( $encoded ) <= 120;
}

/**
 * Copy the active theme to the configured Playground export folder.
 *
 * @param string $theme_dir Active theme directory.
 */
function docs_md_mirror_theme_export_copy( $theme_dir ) {
	$export = untrailingslashit( docs_md_site_config_value( 'playgroundThemeRoot' ) );
	if ( '' === $export ) {
		return;
	}
	if ( untrailingslashit( $theme_dir ) === $export ) {
		return;
	}
	if ( ! is_dir( $export ) && ! wp_mkdir_p( $export ) ) {
		return;
	}
	$iterator = new RecursiveIteratorIterator(
		new RecursiveDirectoryIterator( $theme_dir, FilesystemIterator::SKIP_DOTS ),
		RecursiveIteratorIterator::SELF_FIRST
	);
	foreach ( $iterator as $item ) {
		$target = $export . substr( $item->getPathname(), strlen( untrailingslashit( $theme_dir ) ) );
		if ( $item->isDir() ) {
			if ( ! is_dir( $target ) ) {
				wp_mkdir_p( $target );
			}
			continue;
		}
		wp_mkdir_p( dirname( $target ) );
		copy( $item->getPathname(), $target );
	}
}

/**
 * REST status for the Site Editor guide.
 */
function docs_md_register_theme_save_route() {
	register_rest_route(
		'docs-markdown/v1',
		'/theme-save',
		array(
			'methods'             => 'GET',
			'permission_callback' => static function () {
				return current_user_can( 'edit_theme_options' );
			},
			'callback'            => static function () {
				return array(
					'savedAt' => (int) get_option( 'docs_md_theme_files_saved_at', 0 ),
					'ready'   => class_exists( 'CBT_Theme_JSON' ),
				);
			},
		)
	);
}
add_action( 'rest_api_init', 'docs_md_register_theme_save_route' );
