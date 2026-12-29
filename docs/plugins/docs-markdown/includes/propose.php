<?php
/**
 * Open a Markdown page in the block editor, and point editors at GitHub export.
 *
 * @package DocsMarkdown
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Find the imported page for a Markdown path such as index.md.
 *
 * @param string $relative Path under docs/.
 * @return WP_Post|null
 */
function docs_md_find_page_by_path( $relative ) {
	$relative = ltrim( str_replace( '\\', '/', (string) $relative ), '/' );
	if ( '' === $relative || false !== strpos( $relative, '..' ) ) {
		return null;
	}
	list( $section, $local ) = docs_md_split_public_path( $relative );
	$pages = get_posts(
		array(
			'post_type'      => 'page',
			'post_status'    => 'any',
			'posts_per_page' => 20,
			'meta_key'       => DOCS_MD_PATH_META,
			'meta_value'     => $local,
		)
	);
	foreach ( $pages as $page ) {
		$page_section = docs_md_page_section( $page->ID );
		if ( $page_section['id'] === $section['id'] ) {
			return $page;
		}
	}
	return null;
}

/**
 * Send /wp-admin/?docs_md_edit=path.md to that page's block editor.
 */
add_action( 'admin_init', 'docs_md_redirect_edit_request' );
function docs_md_redirect_edit_request() {
	if ( empty( $_GET['docs_md_edit'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		return;
	}
	$relative = sanitize_text_field( wp_unslash( $_GET['docs_md_edit'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	$page     = docs_md_find_page_by_path( $relative );
	if ( ! $page ) {
		wp_die( esc_html( 'That documentation page could not be found.' ) );
	}
	wp_safe_redirect( get_edit_post_link( $page->ID, 'raw' ) );
	exit;
}

/**
 * Admin page with the exact Playground export steps.
 */
add_action( 'admin_menu', 'docs_md_register_propose_page' );
function docs_md_register_propose_page() {
	add_submenu_page(
		null,
		'Propose these changes',
		'Propose these changes',
		'edit_pages',
		'docs-propose',
		'docs_md_render_propose_page'
	);
}

/**
 * Render the propose instructions.
 */
function docs_md_render_propose_page() {
	if ( ! current_user_can( 'edit_pages' ) ) {
		wp_die( esc_html( 'You cannot propose documentation changes.' ) );
	}
	?>
	<div class="wrap docs-propose">
		<h1>Propose these changes</h1>
		<p>Saving a page writes Markdown under <code><?php echo esc_html( docs_md_site_config_value( 'contentDir' ) ); ?>/</code>. It does not open a pull request by itself.</p>
		<p>Playground’s export window belongs to the Playground toolbar, outside the editor frame. Open it from the bar at the bottom of the browser:</p>
		<ol>
			<li>Click <strong>Export</strong> in the Playground Dock.</li>
			<li>Click <strong>Export to GitHub</strong>.</li>
			<li>If Playground asks, click <strong>Connect your GitHub account</strong> and approve access.</li>
			<li>Leave the pre-filled fields as they are. You can edit the commit message.</li>
			<li>Click <strong>Create pull request</strong>.</li>
		</ol>
		<p>The pull request can contain <code><?php echo esc_html( docs_md_site_config_value( 'contentDir' ) ); ?>/</code> and <code><?php echo esc_html( docs_md_site_config_value( 'themeDir' ) ); ?>/</code>. After Playground finishes, open the pull request link it shows.</p>
		<p>The block editor shows each page inside its template. The header, sidebar, footer, and landing design stay locked. Edit those design parts in the Site Editor with <strong>Edit template</strong>. Saving there writes the theme files through Create Block Theme, and the same Export to GitHub step opens the pull request.</p>
	</div>
	<?php
}

/**
 * Admin bar shortcut while editing documentation.
 *
 * @param WP_Admin_Bar $bar Admin bar.
 */
add_action( 'admin_bar_menu', 'docs_md_propose_admin_bar', 80 );
function docs_md_propose_admin_bar( $bar ) {
	if ( ! is_admin() || ! current_user_can( 'edit_pages' ) ) {
		return;
	}
	$bar->add_node(
		array(
			'id'    => 'docs-propose',
			'title' => 'Propose these changes',
			'href'  => admin_url( 'admin.php?page=docs-propose' ),
		)
	);
}

/**
 * Editor notice that names the next step.
 */
add_action( 'admin_notices', 'docs_md_propose_notice' );
function docs_md_propose_notice() {
	$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
	if ( ! $screen || 'page' !== $screen->post_type || 'edit' !== $screen->base ) {
		return;
	}
	$url = admin_url( 'admin.php?page=docs-propose' );
	echo '<div class="notice notice-info"><p>';
	echo esc_html( 'When you finish editing, use Propose these changes to open a pull request on ' . docs_md_site_config_value( 'repository' ) . '. The pull request can include ' . docs_md_site_config_value( 'contentDir' ) . '/ and ' . docs_md_site_config_value( 'themeDir' ) . '/.' );
	echo ' <a href="' . esc_url( $url ) . '">Propose these changes</a>';
	echo '</p></div>';
}

/**
 * Show the save-and-pull-request steps inside the block editor.
 *
 * @param string $hook Current admin page.
 */
add_action( 'enqueue_block_editor_assets', 'docs_md_enqueue_editor_guide' );
add_action( 'admin_enqueue_scripts', 'docs_md_enqueue_site_editor_guide' );
function docs_md_enqueue_site_editor_guide( $hook ) {
	if ( 'site-editor.php' !== $hook || wp_script_is( 'docs-md-editor-guide', 'enqueued' ) ) {
		return;
	}
	docs_md_enqueue_editor_guide();
}
function docs_md_enqueue_editor_guide() {
	$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
	$site_editor = $screen && in_array( $screen->id, array( 'site-editor', 'appearance_page_gutenberg-edit-site' ), true );
	if ( ! $screen || ( 'page' !== $screen->post_type && ! $site_editor ) ) {
		return;
	}

	$post_id = isset( $_GET['post'] ) ? (int) $_GET['post'] : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	$path    = $post_id ? (string) get_post_meta( $post_id, DOCS_MD_PATH_META, true ) : '';
	$base    = plugins_url( 'assets/', dirname( __DIR__ ) . '/docs-markdown.php' );

	wp_enqueue_style(
		'docs-md-editor-guide',
		$base . 'editor-pr-guide.css',
		array(),
		'0.1.6'
	);
	wp_enqueue_script(
		'docs-md-editor-guide',
		$base . 'editor-pr-guide.js',
		array( 'wp-data', 'wp-editor' ),
		'0.1.6',
		true
	);
	wp_enqueue_script(
		'docs-md-editor-formats',
		$base . 'editor-formats.js',
		array( 'wp-dom-ready', 'wp-data', 'wp-rich-text' ),
		'0.1.4',
		true
	);
	$is_landing = $post_id && function_exists( 'docs_md_page_uses_landing_template' ) && docs_md_page_uses_landing_template( $post_id );
	wp_localize_script(
		'docs-md-editor-guide',
		'docsMdEditorGuide',
		array(
			'path'          => $path,
			'restRoot'      => esc_url_raw( rest_url() ),
			'nonce'         => wp_create_nonce( 'wp_rest' ),
			'siteEditor'    => $site_editor,
			'themeDir'      => docs_md_site_config_value( 'themeDir' ),
			'contentDir'    => $post_id ? docs_md_page_section( $post_id )['contentDir'] : docs_md_site_config_value( 'contentDir' ),
			'isLanding'     => $is_landing,
			'template'      => $post_id ? (string) get_page_template_slug( $post_id ) : '',
			'siteEditorUrl' => $post_id && function_exists( 'docs_md_page_template_editor_url' ) ? docs_md_page_template_editor_url( $post_id ) : admin_url( 'site-editor.php' ),
		)
	);
}

/**
 * Expose the Markdown path so the editor can name a newly published file.
 */
add_action( 'init', 'docs_md_register_path_meta' );
function docs_md_register_path_meta() {
	register_post_meta(
		'page',
		DOCS_MD_PATH_META,
		array(
			'type'          => 'string',
			'single'        => true,
			'show_in_rest'  => true,
			'auth_callback' => static function () {
				return current_user_can( 'edit_pages' );
			},
		)
	);
}
