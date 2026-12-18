<?php
/**
 * Menu, assets and redirects.
 *
 * @package AMW_Core
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action( 'admin_menu', 'amw_core_add_menu', 5 );
add_action( 'admin_menu', 'amw_core_redirect_legacy_url', 9999 );
add_action( 'admin_enqueue_scripts', 'amw_core_enqueue_assets', 5 );
add_filter( 'plugin_action_links_' . AMW_CORE_BASENAME, 'amw_core_action_links' );

/**
 * Screen hook suffixes of the AMW pages.
 *
 * @param string $slug Page slug to add, or empty to only read.
 * @param string $hook Hook suffix of that page.
 * @return array Hook suffixes keyed by slug.
 */
function amw_core_page_hooks( $slug = '', $hook = '' ) {
	static $hooks = array();

	if ( '' !== $slug && '' !== $hook ) {
		$hooks[ $slug ] = $hook;
	}

	return $hooks;
}

/**
 * Whether an admin_enqueue_scripts hook belongs to a plugin panel.
 *
 * @param string $slug Plugin slug.
 * @param string $hook Hook suffix received by admin_enqueue_scripts.
 * @return bool
 */
function amw_core_is_plugin_screen( $slug, $hook ) {
	$hooks = amw_core_page_hooks();

	return isset( $hooks[ $slug ] ) && $hooks[ $slug ] === $hook;
}

/**
 * Menu icon: the chip logo as a data URI. WordPress repaints it to match the admin scheme.
 *
 * @return string
 */
function amw_core_menu_icon() {
	$svg = '<svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="-21 0 198 198"><path fill="#a7aaad" fill-rule="evenodd" d="M90,0h-24L0,129.119995v68.880005l18-18v-24l24,24,27.120003-27.119995v45.119995l44.879997-44.880005,42,44.880005v-68.880005L90,0ZM78,24l27.120003,72s-8.872002,3.120003-26.879997,3.120003-27.120003-3.120003-27.120003-3.120003l26.879997-72ZM138,156l-24-26.880005-27.120003,26.880005v-44.880005l-44.880001,44.880005-24-24,30-30s11.916,3.120003,30.000004,3.120003,30-3.120003,30-3.120003l30,30v24Z"/></svg>';

	return 'data:image/svg+xml;base64,' . base64_encode( $svg ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode
}

/**
 * Build the AMW menu: the dashboard plus one entry per registered plugin.
 */
function amw_core_add_menu() {
	$hub = add_menu_page( 'AMW Core', 'AMW', 'manage_options', 'amw-core', 'amw_core_render_hub', amw_core_menu_icon(), '79.9' );
	amw_core_page_hooks( 'amw-core', (string) $hub );

	add_submenu_page( 'amw-core', 'AMW Core', __( 'Dashboard', 'amw-core' ), 'manage_options', 'amw-core', 'amw_core_render_hub' );

	/**
	 * Plugins call amw_core_register_plugin() here.
	 */
	do_action( 'amw_core_register' );

	foreach ( amw_core_sorted_plugins() as $slug => $plugin ) {
		$hook = add_submenu_page(
			'amw-core',
			$plugin['name'],
			$plugin['name'],
			'manage_options',
			$slug,
			$plugin['render_callback']
		);
		amw_core_page_hooks( $slug, (string) $hook );
	}
}

/**
 * Registered plugins sorted by name.
 *
 * @return array
 */
function amw_core_sorted_plugins() {
	$plugins = amw_core_registry();
	uasort( $plugins, 'amw_core_compare_names' );

	return $plugins;
}

/**
 * Sort callback for amw_core_sorted_plugins().
 *
 * @param array $a First plugin.
 * @param array $b Second plugin.
 * @return int
 */
function amw_core_compare_names( $a, $b ) {
	return strcasecmp( $a['name'], $b['name'] );
}

/**
 * Send old Settings URLs to the new panel.
 *
 * Runs at the end of admin_menu because WordPress denies access to unknown
 * pages right after that action, before admin_init.
 */
function amw_core_redirect_legacy_url() {
	global $pagenow;

	// Read-only navigation: nothing is changed, so there is no nonce to check.
	// phpcs:disable WordPress.Security.NonceVerification.Recommended
	if ( 'options-general.php' !== $pagenow || empty( $_GET['page'] ) || ! current_user_can( 'manage_options' ) ) {
		return;
	}

	$page = sanitize_key( wp_unslash( $_GET['page'] ) );

	foreach ( amw_core_registry() as $slug => $plugin ) {
		if ( '' === $plugin['legacy_url'] ) {
			continue;
		}

		parse_str( (string) wp_parse_url( $plugin['legacy_url'], PHP_URL_QUERY ), $query );

		if ( ! isset( $query['page'] ) || $query['page'] !== $page ) {
			continue;
		}

		$url = amw_core_get_panel_url( $slug );

		// Keep notice flags and similar arguments.
		foreach ( wp_unslash( $_GET ) as $key => $value ) {
			if ( 'page' !== $key && is_string( $value ) ) {
				$url = add_query_arg( sanitize_key( $key ), rawurlencode( sanitize_text_field( $value ) ), $url );
			}
		}

		wp_safe_redirect( $url );
		exit;
	}
	// phpcs:enable WordPress.Security.NonceVerification.Recommended
}

/**
 * Load the shared styles and script on AMW screens only.
 *
 * @param string $hook Current screen hook suffix.
 */
function amw_core_enqueue_assets( $hook ) {
	if ( ! in_array( $hook, amw_core_page_hooks(), true ) ) {
		return;
	}

	wp_enqueue_style(
		'amw-core-admin',
		AMW_CORE_URL . 'assets/css/admin.css',
		array(),
		(string) filemtime( AMW_CORE_DIR . 'assets/css/admin.css' )
	);

	wp_enqueue_script(
		'amw-core-admin',
		AMW_CORE_URL . 'assets/js/admin.js',
		array(),
		(string) filemtime( AMW_CORE_DIR . 'assets/js/admin.js' ),
		true
	);
}

/**
 * Add a link to the dashboard in the plugins list.
 *
 * @param array $links Action links.
 * @return array
 */
function amw_core_action_links( $links ) {
	if ( current_user_can( 'manage_options' ) ) {
		array_unshift(
			$links,
			'<a href="' . esc_url( amw_core_get_panel_url( 'amw-core' ) ) . '">' . esc_html__( 'Dashboard', 'amw-core' ) . '</a>'
		);
	}

	return $links;
}
