<?php

namespace Sugar_Calendar\Features\Tags\Admin\Pages;

use Sugar_Calendar\Admin\Pages\Terms\TermEditAbstract;

/**
 * Edit Tag page.
 *
 * @since 3.7.0
 */
class TagEdit extends TermEditAbstract {

	use EventTagsPage;

	/**
	 * Page slug.
	 *
	 * @since 3.7.0
	 *
	 * @return string
	 */
	public static function get_slug() {

		return 'sugar-calendar-tag-edit';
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
		 * Filters the capability required to view the Edit Tag page.
		 *
		 * @since 3.7.0
		 *
		 * @param string $capability Capability required to view the tags page.
		 */
		return apply_filters( 'sugar_calendar_features_tags_admin_pages_tag_edit_capability', 'edit_events' );
	}
}
