<?php
/**
 * Single Event details part: the box the detail rows (date, time, location and more) are printed in.
 *
 * Copy to `{theme}/sugar-calendar/single-event/event-details.php` to override.
 *
 * @version 3.20.0
 *
 * Available variables:
 *
 * @var Sugar_Calendar\Event $event The event shown on this page (for a repeating event, the date being viewed).
 */

defined( 'ABSPATH' ) || exit;
?>
<div class="sc-frontend-single-event">

	<?php
	/**
	 * Fires before the event details are output.
	 *
	 * @param Sugar_Calendar\Event $event The event object.
	 *
	 * @since 3.1.0
	 */
	do_action( 'sugar_calendar_frontend_event_details_before', $event );
	?>

	<div class="sc-frontend-single-event__details">
		<?php
		/**
		 * Fires to display event details.
		 *
		 * @param Sugar_Calendar\Event $event The event object.
		 *
		 * @since 3.1.0
		 */
		do_action( 'sugar_calendar_frontend_event_details', $event );
		?>
	</div>
</div>
