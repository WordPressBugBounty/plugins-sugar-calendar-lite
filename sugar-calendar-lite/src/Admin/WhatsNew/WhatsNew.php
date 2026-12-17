<?php

namespace Sugar_Calendar\Admin\WhatsNew;

use Sugar_Calendar\Admin\Notifications;
use Sugar_Calendar\Helpers as BaseHelpers;
use Sugar_Calendar\Helpers\WP;
use Sugar_Calendar\Plugin;

/**
 * What's New modal: where it renders, when it auto-opens, and its assets.
 *
 * Ported from WPForms' SplashScreen.
 *
 * @since 3.20.0
 */
class WhatsNew {

	/**
	 * Name under which the last X.Y.Z the modal auto-opened for is stored.
	 *
	 * Each user has it as a per-site user option. The site option of the same name is written
	 * once, on a fresh install, and is where a user without a value starts.
	 *
	 * @since 3.20.0
	 *
	 * @var string
	 */
	const SHOWN_OPTION = 'sugar_calendar_whats_new_version';

	/**
	 * Blocks for this request; set only when the header printed the button.
	 *
	 * @since 3.20.0
	 *
	 * @var Blocks|null
	 */
	private $blocks;

	/**
	 * Register hooks.
	 *
	 * @since 3.20.0
	 */
	public function hooks() {

		add_action( 'sugar_calendar_helpers_ui_header_buttons', [ $this, 'render_button' ] );
		add_action( 'admin_footer', [ $this, 'render_modal' ] );
	}

	/**
	 * Print the header button when this user has blocks to see.
	 *
	 * Rendering is tied to the header, so pages that hide it (SMTP) never
	 * auto-open a modal without a button.
	 *
	 * @since 3.20.0
	 */
	public function render_button() {

		$plugin = Plugin::instance();

		if ( ! current_user_can( $plugin->get_capability_manage_options() ) ) {
			return;
		}

		$blocks = new Blocks( ( new Cache() )->get(), $plugin->get_effective_license_type(), SC_PLUGIN_VERSION );

		if ( empty( $blocks->get() ) ) {
			return;
		}

		$this->blocks = $blocks;

		// The label is hidden on narrow screens (_header.scss); the aria-label keeps the name.
		printf(
			'<button type="button" class="sugar-calendar-whats-new-open" aria-haspopup="dialog" aria-label="%1$s"><span>%2$s</span></button>',
			esc_attr__( 'What’s New', 'sugar-calendar-lite' ),
			esc_html__( 'What’s New', 'sugar-calendar-lite' )
		);
	}

	/**
	 * Print the modal template and enqueue its assets.
	 *
	 * @since 3.20.0
	 */
	public function render_modal() {

		if ( $this->blocks === null ) {
			return;
		}

		$auto_open = $this->should_auto_open();

		// Saved at render time, so the modal opens once even if closed straight away.
		if ( $auto_open ) {
			update_user_option( get_current_user_id(), self::SHOWN_OPTION, Blocks::normalize_version( SC_PLUGIN_VERSION ) );
		}

		$this->enqueue_assets( $auto_open );

		( new Renderer() )->render( $this->blocks );
	}

	/**
	 * Whether the modal opens without a click.
	 *
	 * @since 3.20.0
	 *
	 * @return bool
	 */
	private function should_auto_open(): bool {

		$notifications = Plugin::instance()->get_notifications();

		// Notifications own Hide Announcements and its access filter; the header button stays either way.
		// The sugar_calendar_get_notifications filter can hand back any object.
		if ( ! $notifications instanceof Notifications || ! $notifications->has_access() ) {
			return false;
		}

		// Editor screens focus the title and open their own guides on load; the next header screen auto-opens instead.
		$screen = get_current_screen();

		if ( $screen && $screen->base === 'post' ) {
			return false;
		}

		return $this->blocks->has_unseen( $this->get_last_shown() );
	}

	/**
	 * Last X.Y.Z the modal auto-opened for the current user.
	 *
	 * A user it has not opened for yet starts from the site's value, which only a fresh install has.
	 *
	 * @since 3.20.0
	 *
	 * @return string X.Y.Z, or '0' when nothing is stored.
	 */
	private function get_last_shown(): string {

		$shown = get_user_option( self::SHOWN_OPTION );

		if ( ! is_string( $shown ) || $shown === '' ) {
			$shown = get_option( self::SHOWN_OPTION, '0' );
		}

		return (string) $shown;
	}

	/**
	 * Enqueue the modal assets.
	 *
	 * Runs from admin_footer: scripts print in the footer, and the late
	 * stylesheet causes no flash because the modal is hidden until opened.
	 *
	 * @since 3.20.0
	 *
	 * @param bool $auto_open Whether to open on load.
	 */
	private function enqueue_assets( bool $auto_open ) {

		wp_enqueue_style(
			'sugar-calendar-admin-whats-new',
			SC_PLUGIN_ASSETS_URL . 'css/admin-whats-new' . WP::asset_min() . '.css',
			[ $this->get_dialog_style_handle() ],
			BaseHelpers::get_asset_version()
		);

		wp_enqueue_script(
			'sugar-calendar-admin-whats-new',
			SC_PLUGIN_ASSETS_URL . 'js/admin-whats-new' . WP::asset_min() . '.js',
			[ 'jquery', 'sugar-calendar-admin-dialog-focus-trap' ],
			BaseHelpers::get_asset_version(),
			true
		);

		wp_localize_script(
			'sugar-calendar-admin-whats-new',
			'sugar_calendar_admin_whats_new',
			[
				'autoOpen'   => $auto_open,
				'closeLabel' => __( 'Close', 'sugar-calendar-lite' ),
			]
		);
	}

	/**
	 * The jquery-confirm stylesheet this screen already prints: the Sugar Calendar theme, else the vendor sheet.
	 *
	 * Depending on the vendor sheet on a theme-only screen would print it after the theme and
	 * restyle that screen's own dialogs.
	 *
	 * @since 3.20.0
	 *
	 * @return string Style handle.
	 */
	private function get_dialog_style_handle(): string {

		foreach ( [ 'enqueued', 'done' ] as $status ) {
			if ( wp_style_is( 'sugar-calendar-admin-confirm', $status ) ) {
				return 'sugar-calendar-admin-confirm';
			}
		}

		return 'sugar-calendar-vendor-jquery-confirm';
	}
}
