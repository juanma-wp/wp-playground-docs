<?php
/**
 * Map Markdown fences to Code Block Pro and back.
 *
 * Fenced code opens as kevinbatdorf/code-block-pro. Saving writes a plain
 * fence with the language. Theme, line numbers, and the copy button come
 * from the site defaults, not from Markdown.
 *
 * @package DocsMarkdown
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Site defaults for Code Block Pro blocks created from Markdown.
 *
 * @return array
 */
function docs_md_code_block_defaults() {
	return array(
		'theme'                   => 'github-light',
		'bgColor'                 => '#fff',
		'textColor'               => '#24292e',
		'fontSize'                => '.875rem',
		'fontFamily'              => 'Code-Pro-JetBrains-Mono',
		'lineHeight'              => '1.5rem',
		'lineNumbers'             => true,
		'headerType'              => 'none',
		'footerType'              => 'none',
		'copyButton'              => true,
		'copyButtonType'          => 'heroicons',
		'copyButtonString'        => 'Copy',
		'copyButtonStringCopied'  => 'Copied!',
		'copyButtonUseTextarea'   => true,
		'tabSize'                 => 2,
		'useTabs'                 => false,
		'useEscapeShortCodes'     => true,
	);
}

/**
 * Markdown fence aliases that Code Block Pro stores under another name.
 *
 * @return array
 */
function docs_md_code_language_aliases() {
	return array(
		'js'         => 'javascript',
		'ts'         => 'typescript',
		'yml'        => 'yaml',
		'sh'         => 'shellscript',
		'shell'      => 'shellscript',
		'py'         => 'python',
		'rb'         => 'ruby',
		'md'         => 'markdown',
		'text'       => 'plaintext',
		'txt'        => 'plaintext',
		'plaintext'  => 'plaintext',
	);
}

/**
 * Language stored on the Code Block Pro block.
 *
 * @param string|null $language Fence language.
 * @return string
 */
function docs_md_code_block_language( $language ) {
	$language = strtolower( trim( (string) $language ) );
	if ( '' === $language ) {
		return 'plaintext';
	}
	$aliases = docs_md_code_language_aliases();
	return isset( $aliases[ $language ] ) ? $aliases[ $language ] : $language;
}

/**
 * Convert imported core/code blocks to Code Block Pro.
 *
 * @param string $blocks Block markup.
 * @return string
 */
function docs_md_blocks_to_code_block_pro( $blocks ) {
	if ( ! docs_md_code_block_pro_active() || false === strpos( (string) $blocks, 'wp:code' ) ) {
		return $blocks;
	}

	$parsed = parse_blocks( (string) $blocks );
	$parsed = docs_md_map_blocks( $parsed, 'docs_md_core_code_to_pro' );
	return serialize_blocks( $parsed );
}

/**
 * Apply fence info-string enhancers to imported Code Block Pro blocks.
 *
 * @param string $blocks   Block markup.
 * @param string $markdown Original Markdown.
 * @return string
 */
function docs_md_apply_fence_enhancers( $blocks, $markdown ) {
	if ( ! docs_md_code_block_pro_active() ) {
		return $blocks;
	}
	$fences = docs_md_markdown_fences( $markdown );
	$index  = 0;
	$parsed = parse_blocks( (string) $blocks );
	$parsed = docs_md_map_blocks(
		$parsed,
		static function ( $block ) use ( &$index, $fences ) {
			if ( 'kevinbatdorf/code-block-pro' !== ( $block['blockName'] ?? '' ) ) {
				return $block;
			}
			$fence = isset( $fences[ $index ] ) ? $fences[ $index ] : null;
			++$index;
			if ( ! $fence ) {
				return $block;
			}
			$attrs = $block['attrs'];
			foreach ( docs_markdown_fence_enhancers() as $enhancer ) {
				$attrs = call_user_func(
					$enhancer['to_block'],
					array(
						'language' => $fence['language'],
						'meta'     => $fence['meta'],
						'code'     => $fence['code'],
						'attrs'    => $attrs,
					)
				);
			}
			$block['attrs']        = $attrs;
			$block['innerHTML']    = docs_md_code_block_pro_html( $attrs );
			$block['innerContent'] = array( $block['innerHTML'] );
			return $block;
		}
	);
	return serialize_blocks( $parsed );
}

/**
 * Convert Code Block Pro blocks back to core/code before Markdown is patched.
 *
 * Unchanged code keeps the original core/code block so the fence language
 * and surrounding Markdown stay byte-identical.
 *
 * @param string $blocks   Saved block markup.
 * @param string $original Original Markdown.
 * @return string
 */
function docs_md_code_block_pro_to_core( $blocks, $original ) {
	if ( false === strpos( (string) $blocks, 'kevinbatdorf/code-block-pro' ) ) {
		return $blocks;
	}

	$original_codes  = docs_md_original_core_code_blocks( $original );
	$original_fences = docs_md_markdown_fences( $original );
	$parsed          = parse_blocks( (string) $blocks );
	$index           = 0;
	$parsed          = docs_md_map_blocks(
		$parsed,
		static function ( $block ) use ( &$index, $original_codes, $original_fences ) {
			if ( 'kevinbatdorf/code-block-pro' !== ( $block['blockName'] ?? '' ) ) {
				return $block;
			}
			$original_block = isset( $original_codes[ $index ] ) ? $original_codes[ $index ] : null;
			$original_fence = isset( $original_fences[ $index ] ) ? $original_fences[ $index ] : null;
			++$index;
			if ( is_array( $original_fence ) && docs_md_code_pro_fence_meta( $block['attrs'] ) !== docs_md_fence_meta_from_info( $original_fence['meta'] ) ) {
				$block['attrs']['docsFenceMetaChanged'] = true;
			}
			$core = docs_md_pro_to_core_code( $block, $original_block );
			$meta = docs_md_code_pro_fence_meta( $block['attrs'] );
			if ( $meta ) {
				$core['attrs']['docsFenceMeta'] = $meta;
			}
			return $core;
		}
	);

	return serialize_blocks( $parsed );
}

/**
 * Whether Code Block Pro is available.
 *
 * @return bool
 */
function docs_md_code_block_pro_active() {
	if ( ! function_exists( 'is_plugin_active' ) ) {
		require_once ABSPATH . 'wp-admin/includes/plugin.php';
	}
	return is_plugin_active( 'code-block-pro/code-block-pro.php' );
}

/**
 * Walk blocks, including nested blocks.
 *
 * @param array    $blocks   Parsed blocks.
 * @param callable $callback Callback.
 * @return array
 */
function docs_md_map_blocks( array $blocks, $callback ) {
	foreach ( $blocks as $i => $block ) {
		if ( ! empty( $block['innerBlocks'] ) && is_array( $block['innerBlocks'] ) ) {
			$block['innerBlocks'] = docs_md_map_blocks( $block['innerBlocks'], $callback );
		}
		$blocks[ $i ] = call_user_func( $callback, $block );
	}
	return $blocks;
}

/**
 * Replace one core/code block.
 *
 * @param array $block Parsed block.
 * @return array
 */
function docs_md_core_code_to_pro( $block ) {
	if ( 'core/code' !== ( $block['blockName'] ?? '' ) ) {
		return $block;
	}

	$code     = docs_md_core_code_text( $block );
	$language = docs_md_code_block_language( $block['attrs']['language'] ?? '' );
	$attrs    = array_merge(
		docs_md_code_block_defaults(),
		array(
			'code'     => docs_md_escape_code_attr( $code ),
			'language' => $language,
			'codeHTML' => docs_md_highlighted_code_html( $code, $language ),
		)
	);
	if ( ! empty( $block['attrs']['docsFenceMeta'] ) ) {
		$attrs['docsFenceMeta'] = $block['attrs']['docsFenceMeta'];
	}

	return array(
		'blockName'    => 'kevinbatdorf/code-block-pro',
		'attrs'        => $attrs,
		'innerBlocks'  => array(),
		'innerHTML'    => docs_md_code_block_pro_html( $attrs ),
		'innerContent' => array( docs_md_code_block_pro_html( $attrs ) ),
	);
}

/**
 * Convert one Code Block Pro block to core/code.
 *
 * @param array      $block          Saved block.
 * @param array|null $original_block Original core/code block, if any.
 * @return array
 */
function docs_md_pro_to_core_code( array $block, $original_block ) {
	$code     = docs_md_decode_code_attr( $block['attrs']['code'] ?? '' );
	$language = (string) ( $block['attrs']['language'] ?? '' );

	if ( is_array( $original_block ) ) {
		$original_code     = docs_md_core_code_text( $original_block );
		$original_language = docs_md_code_block_language( $original_block['attrs']['language'] ?? '' );
		$meta_changed      = ! empty( $block['attrs']['docsFenceMetaChanged'] );
		if ( ! $meta_changed && $original_code === $code && $original_language === docs_md_code_block_language( $language ) ) {
			return $original_block;
		}
		if ( $original_language === docs_md_code_block_language( $language ) ) {
			$language = (string) ( $original_block['attrs']['language'] ?? $language );
		}
	}

	$core = docs_md_make_core_code_block( $code, $language );
	$meta = docs_md_code_pro_fence_meta( $block['attrs'] );
	if ( $meta ) {
		$core['attrs']['docsFenceMeta'] = $meta;
	}
	return $core;
}

/**
 * core/code blocks from the original Markdown, in document order.
 *
 * @param string $original Original Markdown.
 * @return array
 */
function docs_md_original_core_code_blocks( $original ) {
	if ( '' === trim( (string) $original ) ) {
		return array();
	}

	$document = \WordPress\Markdown\MarkdownSourceDocument::from_markdown( (string) $original );
	$found    = array();
	docs_md_collect_core_code_blocks( parse_blocks( $document->get_block_markup() ), $found );
	return $found;
}

/**
 * Collect core/code blocks.
 *
 * @param array $blocks Parsed blocks.
 * @param array $found  Collected blocks.
 */
function docs_md_collect_core_code_blocks( array $blocks, array &$found ) {
	foreach ( $blocks as $block ) {
		if ( 'core/code' === ( $block['blockName'] ?? '' ) ) {
			$found[] = $block;
		}
		if ( ! empty( $block['innerBlocks'] ) && is_array( $block['innerBlocks'] ) ) {
			docs_md_collect_core_code_blocks( $block['innerBlocks'], $found );
		}
	}
}

/**
 * Build a core/code block.
 *
 * @param string $code     Code text.
 * @param string $language Fence language.
 * @return array
 */
function docs_md_make_core_code_block( $code, $language ) {
	$attrs = array();
	if ( '' !== (string) $language && 'plaintext' !== $language ) {
		$attrs['language'] = $language;
	} elseif ( 'plaintext' === $language ) {
		$attrs['language'] = 'text';
	}

	$html = '<pre class="wp-block-code"><code>' . trim( str_replace( "\n", '<br>', htmlspecialchars( $code ) ) ) . '</code></pre>';

	return array(
		'blockName'    => 'core/code',
		'attrs'        => $attrs,
		'innerBlocks'  => array(),
		'innerHTML'    => $html,
		'innerContent' => array( $html ),
	);
}

/**
 * Code text from a core/code block.
 *
 * @param array $block Parsed block.
 * @return string
 */
function docs_md_core_code_text( array $block ) {
	$html = trim( (string) ( $block['innerHTML'] ?? '' ) );
	$html = preg_replace( '#^<pre[^>]*><code>#', '', $html );
	$html = preg_replace( '#</code></pre>$#', '', (string) $html );
	$html = str_replace( '<br>', "\n", (string) $html );
	return html_entity_decode( $html, ENT_QUOTES | ENT_HTML5, 'UTF-8' );
}

/**
 * Escape code for the Code Block Pro code attribute.
 *
 * @param string $code Code text.
 * @return string
 */
function docs_md_escape_code_attr( $code ) {
	return htmlspecialchars( (string) $code, ENT_QUOTES | ENT_HTML5, 'UTF-8' );
}

/**
 * Decode the Code Block Pro code attribute.
 *
 * @param string $code Stored attribute.
 * @return string
 */
function docs_md_decode_code_attr( $code ) {
	return html_entity_decode( (string) $code, ENT_QUOTES | ENT_HTML5, 'UTF-8' );
}

/**
 * Highlighted HTML for one snippet.
 *
 * The CLI build writes /code-highlights.json with Shiki. When that cache is
 * absent, the block still opens in the editor and the preview script can
 * highlight it in the browser.
 *
 * @param string $code     Code text.
 * @param string $language Language.
 * @return string
 */
function docs_md_highlighted_code_html( $code, $language ) {
	static $cache = null;
	if ( null === $cache ) {
		$cache = array();
		if ( is_readable( '/code-highlights.json' ) ) {
			$decoded = json_decode( (string) file_get_contents( '/code-highlights.json' ), true );
			if ( is_array( $decoded ) ) {
				$cache = $decoded;
			}
		}
	}

	$key = hash( 'sha256', $language . "\0" . $code );
	if ( ! empty( $cache[ $key ] ) && is_string( $cache[ $key ] ) ) {
		return $cache[ $key ];
	}

	return '<pre class="shiki" style="background-color: #fff"><code>' . htmlspecialchars( $code, ENT_QUOTES | ENT_HTML5, 'UTF-8' ) . '</code></pre>';
}

/**
 * Saved HTML for a Code Block Pro block.
 *
 * @param array $attrs Block attributes.
 * @return string
 */
function docs_md_code_block_pro_html( array $attrs ) {
	$classes = array( 'wp-block-kevinbatdorf-code-block-pro' );
	if ( ! empty( $attrs['lineNumbers'] ) ) {
		$classes[] = 'cbp-has-line-numbers';
	}

	$font_family = $attrs['fontFamily'] . ',ui-monospace,SFMono-Regular,Menlo,Monaco,Consolas,monospace';
	$style       = sprintf(
		'font-size:%1$s;font-family:%2$s;--cbp-line-number-color:%3$s;line-height:%4$s;--cbp-tab-width:%5$s;tab-size:var(--cbp-tab-width, 2)',
		esc_attr( $attrs['fontSize'] ),
		esc_attr( $font_family ),
		esc_attr( $attrs['textColor'] ),
		esc_attr( $attrs['lineHeight'] ),
		esc_attr( (string) $attrs['tabSize'] )
	);

	$header = '';
	if ( 'simpleString' === ( $attrs['headerType'] ?? '' ) && ! empty( $attrs['headerString'] ) ) {
		$header = '<span style="display:flex;align-items:center;padding:10px 0px 10px 16px;margin-bottom:-2px;width:100%;text-align:left;background-color:'
			. esc_attr( '#fff' === strtolower( (string) $attrs['bgColor'] ) ? '#f2f2f2' : docs_md_shift_hex( $attrs['bgColor'], -0.05 ) )
			. ';color:'
			. esc_attr( '#24292e' === strtolower( (string) $attrs['textColor'] ) ? '#2f363c' : docs_md_shift_hex( $attrs['textColor'], 0.05 ) )
			. '">'
			. esc_html( $attrs['headerString'] )
			. '</span>';
	}

	$copy = '';
	if ( ! empty( $attrs['copyButton'] ) ) {
		$raw_code  = docs_md_decode_code_attr( (string) $attrs['code'] );
		$copy_code = docs_md_escape_shortcodes( $raw_code );
		$data_code = empty( $attrs['copyButtonUseTextarea'] ) ? ' data-code="' . esc_attr( $copy_code ) . '"' : '';
		$copy      = '<span role="button" tabindex="0"' . $data_code . ' style="color:' . esc_attr( $attrs['textColor'] ) . ';display:none" aria-label="' . esc_attr( $attrs['copyButtonString'] ) . '" class="code-block-pro-copy-button">'
			. '<pre class="code-block-pro-copy-button-pre" aria-hidden="true"><textarea class="code-block-pro-copy-button-textarea" tabindex="-1" aria-hidden="true" readonly>' . esc_textarea( $copy_code ) . '</textarea></pre>'
			. '<svg xmlns="http://www.w3.org/2000/svg" style="width:24px;height:24px" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path class="with-check" stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"></path><path class="without-check" stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"></path></svg>'
			. '</span>';
	}

	return '<div class="' . esc_attr( implode( ' ', $classes ) ) . '" data-code-block-pro-font-family="' . esc_attr( $attrs['fontFamily'] ) . '" style="' . $style . '">'
		. $header
		. $copy
		. $attrs['codeHTML']
		. '</div>';
}

/**
 * Shift a hex color toward white or black.
 *
 * @param string $hex    Hex color.
 * @param float  $amount Positive lightens, negative darkens.
 * @return string
 */
function docs_md_shift_hex( $hex, $amount ) {
	$hex = ltrim( (string) $hex, '#' );
	if ( 3 === strlen( $hex ) ) {
		$hex = $hex[0] . $hex[0] . $hex[1] . $hex[1] . $hex[2] . $hex[2];
	}
	if ( 6 !== strlen( $hex ) ) {
		return '#' . $hex;
	}
	$out = '#';
	for ( $i = 0; $i < 3; $i++ ) {
		$channel = hexdec( substr( $hex, $i * 2, 2 ) );
		$channel = $amount >= 0
			? $channel + ( 255 - $channel ) * $amount
			: $channel * ( 1 + $amount );
		$out    .= str_pad( dechex( (int) round( $channel ) ), 2, '0', STR_PAD_LEFT );
	}
	return $out;
}

/**
 * Show the fence title on the rendered Code Block Pro block.
 *
 * The saved block HTML stays the shape Code Block Pro validates. The title
 * comes from the block attributes imported from the fence info string.
 *
 * @param string $content Rendered block HTML.
 * @param array  $block   Parsed block.
 * @return string
 */
function docs_md_render_code_block_title( $content, $block ) {
	if ( 'kevinbatdorf/code-block-pro' !== ( $block['blockName'] ?? '' ) ) {
		return $content;
	}
	$title = (string) ( $block['attrs']['headerString'] ?? '' );
	if ( '' === $title || 'none' === ( $block['attrs']['headerType'] ?? 'none' ) ) {
		return $content;
	}
	if ( false !== strpos( $content, esc_html( $title ) ) ) {
		return $content;
	}
	return preg_replace(
		'/(<div class="wp-block-kevinbatdorf-code-block-pro[^"]*"[^>]*>)/',
		'$1<div class="code-block-pro-header">' . esc_html( $title ) . '</div>',
		$content,
		1
	);
}
add_filter( 'render_block', 'docs_md_render_code_block_title', 10, 2 );

/**
 * Escape shortcodes the way Code Block Pro does.
 *
 * @param string $content Content.
 * @return string
 */
/**
 * Fenced code blocks in Markdown, in document order.
 *
 * @param string $markdown Markdown source.
 * @return array[]
 */
function docs_md_markdown_fences( $markdown ) {
	$fences = array();
	if ( ! preg_match_all( '/^(`{3,})([^`\n]*)\n([\s\S]*?)^\1[ \t]*$/m', (string) $markdown, $matches, PREG_SET_ORDER ) ) {
		return $fences;
	}
	foreach ( $matches as $match ) {
		$info     = trim( $match[2] );
		$language = preg_replace( '/[ \t].*/', '', $info );
		$meta     = trim( substr( $info, strlen( (string) $language ) ) );
		$fences[] = array(
			'language' => (string) $language,
			'meta'     => $meta,
			'code'     => rtrim( $match[3], "\n" ),
			'info'     => $info,
		);
	}
	return $fences;
}

/**
 * Map Code Block Pro fence meta from a fence info suffix.
 *
 * @param string $meta Fence meta.
 * @return array
 */
function docs_md_fence_meta_from_info( $meta ) {
	$parsed = array();
	$meta   = trim( (string) $meta );
	if ( preg_match( '/title=("([^"]*)"|\'([^\']*)\'|(\S+))/', $meta, $match ) ) {
		$parsed['title'] = $match[2] !== '' ? $match[2] : ( $match[3] !== '' ? $match[3] : $match[4] );
	}
	if ( preg_match( '/\{([^}]+)\}/', $meta, $match ) ) {
		$parsed['highlight'] = trim( $match[1] );
	}
	return $parsed;
}

/**
 * Current fence meta stored on a Code Block Pro block.
 *
 * @param array $attrs Block attrs.
 * @return array
 */
function docs_md_code_pro_fence_meta( array $attrs ) {
	$meta = array();
	if ( ! empty( $attrs['headerString'] ) && 'none' !== ( $attrs['headerType'] ?? 'none' ) ) {
		$meta['title'] = (string) $attrs['headerString'];
	}
	if ( ! empty( $attrs['lineHighlights'] ) ) {
		$meta['highlight'] = (string) $attrs['lineHighlights'];
	}
	return $meta;
}

/**
 * Apply Code Block Pro fence metadata to block attrs.
 *
 * @param array $fence Fence data.
 * @return array
 */
function docs_md_code_pro_fence_to_attrs( array $fence ) {
	$attrs = isset( $fence['attrs'] ) && is_array( $fence['attrs'] ) ? $fence['attrs'] : array();
	$meta  = docs_md_fence_meta_from_info( $fence['meta'] ?? '' );
	if ( ! empty( $meta['title'] ) ) {
		$attrs['headerType']   = 'simpleString';
		$attrs['headerString'] = $meta['title'];
	}
	if ( ! empty( $meta['highlight'] ) ) {
		$attrs['lineHighlights'] = $meta['highlight'];
	}
	if ( $meta ) {
		$attrs['docsFenceMeta'] = $meta;
	}
	return $attrs;
}

/**
 * Fence info suffix from Code Block Pro attrs.
 *
 * @param array $attrs Block attrs.
 * @return string
 */
function docs_md_code_pro_attrs_to_fence( array $attrs ) {
	$meta = docs_md_code_pro_fence_meta( $attrs );
	$bits = array();
	if ( ! empty( $meta['title'] ) ) {
		$bits[] = 'title="' . $meta['title'] . '"';
	}
	if ( ! empty( $meta['highlight'] ) ) {
		$bits[] = '{' . $meta['highlight'] . '}';
	}
	return $bits ? ' ' . implode( ' ', $bits ) : '';
}

/**
 * Fence meta suffix for a core/code block.
 *
 * @param array $attributes Block attributes.
 * @return string
 */
function docs_md_code_fence_meta_suffix( $attributes ) {
	$attributes = is_array( $attributes ) ? $attributes : array();
	if ( empty( $attributes['docsFenceMeta'] ) || ! is_array( $attributes['docsFenceMeta'] ) ) {
		return '';
	}
	return docs_md_code_pro_attrs_to_fence(
		array(
			'headerType'     => ! empty( $attributes['docsFenceMeta']['title'] ) ? 'simpleString' : 'none',
			'headerString'   => $attributes['docsFenceMeta']['title'] ?? '',
			'lineHighlights' => $attributes['docsFenceMeta']['highlight'] ?? '',
		)
	);
}

/**
 * Rewrite fences after a patch so edited Code Block Pro metadata survives.
 *
 * @param string $markdown Patched Markdown.
 * @param string $blocks   Saved block markup.
 * @return string
 */
function docs_md_restore_fence_meta( $markdown, $blocks ) {
	$metas = array();
	foreach ( parse_blocks( (string) $blocks ) as $block ) {
		docs_md_collect_pro_fence_meta( $block, $metas );
	}
	if ( ! $metas ) {
		return $markdown;
	}
	$index = 0;
	return preg_replace_callback(
		'/^(`{3,})([^`\n]*)$/m',
		static function ( $match ) use ( &$index, $metas ) {
			$info = trim( $match[2] );
			if ( '' === $info || 'block' === $info ) {
				return $match[0];
			}
			$meta = isset( $metas[ $index ] ) ? $metas[ $index ] : array();
			++$index;
			$language = preg_replace( '/[ \t].*/', '', $info );
			$suffix   = docs_md_code_pro_attrs_to_fence(
				array(
					'headerType'     => ! empty( $meta['title'] ) ? 'simpleString' : 'none',
					'headerString'   => $meta['title'] ?? '',
					'lineHighlights' => $meta['highlight'] ?? '',
				)
			);
			return $match[1] . $language . $suffix;
		},
		$markdown
	);
}

/**
 * Collect Code Block Pro fence meta, including nested blocks.
 *
 * @param array $block Parsed block.
 * @param array $metas Collected meta.
 */
function docs_md_collect_pro_fence_meta( array $block, array &$metas ) {
	if ( 'kevinbatdorf/code-block-pro' === ( $block['blockName'] ?? '' ) ) {
		$metas[] = docs_md_code_pro_fence_meta( $block['attrs'] ?? array() );
	}
	foreach ( $block['innerBlocks'] ?? array() as $inner ) {
		docs_md_collect_pro_fence_meta( $inner, $metas );
	}
}

/**
 * Parse front matter into a flat metadata array.
 *
 * @param string $markdown Markdown source.
 * @return array
 */
function docs_md_front_matter_from_markdown( $markdown ) {
	$document = \WordPress\Markdown\MarkdownSourceDocument::from_markdown( (string) $markdown );
	return $document->get_all_metadata();
}

function docs_md_escape_shortcodes( $content ) {
	return preg_replace_callback(
		'/\[([^\[\]]+)\]/',
		static function ( $match ) {
			return str_replace( array( '[', ']' ), array( '&#91;', '&#93;' ), $match[0] );
		},
		(string) $content
	);
}
