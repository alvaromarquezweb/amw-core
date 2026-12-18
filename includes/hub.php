<?php
/**
 * The AMW dashboard.
 *
 * @package AMW_Core
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Plugins the dashboard knows about, only to report the ones not connected.
 * A new plugin does not need to be listed here to show up.
 *
 * @return array Keyed by slug: name and the version constant the plugin defines.
 */
function amw_core_known_plugins() {
	return array(
		'amw-toolbox'      => array(
			'name'     => 'AMW Toolbox',
			'constant' => 'AMW_TOOLBOX_VERSION',
		),
		'amw-simple-login' => array(
			'name'     => 'AMW Login',
			'constant' => 'AMW_LOGIN_VERSION',
		),
		'amw-simple-form'  => array(
			'name'     => 'AMW Form',
			'constant' => 'AMW_FORM_VERSION',
		),
	);
}

/**
 * Print the dashboard.
 */
function amw_core_render_hub() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}

	$plugins = amw_core_sorted_plugins();
	$others  = array_diff_key( amw_core_known_plugins(), $plugins );

	amw_core_page_open(
		array(
			'title'   => 'AMW Core',
			'version' => AMW_CORE_VERSION,
		)
	);

	if ( $plugins ) {
		echo '<div class="amw-core-cards">';
		foreach ( $plugins as $slug => $plugin ) {
			?>
			<div class="amw-core-card">
				<h2>
					<span class="dashicons <?php echo esc_attr( $plugin['icon'] ); ?>" aria-hidden="true"></span>
					<?php echo esc_html( $plugin['name'] ); ?>
					<span class="amw-core-ver">v<?php echo esc_html( $plugin['version'] ); ?></span>
				</h2>
				<p class="description"><?php echo esc_html( $plugin['description'] ); ?></p>
				<p class="amw-core-actions">
					<a class="button button-primary" href="<?php echo esc_url( amw_core_get_panel_url( $slug ) ); ?>">
						<?php esc_html_e( 'Open panel', 'amw-core' ); ?>
						<span class="screen-reader-text"><?php echo esc_html( $plugin['name'] ); ?></span>
					</a>
				</p>
			</div>
			<?php
		}
		echo '</div>';
	} else {
		echo '<p>' . esc_html__( 'No AMW plugin is connected yet.', 'amw-core' ) . '</p>';
	}

	if ( $others ) {
		echo '<ul class="amw-core-others">';
		foreach ( $others as $plugin ) {
			// A defined version constant means the plugin runs but has not been adapted yet.
			$text = defined( $plugin['constant'] )
				/* translators: %s: plugin name. */
				? __( '%s is active but not yet connected to AMW Core.', 'amw-core' )
				/* translators: %s: plugin name. */
				: __( '%s is not installed or not active.', 'amw-core' );

			echo '<li>' . esc_html( sprintf( $text, $plugin['name'] ) ) . '</li>';
		}
		echo '</ul>';
	}

	amw_core_render_transfer();

	amw_core_page_close();
}
