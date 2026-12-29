<?php
/**
 * Markdown directive, fence, and front-matter extension registry.
 *
 * Docs pages stay Markdown by default. Registered extensions add optional
 * syntax that maps to richer blocks or page features.
 *
 * @package DocsMarkdown
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Registered container and leaf directives.
 *
 * @return array<string,array>
 */
function docs_markdown_directives() {
	$directives = isset( $GLOBALS['docs_markdown_directives'] ) && is_array( $GLOBALS['docs_markdown_directives'] )
		? $GLOBALS['docs_markdown_directives']
		: array();

	/**
	 * Filters registered Markdown directives.
	 *
	 * @param array<string,array> $directives Directives keyed by name.
	 */
	return apply_filters( 'docs_markdown_directives', $directives );
}

/**
 * Register a Markdown directive.
 *
 * @param string $name Directive name, for example `embed`.
 * @param array  $args {
 *     @type string   $block       Block name produced by the directive.
 *     @type callable $to_block    Receives array{name,attrs,body,raw} and returns a parsed block.
 *     @type callable $to_markdown Receives a parsed block and returns Markdown.
 * }
 */
function docs_markdown_register_directive( $name, array $args ) {
	$name = strtolower( trim( (string) $name ) );
	if ( '' === $name || empty( $args['block'] ) || empty( $args['to_block'] ) || empty( $args['to_markdown'] ) ) {
		return;
	}
	if ( ! isset( $GLOBALS['docs_markdown_directives'] ) || ! is_array( $GLOBALS['docs_markdown_directives'] ) ) {
		$GLOBALS['docs_markdown_directives'] = array();
	}
	$GLOBALS['docs_markdown_directives'][ $name ] = $args;
}

/**
 * Registered fence info-string enhancers.
 *
 * @return array<string,array>
 */
function docs_markdown_fence_enhancers() {
	$enhancers = isset( $GLOBALS['docs_markdown_fence_enhancers'] ) && is_array( $GLOBALS['docs_markdown_fence_enhancers'] )
		? $GLOBALS['docs_markdown_fence_enhancers']
		: array();

	/**
	 * Filters registered fence enhancers.
	 *
	 * @param array<string,array> $enhancers Enhancers keyed by name.
	 */
	return apply_filters( 'docs_markdown_fence_enhancers', $enhancers );
}

/**
 * Register a fence info-string enhancer.
 *
 * @param string $name Enhancer name.
 * @param array  $args {
 *     @type callable $to_block    Receives array{language,meta,code,attrs} and returns attrs.
 *     @type callable $to_markdown Receives block attrs and returns the fence info suffix.
 * }
 */
function docs_markdown_register_fence_enhancer( $name, array $args ) {
	$name = strtolower( trim( (string) $name ) );
	if ( '' === $name || empty( $args['to_block'] ) || empty( $args['to_markdown'] ) ) {
		return;
	}
	if ( ! isset( $GLOBALS['docs_markdown_fence_enhancers'] ) || ! is_array( $GLOBALS['docs_markdown_fence_enhancers'] ) ) {
		$GLOBALS['docs_markdown_fence_enhancers'] = array();
	}
	$GLOBALS['docs_markdown_fence_enhancers'][ $name ] = $args;
}

/**
 * Registered front-matter features.
 *
 * @return array<string,array>
 */
function docs_markdown_front_matter_features() {
	$features = isset( $GLOBALS['docs_markdown_front_matter_features'] ) && is_array( $GLOBALS['docs_markdown_front_matter_features'] )
		? $GLOBALS['docs_markdown_front_matter_features']
		: array();

	/**
	 * Filters registered front-matter features.
	 *
	 * @param array<string,array> $features Features keyed by front-matter field.
	 */
	return apply_filters( 'docs_markdown_front_matter_features', $features );
}

/**
 * Register a front-matter feature.
 *
 * @param string $key  Front-matter field, for example `toc`.
 * @param array  $args {
 *     @type callable $apply Receives post ID and raw front-matter value.
 * }
 */
function docs_markdown_register_front_matter_feature( $key, array $args ) {
	$key = strtolower( trim( (string) $key ) );
	if ( '' === $key || empty( $args['apply'] ) ) {
		return;
	}
	if ( ! isset( $GLOBALS['docs_markdown_front_matter_features'] ) || ! is_array( $GLOBALS['docs_markdown_front_matter_features'] ) ) {
		$GLOBALS['docs_markdown_front_matter_features'] = array();
	}
	$GLOBALS['docs_markdown_front_matter_features'][ $key ] = $args;
}

/**
 * Block names contributed by registered directives.
 *
 * @return string[]
 */
function docs_markdown_directive_block_names() {
	$names = array();
	foreach ( docs_markdown_directives() as $directive ) {
		if ( ! empty( $directive['block'] ) ) {
			$names[] = (string) $directive['block'];
		}
	}
	return array_values( array_unique( $names ) );
}

/**
 * Apply registered front-matter features to a page.
 *
 * @param int   $post_id Page ID.
 * @param array $meta    Parsed front matter.
 */
function docs_markdown_apply_front_matter_features( $post_id, array $meta ) {
	foreach ( docs_markdown_front_matter_features() as $key => $feature ) {
		$value = null;
		if ( isset( $meta[ $key ] ) ) {
			$value = $meta[ $key ];
			if ( is_array( $value ) ) {
				$value = reset( $value );
			}
		}
		call_user_func( $feature['apply'], (int) $post_id, $value );
	}
}
