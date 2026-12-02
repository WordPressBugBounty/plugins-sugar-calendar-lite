<?php

namespace Sugar_Calendar\Admin\Pages;

/**
 * Speakers page.
 *
 * @since 3.7.0
 */
class Speakers extends EducationPageAbstract {

	/**
	 * Page slug.
	 *
	 * @since 3.7.0
	 *
	 * @return string
	 */
	public static function get_slug() {

		$slug = 'sugar-calendar-speaker';

		return esc_attr( $slug );
	}

	/**
	 * Page label.
	 *
	 * @since 3.7.0
	 *
	 * @return string
	 */
	public static function get_label() {

		return esc_html__( 'Speakers', 'sugar-calendar-lite' );
	}

	/**
	 * Enqueue the page stylesheet.
	 *
	 * @since 3.19.0
	 *
	 * @return void
	 */
	public static function enqueue_assets() {

		SpeakersAbstract::enqueue_assets();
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
			'id'             => 'sugar-calendar-speakers-education',
			'content_class'  => 'sugar-calendar-admin-content-speaker',
			'header_class'   => 'sugar-calendar-speakers-education-header',
			'heading_id'     => 'sugar-calendar-speakers-heading',
			'medium'         => 'speakers',
			'help_url'       => 'https://sugarcalendar.com/docs/events/creating-and-managing-event-speakers/',
			'help_medium'    => 'speakers-education',
			'description'    => __( "Bring your events to life by showcasing the voices behind them. The Speakers feature lets you connect one or more speakers to an event, making it easier to highlight who's involved and helps visitors filter events by their favorite performers.", 'sugar-calendar-lite' ),
			'features_title' => __( 'Unlock These Awesome Speaker Features!', 'sugar-calendar-lite' ),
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
				'url'           => $assets_url . 'features/speakers/speakers-add.jpg',
				'url_thumbnail' => $assets_url . 'features/speakers/speakers-add-thumb.jpg',
				'title'         => esc_html__( 'Adding a New Speaker', 'sugar-calendar-lite' ),
			],
			[
				'url'           => $assets_url . 'features/speakers/speakers-page.jpg',
				'url_thumbnail' => $assets_url . 'features/speakers/speakers-page-thumb.jpg',
				'title'         => esc_html__( 'Speaker Feature Page', 'sugar-calendar-lite' ),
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
			esc_html__( 'Speaker Profiles Management', 'sugar-calendar-lite' ),
			esc_html__( 'Filtering Events by Speakers', 'sugar-calendar-lite' ),
			esc_html__( 'Multiple Speakers per Event', 'sugar-calendar-lite' ),
			esc_html__( 'Detailed Speaker Profile Page', 'sugar-calendar-lite' ),
			esc_html__( 'Upcoming Speaker Events List', 'sugar-calendar-lite' ),
			esc_html__( 'Speakers in Community Events', 'sugar-calendar-lite' ),
		];
	}
}
