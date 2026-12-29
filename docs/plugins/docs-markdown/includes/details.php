<?php
/**
 * Convert Markdown <details> regions to core/details and back.
 *
 * @package DocsMarkdown
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Rewrite imported HTML details blocks as core/details.
 *
 * CommonMark may keep a details element in one HTML block, or split it around
 * inner Markdown. Both shapes become one Details block.
 *
 * @param string $markup Block markup from MarkdownConsumer.
 * @return string Block markup with core/details blocks.
 */
function docs_md_convert_details_blocks( $markup ) {
	$blocks = parse_blocks( (string) $markup );
	$out    = array();
	$count  = count( $blocks );

	for ( $index = 0; $index < $count; $index++ ) {
		$block = $blocks[ $index ];
		if ( ! docs_md_is_details_open_block( $block ) ) {
			if ( null !== ( $block['blockName'] ?? null ) || '' !== trim( (string) ( $block['innerHTML'] ?? '' ) ) ) {
				$out[] = $block;
			}
			continue;
		}

		$chunk = array( $block );
		if ( ! docs_md_details_chunk_is_closed( $chunk ) ) {
			while ( $index + 1 < $count ) {
				++$index;
				$chunk[] = $blocks[ $index ];
				if ( docs_md_details_chunk_is_closed( $chunk ) ) {
					break;
				}
			}
		}

		$out[] = docs_md_details_block_from_chunk( $chunk );
	}

	return serialize_blocks( $out );
}

/**
 * Whether a parsed block opens a details region.
 *
 * @param array $block Parsed block.
 * @return bool
 */
function docs_md_is_details_open_block( array $block ) {
	if ( 'core/html' !== ( $block['blockName'] ?? '' ) ) {
		return false;
	}
	return (bool) preg_match( '/^\s*<details\b/i', (string) ( $block['innerHTML'] ?? '' ) );
}

/**
 * Whether collected blocks include the closing details tag.
 *
 * @param array[] $chunk Parsed blocks.
 * @return bool
 */
function docs_md_details_chunk_is_closed( array $chunk ) {
	foreach ( $chunk as $block ) {
		if ( preg_match( '/<\/details>/i', (string) ( $block['innerHTML'] ?? '' ) ) ) {
			return true;
		}
	}
	return false;
}

/**
 * Build one core/details block from imported blocks.
 *
 * @param array[] $chunk Opening HTML, inner blocks, and closing HTML.
 * @return array Parsed details block.
 */
function docs_md_details_block_from_chunk( array $chunk ) {
	$html = '';
	foreach ( $chunk as $block ) {
		if ( 'core/html' === ( $block['blockName'] ?? '' ) ) {
			$html .= (string) ( $block['innerHTML'] ?? '' );
		}
	}

	$summary = '';
	if ( preg_match( '/<summary\b[^>]*>([\s\S]*?)<\/summary>/i', $html, $match ) ) {
		$summary = trim( wp_strip_all_tags( $match[1] ) );
	}

	$inner_blocks = array();
	if ( 1 === count( $chunk ) ) {
		$inner_blocks = docs_md_details_inner_blocks_from_html( (string) ( $chunk[0]['innerHTML'] ?? '' ) );
	} else {
		foreach ( $chunk as $block ) {
			if ( 'core/html' === ( $block['blockName'] ?? '' ) ) {
				continue;
			}
			if ( null === ( $block['blockName'] ?? null ) ) {
				continue;
			}
			$inner_blocks[] = $block;
		}
	}

	if ( ! $inner_blocks ) {
		$inner_blocks[] = array(
			'blockName'    => 'core/paragraph',
			'attrs'        => array(),
			'innerBlocks'  => array(),
			'innerHTML'    => '<p></p>',
			'innerContent' => array( '<p></p>' ),
		);
	}

	$summary_html = '<summary>' . esc_html( $summary ) . '</summary>';
	$inner_html   = '<details class="wp-block-details">' . $summary_html . '</details>';

	return array(
		'blockName'    => 'core/details',
		'attrs'        => array(),
		'innerBlocks'  => $inner_blocks,
		'innerHTML'    => $inner_html,
		'innerContent' => array_merge(
			array( '<details class="wp-block-details">' . $summary_html ),
			array_fill( 0, count( $inner_blocks ), null ),
			array( '</details>' )
		),
	);
}

/**
 * Convert the body of a single HTML details element into blocks.
 *
 * @param string $html Details HTML.
 * @return array[] Parsed inner blocks.
 */
function docs_md_details_inner_blocks_from_html( $html ) {
	$body = (string) $html;
	$body = preg_replace( '/^[\s\S]*?<details\b[^>]*>/i', '', $body );
	$body = preg_replace( '/<\/details>[\s\S]*$/i', '', (string) $body );
	$body = preg_replace( '/<summary\b[^>]*>[\s\S]*?<\/summary>/i', '', (string) $body );
	$body = trim( (string) $body );
	if ( '' === $body ) {
		return array();
	}

	if ( false !== strpos( $body, '<!-- wp:' ) ) {
		$blocks = array();
		foreach ( parse_blocks( $body ) as $block ) {
			if ( null !== ( $block['blockName'] ?? null ) ) {
				$blocks[] = $block;
			}
		}
		return $blocks;
	}

	$consumer = new \WordPress\Markdown\MarkdownConsumer( $body );
	$markup   = $consumer->consume()->get_block_markup();
	$blocks   = array();
	foreach ( parse_blocks( $markup ) as $block ) {
		if ( null !== ( $block['blockName'] ?? null ) ) {
			$blocks[] = $block;
		}
	}
	return $blocks;
}

/**
 * Summary text from a saved core/details block.
 *
 * @param array $block Parsed block.
 * @return string
 */
function docs_md_details_summary( array $block ) {
	if ( ! empty( $block['attrs']['summary'] ) ) {
		return trim( wp_strip_all_tags( (string) $block['attrs']['summary'] ) );
	}
	if ( preg_match( '/<summary\b[^>]*>([\s\S]*?)<\/summary>/i', (string) ( $block['innerHTML'] ?? '' ), $match ) ) {
		return trim( wp_strip_all_tags( $match[1] ) );
	}
	return '';
}
