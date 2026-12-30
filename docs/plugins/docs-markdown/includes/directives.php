<?php
/**
 * Container and leaf Markdown directives.
 *
 * @package DocsMarkdown
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Convert registered directives in imported block markup.
 *
 * Unknown directives stay as the original paragraphs so the Markdown source
 * can be preserved verbatim.
 *
 * @param string $markup Block markup.
 * @return string
 */
function docs_md_convert_directive_blocks( $markup ) {
	$blocks = parse_blocks( (string) $markup );
	$out    = array();
	$count  = count( $blocks );

	for ( $index = 0; $index < $count; $index++ ) {
		$block = $blocks[ $index ];
		$text  = docs_md_block_plain_text( $block );
		$leaf  = docs_md_parse_leaf_directive( $text );
		if ( $leaf ) {
			$converted = docs_md_directive_to_block( $leaf );
			$out[]     = $converted ? $converted : $block;
			continue;
		}

		$open = docs_md_parse_container_open( $text );
		if ( ! $open ) {
			if ( null !== ( $block['blockName'] ?? null ) || '' !== trim( (string) ( $block['innerHTML'] ?? '' ) ) ) {
				$out[] = $block;
			}
			continue;
		}

		$chunk = array( $block );
		$body  = docs_md_container_body_from_open_text( $text );
		$closed = docs_md_text_closes_container( $text );
		while ( ! $closed && $index + 1 < $count ) {
			++$index;
			$chunk[] = $blocks[ $index ];
			$next    = docs_md_block_plain_text( $blocks[ $index ] );
			if ( docs_md_text_closes_container( $next ) ) {
				$closed = true;
				break;
			}
			$body .= ( '' === $body ? '' : "\n" ) . $next;
		}

		$directive = array(
			'name'  => $open['name'],
			'attrs' => $open['attrs'],
			'body'  => trim( $body ),
			'raw'   => docs_md_directive_chunk_text( $chunk ),
		);
		$converted = $closed ? docs_md_directive_to_block( $directive ) : null;
		if ( $converted ) {
			$out[] = $converted;
			continue;
		}
		foreach ( $chunk as $kept ) {
			$out[] = $kept;
		}
	}

	return serialize_blocks( $out );
}

/**
 * Convert a registered directive to a block.
 *
 * @param array $directive Parsed directive.
 * @return array|null
 */
function docs_md_directive_to_block( array $directive ) {
	$directives = docs_markdown_directives();
	$name       = $directive['name'];
	if ( empty( $directives[ $name ]['to_block'] ) ) {
		return null;
	}
	$block = call_user_func( $directives[ $name ]['to_block'], $directive );
	return is_array( $block ) ? $block : null;
}

/**
 * Serialize a directive block back to Markdown.
 *
 * @param array $block Parsed block.
 * @return string Empty when no directive owns the block.
 */
function docs_md_directive_block_to_markdown( array $block ) {
	$name = (string) ( $block['blockName'] ?? '' );
	foreach ( docs_markdown_directives() as $directive ) {
		if ( ( $directive['block'] ?? '' ) === $name && ! empty( $directive['to_markdown'] ) ) {
			$markdown = (string) call_user_func( $directive['to_markdown'], $block );
			if ( '' !== $markdown ) {
				return $markdown;
			}
		}
	}
	return '';
}

/**
 * Parse a leaf directive such as ::embed{src="https://example.com"}.
 *
 * @param string $text Block text.
 * @return array|null
 */
function docs_md_parse_leaf_directive( $text ) {
	$text = trim( (string) $text );
	if ( ! preg_match( '/^::([A-Za-z][A-Za-z0-9_-]*)\s*(\{.*\})?\s*$/', $text, $match ) ) {
		return null;
	}
	return array(
		'name'  => strtolower( $match[1] ),
		'attrs' => docs_md_parse_directive_attrs( $match[2] ?? '' ),
		'body'  => '',
		'raw'   => $text,
	);
}

/**
 * Parse a container opener such as :::embed{src="https://example.com"}.
 *
 * @param string $text Block text.
 * @return array|null
 */
function docs_md_parse_container_open( $text ) {
	$text = trim( (string) $text );
	$first = strtok( $text, "\n" );
	if ( ! preg_match( '/^:::([A-Za-z][A-Za-z0-9_-]*)\s*(\{.*\})?\s*$/', trim( (string) $first ), $match ) ) {
		return null;
	}
	return array(
		'name'  => strtolower( $match[1] ),
		'attrs' => docs_md_parse_directive_attrs( $match[2] ?? '' ),
	);
}

/**
 * Body text that follows a container opener inside the same block.
 *
 * @param string $text Block text.
 * @return string
 */
function docs_md_container_body_from_open_text( $text ) {
	$lines = preg_split( "/\r\n|\n|\r/", trim( (string) $text ) );
	array_shift( $lines );
	if ( $lines && ':::' === trim( (string) end( $lines ) ) ) {
		array_pop( $lines );
	}
	return trim( implode( "\n", $lines ) );
}

/**
 * Whether block text closes a container directive.
 *
 * @param string $text Block text.
 * @return bool
 */
function docs_md_text_closes_container( $text ) {
	$lines = preg_split( "/\r\n|\n|\r/", trim( (string) $text ) );
	return $lines && ':::' === trim( (string) end( $lines ) );
}

/**
 * Parse `{key="value"}` directive attributes.
 *
 * @param string $raw Attribute source.
 * @return array<string,string>
 */
function docs_md_parse_directive_attrs( $raw ) {
	$attrs = array();
	$raw   = trim( (string) $raw );
	if ( '' === $raw ) {
		return $attrs;
	}
	$raw = trim( $raw, '{}' );
	if ( preg_match_all( '/([A-Za-z_:][A-Za-z0-9_:.-]*)\s*=\s*("([^"]*)"|\'([^\']*)\'|([^\s}]+))/', $raw, $matches, PREG_SET_ORDER ) ) {
		foreach ( $matches as $match ) {
			$value = '';
			if ( isset( $match[3] ) && '' !== $match[3] ) {
				$value = $match[3];
			} elseif ( isset( $match[4] ) && '' !== $match[4] ) {
				$value = $match[4];
			} elseif ( isset( $match[5] ) ) {
				$value = $match[5];
			}
			$attrs[ $match[1] ] = $value;
		}
	}
	return $attrs;
}

/**
 * Plain text of a paragraph-like block.
 *
 * @param array $block Parsed block.
 * @return string
 */
function docs_md_block_plain_text( array $block ) {
	if ( 'core/paragraph' !== ( $block['blockName'] ?? '' ) ) {
		return '';
	}
	$html = (string) ( $block['innerHTML'] ?? '' );
	$html = preg_replace( '#^<p>#', '', trim( $html ) );
	$html = preg_replace( '#</p>$#', '', (string) $html );
	$html = str_replace( array( '<br>', '<br/>', '<br />' ), "\n", (string) $html );
	return html_entity_decode( wp_strip_all_tags( $html ), ENT_QUOTES | ENT_HTML5, 'UTF-8' );
}

/**
 * Combined plain text of a directive chunk.
 *
 * @param array[] $chunk Parsed blocks.
 * @return string
 */
function docs_md_directive_chunk_text( array $chunk ) {
	$parts = array();
	foreach ( $chunk as $block ) {
		$text = docs_md_block_plain_text( $block );
		if ( '' !== $text ) {
			$parts[] = $text;
		}
	}
	return implode( "\n", $parts );
}

/**
 * Build an HTML block that frames a live static demo.
 *
 * @param array $directive Parsed directive.
 * @return array|null
 */
function docs_md_demo_directive_to_block( array $directive ) {
	$src  = $directive['attrs']['src'] ?? '';
	$edit = $directive['attrs']['edit'] ?? '';
	$open = $directive['attrs']['open'] ?? $src;
	if ( '' === $src ) {
		return null;
	}
	$html  = '<div class="docs-demo">';
	$html .= '<iframe class="docs-demo-frame" src="' . esc_url( $src ) . '" title="Live demo" loading="lazy"></iframe>';
	$html .= '<p class="docs-demo-links"><a class="docs-demo-button" href="' . esc_url( $open ) . '">Open full demo</a>';
	if ( '' !== $edit ) {
		$html .= ' <a class="docs-demo-button" href="' . esc_url( $edit ) . '">Edit in Playground</a>';
	}
	$html .= '</p></div>';
	return array(
		'blockName'    => 'core/html',
		'attrs'        => array(
			'docsDemo' => array(
				'src'  => $src,
				'open' => $open,
				'edit' => $edit,
			),
		),
		'innerBlocks'  => array(),
		'innerHTML'    => $html,
		'innerContent' => array( $html ),
	);
}

/**
 * Serialize a demo HTML block back to a demo directive.
 *
 * @param array $block Parsed block.
 * @return string
 */
function docs_md_demo_block_to_markdown( array $block ) {
	$html = (string) ( $block['innerHTML'] ?? '' );
	if ( false === strpos( $html, 'docs-demo-frame' ) ) {
		return '';
	}
	$demo = $block['attrs']['docsDemo'] ?? array();
	$src  = $demo['src'] ?? '';
	if ( '' === $src && preg_match( '/src="([^"]+)"/', $html, $match ) ) {
		$src = $match[1];
	}
	if ( '' === $src ) {
		return '';
	}
	$src  = docs_md_authored_directive_url( $src );
	$open = docs_md_authored_directive_url( $demo['open'] ?? $src );
	$edit = docs_md_authored_directive_url( $demo['edit'] ?? '' );
	$attrs = 'src="' . $src . '"';
	if ( '' !== $open && $open !== $src ) {
		$attrs .= ' open="' . $open . '"';
	}
	if ( '' !== $edit ) {
		$attrs .= ' edit="' . $edit . '"';
	}
	return ':::demo{' . $attrs . "}\n[Open full demo](" . ( $open ? $open : $src ) . ")\n:::";
}

/**
 * Strip Playground scope from a directive URL before writing Markdown.
 *
 * @param string $url Directive URL.
 * @return string
 */
function docs_md_authored_directive_url( $url ) {
	$url = (string) $url;
	if ( '' === $url ) {
		return '';
	}
	if ( function_exists( 'docs_md_strip_playground_scope' ) ) {
		$url = docs_md_strip_playground_scope( $url );
	}
	return $url;
}

/**
 * Build a core/embed block from an embed directive.
 *
 * @param array $directive Parsed directive.
 * @return array|null
 */
function docs_md_embed_directive_to_block( array $directive ) {
	$src = $directive['attrs']['src'] ?? '';
	if ( '' === $src && preg_match( '/\((https?:[^)]+)\)/', (string) $directive['body'], $match ) ) {
		$src = $match[1];
	}
	if ( '' === $src ) {
		return null;
	}

	$provider = docs_md_embed_provider( $src );
	$attrs    = array(
		'url'              => $src,
		'type'             => 'video',
		'providerNameSlug' => $provider,
		'responsive'       => true,
	);
	if ( ! empty( $directive['attrs']['caption'] ) ) {
		$attrs['caption'] = $directive['attrs']['caption'];
	}
	if ( ! empty( $directive['attrs']['ratio'] ) ) {
		$attrs['className'] = 'docs-embed-ratio-' . sanitize_html_class( str_replace( '/', '-', $directive['attrs']['ratio'] ) );
	}

	$html = '<figure class="wp-block-embed is-type-video is-provider-' . esc_attr( $provider ) . ' wp-block-embed-' . esc_attr( $provider ) . '"><div class="wp-block-embed__wrapper">' . "\n" . esc_url( $src ) . "\n" . '</div></figure>';

	return array(
		'blockName'    => 'core/embed',
		'attrs'        => $attrs,
		'innerBlocks'  => array(),
		'innerHTML'    => $html,
		'innerContent' => array( $html ),
	);
}

/**
 * Serialize a core/embed block as an embed directive.
 *
 * @param array $block Parsed block.
 * @return string
 */
function docs_md_embed_block_to_markdown( array $block ) {
	$url = (string) ( $block['attrs']['url'] ?? '' );
	if ( '' === $url && preg_match( '#https?://[^\s<]+#', (string) ( $block['innerHTML'] ?? '' ), $match ) ) {
		$url = $match[0];
	}
	$title = '';
	if ( ! empty( $block['attrs']['caption'] ) ) {
		$title = wp_strip_all_tags( (string) $block['attrs']['caption'] );
	}
	if ( '' === $title ) {
		$title = $url;
	}

	$attrs = 'src="' . $url . '"';
	if ( ! empty( $block['attrs']['caption'] ) ) {
		$attrs .= ' caption="' . wp_strip_all_tags( (string) $block['attrs']['caption'] ) . '"';
	}
	if ( ! empty( $block['attrs']['className'] ) && preg_match( '/docs-embed-ratio-([0-9]+)-([0-9]+)/', (string) $block['attrs']['className'], $match ) ) {
		$attrs .= ' ratio="' . $match[1] . '/' . $match[2] . '"';
	}

	return ':::embed{' . $attrs . "}\n" . '[Vídeo: ' . $title . '](' . $url . ")\n:::\n\n";
}

/**
 * Provider slug for an embed URL.
 *
 * @param string $url Embed URL.
 * @return string
 */
function docs_md_embed_provider( $url ) {
	$host = (string) wp_parse_url( $url, PHP_URL_HOST );
	if ( false !== strpos( $host, 'youtu' ) ) {
		return 'youtube';
	}
	if ( false !== strpos( $host, 'vimeo' ) ) {
		return 'vimeo';
	}
	return 'wordpress';
}

/**
 * Register the built-in embed directive, fence enhancer, and toc feature.
 */
function docs_md_register_builtin_extensions() {
	docs_markdown_register_directive(
		'demo',
		array(
			'block'       => 'core/html',
			'to_block'    => 'docs_md_demo_directive_to_block',
			'to_markdown' => 'docs_md_demo_block_to_markdown',
		)
	);

	docs_markdown_register_directive(
		'embed',
		array(
			'block'       => 'core/embed',
			'to_block'    => 'docs_md_embed_directive_to_block',
			'to_markdown' => 'docs_md_embed_block_to_markdown',
		)
	);

	docs_markdown_register_fence_enhancer(
		'code-block-pro',
		array(
			'to_block'    => 'docs_md_code_pro_fence_to_attrs',
			'to_markdown' => 'docs_md_code_pro_attrs_to_fence',
		)
	);

	docs_markdown_register_front_matter_feature(
		'toc',
		array(
			'apply' => 'docs_md_apply_toc_front_matter',
		)
	);
}
add_action( 'plugins_loaded', 'docs_md_register_builtin_extensions', 5 );
docs_md_register_builtin_extensions();

/**
 * Store the toc front-matter flag on the page.
 *
 * @param int   $post_id Page ID.
 * @param mixed $value   Front-matter value.
 */
function docs_md_apply_toc_front_matter( $post_id, $value ) {
	if ( null === $value || '' === $value ) {
		delete_post_meta( $post_id, '_docs_md_toc' );
		return;
	}
	$enabled = ! in_array( $value, array( false, 0, '0' ), true ) && ! in_array( strtolower( (string) $value ), array( 'false', 'no', 'off' ), true );
	update_post_meta( $post_id, '_docs_md_toc', $enabled ? '1' : '0' );
}

/**
 * Honor per-page toc front matter.
 *
 * @param bool $enabled Whether the TOC plugin wants to run.
 * @return bool
 */
function docs_md_filter_toc_enabled( $enabled ) {
	if ( ! is_singular( 'page' ) ) {
		return $enabled;
	}
	$flag = get_post_meta( get_queried_object_id(), '_docs_md_toc', true );
	if ( '0' === $flag ) {
		return false;
	}
	if ( '1' === $flag ) {
		return true;
	}
	return $enabled;
}
add_filter( 'aftoc_enabled', 'docs_md_filter_toc_enabled' );
