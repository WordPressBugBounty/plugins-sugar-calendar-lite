<?php

namespace Sugar_Calendar\Block\Calendar;

use Sugar_Calendar\Block\Common\EventDetailsDisplay;
use Sugar_Calendar\Block\Common\FilterIds;
use Sugar_Calendar\EventDetails\EventDetailBatch;
use Sugar_Calendar\EventDetails\EventDetailLine;
use Sugar_Calendar\EventDetails\EventDetailResolver;
use Sugar_Calendar\EventDetails\EventDetailScreen;
use Sugar_Calendar\Helpers;

/**
 * Builds the Calendar popup's answer for one event, from the settings the block sent.
 *
 * @since 3.20.0
 */
class PopoverDetails {

	/**
	 * Calendar Loader, which owns the description excerpt filters.
	 *
	 * @since 3.20.0
	 *
	 * @var object
	 */
	private $loader;

	/**
	 * Settings sent with the request.
	 *
	 * @since 3.20.0
	 *
	 * @var array
	 */
	private $settings;

	/**
	 * Constructor.
	 *
	 * @since 3.20.0
	 *
	 * @param object $loader  Calendar Loader.
	 * @param array  $request Request data, already nonce-checked.
	 */
	public function __construct( $loader, array $request ) {

		$this->loader   = $loader;
		$this->settings = $this->read_settings( $request );
	}

	/**
	 * The popup's answer for a post's event, on the clicked date when it is a repeat date.
	 *
	 * @since 3.20.0
	 *
	 * @param int $post_id       Gated event post ID.
	 * @param int $event_id      Posted Sugar Calendar event ID.
	 * @param int $occurrence_id Posted repeat date ID, 0 for none.
	 *
	 * @return array
	 */
	public function answer( int $post_id, int $event_id, int $occurrence_id ): array {

		$event  = $this->get_event( $post_id, $event_id, $occurrence_id );
		$lines  = $event ? ( new EventDetailResolver( EventDetailBatch::from_events( [ $event ] ), EventDetailScreen::POPUP ) )->lines( $event ) : [];
		$price  = EventDetailsDisplay::price_line( $lines );
		$tags   = $event ? EventDetailsDisplay::tags( $event, $this->settings['tags'], $this->settings['showTags'] ) : [];
		$answer = [
			'description' => $this->settings['showDescriptions'] ? wp_kses_post( $this->get_description( $post_id ) ) : '',
			'image'       => $this->settings['showFeaturedImages'] ? $this->get_image( $post_id ) : false,
			'cta'         => $this->get_cta( $post_id, $event_id ),
			'rows'        => $this->rows_for_json( EventDetailsDisplay::rows( $lines, $this->settings['showSpeakers'], $this->settings['showOrganizers'] ) ),
			'price'       => $price ? $this->parts_for_json( $price->parts() ) : [],
			'tags'        => $this->tags_for_json( $tags ),
		];

		return $answer;
	}

	/**
	 * Popup settings from the request; one that is missing counts as on.
	 *
	 * @since 3.20.0
	 *
	 * @param array $request Request data.
	 *
	 * @return array
	 */
	private function read_settings( array $request ): array {

		$settings = [];

		foreach ( [ 'showFeaturedImages', 'showDescriptions', 'showTags', 'showSpeakers', 'showOrganizers' ] as $name ) {
			$settings[ $name ] = ! isset( $request[ $name ] ) || $request[ $name ] === 'true';
		}

		$tags = isset( $request['tags'] ) && is_array( $request['tags'] ) ? array_map( 'absint', $request['tags'] ) : [];

		// Through FilterIds like the cards, so a translation plugin swaps the ids for the page language.
		$tag_ids          = FilterIds::tags( [ 'tags' => $tags ] );
		$settings['tags'] = array_values( array_filter( $tag_ids ) );

		return $settings;
	}

	/**
	 * The event to describe: the posted one when it belongs to the gated post, else the post's own.
	 *
	 * @since 3.20.0
	 *
	 * @param int $post_id       Gated event post ID.
	 * @param int $event_id      Posted Sugar Calendar event ID.
	 * @param int $occurrence_id Posted repeat date ID.
	 *
	 * @return object|null
	 */
	private function get_event( int $post_id, int $event_id, int $occurrence_id ) {

		$event = $event_id ? sugar_calendar_get_event( $event_id ) : null;

		if ( empty( $event->id ) || (int) $event->object_id !== $post_id ) {
			$event = sugar_calendar_get_event_by( 'object_id', (string) $post_id );
		}

		if ( empty( $event->id ) ) {
			return null;
		}

		/**
		 * Filter the event the Calendar popup describes, so a repeat date can answer with its own figures.
		 *
		 * @since 3.20.0
		 *
		 * @param object $event         The event of the gated post.
		 * @param int    $occurrence_id The clicked repeat date ID, 0 for none.
		 */
		$dated = apply_filters( 'sugar_calendar_block_calendar_popover_event', $event, $occurrence_id ); // phpcs:ignore WPForms.PHP.ValidateHooks.InvalidHookName

		return is_object( $dated ) && (int) $dated->id === (int) $event->id ? $dated : $event;
	}

	/**
	 * The event's image markup, or false when it has none.
	 *
	 * @since 3.20.0
	 *
	 * @param int $post_id Event post ID.
	 *
	 * @return string|false
	 */
	private function get_image( int $post_id ) {

		$html = get_the_post_thumbnail(
			$post_id,
			/**
			 * Filter the size of the event image in the popover in Calendar block.
			 *
			 * @since 3.5.0
			 * @since 3.12.0 The size is now used to render a responsive `<img>` tag (with srcset), instead of a CSS background image.
			 *
			 * @param string $size Image size. Accepts any registered image size name, or an array of width and height values in pixels (in that order).
			 */
			apply_filters( 'sugar_calendar_block_calendar_loader_popover_image_size', 'medium' ), // phpcs:ignore WPForms.PHP.ValidateHooks.InvalidHookName
			[
				'sizes' => '260px',
			]
		);

		return empty( $html ) ? false : wp_kses( $html, Helpers::get_event_image_allowed_html() );
	}

	/**
	 * The event's short description, cut by the Loader's excerpt filters.
	 *
	 * @since 3.20.0
	 *
	 * @param int $post_id Event post ID.
	 *
	 * @return string
	 */
	private function get_description( int $post_id ): string { // phpcs:ignore WPForms.PHP.HooksMethod.InvalidPlaceForAddingHooks

		add_filter( 'excerpt_length', [ $this->loader, 'filter_event_description' ], PHP_INT_MAX );
		add_filter( 'excerpt_more', [ $this->loader, 'filter_event_more_string' ], PHP_INT_MAX );

		$description = Helpers::get_event_excerpt( $post_id );

		remove_filter( 'excerpt_length', [ $this->loader, 'filter_event_description' ], PHP_INT_MAX );
		remove_filter( 'excerpt_more', [ $this->loader, 'filter_event_more_string' ], PHP_INT_MAX );

		return (string) $description;
	}

	/**
	 * The popup button, which add-ons change through a filter.
	 *
	 * @since 3.20.0
	 *
	 * @param int $post_id  Event post ID.
	 * @param int $event_id Posted Sugar Calendar event ID.
	 *
	 * @return array
	 */
	private function get_cta( int $post_id, int $event_id ): array {

		$cta = [
			'label'  => __( 'View Event', 'sugar-calendar-lite' ),
			'anchor' => '',
			'type'   => 'view',
		];

		/**
		 * Filter the call-to-action shown in the Calendar block event popover.
		 *
		 * @since 3.12.0
		 *
		 * @param array $cta             CTA data: { label (string), anchor (string), type (string) }.
		 * @param int   $event_object_id The event's WordPress post ID.
		 * @param int   $event_id        The Sugar Calendar event ID.
		 */
		return (array) apply_filters( 'sugar_calendar_block_popover_event_cta', $cta, $post_id, $event_id ); // phpcs:ignore WPForms.PHP.ValidateHooks.InvalidHookName
	}

	/**
	 * Rows as `[ key, icon, parts ]` for the popup script.
	 *
	 * @since 3.20.0
	 *
	 * @param EventDetailLine[] $rows Rows.
	 *
	 * @return array[]
	 */
	private function rows_for_json( array $rows ): array {

		$json = [];

		foreach ( $rows as $line ) {
			$json[] = [
				'key'   => $line->key(),
				'icon'  => EventDetailsDisplay::icon_class( $line->icon() ),
				'parts' => $this->parts_for_json( $line->parts() ),
			];
		}

		return $json;
	}

	/**
	 * Text parts with URLs made safe for JSON.
	 *
	 * @since 3.20.0
	 *
	 * @param array $parts Parts, each `[ 'text' => string, 'url' => string ]`.
	 *
	 * @return array[]
	 */
	private function parts_for_json( array $parts ): array {

		$json = [];

		foreach ( $parts as $part ) {
			$json[] = [
				'text' => (string) ( $part['text'] ?? '' ),
				'url'  => empty( $part['url'] ) ? '' : esc_url_raw( $part['url'] ),
			];
		}

		return $json;
	}

	/**
	 * Pills as `[ id, name, featured ]`; the Featured pill has id 0.
	 *
	 * @since 3.20.0
	 *
	 * @param array $pills Pills from the display class.
	 *
	 * @return array[]
	 */
	private function tags_for_json( array $pills ): array {

		$json = [];

		foreach ( $pills as $pill ) {
			$json[] = [
				'id'       => (int) ( $pill['id'] ?? 0 ),
				'name'     => $pill['text'],
				'featured' => ! empty( $pill['featured'] ),
			];
		}

		return $json;
	}
}
