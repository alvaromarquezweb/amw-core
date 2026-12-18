<?php
/**
 * Settings export and import shared by the AMW plugins.
 *
 * A plugin registers its two callbacks on admin_init. The dashboard exports and
 * imports all of them in a single file.
 *
 * @package AMW_Core
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action( 'admin_post_amw_core_export', 'amw_core_handle_export' );
add_action( 'admin_post_amw_core_import', 'amw_core_handle_import' );
add_action( 'admin_notices', 'amw_core_import_notice' );

/**
 * Storage for the registered transfers.
 *
 * @param string     $slug Optional slug to register.
 * @param array|null $args Optional data to store under the slug.
 * @return array All transfers, keyed by slug.
 */
function amw_core_transfers( $slug = '', $args = null ) {
	static $transfers = array();

	if ( '' !== $slug && null !== $args ) {
		$transfers[ $slug ] = $args;
	}

	return $transfers;
}

/**
 * Register the export and import of a plugin's settings. Call it on admin_init.
 *
 * @param string $slug Plugin slug, the same used in amw_core_register_plugin().
 * @param array  $args {
 *     Transfer data.
 *
 *     @type callable $export      Required. Returns the settings as an array.
 *     @type callable $import      Required. Receives the settings array, saves it and
 *                                 returns true, or false if it is not valid.
 *     @type string   $version     Plugin version written into the export.
 *     @type string   $export_note What the export leaves out, shown in the dashboard.
 * }
 * @return bool False when a required callback is missing.
 */
function amw_core_register_transfer( $slug, $args ) {
	$slug = sanitize_key( $slug );
	$args = wp_parse_args(
		$args,
		array(
			'export'      => null,
			'import'      => null,
			'version'     => '',
			'export_note' => '',
		)
	);

	if ( '' === $slug || ! is_callable( $args['export'] ) || ! is_callable( $args['import'] ) ) {
		return false;
	}

	amw_core_transfers( $slug, $args );

	return true;
}

/**
 * Name of a plugin for the dashboard.
 *
 * @param string $slug Plugin slug.
 * @return string
 */
function amw_core_transfer_name( $slug ) {
	$plugins = amw_core_registry() + amw_core_known_plugins();

	return isset( $plugins[ $slug ] ) ? $plugins[ $slug ]['name'] : $slug;
}

/**
 * Build the export document.
 *
 * @param array $slugs Plugins to include.
 * @return string JSON, or an empty string when none of them can be exported.
 */
function amw_core_export_json( $slugs ) {
	$plugins = array();

	foreach ( array_intersect_key( amw_core_transfers(), array_flip( $slugs ) ) as $slug => $transfer ) {
		$plugins[ $slug ] = array(
			'version' => $transfer['version'],
			'options' => call_user_func( $transfer['export'] ),
		);
	}

	if ( ! $plugins ) {
		return '';
	}

	return (string) wp_json_encode(
		array(
			'format'  => 'amw-settings',
			'plugins' => $plugins,
		),
		JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE
	);
}

/**
 * Import an export document. Each plugin validates its own settings.
 *
 * @param string $raw JSON text.
 * @return array|null Lists of slugs under 'done', 'failed' and 'skipped', or null
 *                    if the text is not an AMW export.
 */
function amw_core_import_json( $raw ) {
	// Settings are a few KB; anything much larger is not an export.
	if ( '' === $raw || strlen( $raw ) > 512 * 1024 ) {
		return null;
	}

	// Some editors save the file with a byte order mark.
	$data = json_decode( preg_replace( '/^\xEF\xBB\xBF/', '', $raw ), true );

	if ( ! isset( $data['format'], $data['plugins'] ) || 'amw-settings' !== $data['format'] || ! is_array( $data['plugins'] ) ) {
		return null;
	}

	$transfers = amw_core_transfers();
	$result    = array(
		'done'    => array(),
		'failed'  => array(),
		'skipped' => array(),
	);

	foreach ( $data['plugins'] as $slug => $plugin ) {
		$slug = sanitize_key( $slug );

		if ( ! isset( $transfers[ $slug ] ) ) {
			$result['skipped'][] = $slug;
			continue;
		}

		$done = isset( $plugin['options'] ) && is_array( $plugin['options'] )
			&& true === call_user_func( $transfers[ $slug ]['import'], $plugin['options'] );

		$result[ $done ? 'done' : 'failed' ][] = $slug;
	}

	return $result;
}

/**
 * Send the export file of the chosen plugins.
 */
function amw_core_handle_export() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( 'You are not allowed to do this.', 'amw-core' ) );
	}
	check_admin_referer( 'amw_core_export' );

	$slugs = isset( $_POST['amw_plugins'] ) && is_array( $_POST['amw_plugins'] )
		? array_map( 'sanitize_key', wp_unslash( $_POST['amw_plugins'] ) )
		: array();
	$json  = amw_core_export_json( $slugs );

	if ( '' === $json ) {
		wp_die( esc_html__( 'Choose at least one plugin to export.', 'amw-core' ), '', array( 'back_link' => true ) );
	}

	nocache_headers();
	header( 'Content-Type: application/json; charset=utf-8' );
	header( 'Content-Disposition: attachment; filename="amw-settings-' . gmdate( 'Ymd-His' ) . '.json"' );
	echo $json; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- JSON file download.
	exit;
}

/**
 * Handle the import form.
 */
function amw_core_handle_import() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( 'You are not allowed to do this.', 'amw-core' ) );
	}
	check_admin_referer( 'amw_core_import' );

	// A chosen file wins over the pasted text. Each importer sanitizes its values.
	// phpcs:disable WordPress.Security.ValidatedSanitizedInput, WordPress.WP.AlternativeFunctions
	$raw = '';

	if ( ! empty( $_FILES['amw_file']['tmp_name'] ) && is_uploaded_file( $_FILES['amw_file']['tmp_name'] ) ) {
		if ( (int) $_FILES['amw_file']['size'] <= 512 * 1024 ) {
			$raw = (string) file_get_contents( $_FILES['amw_file']['tmp_name'] );
		}
	} elseif ( isset( $_POST['amw_json'] ) && is_string( $_POST['amw_json'] ) ) {
		$raw = trim( wp_unslash( $_POST['amw_json'] ) );
	}
	// phpcs:enable

	$result = amw_core_import_json( $raw );

	set_transient( 'amw_core_import_' . get_current_user_id(), null === $result ? 'invalid' : $result, MINUTE_IN_SECONDS );

	wp_safe_redirect( add_query_arg( 'amw_import', '1', admin_url( 'admin.php?page=amw-core' ) ) );
	exit;
}

/**
 * Print one admin notice.
 *
 * @param string $type    'success', 'warning' or 'error'.
 * @param string $message Plain text.
 */
function amw_core_print_notice( $type, $message ) {
	printf( '<div class="notice notice-%1$s is-dismissible"><p>%2$s</p></div>', esc_attr( $type ), esc_html( $message ) );
}

/**
 * Print the result of an import on the dashboard.
 */
function amw_core_import_notice() {
	// Read-only flags set by our own redirect; they only choose what to print.
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended
	if ( ! isset( $_GET['page'], $_GET['amw_import'] ) || 'amw-core' !== $_GET['page'] ) {
		return;
	}

	$key    = 'amw_core_import_' . get_current_user_id();
	$result = get_transient( $key );
	delete_transient( $key );

	if ( 'invalid' === $result ) {
		amw_core_print_notice( 'error', __( 'Could not import: this is not an AMW settings file.', 'amw-core' ) );
		return;
	}

	if ( ! is_array( $result ) ) {
		return;
	}

	$messages = array(
		/* translators: %s: list of plugin names. */
		'done'    => array( 'success', __( 'Settings imported: %s.', 'amw-core' ) ),
		/* translators: %s: list of plugin names. */
		'failed'  => array( 'error', __( 'Not imported because the settings are not valid: %s.', 'amw-core' ) ),
		/* translators: %s: list of plugin names. */
		'skipped' => array( 'warning', __( 'Skipped because the plugin is not active: %s.', 'amw-core' ) ),
	);

	foreach ( $messages as $group => $message ) {
		if ( ! empty( $result[ $group ] ) ) {
			$names = implode( ', ', array_map( 'amw_core_transfer_name', $result[ $group ] ) );
			amw_core_print_notice( $message[0], sprintf( $message[1], $names ) );
		}
	}
}

/**
 * Print a "?" button with its tooltip.
 *
 * @param string $text    Tooltip text.
 * @param string $id      Unique id of the tooltip.
 * @param string $subject What the help is about, for screen readers.
 */
function amw_core_help( $text, $id, $subject ) {
	/* translators: %s: what the help is about. */
	$label = sprintf( __( 'Help: %s', 'amw-core' ), $subject );
	?>
	<span class="amw-core-help-wrap">
		<button type="button" class="amw-core-help" aria-label="<?php echo esc_attr( $label ); ?>" aria-describedby="<?php echo esc_attr( $id ); ?>"><span class="dashicons dashicons-editor-help" aria-hidden="true"></span></button>
		<span class="amw-core-tip" role="tooltip" id="<?php echo esc_attr( $id ); ?>"><?php echo esc_html( $text ); ?></span>
	</span>
	<?php
}

/**
 * Print the export and import section of the dashboard.
 */
function amw_core_render_transfer() {
	$transfers = amw_core_transfers();

	if ( ! $transfers ) {
		return;
	}
	?>
	<h2 class="amw-core-section"><?php esc_html_e( 'Export and import settings', 'amw-core' ); ?></h2>
	<div class="amw-core-cards">
		<section class="amw-core-card">
			<h3><?php esc_html_e( 'Export', 'amw-core' ); ?></h3>
			<p class="description amw-core-intro-short"><?php esc_html_e( 'Downloads a single JSON file with the settings of the plugins you choose.', 'amw-core' ); ?></p>
			<form class="amw-core-transfer" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<input type="hidden" name="action" value="amw_core_export">
				<?php wp_nonce_field( 'amw_core_export' ); ?>
				<ul class="amw-core-choices">
					<?php foreach ( $transfers as $slug => $transfer ) : ?>
						<li>
							<label>
								<input type="checkbox" name="amw_plugins[]" value="<?php echo esc_attr( $slug ); ?>" checked>
								<?php echo esc_html( amw_core_transfer_name( $slug ) ); ?>
							</label>
							<?php
							if ( '' !== $transfer['export_note'] ) {
								amw_core_help( $transfer['export_note'], 'amw-core-note-' . $slug, amw_core_transfer_name( $slug ) );
							}
							?>
						</li>
					<?php endforeach; ?>
				</ul>
				<div class="amw-core-actions">
					<button type="submit" class="button"><span class="dashicons dashicons-download" aria-hidden="true"></span><?php esc_html_e( 'Download .json', 'amw-core' ); ?></button>
				</div>
			</form>
		</section>

		<section class="amw-core-card">
			<h3><?php esc_html_e( 'Import', 'amw-core' ); ?></h3>
			<p class="description amw-core-intro-short"><?php esc_html_e( 'Overwrites the settings of the plugins included in the file.', 'amw-core' ); ?></p>
			<form class="amw-core-transfer" method="post" enctype="multipart/form-data" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<input type="hidden" name="action" value="amw_core_import">
				<?php wp_nonce_field( 'amw_core_import' ); ?>
				<input type="file" id="amw-core-file" class="amw-core-file screen-reader-text" name="amw_file" accept="application/json,.json">
				<label class="amw-core-drop" for="amw-core-file">
					<span class="dashicons dashicons-media-code" aria-hidden="true"></span>
					<span class="amw-core-file-name"><?php esc_html_e( 'Choose a .json file', 'amw-core' ); ?></span>
				</label>
				<details class="amw-core-paste">
					<summary><?php esc_html_e( 'Or paste the JSON', 'amw-core' ); ?></summary>
					<textarea name="amw_json" rows="5" class="large-text code" aria-label="<?php esc_attr_e( 'Or paste the JSON', 'amw-core' ); ?>"></textarea>
				</details>
				<div class="amw-core-actions">
					<button type="submit" class="button button-primary"><span class="dashicons dashicons-upload" aria-hidden="true"></span><?php esc_html_e( 'Import settings', 'amw-core' ); ?></button>
				</div>
			</form>
		</section>
	</div>
	<?php
}
