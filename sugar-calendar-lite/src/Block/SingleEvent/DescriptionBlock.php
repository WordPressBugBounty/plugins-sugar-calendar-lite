<?php

namespace Sugar_Calendar\Block\SingleEvent;

use WP_Block;
use WP_Block_Type_Registry;
use Sugar_Calendar\Frontend\SingleEvent\TemplateParts;

/**
 * Single Event Description block: the content steps around the description.
 *
 * @since 3.20.0
 */
class DescriptionBlock extends AbstractSingleEventBlock {

	/**
	 * Block name, as in its block.json.
	 *
	 * @since 3.20.0
	 *
	 * @var string
	 */
	const NAME = 'sugar-calendar/single-event-description';

	/**
	 * Build folder.
	 *
	 * @since 3.20.0
	 *
	 * @var string
	 */
	const FOLDER = 'description';

	/**
	 * Whether the block is rendering its post content right now.
	 *
	 * @since 3.20.0
	 *
	 * @var bool
	 */
	private static $rendering = false;

	/**
	 * Whether the block is rendering its post content, so the legacy content steps must not fire.
	 *
	 * @since 3.20.0
	 *
	 * @return bool
	 */
	public static function is_rendering(): bool {

		return self::$rendering;
	}

	/**
	 * Render the Description block: the before step, the description, the after step.
	 *
	 * @since 3.20.0
	 *
	 * @param int $post_id Event post ID.
	 *
	 * @return string
	 */
	protected function render_post( int $post_id ): string { // phpcs:ignore WPForms.PHP.HooksMethod.InvalidPlaceForAddingHooks -- Unhooks the old details step at render time, only where this block draws.

		// The Details block prints the details; the old step would print them again.
		remove_action( 'sc_before_event_content', 'sc_add_event_details' );

		$output = trim(
			TemplateParts::render(
				'single-event/event-description',
				[
					'post_id'     => $post_id,
					'event'       => $this->get_event( $post_id ),
					'description' => $this->render_post_content( $post_id ),
				]
			)
		);

		return $output === '' ? '' : sprintf( '<div %1$s>%2$s</div>', get_block_wrapper_attributes(), $output );
	}

	/**
	 * WordPress's own Post Content block for the description.
	 *
	 * @since 3.20.0
	 *
	 * @param int $post_id Event post ID.
	 *
	 * @return string
	 */
	private function render_post_content( int $post_id ): string {

		// Divi 5 unregisters core's dynamic blocks, Post Content included.
		if ( ! WP_Block_Type_Registry::get_instance()->is_registered( 'core/post-content' ) ) {
			return $this->render_the_content( $post_id );
		}

		return $this->render_block_content( $post_id );
	}

	/**
	 * The description through WordPress's Post Content block.
	 *
	 * @since 3.20.0
	 *
	 * @param int $post_id The event's post ID.
	 *
	 * @return string
	 */
	private function render_block_content( int $post_id ): string {

		$block = new WP_Block(
			[
				'blockName'    => 'core/post-content',
				'attrs'        => [
					'className' => 'sc-frontend-single-event__content',
					'layout'    => [ 'type' => 'default' ],
				],
				'innerBlocks'  => [],
				'innerHTML'    => '',
				'innerContent' => [],
			],
			[
				'postId'   => $post_id,
				'postType' => get_post_type( $post_id ),
			]
		);

		self::$rendering = true;

		try {
			return $block->render();
		} finally {
			self::$rendering = false;
		}
	}

	/**
	 * The description through `the_content`, which Post Content only wraps, for themes that switch the block off.
	 *
	 * @since 3.20.0
	 *
	 * @param int $post_id The event's post ID.
	 *
	 * @return string
	 */
	private function render_the_content( int $post_id ): string {

		self::$rendering = true;

		try {
			/** This filter is documented in wp-includes/post-template.php */
			$content = apply_filters( 'the_content', get_the_content( null, false, $post_id ) ); // phpcs:ignore WPForms.PHP.ValidateHooks, WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Core's filter.

			return '<div class="entry-content sc-frontend-single-event__content">' . $content . '</div>';
		} finally {
			self::$rendering = false;
		}
	}
}
