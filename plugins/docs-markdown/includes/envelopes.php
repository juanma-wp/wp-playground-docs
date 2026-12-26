<?php
/**
 * Lossless Markdown envelopes for blocks that have no Markdown equivalent.
 *
 * The comment format matches the public DocsPress envelope shape:
 * <!-- docspress:block {json} --> preview <!-- /docspress:block -->
 * This file is an independent PHP implementation. It does not include
 * DocsPress src/ code.
 *
 * @package DocsMarkdown
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Replace envelope comments with ```block fences php-toolkit can restore.
 *
 * @param string $markdown Markdown source.
 * @return string Markdown with envelopes rewritten as block fences.
 */
function docs_md_envelopes_to_block_fences( $markdown ) {
	return docs_md_map_markdown_regions(
		$markdown,
		static function ( $chunk ) {
			return preg_replace_callback(
				'/<!--\s*docspress:block\s*([\s\S]*?)-->\s*\n?([\s\S]*?)<!--\s*\/docspress:block\s*-->/',
				static function ( $match ) {
					$config = docs_md_parse_envelope_config( $match[1] );
					if ( ! $config || empty( $config['serialized'] ) ) {
						return $match[0];
					}
					$serialized = trim( (string) $config['serialized'] );
					$fence      = str_repeat( '`', max( 3, docs_md_longest_run( $serialized, '`' ) + 1 ) );
					return $fence . "block\n" . $serialized . "\n" . $fence;
				},
				$chunk
			);
		}
	);
}

/**
 * Replace ```block fences with envelope comments.
 *
 * An unchanged serialized block reuses the original envelope bytes.
 *
 * @param string $markdown Patched Markdown, which may contain ```block fences.
 * @param string $original Original Markdown, which may contain envelopes.
 * @return string Markdown with envelopes restored.
 */
function docs_md_block_fences_to_envelopes( $markdown, $original ) {
	$original_by_serialized = docs_md_original_envelopes_by_serialized( $original );

	return preg_replace_callback(
		'/^(`{3,})block[^\n]*\n([\s\S]*?)^\1[ \t]*$/m',
		static function ( $match ) use ( $original_by_serialized ) {
			$serialized = trim( $match[2] );
			if ( isset( $original_by_serialized[ $serialized ] ) ) {
				return $original_by_serialized[ $serialized ];
			}
			return docs_md_serialize_envelope( $serialized );
		},
		(string) $markdown
	);
}

/**
 * Parse the JSON object stored in an envelope opener.
 *
 * @param string $raw JSON text.
 * @return array|null Parsed config, or null when the JSON is unusable.
 */
function docs_md_parse_envelope_config( $raw ) {
	$config = json_decode( trim( (string) $raw ), true );
	if ( ! is_array( $config ) ) {
		return null;
	}
	if ( isset( $config['version'] ) && 1 !== (int) $config['version'] ) {
		return null;
	}
	$name = isset( $config['name'] ) ? (string) $config['name'] : '';
	if ( ! preg_match( '/^[a-z][a-z0-9_-]*\/[a-z][a-z0-9_-]*$/', $name ) ) {
		return null;
	}
	if ( empty( $config['serialized'] ) && ! empty( $config['attrs'] ) && is_array( $config['attrs'] ) ) {
		$config['serialized'] = '<!-- wp:' . $name . ' ' . wp_json_encode( $config['attrs'] ) . ' /-->';
	} elseif ( empty( $config['serialized'] ) ) {
		$config['serialized'] = '<!-- wp:' . $name . ' /-->';
	}
	return $config;
}

/**
 * Build one envelope for a serialized block.
 *
 * @param string $serialized Block markup.
 * @return string Envelope Markdown.
 */
function docs_md_serialize_envelope( $serialized ) {
	$blocks = parse_blocks( $serialized );
	$name   = 'core/missing';
	foreach ( $blocks as $block ) {
		if ( ! empty( $block['blockName'] ) ) {
			$name = $block['blockName'];
			break;
		}
	}

	$payload = docs_md_envelope_json(
		array(
			'version'    => 1,
			'name'       => $name,
			'serialized' => $serialized,
		)
	);
	$preview = docs_md_envelope_preview( $name, $serialized );
	return "<!-- docspress:block\n" . $payload . "\n-->\n" . $preview . "\n<!-- /docspress:block -->";
}

/**
 * Encode envelope JSON so the HTML comment cannot be closed early.
 *
 * @param array $config Envelope config.
 * @return string Pretty JSON.
 */
function docs_md_envelope_json( array $config ) {
	$json = wp_json_encode( $config, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES );
	return str_replace(
		array( '--', '<', '>', '&' ),
		array( '\u002d\u002d', '\u003c', '\u003e', '\u0026' ),
		(string) $json
	);
}

/**
 * Readable Markdown preview for an enveloped block.
 *
 * @param string $name       Block name.
 * @param string $serialized Block markup.
 * @return string Preview Markdown.
 */
function docs_md_envelope_preview( $name, $serialized ) {
	if ( 'core/separator' === $name ) {
		return '---';
	}

	$text = trim( wp_strip_all_tags( preg_replace( '/<!--\s*\/?wp:[\s\S]*?-->/', '', $serialized ) ) );
	$text = preg_replace( '/\s+/', ' ', (string) $text );
	if ( '' === $text ) {
		return '**WordPress block: `' . $name . '`**';
	}
	return '**' . $name . ":** " . $text;
}

/**
 * Map original envelope source by the serialized block it restores.
 *
 * @param string $markdown Original Markdown.
 * @return array<string,string> Serialized block to envelope source.
 */
function docs_md_original_envelopes_by_serialized( $markdown ) {
	$map = array();
	docs_md_map_markdown_regions(
		$markdown,
		static function ( $chunk ) use ( &$map ) {
			if ( preg_match_all( '/<!--\s*docspress:block\s*([\s\S]*?)-->\s*\n?[\s\S]*?<!--\s*\/docspress:block\s*-->/', $chunk, $matches, PREG_SET_ORDER ) ) {
				foreach ( $matches as $match ) {
					$config = docs_md_parse_envelope_config( $match[1] );
					if ( $config && ! empty( $config['serialized'] ) ) {
						$map[ trim( (string) $config['serialized'] ) ] = $match[0];
					}
				}
			}
			return $chunk;
		}
	);
	return $map;
}

/**
 * Apply a callback to Markdown outside fenced code blocks.
 *
 * @param string   $markdown Markdown source.
 * @param callable $callback Receives one unfenced chunk.
 * @return string Rewritten Markdown.
 */
function docs_md_map_markdown_regions( $markdown, $callback ) {
	$parts  = preg_split( '/(^`{3,}[^\n]*\n[\s\S]*?^`{3,}\s*$)/m', (string) $markdown, -1, PREG_SPLIT_DELIM_CAPTURE );
	$result = '';
	foreach ( $parts as $index => $part ) {
		$result .= ( 1 === $index % 2 ) ? $part : $callback( $part );
	}
	return $result;
}

/**
 * Longest run of one character in a string.
 *
 * @param string $text Text to scan.
 * @param string $char Character to count.
 * @return int Longest run.
 */
function docs_md_longest_run( $text, $char ) {
	$longest = 0;
	if ( preg_match_all( '/' . preg_quote( $char, '/' ) . '+/', (string) $text, $matches ) ) {
		foreach ( $matches[0] as $run ) {
			$longest = max( $longest, strlen( $run ) );
		}
	}
	return $longest;
}
