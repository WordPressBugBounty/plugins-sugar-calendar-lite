<?php
/**
 * Single Event description part: the event description, with the classic content steps before and after it.
 *
 * Copy to `{theme}/sugar-calendar/single-event/event-description.php` to override.
 *
 * @version 3.20.0
 *
 * Available variables:
 *
 * @var int                       $post_id     The event's post ID.
 * @var Sugar_Calendar\Event|null $event       The event shown on this page, or null when it can't be found.
 * @var string                    $description The event description as HTML, ready to print (WordPress's password form on a protected event).
 */

use Sugar_Calendar\Event;

defined( 'ABSPATH' ) || exit;

/**
 * Fires before the event description.
 *
 * @since 3.20.0
 *
 * @param int $post_id The event's post ID.
 */
do_action( 'sc_before_event_content', $post_id ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Existing hook, kept so older code keeps working.

echo $description; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Already rendered by WordPress's Post Content block.

/**
 * Fires after the event description. The Google Map and a repeating event's upcoming dates print here.
 *
 * @since 3.20.0
 *
 * @param int        $post_id The event's post ID.
 * @param Event|null $event   The event shown on this page.
 */
do_action( 'sc_after_event_content', $post_id, $event ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Existing hook, kept so older code keeps working.
