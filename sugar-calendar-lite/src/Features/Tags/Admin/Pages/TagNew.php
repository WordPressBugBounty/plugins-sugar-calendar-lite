<?php

namespace Sugar_Calendar\Features\Tags\Admin\Pages;

use Sugar_Calendar\Admin\Pages\Terms\TermNewAbstract;

/**
 * New Tag page.
 *
 * @since 3.7.0
 */
class TagNew extends TermNewAbstract {

	use EventTagsPage;

	/**
	 * Page slug.
	 *
	 * @since 3.7.0
	 *
	 * @return string
	 */
	public static function get_slug() {

		return 'sugar-calendar-tag-new';
	}

	/**
	 * Page capability.
	 *
	 * @since 3.7.0
	 *
	 * @return string
	 */
	public static function get_capability() {

		/**
		 * Filters the capability required to view the Add New Tag page.
		 *
		 * @since 3.7.0
		 *
		 * @param string $capability Capability required to view the tags page.
		 */
		return apply_filters( 'sugar_calendar_features_tags_admin_pages_tag_new_capability', 'edit_events' );
	}

	/**
	 * URL of the Edit Tag page, without the term ID.
	 *
	 * @since 3.19.0
	 *
	 * @return string
	 */
	protected static function get_edit_url() {

		return TagEdit::get_url();
	}
}
