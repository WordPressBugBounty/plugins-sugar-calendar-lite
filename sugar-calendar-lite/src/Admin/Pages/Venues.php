<?php

namespace Sugar_Calendar\Admin\Pages;

/**
 * Venue page.
 *
 * @since 3.5.0
 */
class Venues extends EducationPageAbstract {

	/**
	 * Page slug.
	 *
	 * @since 3.5.0
	 *
	 * @return string
	 */
	public static function get_slug() {

		$slug = 'sugar-calendar-venue';

		return esc_attr( $slug );
	}

	/**
	 * Page label.
	 *
	 * @since 3.5.0
	 *
	 * @return string
	 */
	public static function get_label() {

		return esc_html__( 'Venues', 'sugar-calendar-lite' );
	}

	/**
	 * Enqueue the page stylesheet.
	 *
	 * @since 3.19.0
	 *
	 * @return void
	 */
	public static function enqueue_assets() {

		VenuesAbstract::enqueue_assets();
	}

	/**
	 * Page strings, images, UTM medium and markup class names.
	 *
	 * @since 3.19.0
	 *
	 * @return array
	 */
	protected function get_education() {

		return [
			'id'             => 'sugar-calendar-venues-education',
			'content_class'  => 'sugar-calendar-admin-content-venue',
			'header_class'   => 'sugar-calendar-venues-education-header',
			'heading_id'     => 'sugar-calendar-venues-heading',
			'medium'         => 'venues',
			'help_url'       => 'https://sugarcalendar.com/docs/events/creating-and-managing-event-venues/',
			'help_medium'    => 'venues-education',
			'description'    => __( 'Help your visitors with detailed information and a map of your venues where you are hosting your events. Sugar Calendar Venues will simplify your venues/locations management and your event attendees will have all the information they need.', 'sugar-calendar-lite' ),
			'features_title' => __( 'Unlock These Awesome Venue Features!', 'sugar-calendar-lite' ),
			'screenshots'    => $this->get_screenshots(),
			'features'       => $this->get_features(),
		];
	}

	/**
	 * Screenshots with url, url_thumbnail and title.
	 *
	 * @since 3.19.0
	 *
	 * @return array
	 */
	private function get_screenshots() {

		$assets_url = SC_PLUGIN_ASSETS_URL . 'images/';

		return [
			[
				'url'           => $assets_url . 'features/venues/venues-add.png',
				'url_thumbnail' => $assets_url . 'features/venues/venues-add-thumbnail.png',
				'title'         => esc_html__( 'Venue Creation', 'sugar-calendar-lite' ),
			],
			[
				'url'           => $assets_url . 'features/venues/venues-single.png',
				'url_thumbnail' => $assets_url . 'features/venues/venues-single-thumbnail.png',
				'title'         => esc_html__( 'Venue Page', 'sugar-calendar-lite' ),
			],
		];
	}

	/**
	 * Feature list.
	 *
	 * @since 3.19.0
	 *
	 * @return array
	 */
	private function get_features() {

		return [
			esc_html__( 'Venues/Locations Management', 'sugar-calendar-lite' ),
			esc_html__( "Google Map on Venue's Page", 'sugar-calendar-lite' ),
			esc_html__( 'Quick Venue Creation', 'sugar-calendar-lite' ),
			esc_html__( 'Filtering Events by Venue', 'sugar-calendar-lite' ),
			esc_html__( 'Detailed Venue Information', 'sugar-calendar-lite' ),
			esc_html__( 'Venue Events List', 'sugar-calendar-lite' ),
		];
	}
}
