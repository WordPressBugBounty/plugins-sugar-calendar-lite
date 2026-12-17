<?php

namespace Sugar_Calendar\Block\Common;

/**
 * Block attributes kept through an AJAX re-render, with their type and default.
 *
 * @since 3.20.0
 */
class AjaxAttributes {

	/**
	 * Attribute list, in sanitize order.
	 *
	 * @since 3.20.0
	 *
	 * @var array
	 */
	const ATTRIBUTES = [
		[
			'name'    => 'blockId',
			'type'    => 'string',
			'default' => '',
		],
		[
			'name'    => 'venues',
			'type'    => 'array_int',
			'default' => [],
		],
		[
			'name'    => 'tags',
			'type'    => 'array_int',
			'default' => [],
		],
		[
			'name'    => 'speakers',
			'type'    => 'array_int',
			'default' => [],
		],
		[
			'name'    => 'organizers',
			'type'    => 'array_int',
			'default' => [],
		],
		[
			'name' => 'groupEventsByWeek',
			'type' => 'boolean',
		],
		[
			'name'    => 'eventsPerPage',
			'type'    => 'int',
			'default' => 10,
		],
		[
			'name'    => 'maximumEventsToShow',
			'type'    => 'int',
			'default' => 10,
		],
		[
			'name' => 'showBlockHeader',
			'type' => 'boolean',
		],
		[
			'name' => 'allowUserChangeDisplay',
			'type' => 'boolean',
		],
		[
			'name' => 'showSearch',
			'type' => 'boolean',
		],
		[
			'name' => 'showFilters',
			'type' => 'boolean',
		],
		[
			'name' => 'showDateCards',
			'type' => 'boolean',
		],
		[
			'name' => 'featuredOnly',
			'type' => 'boolean',
		],
		[
			'name' => 'showFeaturedImages',
			'type' => 'boolean',
		],
		[
			'name' => 'showDescriptions',
			'type' => 'boolean',
		],
		[
			'name' => 'showTags',
			'type' => 'boolean',
		],
		[
			'name' => 'showSpeakers',
			'type' => 'boolean',
		],
		[
			'name' => 'showOrganizers',
			'type' => 'boolean',
		],
		[
			'name'    => 'imagePosition',
			'type'    => 'string',
			'default' => 'right',
		],
		[
			'name'    => 'appearance',
			'type'    => 'string',
			'default' => 'light',
		],
	];
}
