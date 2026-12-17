<?php

namespace Sugar_Calendar\Block\SingleEvent;

use Sugar_Calendar\Frontend\SingleEvent\TemplateLoader;
use Sugar_Calendar\Frontend\SingleEvent\Template;

/**
 * Single Event blocks Loader: registers the Single Event block and the blocks inside it.
 *
 * @since 3.20.0
 */
class Loader {

	/**
	 * Key of the loader in the blocks list.
	 *
	 * @since 3.20.0
	 *
	 * @var string
	 */
	const KEY = 'single-event';

	/**
	 * Boot the blocks and the template.
	 *
	 * @since 3.20.0
	 */
	public function init() {

		$this->hooks();
	}

	/**
	 * Hook the block registration and the template.
	 *
	 * @since 3.20.0
	 */
	private function hooks() {

		add_action( 'init', [ $this, 'register_blocks' ] );

		add_action( 'enqueue_block_assets', [ $this, 'enqueue_editor_styles' ] );
		add_action( 'enqueue_block_editor_assets', [ $this, 'localize_editor_data' ] );

		( new Template() )->hooks();
		( new ImageBlock() )->hooks();
		( new TemplateLoader() )->hooks();
	}

	/**
	 * Load the event page's stylesheets in the Site Editor, so the template's sample looks like the page.
	 *
	 * @since 3.20.0
	 */
	public function enqueue_editor_styles() {

		if ( ! $this->is_site_editor() ) {
			return;
		}

		// Registers the page's stylesheets; it enqueues them only on event pages.
		sugar_calendar()->get_frontend()->enqueue_frontend_scripts();

		wp_enqueue_style( 'sc-frontend-single-event' );
		wp_enqueue_style( 'sugar-calendar-frontend-tailwind' );
		wp_enqueue_style( 'sc-event-ticketing-frontend-single-event' );

		/**
		 * Fires in the Site Editor after the event page's stylesheets are loaded for the Single Event sample.
		 *
		 * @since 3.20.0
		 */
		do_action( 'sugar_calendar_single_event_editor_styles' ); // phpcs:ignore WPForms.PHP.ValidateHooks.InvalidHookName
	}

	/**
	 * Hand the Single Event editor samples their data.
	 *
	 * @since 3.20.0
	 */
	public function localize_editor_data() {

		wp_localize_script(
			generate_block_asset_handle( DetailsBlock::NAME, 'editorScript' ),
			'sugarCalendarSingleEventEditor',
			/**
			 * Filters the data the Single Event editor sample reads.
			 *
			 * @since 3.20.0
			 *
			 * @param array $data The data: `proRows` shows the sample rows of paid features, `sampleImage` is the sample photo URL.
			 */
			apply_filters( // phpcs:ignore WPForms.PHP.ValidateHooks.InvalidHookName
				'sugar_calendar_single_event_editor_data',
				[
					'proRows'     => false,
					'sampleImage' => SC_PLUGIN_ASSETS_URL . 'images/single-event/sample-featured-image.jpg',
				]
			)
		);
	}

	/**
	 * Whether this request is the Site Editor.
	 *
	 * @since 3.20.0
	 *
	 * @return bool
	 */
	private function is_site_editor() {

		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;

		return $screen !== null && $screen->base === 'site-editor';
	}

	/**
	 * Register the blocks, each from its build folder with its own render callback.
	 *
	 * @since 3.20.0
	 */
	public function register_blocks() {

		foreach ( [ new SingleEventBlock(), new ImageBlock(), new TitleBlock(), new DetailsBlock(), new DescriptionBlock(), new RegistrationBlock() ] as $single_event_block ) {
			register_block_type(
				__DIR__ . '/build/' . $single_event_block::FOLDER,
				[ 'render_callback' => [ $single_event_block, 'render' ] ]
			);
		}
	}
}
