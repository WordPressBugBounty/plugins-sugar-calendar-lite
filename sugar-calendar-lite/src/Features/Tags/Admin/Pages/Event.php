<?php

namespace Sugar_Calendar\Features\Tags\Admin\Pages;

use Sugar_Calendar\Features\Tags\Admin\Pages\EventAbstract;
use Sugar_Calendar\Features\Tags\Admin\TagsBox;
use Sugar_Calendar\Features\Tags\Common\Helpers;

/**
 * Admin hooks for the Event page.
 *
 * @since 3.7.0
 */
class Event extends EventAbstract {

	/**
	 * Add custom meta box for Tags in Event Edit admin page.
	 *
	 * @since 3.7.0
	 *
	 * @param string $post_type Post type.
	 */
	public function add_tags_meta_box( $post_type ) {

		// Get the event post type.
		$event_post_type = sugar_calendar_get_event_post_type_id();

		// Only add metabox to event post type.
		if ( $post_type !== $event_post_type ) {
			return;
		}

		$this->get_tags_box()->register( $event_post_type, __( 'Tags', 'sugar-calendar-lite' ) );
	}

	/**
	 * Render the Tags meta box content.
	 *
	 * @since 3.7.0
	 *
	 * @param object $post Post object.
	 */
	public function render_tags_meta_box( $post ) {

		$this->get_tags_box()->render( $post );
	}

	/**
	 * Save tags meta box data.
	 *
	 * @since 3.7.0
	 * @since 3.19.0 New tags are created only for users who can manage tags.
	 *
	 * @param int    $object_id ID of the connected object.
	 */
	public function save_tags_meta_box( $object_id ) {

		$this->get_tags_box()->save( $object_id );
	}

	/**
	 * The event Tags box.
	 *
	 * @since 3.19.0
	 *
	 * @return TagsBox
	 */
	private function get_tags_box() {

		return new TagsBox( Helpers::get_tags_taxonomy_id(), 'sc_event_tags' );
	}
}
