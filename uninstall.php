<?php
/**
 * Removes what the Core stores: the cache of the update checks.
 *
 * @package AMW_Core
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

delete_site_transient( 'amw_core_updates' );
