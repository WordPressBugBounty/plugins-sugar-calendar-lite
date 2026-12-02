<?php

namespace Sugar_Calendar\Admin\Events\Metaboxes;

/**
 * The Lite product-education state of the "Organizers" event-editor tab.
 *
 * @since 3.19.0
 */
class OrganizersEducationSection extends EducationSectionAbstract {

	/**
	 * The tab's section, sample field and upgrade text.
	 *
	 * @since 3.19.0
	 *
	 * @return array
	 */
	protected function get_education() {

		return [
			'section'   => [
				'id'    => 'organizers',
				'label' => esc_html__( 'Organizers', 'sugar-calendar-lite' ),
				'icon'  => 'businessman',
				'order' => 66,
			],
			'singular'  => 'organizer',
			'sample'    => __( 'Jordan Ellis', 'sugar-calendar-lite' ),
			'desc'      => __( 'Search an existing organizer or create a new one.', 'sugar-calendar-lite' ),
			'add_new'   => __( 'Add New Organizer', 'sugar-calendar-lite' ),
			'feat_name' => __( 'Event Organizers', 'sugar-calendar-lite' ),
			'medium'    => 'lite-event-organizers',
			'upgrade'   => __( 'to add organizers to your events and much more!', 'sugar-calendar-lite' ),
		];
	}
}
