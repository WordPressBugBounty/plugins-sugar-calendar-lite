<?php
/**
 * Single Event image part: where the event's image goes.
 *
 * Copy to `{theme}/sugar-calendar/single-event/event-image.php` to override.
 *
 * @version 3.20.0
 *
 * Available variables:
 *
 * @var int $post_id The event's post ID.
 */

defined( 'ABSPATH' ) || exit;

/**
 * Fires where the event's image goes. Sugar Calendar prints the featured image here at priority 10.
 *
 * @since 3.20.0
 *
 * @param int $post_id The event's post ID.
 */
do_action( 'sugar_calendar_single_event_image', $post_id );
