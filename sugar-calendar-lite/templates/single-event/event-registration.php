<?php
/**
 * Single Event registration part: where the ticket box or RSVP form goes.
 *
 * Copy to `{theme}/sugar-calendar/single-event/event-registration.php` to override.
 *
 * @version 3.20.0
 *
 * Available variables:
 *
 * @var int                       $post_id The event's post ID.
 * @var Sugar_Calendar\Event|null $event   The event shown on this page, or null when it can't be found.
 */

use Sugar_Calendar\Event;

defined( 'ABSPATH' ) || exit;

/**
 * Fires after the event description. Ticketing prints the ticket box here, and the RSVP add-on its form.
 *
 * @since 3.20.0
 *
 * @param int        $post_id The event's post ID.
 * @param Event|null $event   The event shown on this page.
 */
do_action( 'sugar_calendar_single_event_registration', $post_id, $event );
