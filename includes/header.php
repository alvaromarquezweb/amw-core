<?php
/**
 * Shared page wrapper and brand header.
 *
 * @package AMW_Core
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Print the brand header.
 *
 * @param array $args {
 *     Header data.
 *
 *     @type string   $title          Panel title.
 *     @type string   $version        Version shown next to the title.
 *     @type callable $right_callback Prints the content of the right side.
 * }
 */
function amw_core_render_header( $args ) {
	$args = wp_parse_args(
		$args,
		array(
			'title'          => '',
			'version'        => '',
			'right_callback' => null,
		)
	);
	?>
	<div class="amw-core-header">
		<a class="amw-core-chip" href="https://alvaromarquezweb.com" target="_blank" rel="noopener noreferrer" aria-label="alvaromarquezweb.com" title="alvaromarquezweb.com">
			<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 156 198" aria-hidden="true" focusable="false"><path d="M90,0h-24L0,129.119995v68.880005l18-18v-24l24,24,27.120003-27.119995v45.119995l44.879997-44.880005,42,44.880005v-68.880005L90,0ZM78,24l27.120003,72s-8.872002,3.120003-26.879997,3.120003-27.120003-3.120003-27.120003-3.120003l26.879997-72ZM138,156l-24-26.880005-27.120003,26.880005v-44.880005l-44.880001,44.880005-24-24,30-30s11.916,3.120003,30.000004,3.120003,30-3.120003,30-3.120003l30,30v24Z" style="fill:#f7f7f7;fill-rule:evenodd"/></svg>
		</a>
		<div class="amw-core-title">
			<h1>
				<?php echo esc_html( $args['title'] ); ?>
				<?php if ( '' !== $args['version'] ) : ?>
					<span class="amw-core-ver">v<?php echo esc_html( $args['version'] ); ?></span>
				<?php endif; ?>
			</h1>
		</div>
		<?php if ( is_callable( $args['right_callback'] ) ) : ?>
			<div class="amw-core-bar">
				<?php call_user_func( $args['right_callback'] ); ?>
			</div>
		<?php endif; ?>
	</div>
	<?php
}

/**
 * Open an AMW page: wrapper, header and saved-settings notices.
 *
 * @param array $args Same as amw_core_render_header(), plus 'class' for extra wrapper classes.
 */
function amw_core_page_open( $args ) {
	$class = empty( $args['class'] ) ? '' : ' ' . $args['class'];

	echo '<div class="wrap amw-core-wrap' . esc_attr( $class ) . '">';
	amw_core_render_header( $args );
	// WordPress moves admin notices after this marker instead of into the header.
	echo '<hr class="wp-header-end">';
	// Outside the Settings menu WordPress does not print these on its own.
	settings_errors();
}

/**
 * Close the wrapper opened by amw_core_page_open().
 */
function amw_core_page_close() {
	echo '</div>';
}
