<?php

namespace Sugar_Calendar\Frontend\SingleEvent;

/**
 * Finds and renders the Single Event part files a theme can override.
 *
 * A theme's copy in `{theme}/sugar-calendar/` wins over the plugin's `templates/`.
 *
 * @since 3.20.0
 */
class TemplateParts {

	/**
	 * Render one part file and return its HTML.
	 *
	 * @since 3.20.0
	 *
	 * @param string $name Part name, such as `single-event/event-title`.
	 * @param array  $args Values the part file reads as plain variables (`event` becomes `$event`).
	 *
	 * @return string Empty when no file exists.
	 */
	public static function render( string $name, array $args = [] ): string {

		$file = self::locate( $name );

		if ( $file === '' ) {
			return '';
		}

		ob_start();

		self::load( $file, $args );

		return (string) ob_get_clean();
	}

	/**
	 * Include a part file with its values as plain variables, as WooCommerce's `wc_get_template()` does.
	 *
	 * @since 3.20.0
	 *
	 * @param string $sc_part_file Full path of the part file.
	 * @param array  $args         Values the part file reads.
	 */
	private static function load( string $sc_part_file, array $args ) {

		// EXTR_SKIP: a key can never replace the file path or `$args` itself.
		extract( $args, EXTR_SKIP ); // phpcs:ignore WordPress.PHP.DontExtract.extract_extract -- Part files read plain variables.

		include $sc_part_file;
	}

	/**
	 * The theme's copy of a part, or ours.
	 *
	 * @since 3.20.0
	 *
	 * @param string $name Part name, such as `single-event/event-title`.
	 *
	 * @return string Full path, or an empty string when neither exists.
	 */
	public static function locate( string $name ): string {

		$theme_file = locate_template( [ "sugar-calendar/{$name}.php" ] );

		if ( $theme_file !== '' ) {
			return $theme_file;
		}

		$plugin_file = SC_PLUGIN_DIR . "templates/{$name}.php";

		return file_exists( $plugin_file ) ? $plugin_file : '';
	}
}
