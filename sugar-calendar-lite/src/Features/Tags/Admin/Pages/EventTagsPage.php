<?php

namespace Sugar_Calendar\Features\Tags\Admin\Pages;

use Sugar_Calendar\Features\Tags\Common\Helpers;

/**
 * What the Event Tags Add/Edit pages answer to the shared term pages.
 *
 * @since 3.19.0
 */
trait EventTagsPage {

	/**
	 * Taxonomy name of event tags.
	 *
	 * @since 3.19.0
	 *
	 * @return string
	 */
	public static function get_taxonomy_id() {

		return Helpers::get_tags_taxonomy_id();
	}

	/**
	 * One label of the event tags taxonomy.
	 *
	 * @since 3.19.0
	 *
	 * @param string $key Label key.
	 *
	 * @return string
	 */
	public static function get_taxonomy_label( $key ) {

		return Helpers::get_tags_taxonomy_labels( $key );
	}

	/**
	 * URL of the Tags list.
	 *
	 * @since 3.19.0
	 *
	 * @return string
	 */
	public static function get_list_url() {

		return admin_url( Tags::get_slug() );
	}

	/**
	 * Keep the Tags menu item highlighted.
	 *
	 * @since 3.19.0
	 *
	 * @return string
	 */
	public static function highlight_menu_item() {

		return Tags::get_slug();
	}
}
