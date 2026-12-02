<?php

namespace Sugar_Calendar\Admin\Pages;

use Sugar_Calendar\Admin\PageAbstract;
use Sugar_Calendar\Admin\Pages\VenuesAbstract;
use Sugar_Calendar\Admin\Pages\SpeakersAbstract;
use Sugar_Calendar\Admin\Pages\Organizers;
use Sugar_Calendar\Common\Editor;
use Sugar_Calendar\Helpers\WP;
use Sugar_Calendar\Helpers;
use Sugar_Calendar\Helpers\Helpers as ExtHelpers;
use WP_Post;

/**
 * Abstract Event page.
 *
 * @since 3.0.0
 */
abstract class EventAbstract extends PageAbstract {

	/**
	 * Default height, in pixels, of the block editor's meta box pane.
	 *
	 * @since 3.13.0
	 *
	 * @var int
	 */
	const META_BOXES_PANE_DEFAULT_HEIGHT = 600;

	/**
	 * Pixels reserved above the meta box pane for the editor top bar and the
	 * event title, so the pane never consumes the whole screen.
	 *
	 * @since 3.13.0
	 *
	 * @var int
	 */
	const META_BOXES_PANE_RESERVED_HEIGHT = 184;

	/**
	 * Whether to display the hand holding.
	 *
	 * @since 3.7.0
	 *
	 * @var bool
	 */
	private $should_display_hand_holding = null;

	/**
	 * Page slug.
	 *
	 * @since 3.0.0
	 *
	 * @return string
	 */
	abstract public static function get_slug();

	/**
	 * Page label.
	 *
	 * @since 3.0.0
	 *
	 * @return string
	 */
	abstract public static function get_label();

	/**
	 * Page menu priority.
	 *
	 * @since 3.0.0
	 *
	 * @return int
	 */
	public static function get_priority() {

		return 1;
	}

	/**
	 * Which menu item to highlight
	 * if the page doesn't appear in dashboard menu.
	 *
	 * @since 3.0.0
	 *
	 * @return null|string;
	 */
	public static function highlight_menu_item() {

		return static::get_slug();
	}

	/**
	 * Register page hooks.
	 *
	 * @since 3.0.0
	 * @since 3.5.1 Add loading of compatibility hooks.
	 */
	public function hooks() {

		add_filter( 'screen_options_show_screen', '__return_false' );
		add_action( 'in_admin_header', [ $this, 'display_admin_subheader' ] );
		add_filter( 'enter_title_here', [ $this, 'get_title_field_placeholder' ], 10, 2 );
		add_action( 'sugar_calendar_admin_area_enqueue_assets', [ $this, 'enqueue_assets' ] );

		// Load compatibility hooks.
		Helpers::load_compatibility_hooks();

		add_action( 'admin_footer', [ $this, 'render_hand_holding_html' ] );
	}

	/**
	 * Render the hand holding HTML elements.
	 *
	 * @since 3.7.0
	 */
	public function render_hand_holding_html() {

		if ( ! $this->should_display_hand_holding() ) {
			return;
		}
		?>
		<div id="sc-hand-holding__overlay"></div>
		<div id="sc-hand-holding__tooltip" role="tooltip">
			<div id="sc-hand-holding__tooltip__body">
				<div id="sc-hand-holding__tooltip__close"></div>
				<strong></strong>
				<div id="sc-hand-holding__tooltip__content"></div>
				<div id="sc-hand-holding__tooltip__footer" role="tooltip">
					<a id="sc-hand-holding__tooltip__footer__next" href="#"><?php esc_html_e( 'Next', 'sugar-calendar-lite' ); ?></a>
					<div id="sc-hand-holding__tooltip__footer__progress">
						<span id="sc-hand-holding__tooltip__footer__progress__current"></span>/<span id="sc-hand-holding__tooltip__footer__progress__total"></span>
					</div>
				</div>
				<div id="sc-hand-holding__tooltip__arrow"></div>
			</div>
		</div>
		<?php
	}

	/**
	 * Whether or not to display the hand holding guide.
	 *
	 * @since 3.7.0
	 *
	 * @return string|false
	 */
	private function should_display_hand_holding() {

		if ( ! is_null( $this->should_display_hand_holding ) ) {
			return $this->should_display_hand_holding;
		}

		if ( Editor\current() === 'block' ) {
			$display = false;
		} else {
			$hand_holding_status = get_option( 'sc_hand_holding_status', false );

			if ( empty( $hand_holding_status ) ) {
				global $wpdb;

				$events_count = absint( $wpdb->get_var( 'SELECT COUNT(id) FROM ' . $wpdb->prefix . 'sc_events' ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Direct count against the custom wp_sc_events table.

				// We will not show if there are existing events.
				$display = empty( $events_count );
			} elseif ( empty( $hand_holding_status['end_time'] ) ) {
				$display = true;
			} elseif ( ! empty( $hand_holding_status['status'] ) && $hand_holding_status['status'] === 'publish' ) {
				$display = true;
			} else {
				$display = false;
			}
		}

		/**
		 * Filters whether the classic editor shows the hand holding guide.
		 *
		 * The Setup Checklist forces it on for its nonce-bound guide launch.
		 *
		 * @since 3.15.0
		 *
		 * @param bool $display Whether the guide is shown.
		 */
		$this->should_display_hand_holding = (bool) apply_filters( 'sugar_calendar_admin_pages_event_abstract_should_display_hand_holding', $display );

		return $this->should_display_hand_holding;
	}

	/**
	 * Enqueue the event editor's block editor script.
	 *
	 * Loads in the head rather than the footer, so it runs before the block
	 * editor mounts. That makes it the place for anything that has to be in
	 * place beforehand — editor preference defaults today, and whatever else
	 * needs the same timing later. Anything that needs the DOM belongs in the
	 * footer scripts instead.
	 *
	 * Currently applies the meta box pane defaults: the pane's open state and
	 * height are per-user Gutenberg preferences exposed only in JS, with no PHP
	 * filter, and an unset open state resolves to collapsed — which hides every
	 * event field on a user's first visit. Registering *defaults* rather than
	 * setting values leaves a user who has resized or collapsed the pane
	 * themselves untouched, because the store's `get` returns a persisted value
	 * ahead of a default.
	 *
	 * @since 3.13.0
	 *
	 * @return void
	 */
	private function enqueue_block_editor_script() {

		if ( Editor\current() !== 'block' ) {
			return;
		}

		// Not in the footer: this has to run before the block editor mounts.
		wp_enqueue_script(
			'sugar-calendar-admin-event-block-editor',
			SC_PLUGIN_ASSETS_URL . 'js/admin-event-block-editor' . WP::asset_min() . '.js',
			[ 'wp-data', 'wp-preferences' ],
			Helpers::get_asset_version(),
			false
		);

		// Keyed per concern, so later additions slot in beside meta_boxes_pane.
		wp_localize_script(
			'sugar-calendar-admin-event-block-editor',
			'sugar_calendar_admin_event_block_editor',
			[
				'meta_boxes_pane' => [
					'default_height'  => self::META_BOXES_PANE_DEFAULT_HEIGHT,
					'reserved_height' => self::META_BOXES_PANE_RESERVED_HEIGHT,
				],
			]
		);
	}

	/**
	 * Display the subheader.
	 *
	 * @since 3.0.0
	 *
	 * @return void
	 */
	public function display_admin_subheader() {

		global $pagenow;

		if ( ! in_array( $pagenow, [ 'post-new.php', 'post.php' ], true ) ) {
			return;
		}
		?>
		<div class="sugar-calendar-admin-subheader">
			<?php
			printf( '<h4>%s</h4>', esc_html( static::get_label() ) );
			?>
		</div>
		<?php
	}

	/**
	 * Set the placeholder text for the title field for this post type.
	 *
	 * @since 2.0.0
	 *
	 * @param string  $title The placeholder text.
	 * @param WP_Post $post  The current post.
	 *
	 * @return string The updated placeholder text.
	 */
	public function get_title_field_placeholder( $title, WP_Post $post ) {

		// Override if primary post type.
		if ( sugar_calendar_get_event_post_type_id() === $post->post_type ) {
			$title = esc_html__( 'Name this event', 'sugar-calendar-lite' );
		}

		// Return possibly modified title.
		return $title;
	}

	/**
	 * Localized data to be used in admin-event.js.
	 *
	 * @since 3.3.0
	 * @since 3.13.0 Added notice_preview_requires_save.
	 *
	 * @return array
	 */
	public function get_localized_scripts() {

		return [
			'notice_title_required'        => esc_html__( 'Event name is required', 'sugar-calendar-lite' ),
			'notice_preview_requires_save' => esc_html__( 'Save a draft to enable preview.', 'sugar-calendar-lite' ),
			'supports_editor_pre_save'     => version_compare( get_bloginfo( 'version' ), '6.7', '>=' ),
		];
	}

	/**
	 * Enqueue assets.
	 *
	 * @since 3.0.0
	 *
	 * @return void
	 */
	public function enqueue_assets() {

		$this->enqueue_block_editor_script();

		wp_register_script(
			'floating-ui-core',
			SC_PLUGIN_ASSETS_URL . 'lib/floating-ui/core-1.6.0.min.js',
			[],
			'1.6.0'
		);

		wp_register_script(
			'floating-ui-dom',
			SC_PLUGIN_ASSETS_URL . 'lib/floating-ui/dom-1.6.3.min.js',
			[],
			'1.6.3'
		);

		wp_enqueue_style(
			'sugar-calendar-admin-event',
			SC_PLUGIN_ASSETS_URL . 'css/admin-event' . WP::asset_min() . '.css',
			[],
			Helpers::get_asset_version()
		);

		// Enqueue venue styles.
		VenuesAbstract::enqueue_assets();

		// Enqueue speakers styles.
		SpeakersAbstract::enqueue_assets();

		// Enqueue organizers styles.
		Organizers::enqueue_assets();

		wp_enqueue_script(
			'sugar-calendar-admin-event',
			SC_PLUGIN_ASSETS_URL . 'js/admin-event' . WP::asset_min() . '.js',
			[ 'jquery' ],
			Helpers::get_asset_version(),
			true
		);

		wp_localize_script(
			'sugar-calendar-admin-event',
			'sugar_calendar_admin_event_vars',
			$this->get_localized_scripts()
		);

		if ( $this->should_display_hand_holding() ) {
			wp_enqueue_style(
				'sugar-calendar-hand-holding',
				SC_PLUGIN_ASSETS_URL . '/css/admin/hand-holding' . WP::asset_min() . '.css',
				[
					'sugar-calendar-vendor-jquery-confirm',
				],
				Helpers::get_asset_version()
			);

			wp_enqueue_script(
				'sugar-calendar-hand-holding',
				SC_PLUGIN_ASSETS_URL . 'admin/js/hand-holding' . WP::asset_min() . '.js',
				[ 'jquery', 'floating-ui-core', 'floating-ui-dom', 'sugar-calendar-vendor-jquery-confirm' ],
				Helpers::get_asset_version(),
				true
			);

			$dummy_event_content = sprintf(
				'<p>%1$s</p><p>%2$s</p><p>%3$s</p>',
				__( "Join us for a night of soulful melodies and heartfelt performances at our Acoustic Open Mic Night! Whether you're a seasoned musician or just starting out, this is the perfect opportunity to showcase your talent in a warm and welcoming environment. Bring your guitar, ukulele, or just your voice, and share your favorite songs or original compositions with an appreciative audience.", 'sugar-calendar-lite' ),
				__( 'Enjoy a cozy atmosphere, delicious snacks, and the chance to connect with fellow music lovers.', 'sugar-calendar-lite' ),
				__( "Don't miss out on this vibrant celebration of creativity and community!", 'sugar-calendar-lite' )
			);

			$ticket_step_content = sprintf(
				'<p>%1$s <a target="_blank" href="%2$s">%3$s</a></p>',
				__( 'To sell tickets, enable ticketing here, but ensure your Stripe account is connected first.', 'sugar-calendar-lite' ),
				esc_url(
					ExtHelpers::get_utm_url(
						'https://sugarcalendar.com/docs/events/setting-up-event-ticketing-with-sugar-calendar-lite/',
						[
							'medium'  => 'hand-holding-ticket-step',
							'content' => 'Learn More',
						]
					)
				),
				__( 'Learn More', 'sugar-calendar-lite' )
			);

			$publish_step_content = sprintf(
				'<p>%1$s</p><p>%2$s</p>',
				__( 'Once all your event details are added, you can publish your event!', 'sugar-calendar-lite' ),
				__( 'Your event can be edited anytime from the events page.', 'sugar-calendar-lite' )
			);

			$hand_holding_status = get_option( 'sc_hand_holding_status', false );

			if ( empty( $hand_holding_status ) || empty( $hand_holding_status['status'] ) ) {
				$hand_holding_status = 'start';
			} else {
				$hand_holding_status = $hand_holding_status['status'];
			}

			wp_localize_script(
				'sugar-calendar-hand-holding',
				'sugar_calendar_hand_holding',
				/**
				 * Filters the Hand Holding JS data.
				 *
				 * @since 3.7.0
				 *
				 * @param array $data The hand holding data.
				 */
				apply_filters(
					'sugar_calendar_admin_pages_event_abstract_hand_holding',
					[
						'status'  => $hand_holding_status,
						'urls'    => [
							'ajax_url'       => admin_url( 'admin-ajax.php' ),
							'admin_calendar' => esc_url( admin_url( 'admin.php?page=sugar-calendar' ) ),
							'sc_ext_docs'    => esc_url(
									ExtHelpers::get_utm_url(
									'https://sugarcalendar.com/docs/events/displaying-the-calendar/',
									[
										'medium'  => 'hand-holding-docs',
										'content' => 'Check Documentation',
									]
								)
							),
						],
						'nonce'   => wp_create_nonce( 'sc_hand_holding_status' ),
						'strings' => [
							'cancel_modal' => [
								'content_title' => wp_kses_post(
									__( 'Are you sure you want to cancel our event creation guide?', 'sugar-calendar-lite' )
								),
								'no'            => [
									'label' => wp_kses_post(
										__( 'No', 'sugar-calendar-lite' )
									),
								],
								'yes'            => [
									'label' => wp_kses_post(
										__( 'Yes', 'sugar-calendar-lite' )
									),
								],
							],
							'start_modal'  => [
								'content'       => wp_kses_post(
									__( 'Take a few minutes to walkthrough the whole guided process', 'sugar-calendar-lite' )
								),
								'content_title' => wp_kses_post(
									__( "Let's create your first event!", 'sugar-calendar-lite' )
								),
								'image_url'     => esc_url(
									SC_PLUGIN_URL . 'assets/images/Gia.png'
								),
								'title'         => wp_kses_post(
									__( "Let's get started!", 'sugar-calendar-lite' )
								),
							],
							'end_modal'    => [
								'button_finish' => [
									'label' => wp_kses_post( __( 'Finish Setup', 'sugar-calendar-lite' ) ),
								],
								'button_docs'   => [
									'label' => wp_kses_post( __( 'Check Documentation', 'sugar-calendar-lite' ) ),
								],
								'content'       => wp_kses_post(
									__( 'After publishing, display events on your website using our native blocks for Elementor and WP Block Editor, or use shortcodes found in our documentation.', 'sugar-calendar-lite' )
								),
								'content_title' => wp_kses_post(
									__( 'Congratulations! You are ready to roll!', 'sugar-calendar-lite' )
								),
								'image_url'     => esc_url(
									SC_PLUGIN_URL . 'assets/images/hand-holding-finish.png'
								),
							],
							'done'         => wp_kses_post(
								__( 'Done & Publish', 'sugar-calendar-lite' )
							),
						],
						'steps'   => [
							[
								'container'  => '#titlewrap',
								'dummy'      => [
									'screenReader' => '#title-prompt-text',
									'field'        => '#title',
									'value'        => wp_kses_post(
										__( 'Acoustic Open Mic', 'sugar-calendar-lite' )
									),
								],
								'highlights' => [],
								'key'        => 'title',
								'tooltip'    => [
									'content'   => sprintf(
										'<p>%1$s</p>',
										wp_kses_post(
											__( "Every event must have a name for it to be published. For example, we'll add a name to get you started.", 'sugar-calendar-lite' )
										)
									),
									'placement' => 'right',
									'title'     => wp_kses_post(
										__( 'Event name', 'sugar-calendar-lite' )
									),
								],
							],
							[
								'container'  => '#sugar_calendar_details',
								'dummy'      => [
									'value' => wp_kses_post( $dummy_event_content ),
								],
								'highlights' => [],
								'key'        => 'details',
								'tooltip'    => [
									'content'   => sprintf(
										'<p>%1$s</p>',
										wp_kses_post(
											__( 'Add your event description here, like a brief summary, agenda, requirements, and plans.', 'sugar-calendar-lite' )
										)
									),
									'placement' => 'right-start',
									'title'     => wp_kses_post(
										__( 'Event description', 'sugar-calendar-lite' )
									),
								],
							],
							[
								'container'  => '#sugar-calendar-metabox__section__duration',
								'dummy'      => [
									'value' => '+3 days',
								],
								'highlights' => [
									'#sugar-calendar-metabox__navigation__button-duration',
								],
								'key'        => 'duration',
								'tooltip'    => [
									'content'   => sprintf(
										'<p>%1$s</p>',
										wp_kses_post(
											__( 'Define the start and end times, or whether this is an all day event, to move to the next step.', 'sugar-calendar-lite' )
										)
									),
									'placement' => 'right-start',
									'title'     => wp_kses_post(
										__( 'Set event duration', 'sugar-calendar-lite' )
									),
								],
								'type'       => 'panel',
							],
							[
								'container'  => '#sugar-calendar-metabox__section__adv-recurrence',
								'highlights' => [
									'#sugar-calendar-metabox__navigation__button-adv-recurrence',
								],
								'key'        => 'recurrence-lite',
								'tooltip'    => [
									'content'   => sprintf(
										'<p>%1$s</p>',
										wp_kses_post(
											__( 'For repeating events, use the recurrence feature to easily set up & manage them.', 'sugar-calendar-lite' )
										)
									),
									'placement' => 'right-start',
									'title'     => wp_kses_post(
										__( 'Event recurrence', 'sugar-calendar-lite' )
									),
								],
								'type'       => 'panel',
							],
							[
								'container'  => '#sugar-calendar-metabox__section__location',
								'highlights' => [
									'#sugar-calendar-metabox__navigation__button-location',
								],
								'key'        => 'location-lite',
								'tooltip'    => [
									'content'   => sprintf(
										'<p>%1$s</p>',
										wp_kses_post(
											__( 'You can add a simple address for your event. If you are managing multiple event locations, upgrade to Pro for our awesome Venues feature.', 'sugar-calendar-lite' )
										)
									),
									'placement' => 'right-start',
									'title'     => wp_kses_post(
										__( 'Event Location', 'sugar-calendar-lite' )
									),
								],
								'type'       => 'panel',
							],
							[
								'container'  => '#sugar-calendar-metabox__section__tickets',
								'highlights' => [
									'#sugar-calendar-metabox__navigation__button-tickets',
								],
								'key'        => 'tickets',
								'tooltip'    => [
									'content'   => wp_kses_post( $ticket_step_content ),
									'placement' => 'right-start',
									'title'     => wp_kses_post(
										__( 'Event Tickets', 'sugar-calendar-lite' )
									),
								],
								'type'       => 'panel',
							],
							[
								'container'  => '#sc_event_categorydiv',
								'highlights' => [],
								'key'        => 'calendars',
								'tooltip'    => [
									'content'   => sprintf(
										'<p>%1$s</p>',
										wp_kses_post(
											__( "Set up which calendar you'd like this event to be connected to", 'sugar-calendar-lite' )
										)
									),
									'placement' => 'left-start',
									'title'     => wp_kses_post(
										__( 'Set Calendars', 'sugar-calendar-lite' )
									),
								],
							],
							[
								'container'  => '#submitdiv',
								'complete'   => true,
								'highlights' => [],
								'key'        => 'publish',
								'tooltip'    => [
									'content'   => wp_kses_post( $publish_step_content ),
									'placement' => 'left-start',
									'title'     => wp_kses_post(
										__( 'Publish', 'sugar-calendar-lite' )
									),
								],
							],
						],
					]
				)
			);
		}

		if ( ! sugar_calendar()->is_pro() ) {

			wp_enqueue_style(
				'sugar-calendar-admin-education',
				SC_PLUGIN_ASSETS_URL . 'css/admin-education' . WP::asset_min() . '.css',
				[ 'sugar-calendar-vendor-lity', 'sugar-calendar-vendor-jquery-confirm' ],
				Helpers::get_asset_version()
			);

			// The generic `.sce-lite-education-modal-link` click handler
			// (event metabox venue/speaker fields on this page) lives in
			// `sugar-calendar-admin-education` itself as of #729/#737 --
			// there is no more separate `sugar-calendar-admin-event-lite`
			// bundle to enqueue here.
			wp_enqueue_script( 'sugar-calendar-admin-education' );

			wp_localize_script(
				'sugar-calendar-admin-education',
				'sugar_calendar_admin_education',
				[
					'sce_admin_upgrade_modal_title_default' => esc_html__( 'Upgrade to Pro', 'sugar-calendar-lite' ),
					'sce_admin_upgrade_modal_content'       => Helpers::get_education_upgrade_modal_content(),
					'sce_admin_upgrade_thank_you_modal'     => Helpers::get_education_upgrade_thank_you_modal_content(),
					'sce_admin_upgrade_modal_feature_name'  => esc_html__( 'feature', 'sugar-calendar-lite' ),
				]
			);
		}
	}
}
