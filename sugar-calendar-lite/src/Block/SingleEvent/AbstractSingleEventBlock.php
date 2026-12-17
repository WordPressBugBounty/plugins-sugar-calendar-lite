<?php

namespace Sugar_Calendar\Block\SingleEvent;

use WP_Block;

/**
 * One block of the Single Event template: its name, build folder and render callback.
 *
 * Each block declares `NAME` (as in its block.json) and `FOLDER` (its build folder).
 *
 * @since 3.20.0
 */
abstract class AbstractSingleEventBlock {

	/**
	 * Render the block, for an event post only.
	 *
	 * @since 3.20.0
	 *
	 * @param array    $attributes Block attributes.
	 * @param string   $content    Block content.
	 * @param WP_Block $block      Block instance.
	 *
	 * @return string
	 */
	public function render( $attributes, $content, $block ) {

		$post_id = $this->get_post_id( $block );

		return $post_id ? $this->render_post( $post_id ) : '';
	}

	/**
	 * Render the block for one event post.
	 *
	 * @since 3.20.0
	 *
	 * @param int $post_id Event post ID.
	 *
	 * @return string
	 */
	abstract protected function render_post( int $post_id ): string;

	/**
	 * The event post the block renders for, or 0 when it is not an event post.
	 *
	 * @since 3.20.0
	 *
	 * @param WP_Block $block Block instance.
	 *
	 * @return int
	 */
	protected function get_post_id( $block ) {

		$post_id = ! empty( $block->context['postId'] ) ? (int) $block->context['postId'] : (int) get_the_ID();

		if ( ! $post_id || ! in_array( get_post_type( $post_id ), sugar_calendar_allowed_post_types(), true ) ) {
			return 0;
		}

		return $post_id;
	}

	/**
	 * The event the description belongs to, as the old content path finds it.
	 *
	 * @since 3.20.0
	 *
	 * @param int $post_id Post ID.
	 *
	 * @return object|null
	 */
	protected function get_event( $post_id ) {

		/** This filter is documented in includes/themes/legacy/event-display.php */
		return apply_filters( 'sc_event_content_hooks_event', sugar_calendar_get_event_by_object( $post_id ) ); // phpcs:ignore WPForms.PHP.ValidateHooks.InvalidHookName, WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Existing hook of the old content path.
	}
}
