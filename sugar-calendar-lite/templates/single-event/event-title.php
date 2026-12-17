<?php
/**
 * Single Event title part: the title row, with the featured star and the buttons hook.
 *
 * Copy to `{theme}/sugar-calendar/single-event/event-title.php` to override.
 *
 * @version 3.20.0
 *
 * Available variables:
 *
 * @var Sugar_Calendar\Event $event   The event shown on this page (for a repeating event, the date being viewed).
 * @var int                  $post_id The event's post ID.
 */

use Sugar_Calendar\Features\FeaturedEvents\Common\Featured;
use Sugar_Calendar\Features\FeaturedEvents\Common\Markup;

defined( 'ABSPATH' ) || exit;
?>
<div class="sugar-calendar-scope">
	<div class="scf:self-stretch scf:flex scf:justify-between scf:items-start scf:gap-2.5 scf:max-[767px]:flex-col scf:max-[767px]:gap-5">
		<div class="scf:flex-1 scf:flex scf:items-start">
			<?php
			if ( Featured::is_featured( $event ) ) {
				echo Markup::get_star( 'block' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped inside.
			}
			?>
			<h1 class="scf:flex-1 scf:m-0 scf:text-4xl scf:font-bold scf:leading-[43.57px]">
				<?php echo esc_html( get_the_title( $post_id ) ); ?>
			</h1>
		</div>

		<?php // A repeating event's base post has no event row, so it gets no buttons. ?>
		<?php if ( ! empty( $event->object_id ) ) : ?>
			<?php
			/**
			 * Fires on the right of the event title. Ticketing prints the Buy button here.
			 *
			 * @since 3.20.0
			 *
			 * @param Sugar_Calendar\Event $event The event shown on this page.
			 */
			do_action( 'sugar_calendar_single_event_title_buttons', $event );
			?>
		<?php endif; ?>
	</div>
</div>
