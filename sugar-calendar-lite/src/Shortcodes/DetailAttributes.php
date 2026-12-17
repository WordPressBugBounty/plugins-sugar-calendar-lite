<?php

namespace Sugar_Calendar\Shortcodes;

/**
 * Shortcode attributes that show or hide event details.
 *
 * @since 3.20.0
 */
class DetailAttributes {

	/**
	 * Get the detail attributes of the Calendar shortcode.
	 *
	 * @since 3.20.0
	 *
	 * @return array
	 */
	public static function calendar(): array {

		return [
			'show_featured_images' => self::toggle( 'showFeaturedImages' ),
			'show_descriptions'    => self::toggle( 'showDescriptions' ),
		] + self::event_list();
	}

	/**
	 * Get the detail attributes of the Event List shortcode.
	 *
	 * @since 3.20.0
	 *
	 * @return array
	 */
	public static function event_list(): array {

		return [
			'show_tags'       => self::toggle( 'showTags' ),
			'show_speakers'   => self::toggle( 'showSpeakers' ),
			'show_organizers' => self::toggle( 'showOrganizers' ),
		];
	}

	/**
	 * Get a boolean attribute that is on by default.
	 *
	 * @since 3.20.0
	 *
	 * @param string $block_attribute Block attribute name.
	 *
	 * @return array
	 */
	private static function toggle( string $block_attribute ): array {

		return [
			'block_attribute' => $block_attribute,
			'default'         => true,
			'type'            => 'boolean',
		];
	}
}
