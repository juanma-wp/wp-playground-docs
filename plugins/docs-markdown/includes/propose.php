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
	$pages = get_posts(
		array(
			'post_type'      => 'page',
			'post_status'    => 'any',
			'posts_per_page' => 1,
			'meta_key'       => DOCS_MD_PATH_META,
			'meta_value'     => $relative,
		)
	);
	return $pages ? $pages[0] : null;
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
		<p>Saving a page writes Markdown under <code>docs/</code> in this Playground. It does not open a pull request by itself.</p>
		<p>
			<button type="button" class="button button-primary" id="docs-open-github-export">Open Export to GitHub</button>
		</p>
		<p>If that button cannot open Playground’s export window, use the Playground toolbar at the bottom of the browser:</p>
		<ol>
			<li>Click <strong>Export</strong> in the Playground Dock.</li>
			<li>Click <strong>Export to GitHub</strong>.</li>
			<li>If Playground asks, click <strong>Connect your GitHub account</strong> and approve access.</li>
			<li>Confirm the form is exporting specific paths from <code>/docs</code> to <code>juanma-wp/wp-playground-docs</code>, with pull request action <strong>create</strong>.</li>
			<li>Click <strong>Create pull request</strong>.</li>
		</ol>
		<p>The pull request should contain only files under <code>docs/</code>. After Playground finishes, open the pull request link it shows.</p>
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
	if ( ! $screen || 'page' !== $screen->post_type || ! in_array( $screen->base, array( 'post', 'edit' ), true ) ) {
		return;
	}
	$url = admin_url( 'admin.php?page=docs-propose' );
	echo '<div class="notice notice-info"><p>';
	echo esc_html( 'When you finish editing, use Propose these changes to open a pull request on juanma-wp/wp-playground-docs. The pull request should touch only docs/.' );
	echo ' <a href="' . esc_url( $url ) . '">Propose these changes</a>';
	echo '</p></div>';
}

/**
 * Script that opens Playground’s GitHub export modal when the parent frame allows it.
 */
add_action( 'admin_enqueue_scripts', 'docs_md_enqueue_propose_script' );
function docs_md_enqueue_propose_script( $hook ) {
	if ( 'admin_page_docs-propose' !== $hook ) {
		return;
	}
	wp_enqueue_script(
		'docs-md-propose',
		plugins_url( 'assets/propose.js', dirname( __DIR__ ) . '/docs-markdown.php' ),
		array(),
		'0.1.0',
		true
	);
}
