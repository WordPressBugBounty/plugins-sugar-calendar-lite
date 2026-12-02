<?php

namespace Sugar_Calendar\Block\Calendar;

use Sugar_Calendar\Block\Common\AccentColor;
use Sugar_Calendar\Block\Calendar\CalendarView\Block;
use Sugar_Calendar\Helpers;
use Sugar_Calendar\Options;

class Loader {

	/**
	 * The Block key.
	 *
	 * @since 3.1.0
	 *
	 * @var string
	 */
	const KEY = 'calendar';

	/**
	 * The views the Calendar block renders and the front end navigates.
	 *
	 * @since 3.19.0
	 *
	 * @var string[]
	 */
	const DISPLAY_MODES = [ 'month', 'week', 'day' ];

	/**
	 * Initialize the Block.
	 *
	 * @since 3.0.0
	 */
	public function init() {

		$this->hooks();
	}

	/**
	 * Register hooks.
	 *
	 * @since 3.0.0
	 */
	private function hooks() {

		add_action( 'init', [ $this, 'register_block' ] );
		add_action( 'enqueue_block_editor_assets', [ $this, 'enqueue_editor_assets' ] );
		add_action( 'wp_enqueue_scripts', [ $this, 'enqueue_script' ] );

		add_action( 'wp_ajax_sugar_calendar_event_popover', [ $this, 'ajax_event_popover' ] );
		add_action( 'wp_ajax_nopriv_sugar_calendar_event_popover', [ $this, 'ajax_event_popover' ] );

		add_action( 'wp_ajax_sugar_calendar_block_update', [ $this, 'ajax_update' ] );
		add_action( 'wp_ajax_nopriv_sugar_calendar_block_update', [ $this, 'ajax_update' ] );

		// Create a Sugar Calendar block category.
		if ( version_compare( get_bloginfo( 'version' ), '5.8', '>=' ) ) {
			add_filter( 'block_categories_all', [ $this, 'register_block_category' ] );
		} else {
			add_filter( 'block_categories', [ $this, 'register_block_category' ] );
		}
	}

	/**
	 * Register the scripts for the block.
	 *
	 * @since 3.0.0
	 * @since 3.1.2 Add new deps for the `sugar-calendar-js` script.
	 * @since 3.2.0 Loaded the assets only when the block is present.
	 * @since 3.7.0 Added filter for the localized script data.
	 */
	public function enqueue_script() {

		if ( ! $this->should_load_assets() ) {
			return;
		}

		$min = '.min';

		if ( defined( 'SCRIPT_DEBUG' ) && SCRIPT_DEBUG ) {
			$min = '';
		}

		$sugar_calendar_js_deps = [
			'jquery',
			'floating-ui-core',
			'floating-ui-dom',
			'bootstrap-datepicker',
		];

		if ( Options::get( 'timezone_convert' ) ) {
			$sugar_calendar_js_deps[] = 'sc-time-zones';
		}

		wp_register_script(
			'sugar-calendar-js',
			SC_PLUGIN_ASSETS_URL . "js/sugar-calendar{$min}.js",
			$sugar_calendar_js_deps,
			Helpers::get_asset_version()
		);

		wp_localize_script(
			'sugar-calendar-js',
			'sugar_calendar_obj',
			/**
			 * Filters the localized script data.
			 *
			 * @since 3.7.0
			 *
			 * @param array $data The localized script data.
			 */
			apply_filters(
				'sugar_calendar_block_calendar_loader_localized_script_data',
				[
					'ajax_url' => admin_url( 'admin-ajax.php' ),
					'nonce'    => wp_create_nonce( 'sugar-calendar-block' ),
					'strings'  => [
						'events_on'  => sprintf(
							// phpcs:ignore Squiz.Commenting.BlockComment.NoEmptyLineBefore
							/*
							* translators: %s: Month name and the date. E.g January 1.
							*/
							esc_html__( 'Events on %s', 'sugar-calendar-lite' ),
							'[Month Date]'
						),
						'this_month' => esc_html__( 'This Month', 'sugar-calendar-lite' ),
						'this_week'  => esc_html__( 'This Week', 'sugar-calendar-lite' ),
						'today'      => esc_html__( 'Today', 'sugar-calendar-lite' ),
					],
					'settings' => [
						'sow' => absint( sc_get_week_start_day() ),
					],
				]
			)
		);
	}

	/**
	 * Check if the assets should be loaded.
	 *
	 * @since 3.2.0
	 * @since 3.2.1 Added the filter to determine if the assets should be loaded.
	 * @since 3.4.0 Removed the additional checks.
	 *
	 * @return bool
	 */
	private function should_load_assets() {

		/**
		 * Filter to determine if the assets should be loaded.
		 *
		 * @since 3.2.1
		 *
		 * @param bool $should_load_assets Whether the assets should be loaded.
		 */
		return apply_filters( // phpcs:ignore WPForms.PHP.ValidateHooks.InvalidHookName
			'sugar_calendar_block_calendar_should_load_assets',
			true
		);
	}

	/**
	 * Register the block.
	 *
	 * @since 3.0.0
	 */
	public function register_block() {

		register_block_type(
			__DIR__ . '/build',
			[
				'render_callback' => [ $this, 'render' ],
			]
		);
	}

	/**
	 * Render the block.
	 *
	 * @since 3.0.0
	 * @since 3.19.0 Fall back to month for an unknown display, and check the accent colour.
	 *
	 * @param array $block_attributes Block attributes.
	 *
	 * @return string
	 */
	public function render( $block_attributes ) {

		if ( Helpers::is_on_admin_editor() ) {
			// We always want to show the events in editor.
			$should_not_load_events = false;
		} else {
			$should_not_load_events = boolval( Options::get( 'timezone_convert' ) );
		}

		// Default attributes.
		$default_attr = [
			'clientId'               => '',
			'display'                => 'month',
			'accentColor'            => '#5685BD',
			'appearance'             => 'light',

			/*
			 * If visitor timezone conversion is enabled, we don't load the events the first time
			 * since we still need to get the visitor's timezone from the browser.
			 */
			'should_not_load_events' => $should_not_load_events,
			'groupEventsByWeek'      => true,
		];

		$attr = wp_parse_args( $block_attributes, $default_attr );

		// The view switch below falls back to month; the attribute must say so, or the front end cannot navigate it.
		if ( ! in_array( $attr['display'], self::DISPLAY_MODES, true ) ) {
			$attr['display'] = 'month';
		}

		$attr['accentColor'] = AccentColor::sanitize( $attr['accentColor'], $default_attr['accentColor'] );

		$block = new CalendarView\Block( $attr );

		switch ( $attr['display'] ) {
			case 'week':
				$view = new CalendarView\Week\Week( $block );
				break;

			case 'day':
				$view = new CalendarView\Day\Day( $block );
				break;

			default:
				$view = new CalendarView\Month\Month( $block );
				break;
		}

		$block->set_view( $view );

		return $block->get_html();
	}

	/**
	 * Enqueue the editor assets.
	 *
	 * @since 3.0.0
	 */
	public function enqueue_editor_assets() {

		$asset_file_path = __DIR__ . '/build/index.asset.php';

		// The manifest is generated by the block build (`npm run gulp blocks:build`)
		// and is absent on a source-only checkout until assets are built.
		if ( ! file_exists( $asset_file_path ) ) {
			return;
		}

		$asset_file = include $asset_file_path;

		// Guard against a truncated or malformed manifest (e.g. mid-build).
		if ( ! is_array( $asset_file ) || ! isset( $asset_file['dependencies'], $asset_file['version'] ) ) {
			return;
		}

		wp_register_script(
			'sugar-calendar-block',
			plugins_url( 'build/index.js', __FILE__ ),
			$asset_file['dependencies'],
			$asset_file['version']
		);
	}

	/**
	 * AJAX handler when the event popover is requested.
	 *
	 * This function is used to get the event description and image for the event popover.
	 *
	 * @since 3.0.0
	 * @since 3.5.0 Added `filter_event_more_string` filter.
	 * @since 3.9.0 Prevented access to non-published events.
	 * @since 3.10.0 Escaped the event description using wp_kses_post().
	 * @since 3.11.1 Hide password-protected events from visitors who lack edit_post.
	 * @since 3.19.0 Refuse posts that are not events.
	 */
	public function ajax_event_popover() { // phpcs:ignore WPForms.PHP.HooksMethod.InvalidPlaceForAddingHooks

		check_ajax_referer( 'sugar-calendar-block', 'nonce' );

		if ( empty( $_POST['event_object_id'] ) ) {
			wp_send_json_error(
				[
					'message' => esc_attr__( 'Invalid request.', 'sugar-calendar-lite' ),
				]
			);
		}

		$event_object_id = absint( $_POST['event_object_id'] );

		if ( empty( $event_object_id ) ) {
			wp_send_json_error(
				[
					'message' => esc_attr__( 'Invalid request.', 'sugar-calendar-lite' ),
				]
			);
		}

		$post_obj = get_post( $event_object_id );

		if (
			empty( $post_obj ) ||
			empty( $post_obj->post_status ) ||
			$post_obj->post_status !== 'publish' ||
			! in_array( $post_obj->post_type, Helpers::get_event_post_types(), true )
		) {
			wp_send_json_error(
				[
					'message' => esc_attr__( 'Event does not exists.', 'sugar-calendar-lite' ),
				]
			);
		}

		// Hide password-protected events from visitors who can't edit the
		// underlying post. Return the same generic error as the unpublished
		// branch above so the response shape doesn't leak whether the ID
		// refers to a missing post, an unpublished post, or a protected one.
		if (
			! empty( $post_obj->post_password ) &&
			! current_user_can( 'edit_post', $post_obj->ID )
		) {
			wp_send_json_error(
				[
					'message' => esc_attr__( 'Event does not exists.', 'sugar-calendar-lite' ),
				]
			);
		}

		$event_image_html = get_the_post_thumbnail(
			$event_object_id,
			/**
			 * Filter the size of the event image in the popover in Calendar block.
			 *
			 * @since 3.5.0
			 * @since 3.12.0 The size is now used to render a responsive `<img>` tag (with srcset), instead of a CSS background image.
			 *
			 * @param string $size Image size. Accepts any registered image size name, or an array of width and height values in pixels (in that order).
			 */
			apply_filters( 'sugar_calendar_block_calendar_loader_popover_image_size', 'medium' ),
			[
				'sizes' => '260px',
			]
		);

		add_filter( 'excerpt_length', [ $this, 'filter_event_description' ], PHP_INT_MAX );
		add_filter( 'excerpt_more', [ $this, 'filter_event_more_string' ], PHP_INT_MAX );

		$event_description = Helpers::get_event_excerpt( $event_object_id );

		remove_filter( 'excerpt_length', [ $this, 'filter_event_description' ], PHP_INT_MAX );
		remove_filter( 'excerpt_more', [ $this, 'filter_event_more_string' ], PHP_INT_MAX );

		// Default popover CTA; add-ons override it via the filter below.
		$event_id = isset( $_POST['event_id'] ) ? absint( $_POST['event_id'] ) : 0;

		$cta = [
			'label'  => __( 'View Event', 'sugar-calendar-lite' ),
			'anchor' => '',
			'type'   => 'view',
		];

		/**
		 * Filter the call-to-action shown in the Calendar block event popover.
		 *
		 * @since 3.12.0
		 *
		 * @param array $cta             CTA data: { label (string), anchor (string), type (string) }.
		 * @param int   $event_object_id The event's WordPress post ID.
		 * @param int   $event_id        The Sugar Calendar event ID.
		 */
		$cta = (array) apply_filters( 'sugar_calendar_block_popover_event_cta', $cta, $event_object_id, $event_id );

		wp_send_json_success(
			[
				'description' => wp_kses_post( $event_description ),
				'image'       => empty( $event_image_html ) ? false : wp_kses( $event_image_html, Helpers::get_event_image_allowed_html() ),
				'cta'         => $cta,
			]
		);
	}

	/**
	 * Filter the number of words in the event description.
	 *
	 * @since 3.0.0
	 * @since 3.5.0
	 *
	 * @param int $number Number of words passed to the filter.
	 *
	 * @return int
	 */
	public function filter_event_description( $number ) { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.Found

		/**
		 * Filter the number of words in the event description.
		 *
		 * @since 3.5.0
		 *
		 * @param int $number Number of words in the event description.
		 */
		return apply_filters( // phpcs:ignore WPForms.PHP.ValidateHooks.InvalidHookName
			'sugar_calendar_block_popover_event_description_length',
			30
		);
	}

	/**
	 * Filters the string after the event description excerpt in popover.
	 *
	 * @since 3.5.0
	 *
	 * @param string $excerpt_more The string after the event description excerpt in popover.
	 *
	 * @return string
	 */
	public function filter_event_more_string( $excerpt_more ) {

		/**
		 * Filters the string after the event description excerpt in popover.
		 *
		 * @since 3.5.0
		 *
		 * @param string $excerpt_more The string after the event description excerpt in popover.
		 */
		return apply_filters( // phpcs:ignore WPForms.PHP.ValidateHooks.InvalidHookName
			'sugar_calendar_block_popover_event_more_string',
			$excerpt_more
		);
	}

	/**
	 * AJAX handler when the block is updated/controlled in the front end.
	 *
	 * This function is used to update the calendar block content.
	 *
	 * @since 3.0.0
	 */
	public function ajax_update() {

		check_ajax_referer( 'sugar-calendar-block', 'nonce' );

		if ( empty( $_POST['calendar_block'] ) ) {
			wp_send_json_error(
				[
					'message' => esc_attr__( 'Invalid request.', 'sugar-calendar-lite' ),
				]
			);
		}

		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
		$clean_data = Helpers::clean_block_data_from_ajax( wp_unslash( $_POST['calendar_block'] ) );

		$block = new Block( $clean_data );

		switch ( $clean_data['display'] ) {
			case 'day':
				$cal = new CalendarView\Day\Day( $block );
				break;

			case 'week':
				$cal = new CalendarView\Week\Week( $block );
				break;

			default:
				$cal = new CalendarView\Month\Month( $block );
		}

		// Get the heading.
		$heading        = $cal->get_heading();
		$heading_mobile = $cal->get_heading( true );

		ob_start();

		if ( $clean_data['updateDisplay'] ) {
			$cal->render_base();
		} else {
			$cal->render();
		}

		$body = ob_get_clean();

		wp_send_json_success(
			[
				'body'              => $body,
				'heading'           => $heading,
				'heading_mobile'    => $heading_mobile,
				'is_update_display' => $clean_data['updateDisplay'],
				'control_labels'    => [
					'prev' => esc_attr( $block->get_previous_pagination_display() ),
					'next' => esc_attr( $block->get_next_pagination_display() ),
				],
				'date'              => [
					'day'   => $block->get_day_num_without_zero(),
					'month' => $block->get_month_num_without_zero(),
					'year'  => $block->get_year(),
				],
			]
		);
	}

	/**
	 * Register the Sugar Calendar block category.
	 *
	 * @since 3.0.0
	 *
	 * @param array $categories Block categories.
	 *
	 * @return array
	 */
	public function register_block_category( $categories ) {

		return array_merge(
			[
				[
					'slug'  => 'sugar-calendar',
					'title' => esc_html__( 'Sugar Calendar', 'sugar-calendar-lite' ),
				],
			],
			$categories
		);
	}
}
