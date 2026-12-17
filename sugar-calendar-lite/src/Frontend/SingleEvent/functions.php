<?php
/**
 * Public functions for the page files a theme can copy.
 *
 * @since 3.20.0
 */

use Sugar_Calendar\Frontend\SingleEvent\TemplateLoader;

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Print one part of a page, such as `sugar_calendar_get_template( 'single-event', 'image' )`.
 *
 * @since 3.20.0
 *
 * @param string $screen Page the part belongs to. Only `single-event` exists today; anything else prints nothing.
 * @param string $name   Part name. Single event: `image`, `title`, `details`, `description` or `registration`.
 */
function sugar_calendar_get_template( $screen, $name ) {

	if ( $screen !== 'single-event' ) {
		return;
	}

	TemplateLoader::part( (string) $name );
}
