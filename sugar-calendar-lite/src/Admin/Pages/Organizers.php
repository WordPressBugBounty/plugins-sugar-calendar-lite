<?php

namespace Sugar_Calendar\Admin\Pages;

use Sugar_Calendar\Helpers as BaseHelpers;
use Sugar_Calendar\Helpers\WP;

/**
 * Organizers page.
 *
 * @since 3.19.0
 */
class Organizers extends EducationPageAbstract {

	/**
	 * Page slug.
	 *
	 * @since 3.19.0
	 *
	 * @return string
	 */
	public static function get_slug() {

		return 'sugar-calendar-organizer';
	}

	/**
	 * Page label.
	 *
	 * @since 3.19.0
	 *
	 * @return string
	 */
	public static function get_label() {

		return esc_html__( 'Organizers', 'sugar-calendar-lite' );
	}

	/**
	 * Enqueue the page stylesheet.
	 *
	 * @since 3.19.0
	 *
	 * @return void
	 */
	public static function enqueue_assets() {

		wp_enqueue_style(
			'sugar-calendar-admin-organizers',
			SC_PLUGIN_ASSETS_URL . 'css/admin-organizers' . WP::asset_min() . '.css',
			[ 'sugar-calendar-admin-settings' ],
			BaseHelpers::get_asset_version()
		);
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
			'id'             => 'sugar-calendar-organizers-education',
			'content_class'  => 'sugar-calendar-admin-content-organizer',
			'header_class'   => 'sugar-calendar-organizers-education-header',
			'heading_id'     => 'sugar-calendar-organizers-heading',
			'medium'         => 'organizers',
			'help_url'       => 'https://sugarcalendar.com/docs/',
			'help_medium'    => 'organizers-education',
			'description'    => __( 'Let attendees know who is running each event. Add organizers with their photo and contact details, attach one or more to any event, and give every organizer a public page with their upcoming events.', 'sugar-calendar-lite' ),
			'features_title' => __( 'Unlock These Awesome Features!', 'sugar-calendar-lite' ),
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

		$assets_url = SC_PLUGIN_ASSETS_URL . 'images/features/organizers/';

		return [
			[
				'url'           => $assets_url . 'organizers-add.jpg',
				'url_thumbnail' => $assets_url . 'organizers-add-thumb.jpg',
				'title'         => esc_html__( 'Adding a New Organizer', 'sugar-calendar-lite' ),
			],
			[
				'url'           => $assets_url . 'organizers-page.jpg',
				'url_thumbnail' => $assets_url . 'organizers-page-thumb.jpg',
				'title'         => esc_html__( 'Organizer Feature Page', 'sugar-calendar-lite' ),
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
			esc_html__( 'Organizer profiles and contact details', 'sugar-calendar-lite' ),
			esc_html__( 'Public organizer pages', 'sugar-calendar-lite' ),
			esc_html__( 'Organizers on lists and calendars', 'sugar-calendar-lite' ),
			esc_html__( 'Several organizers per event', 'sugar-calendar-lite' ),
			esc_html__( 'Filter events by organizer', 'sugar-calendar-lite' ),
			esc_html__( 'Import from The Events Calendar', 'sugar-calendar-lite' ),
		];
	}
}
