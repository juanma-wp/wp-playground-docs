<?php
/**
 * GitHub export URLs for Playground.
 *
 * Playground custom-paths export compares one repository directory with the
 * same path in the Playground filesystem. The compared directory must exist
 * in Playground, and every file under the repository directory must be
 * present there. Otherwise the export treats the missing files as deletions
 * and can stall while it walks the repository.
 *
 * @package DocsMarkdown
 */

/**
 * Repository paths that an edit session can change.
 *
 * @param array<string,mixed> $config Site config.
 * @return array<int,string>
 */
function docs_md_export_source_paths( array $config ) {
	$paths = array();
	if ( ! empty( $config['themeDir'] ) ) {
		$paths[] = trim( (string) $config['themeDir'], '/' );
	}
	$has_sections = ! empty( $config['sections'] ) && is_array( $config['sections'] );
	if ( $has_sections ) {
		foreach ( $config['sections'] as $section ) {
			if ( is_array( $section ) && ! empty( $section['contentDir'] ) ) {
				$paths[] = trim( (string) $section['contentDir'], '/' );
			}
		}
	} elseif ( ! empty( $config['contentDir'] ) ) {
		$paths[] = trim( (string) $config['contentDir'], '/' );
	}
	$paths = array_values( array_unique( array_filter( $paths ) ) );
	return $paths ? $paths : array( 'docs/content', 'docs/theme' );
}

/**
 * Shared repository directory for Markdown and theme exports.
 *
 * @param array<string,mixed> $config Site config.
 * @return string Directory path without a leading slash.
 */
function docs_md_export_root_from_config( array $config ) {
	$paths  = docs_md_export_source_paths( $config );
	$prefix = explode( '/', $paths[0] );
	foreach ( $paths as $path ) {
		$parts = explode( '/', $path );
		$keep  = 0;
		while ( $keep < count( $prefix ) && $keep < count( $parts ) && $prefix[ $keep ] === $parts[ $keep ] ) {
			++$keep;
		}
		$prefix = array_slice( $prefix, 0, $keep );
	}
	return implode( '/', $prefix );
}

/**
 * Playground URL that opens a Markdown page and pre-fills GitHub export.
 *
 * @param array<string,mixed> $config        Site config.
 * @param string              $markdown_path Public Markdown path.
 * @return string
 */
function docs_md_github_export_url( array $config, $markdown_path ) {
	$repo      = ! empty( $config['repository'] ) ? (string) $config['repository'] : '';
	$branch    = ! empty( $config['branch'] ) ? (string) $config['branch'] : 'main';
	$kit_dir   = ! empty( $config['kitDir'] ) ? trim( (string) $config['kitDir'], '/' ) : 'docs';
	$root      = docs_md_export_root_from_config( $config );
	$blueprint_path = ! empty( $config['editBlueprint'] ) ? trim( (string) $config['editBlueprint'], '/' ) : $kit_dir . '/blueprints/edit.json';
	$blueprint = 'https://raw.githubusercontent.com/' . $repo . '/' . $branch . '/' . $blueprint_path;
	$params    = array(
		'blueprint-url'              => $blueprint,
		'storage'                    => 'temp',
		'gh-ensure-auth'             => 'yes',
		'ghexport-repo-url'          => 'https://github.com/' . $repo,
		'ghexport-content-type'      => 'custom-paths',
		'ghexport-playground-root'   => '/' . $root,
		'ghexport-repo-root'         => '/' . $root,
		'ghexport-pr-action'         => 'create',
		'ghexport-commit-message'    => $markdown_path ? 'Docs: update ' . $markdown_path : 'Docs: update documentation',
		'url'                        => $markdown_path ? '/wp-admin/?docs_md_edit=' . $markdown_path : '/wp-admin/edit.php?post_type=page',
		'ghexport-allow-include-zip' => 'no',
	);
	return 'https://playground.wordpress.net/?' . http_build_query( $params, '', '&', PHP_QUERY_RFC3986 ) . '&ghexport-path=.';
}
