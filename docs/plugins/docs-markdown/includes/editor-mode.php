<?php
/**
 * Show kit pages in the block editor inside their real template.
 *
 * Template blocks stay locked. Only the page content is editable.
 * WordPress 6.7 reads default_rendering_mode from the post type.
 * WordPress 6.8 reads editor support default-mode. Older editors
 * still honor defaultRenderingMode in the block editor settings.
 *
 * @package DocsMarkdown
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Post types the kit edits as Markdown pages.
 *
 * Blog articles and docs pages are both stored as pages. Posts are
 * included so a host theme that uses them gets the same canvas.
 *
 * @return string[]
 */
function docs_md_template_locked_post_types() {
	return array( 'page', 'post' );
}

/**
 * Ask WordPress to open these post types in template-locked mode.
 */
function docs_md_enable_template_locked_editor() {
	foreach ( docs_md_template_locked_post_types() as $post_type ) {
		if ( ! post_type_exists( $post_type ) ) {
			continue;
		}
		add_post_type_support(
			$post_type,
			'editor',
			array(
				'default-mode' => 'template-locked',
			)
		);
		$object = get_post_type_object( $post_type );
		if ( $object ) {
			$object->default_rendering_mode = 'template-locked';
		}
	}
}
add_action( 'init', 'docs_md_enable_template_locked_editor', 20 );

/**
 * Set the rendering mode when the post type is registered.
 *
 * @param array  $args      Post type arguments.
 * @param string $post_type Post type name.
 * @return array
 */
function docs_md_template_locked_post_type_args( $args, $post_type ) {
	if ( in_array( $post_type, docs_md_template_locked_post_types(), true ) ) {
		$args['default_rendering_mode'] = 'template-locked';
	}
	return $args;
}
add_filter( 'register_post_type_args', 'docs_md_template_locked_post_type_args', 10, 2 );

/**
 * Force template-locked mode for kit post types.
 *
 * @param string               $mode      Current rendering mode.
 * @param WP_Post_Type|string  $post_type Post type object or name.
 * @return string
 */
function docs_md_force_template_locked_mode( $mode, $post_type ) {
	$name = is_object( $post_type ) ? $post_type->name : (string) $post_type;
	if ( in_array( $name, docs_md_template_locked_post_types(), true ) ) {
		return 'template-locked';
	}
	return $mode;
}
add_filter( 'post_type_default_rendering_mode', 'docs_md_force_template_locked_mode', 10, 2 );

/**
 * Fallback for Playground WordPress versions that only read editor settings.
 *
 * @param array                   $settings Editor settings.
 * @param WP_Block_Editor_Context $context  Editor context.
 * @return array
 */
function docs_md_template_locked_editor_settings( $settings, $context ) {
	$post_type = '';
	if ( ! empty( $context->post ) && ! empty( $context->post->post_type ) ) {
		$post_type = $context->post->post_type;
	}
	if ( '' === $post_type || in_array( $post_type, docs_md_template_locked_post_types(), true ) ) {
		$settings['defaultRenderingMode'] = 'template-locked';
	}
	return $settings;
}
add_filter( 'block_editor_settings_all', 'docs_md_template_locked_editor_settings', 10, 2 );

/**
 * Whether this page uses a landing template whose design lives in the theme.
 *
 * @param int $post_id Page ID.
 * @return bool
 */
function docs_md_page_uses_landing_template( $post_id ) {
	$post_id = (int) $post_id;
	if ( ! $post_id ) {
		return false;
	}
	$template = (string) get_page_template_slug( $post_id );
	if ( 'landing' === $template ) {
		return true;
	}
	if ( function_exists( 'docs_md_page_section' ) ) {
		$section = docs_md_page_section( $post_id );
		return isset( $section['type'] ) && 'landing' === $section['type'];
	}
	return false;
}

/**
 * Site Editor URL for the template assigned to a page.
 *
 * @param int $post_id Page ID.
 * @return string
 */
function docs_md_page_template_editor_url( $post_id ) {
	$template = (string) get_page_template_slug( $post_id );
	if ( '' === $template ) {
		$template = docs_md_page_uses_landing_template( $post_id ) ? 'landing' : 'page';
	}
	$post_id_query = get_stylesheet() . '//' . $template;
	return admin_url(
		'site-editor.php?postType=wp_template&postId=' . rawurlencode( $post_id_query ) . '&canvas=edit'
	);
}
