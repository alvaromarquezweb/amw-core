<?php
/**
 * Plugin registry and detection helpers.
 *
 * @package AMW_Core
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Whether the Core is running, optionally at a minimum version.
 *
 * @param string $min_version Minimum version required, or empty for any.
 * @return bool
 */
function amw_core_is_active( $min_version = '' ) {
	return '' === $min_version || version_compare( AMW_CORE_VERSION, $min_version, '>=' );
}

/**
 * Registry storage. Reads all plugins, or adds one.
 *
 * @param string     $slug Slug to add, or empty to only read.
 * @param array|null $data Data of the plugin being added.
 * @return array Registered plugins keyed by slug.
 */
function amw_core_registry( $slug = '', $data = null ) {
	static $plugins = array();

	if ( '' !== $slug && null !== $data ) {
		$plugins[ $slug ] = $data;
	}

	return $plugins;
}

/**
 * Register a plugin under the AMW menu. Call it on the amw_core_register action.
 *
 * @param string $slug Unique slug, also used as the admin page slug.
 * @param array  $args {
 *     Plugin data.
 *
 *     @type string   $name            Required. Name shown in the menu and the dashboard.
 *     @type callable $render_callback Required. Prints the panel.
 *     @type string   $version         Plugin version.
 *     @type string   $description     Short description for the dashboard.
 *     @type string   $icon            Dashicon class for the dashboard card.
 *     @type string   $legacy_url      Old panel URL (options-general.php?page=...) to redirect from.
 * }
 * @return bool False if the data is incomplete or the slug is already taken.
 */
function amw_core_register_plugin( $slug, $args ) {
	$slug = sanitize_key( $slug );
	$args = wp_parse_args(
		$args,
		array(
			'name'            => '',
			'version'         => '',
			'description'     => '',
			'icon'            => 'dashicons-admin-plugins',
			'render_callback' => null,
			'legacy_url'      => '',
		)
	);

	if ( '' === $slug || 'amw-core' === $slug || '' === $args['name'] || ! is_callable( $args['render_callback'] ) ) {
		return false;
	}

	if ( array_key_exists( $slug, amw_core_registry() ) ) {
		return false;
	}

	amw_core_registry( $slug, $args );

	return true;
}

/**
 * URL of a plugin panel. Works even where the menu is not built, such as admin-post.php.
 *
 * @param string $slug Plugin slug.
 * @return string Unescaped URL.
 */
function amw_core_get_panel_url( $slug ) {
	return admin_url( 'admin.php?page=' . sanitize_key( $slug ) );
}

/**
 * Whether a plugin or theme the AMW plugins care about is active.
 *
 * Call it from plugins_loaded at the earliest; theme based checks (Divi) need
 * after_setup_theme.
 *
 * @param string $what 'divi', 'woocommerce', 'yoast', 'shield' or 'wordfence'.
 * @return bool False for an unknown name.
 */
function amw_core_detect( $what ) {
	switch ( $what ) {
		case 'divi':
			// Divi or Extra theme, or the Divi Builder plugin.
			$active = defined( 'ET_CORE_VERSION' ) || function_exists( 'et_setup_theme' );
			break;
		case 'woocommerce':
			$active = class_exists( 'WooCommerce' );
			break;
		case 'yoast':
			$active = defined( 'WPSEO_VERSION' );
			break;
		case 'shield':
			// The plugin list works before the class is loaded; the class covers must-use installs.
			$active = class_exists( 'ICWP_WPSF_Shield_Security' ) || amw_core_is_plugin_file_active( 'wp-simple-firewall/icwp-wpsf.php' );
			break;
		case 'wordfence':
			$active = defined( 'WORDFENCE_VERSION' ) || class_exists( 'wordfence' );
			break;
		default:
			$active = false;
	}

	/**
	 * Filters a detection result.
	 *
	 * @param bool   $active Whether it was detected.
	 * @param string $what   Name that was asked for.
	 */
	return (bool) apply_filters( 'amw_core_detect', $active, $what );
}

/**
 * Whether a plugin file is active on this site or network-wide.
 *
 * @param string $file Plugin basename, "folder/file.php".
 * @return bool
 */
function amw_core_is_plugin_file_active( $file ) {
	if ( in_array( $file, (array) get_option( 'active_plugins', array() ), true ) ) {
		return true;
	}

	if ( ! is_multisite() ) {
		return false;
	}

	$network = (array) get_site_option( 'active_sitewide_plugins', array() );

	return isset( $network[ $file ] );
}
