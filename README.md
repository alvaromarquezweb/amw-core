# AMW Core

Shared base for the AMW plugins: the "AMW" admin menu, its dashboard, the brand header and the common panel styles. The folder must be named `amw-core`.

## Requiring the Core from a plugin

The AMW plugins do not run without the Core. Each one needs three things in its main file (replace `amw_example`):

```php
/**
 * Requires Plugins: amw-core
 */
```

WordPress 6.5 and later then blocks activation without the Core, and blocks deactivating the Core while the plugin is active. For older versions, and for a Core removed by FTP, add this guard:

```php
register_activation_hook( __FILE__, 'amw_example_activate' );
add_action( 'plugins_loaded', 'amw_example_boot' );

function amw_example_has_core() {
	return function_exists( 'amw_core_is_active' ) && amw_core_is_active( '1.0.0' );
}

function amw_example_missing_core_message() {
	return __( 'This plugin needs AMW Core 1.0.0 or later, installed and active.', 'amw-example' );
}

function amw_example_activate() {
	if ( ! amw_example_has_core() ) {
		wp_die( esc_html( amw_example_missing_core_message() ), '', array( 'back_link' => true ) );
	}
}

function amw_example_boot() {
	if ( ! amw_example_has_core() ) {
		add_action( 'admin_notices', 'amw_example_missing_core_notice' );
		return;
	}
	// require_once the plugin modules here.
}

function amw_example_missing_core_notice() {
	if ( current_user_can( 'activate_plugins' ) ) {
		echo '<div class="notice notice-error"><p>' . esc_html( amw_example_missing_core_message() ) . '</p></div>';
	}
}
```

## API

| Function | Purpose |
| --- | --- |
| `amw_core_is_active( $min_version = '' )` | Whether the Core runs at that version or later. |
| `amw_core_register_plugin( $slug, $args )` | Adds a plugin to the menu and the dashboard. Returns bool. |
| `amw_core_get_panel_url( $slug )` | Panel URL (unescaped). |
| `amw_core_is_plugin_screen( $slug, $hook )` | Admin only. Whether `$hook` is that panel. |
| `amw_core_page_open( $args )` | Admin only. Wrapper, header and `settings_errors()`. |
| `amw_core_page_close()` | Admin only. Closes the wrapper. |
| `amw_core_render_header( $args )` | Admin only. Just the header. |

Constant: `AMW_CORE_VERSION`.

### Registering

Call it on `amw_core_register`. Do not call `add_submenu_page()`.

```php
add_action( 'amw_core_register', 'amw_example_register' );

function amw_example_register() {
	amw_core_register_plugin(
		'amw-example',
		array(
			'name'            => 'AMW Example',
			'version'         => AMW_EXAMPLE_VERSION,
			'description'     => __( 'What it does.', 'amw-example' ),
			'icon'            => 'dashicons-admin-tools', // Optional.
			'render_callback' => 'amw_example_render',
			'legacy_url'      => 'options-general.php?page=amw-example', // Optional redirect.
		)
	);
}
```

### Page

`$args`: `title`, `version`, `right_callback` (prints the right side of the header) and `class` (extra wrapper classes).

```php
function amw_example_render() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	amw_core_page_open( array( 'title' => 'AMW Example', 'version' => AMW_EXAMPLE_VERSION ) );
	// Panel content.
	amw_core_page_close();
}
```

### Plugin assets

The shared style handle is `amw-core-admin`; use it as a dependency.

```php
function amw_example_enqueue( $hook ) {
	if ( ! amw_core_is_plugin_screen( 'amw-example', $hook ) ) {
		return;
	}
	wp_enqueue_style( 'amw-example-admin', AMW_EXAMPLE_URL . 'assets/css/admin.css', array( 'amw-core-admin' ), AMW_EXAMPLE_VERSION );
}
```

### Tabs

The Core script switches the tabs: `.amw-core-tabs .nav-tab[data-amw-tab]` shows the `.amw-core-panel[data-amw-panel]` with the same value. Add `data-amw-nosave` to a panel that has nothing to save and the Save bar is hidden there. A plugin script that depends on the tabs should list `amw-core-admin` as a dependency.

### Export and import

```php
add_action( 'admin_init', 'amw_example_register_transfer' );

function amw_example_register_transfer() {
	amw_core_register_transfer(
		'amw-example',
		array(
			'version' => AMW_EXAMPLE_VERSION,
			'export'  => 'amw_example_export', // Returns the settings array.
			'import'  => 'amw_example_import', // Saves the array, returns true or false.
		)
	);
}
```

The dashboard shows a single export and import for every registered plugin, so there is nothing to print in the plugin panel. `export_note` is an optional line saying what the export leaves out. An export is one JSON file with a section per plugin; on import, plugins that are not active are skipped. The Core checks the capability and the nonce and accepts a file or pasted text up to 512 KB. Each `import` callback must still sanitize its values.

### Detection

`amw_core_detect( $name )` returns whether `divi`, `woocommerce`, `yoast`, `shield` or `wordfence` is active. The `amw_core_detect` filter can override the result. Call it from `plugins_loaded` at the earliest, and after `after_setup_theme` for Divi.

## Updates

The Core installs updates from GitHub releases, for itself and for the other AMW plugins. A plugin opts in with this header, where the repository has the same name as the plugin folder:

```php
/**
 * Update URI: https://github.com/alvaromarquezweb/amw-example
 */
```

The header also stops WordPress.org from offering an update for a plugin with the same slug. The latest release must have a zip named like the repository (`amw-example.zip`) whose top folder has the same name. The check runs with the normal WordPress update check, is cached for 12 hours and is skipped if GitHub does not answer.

### Releasing

1. Change the `Version` line of the main plugin file and add the entry to `CHANGELOG.md`.
2. Commit, then push a tag with the same number, for example `v1.0.1`.
3. The `release.yml` workflow checks that the tag matches the version, builds the zip and publishes the release.

## Shared classes

All scoped to `.amw-core-wrap`.

* Header: `amw-core-header`, `amw-core-chip`, `amw-core-title`, `amw-core-ver`, `amw-core-bar`
* Tabs: `amw-core-layout`, `amw-core-tabs` (with WordPress `nav-tab`), `amw-core-content`
* Panels: `amw-core-panel`, `amw-core-active`, `amw-core-intro`
* Options: WordPress `form-table` inside `amw-core-content`, `amw-core-row-bool` for checkbox rows
* Cards: `amw-core-cards`, `amw-core-card`, `amw-core-actions`, `amw-core-btn-danger`
* Save bar: `amw-core-submit`, and `amw-core-nosave` on the wrapper to hide it
