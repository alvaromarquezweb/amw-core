<?php
/**
 * Plugin Name: AMW Core
 * Plugin URI:  https://alvaromarquezweb.com
 * Description: Shared base for the AMW plugins: the AMW admin menu, its dashboard, the common header and the panel styles.
 * Version:     1.0.0
 * Update URI:  https://github.com/alvaromarquezweb/amw-core
 * Author:      Álvaro Márquez Díaz
 * Author URI:  https://alvaromarquezweb.com
 * License:     GPL-2.0-or-later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: amw-core
 * Domain Path: /languages
 * Requires at least: 5.9
 * Requires PHP: 7.4
 *
 * @package AMW_Core
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// A second copy of the Core (another folder) must not load on top of this one.
if ( defined( 'AMW_CORE_VERSION' ) ) {
	return;
}

// Single source of truth for the version: the plugin header above.
define( 'AMW_CORE_VERSION', get_file_data( __FILE__, array( 'Version' => 'Version' ) )['Version'] );
define( 'AMW_CORE_DIR', plugin_dir_path( __FILE__ ) );
define( 'AMW_CORE_URL', plugin_dir_url( __FILE__ ) );
define( 'AMW_CORE_BASENAME', plugin_basename( __FILE__ ) );

add_action( 'init', 'amw_core_load_textdomain' );

/**
 * Load the translations from /languages.
 */
function amw_core_load_textdomain() {
	load_plugin_textdomain( 'amw-core', false, dirname( AMW_CORE_BASENAME ) . '/languages' );
}

// The registry is loaded everywhere so plugins can detect the Core on the front end.
require_once AMW_CORE_DIR . 'includes/registry.php';

// Updates are checked by WordPress in the admin and by its cron, so this is loaded everywhere.
require_once AMW_CORE_DIR . 'includes/updater.php';

if ( is_admin() ) {
	require_once AMW_CORE_DIR . 'includes/header.php';
	require_once AMW_CORE_DIR . 'includes/hub.php';
	require_once AMW_CORE_DIR . 'includes/admin.php';
	require_once AMW_CORE_DIR . 'includes/transfer.php';
}
