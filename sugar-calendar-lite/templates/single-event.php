<?php
/**
 * Single Event page: the theme's header, the event parts, the theme's footer.
 *
 * Copy to `{theme}/sugar-calendar/single-event.php` to override.
 *
 * @version 3.20.0
 *
 * This file has no variables: it reads the current post.
 */

defined( 'ABSPATH' ) || exit;

/**
 * Fires where the theme's header goes: `get_header()` on classic themes, the header part on block themes.
 *
 * @since 3.20.0
 *
 * @param string $screen The page being drawn.
 */
do_action( 'sugar_calendar_template_page_header', 'single-event' );

while ( have_posts() ) :
	the_post();
	?>
	<div class="sugar-calendar-single-event-page">
		<?php sugar_calendar_get_template( 'single-event', 'image' ); ?>

		<div class="sugar-calendar-single-event-page__content">
			<?php sugar_calendar_get_template( 'single-event', 'title' ); ?>

			<?php sugar_calendar_get_template( 'single-event', 'details' ); ?>

			<?php sugar_calendar_get_template( 'single-event', 'description' ); ?>

			<?php sugar_calendar_get_template( 'single-event', 'registration' ); ?>
		</div>
	</div>
	<?php
endwhile;

/**
 * Fires where the theme's footer goes: `get_footer()` on classic themes, the footer part on block themes.
 *
 * @since 3.20.0
 *
 * @param string $screen The page being drawn.
 */
do_action( 'sugar_calendar_template_page_footer', 'single-event' );
