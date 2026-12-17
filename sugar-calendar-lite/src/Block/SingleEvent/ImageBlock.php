<?php

namespace Sugar_Calendar\Block\SingleEvent;

use Sugar_Calendar\Frontend\SingleEvent\TemplateParts;

/**
 * Single Event Image block: the event's featured image.
 *
 * @since 3.20.0
 */
class ImageBlock extends AbstractSingleEventBlock {

	/**
	 * Block name, as in its block.json.
	 *
	 * @since 3.20.0
	 *
	 * @var string
	 */
	const NAME = 'sugar-calendar/single-event-image';

	/**
	 * Build folder.
	 *
	 * @since 3.20.0
	 *
	 * @var string
	 */
	const FOLDER = 'image';

	/**
	 * Register hooks.
	 *
	 * @since 3.20.0
	 */
	public function hooks() {

		add_action( 'sugar_calendar_single_event_image', [ $this, 'print_featured_image' ] );
	}

	/**
	 * Print the event's featured image in the image part.
	 *
	 * @since 3.20.0
	 *
	 * @param int $post_id Event post ID.
	 */
	public function print_featured_image( $post_id ) {

		echo get_the_post_thumbnail( $post_id, 'post-thumbnail' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped by WordPress.
	}

	/**
	 * Render the Image block; nothing when the part prints nothing.
	 *
	 * @since 3.20.0
	 *
	 * @param int $post_id Event post ID.
	 *
	 * @return string
	 */
	protected function render_post( int $post_id ): string {

		$image = trim( TemplateParts::render( 'single-event/event-image', [ 'post_id' => $post_id ] ) );

		if ( $image === '' ) {
			return '';
		}

		return sprintf( '<div %1$s>%2$s</div>', get_block_wrapper_attributes(), $image );
	}
}
