<?php
/**
 * Site sections from docs-site.json.
 *
 * A config without `sections` stays a docs-only site: Markdown in contentDir
 * is published at the site root, and stored paths stay unprefixed.
 *
 * @package DocsMarkdown
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

const DOCS_MD_SECTION_META = '_docs_md_section';

/**
 * Normalized site sections.
 *
 * @return array<int,array<string,string>>
 */
function docs_md_site_sections() {
	static $sections = null;
	if ( null !== $sections ) {
		return $sections;
	}

	$config = docs_md_site_config();
	$raw    = ( isset( $config['sections'] ) && is_array( $config['sections'] ) ) ? $config['sections'] : array();
	$out    = array();

	foreach ( $raw as $section ) {
		if ( ! is_array( $section ) ) {
			continue;
		}
		$type = isset( $section['type'] ) ? (string) $section['type'] : '';
		if ( ! in_array( $type, array( 'landing', 'docs', 'blog', 'search' ), true ) ) {
			continue;
		}
		$path = docs_md_normalize_section_path( $section['path'] ?? ( 'docs' === $type ? '/' : '/' ) );
		$id   = isset( $section['id'] ) ? sanitize_title( (string) $section['id'] ) : '';
		if ( '' === $id ) {
			$id = $type;
		}
		$content_dir = isset( $section['contentDir'] ) ? trim( (string) $section['contentDir'], '/' ) : '';
		if ( '' === $content_dir ) {
			$content_dir = trim( (string) ( $config['contentDir'] ?? 'docs/content' ), '/' );
		}
		$playground = isset( $section['playgroundRoot'] ) ? (string) $section['playgroundRoot'] : '';
		if ( '' === $playground ) {
			$playground = '/' . $content_dir;
		}
		$out[] = array(
			'id'             => $id,
			'type'           => $type,
			'path'           => $path,
			'contentDir'     => $content_dir,
			'playgroundRoot' => untrailingslashit( $playground ),
		);
	}

	if ( ! $out ) {
		$content_dir = trim( (string) ( $config['contentDir'] ?? 'docs/content' ), '/' );
		$playground  = (string) ( $config['playgroundContentRoot'] ?? '/docs/content' );
		$out[]       = array(
			'id'             => 'docs',
			'type'           => 'docs',
			'path'           => '/',
			'contentDir'     => $content_dir,
			'playgroundRoot' => untrailingslashit( $playground ? $playground : '/docs/content' ),
			'implicit'       => '1',
		);
	}

	$sections = $out;
	return $sections;
}

/**
 * Whether this site declares sections beyond the implicit docs-only layout.
 *
 * @return bool
 */
function docs_md_has_explicit_sections() {
	$sections = docs_md_site_sections();
	return empty( $sections[0]['implicit'] );
}

/**
 * Normalize a URL prefix to `/` or `/segment/`.
 *
 * @param string $path Raw path.
 * @return string
 */
function docs_md_normalize_section_path( $path ) {
	$path = trim( (string) $path );
	if ( '' === $path || '/' === $path ) {
		return '/';
	}
	return '/' . trim( $path, '/' ) . '/';
}

/**
 * One section by id.
 *
 * @param string $id Section id.
 * @return array<string,string>|null
 */
function docs_md_section_by_id( $id ) {
	foreach ( docs_md_site_sections() as $section ) {
		if ( $section['id'] === $id ) {
			return $section;
		}
	}
	return null;
}

/**
 * First section of a type.
 *
 * @param string $type landing or docs.
 * @return array<string,string>|null
 */
function docs_md_section_by_type( $type ) {
	foreach ( docs_md_site_sections() as $section ) {
		if ( $section['type'] === $type ) {
			return $section;
		}
	}
	return null;
}

/**
 * Section that owns a page.
 *
 * @param int $post_id Page ID.
 * @return array<string,string>
 */
function docs_md_page_section( $post_id ) {
	$id = (string) get_post_meta( $post_id, DOCS_MD_SECTION_META, true );
	if ( $id ) {
		$section = docs_md_section_by_id( $id );
		if ( $section ) {
			return $section;
		}
	}
	$docs = docs_md_section_by_type( 'docs' );
	return $docs ? $docs : docs_md_site_sections()[0];
}

/**
 * Filesystem root for a section.
 *
 * @param array<string,string> $section Section.
 * @return string
 */
function docs_md_section_root( array $section ) {
	if ( ! empty( $section['implicit'] ) && defined( 'DOCS_ROOT' ) ) {
		return DOCS_ROOT;
	}
	return $section['playgroundRoot'];
}

/**
 * Filesystem root for a page's Markdown file.
 *
 * @param int $post_id Page ID.
 * @return string
 */
function docs_md_page_root( $post_id ) {
	return docs_md_section_root( docs_md_page_section( $post_id ) );
}

/**
 * Public edit key for a Markdown file.
 *
 * Docs-only sites keep the historical unprefixed path. Multi-section sites
 * prefix the section id so landing/index.md and docs/index.md stay distinct.
 *
 * @param array<string,string> $section  Section.
 * @param string               $relative Path inside the section.
 * @return string
 */
function docs_md_public_path( array $section, $relative ) {
	$relative = ltrim( (string) $relative, '/' );
	if ( ! docs_md_has_explicit_sections() || 1 === count( docs_md_site_sections() ) ) {
		return $relative;
	}
	return $section['id'] . '/' . $relative;
}

/**
 * Split a public edit key into section and relative path.
 *
 * @param string $public Public path.
 * @return array{0:array<string,string>,1:string}
 */
function docs_md_split_public_path( $public ) {
	$public   = ltrim( str_replace( '\\', '/', (string) $public ), '/' );
	$sections = docs_md_site_sections();
	if ( docs_md_has_explicit_sections() && count( $sections ) > 1 ) {
		foreach ( $sections as $section ) {
			$prefix = $section['id'] . '/';
			if ( str_starts_with( $public, $prefix ) ) {
				return array( $section, substr( $public, strlen( $prefix ) ) );
			}
		}
	}
	$docs = docs_md_section_by_type( 'docs' );
	return array( $docs ? $docs : $sections[0], $public );
}

/**
 * Permalink for a Markdown file in a section.
 *
 * @param array<string,string> $section  Section.
 * @param string               $relative Section-relative Markdown path.
 * @return string
 */
function docs_md_section_permalink( array $section, $relative ) {
	$relative = ltrim( (string) $relative, '/' );
	$prefix   = '/' === $section['path'] ? '/' : $section['path'];

	if ( 'index.md' === $relative ) {
		return home_url( $prefix );
	}
	if ( str_ends_with( $relative, '/index.md' ) ) {
		$folder = substr( $relative, 0, -strlen( '/index.md' ) );
		return home_url( $prefix . $folder . '/' );
	}
	return home_url( $prefix . preg_replace( '/\.md$/', '', $relative ) . '/' );
}

/**
 * URL path of a section, without leading or trailing slashes.
 *
 * @param array<string,string> $section Section.
 * @return string
 */
function docs_md_section_url_path( array $section ) {
	return trim( $section['path'], '/' );
}

/**
 * Whether any configured section root is present on disk.
 *
 * @return bool
 */
function docs_md_any_section_root_exists() {
	foreach ( docs_md_site_sections() as $section ) {
		if ( is_dir( docs_md_section_root( $section ) ) ) {
			return true;
		}
	}
	return false;
}
