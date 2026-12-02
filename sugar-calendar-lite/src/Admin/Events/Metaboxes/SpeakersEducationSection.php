<?php

namespace Sugar_Calendar\Admin\Events\Metaboxes;

/**
 * The Lite product-education state of the "Speakers" event-editor tab.
 *
 * @since 3.19.0
 */
class SpeakersEducationSection extends EducationSectionAbstract {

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
				'id'    => 'speakers',
				'label' => esc_html__( 'Speakers', 'sugar-calendar-lite' ),
				'icon'  => 'groups',
				'order' => 65,
			],
			'singular'  => 'speaker',
			'sample'    => 'Mia Harper',
			'desc'      => __( 'Search an existing speaker or create a new one.', 'sugar-calendar-lite' ),
			'add_new'   => __( 'Add New Speaker', 'sugar-calendar-lite' ),
			'feat_name' => __( 'Event Speakers', 'sugar-calendar-lite' ),
			'medium'    => 'lite-event-speakers',
			'upgrade'   => __( 'to create reusable speaker & performer profiles with full details!', 'sugar-calendar-lite' ),
		];
	}
}
