<?php

namespace Sugar_Calendar\Admin\Pages\Settings;

use Sugar_Calendar\Helpers as BaseHelpers;
use Sugar_Calendar\Helpers\Helpers;
use Sugar_Calendar\Helpers\UI;
use Sugar_Calendar\Plugin;

/**
 * Lite preview of the Organizers and Speakers settings on Settings > General.
 *
 * @since 3.19.0
 */
class ProfilesSettingsEducation {

	/**
	 * Register hooks.
	 *
	 * @since 3.19.0
	 */
	public function hooks() {

		add_action( 'sugar_calendar_admin_pages_settings_general_tab_fields', [ $this, 'render' ] );
		// After Education::enqueue_assets(), whose script data this replaces.
		add_action( 'sugar_calendar_admin_area_enqueue_assets', [ $this, 'enqueue_assets' ], 20 );
	}

	/**
	 * Load the upgrade modal and its texts on Settings > General, so a click on the preview opens the modal.
	 *
	 * @since 3.19.0
	 */
	public function enqueue_assets() {

		if ( ! Plugin::instance()->get_admin()->is_page( 'settings_general' ) ) {
			return;
		}

		// The Sugar Calendar modal theme replaces the vendor stylesheet, which would show the icon inline with the title.
		wp_enqueue_style( 'sugar-calendar-admin-confirm' );
		wp_enqueue_script( 'sugar-calendar-vendor-jquery-confirm' );

		// A second wp_localize_script() replaces the first object instead of merging, so ajax_url is repeated.
		wp_localize_script(
			'sugar-calendar-admin-education',
			'sugar_calendar_admin_education',
			[
				'ajax_url'                              => Plugin::instance()->get_admin()->ajax_url(),
				'sce_admin_upgrade_modal_title_default' => esc_html__( 'Upgrade to Pro', 'sugar-calendar-lite' ),
				'sce_admin_upgrade_modal_content'       => BaseHelpers::get_education_upgrade_modal_content(),
				'sce_admin_upgrade_thank_you_modal'     => BaseHelpers::get_education_upgrade_thank_you_modal_content(),
				'sce_admin_upgrade_modal_feature_name'  => esc_html__( 'feature', 'sugar-calendar-lite' ),
			]
		);
	}

	/**
	 * Output the Organizers and Speakers settings as a disabled Pro preview.
	 *
	 * @since 3.19.0
	 */
	public function render() {

		UI::heading(
			[
				'class'       => 'sugar-calendar--pro-only',
				'title'       => esc_html__( 'Organizers and Speakers', 'sugar-calendar-lite' ),
				'description' => esc_html__( 'Choose what visitors see and what these features are called on your site.', 'sugar-calendar-lite' ),
			]
		);

		$this->render_upgrade_button();
		?>
		<div
			class="sugar-calendar-profiles-education sce-lite-education-modal-link"
			data-feat-id="organizer-speaker-settings"
			data-feat-name="<?php esc_attr_e( 'Organizer and Speaker Settings', 'sugar-calendar-lite' ); ?>"
		>
			<?php
			$this->render_toggles();
			$this->render_label_input();
			?>
		</div>
		<?php
	}

	/**
	 * Output the disabled Speaker Label field of the preview.
	 *
	 * @since 3.19.0
	 */
	private function render_label_input() {

		UI::text_input(
			[
				'id'          => 'speaker_label',
				'class'       => 'sugar-calendar--pro-only',
				'value'       => esc_html__( 'Speaker', 'sugar-calendar-lite' ),
				'disabled'    => true,
				'label'       => esc_html__( 'Speaker Label', 'sugar-calendar-lite' ),
				'description' => esc_html__( 'Change how visitors see your Speakers on your website. Eg: Performer, Instructor, Panelist, etc', 'sugar-calendar-lite' ),
			]
		);
	}

	/**
	 * Output the upgrade button of the preview.
	 *
	 * @since 3.19.0
	 */
	private function render_upgrade_button() {

		UI::button(
			[
				'class'  => 'sugar-calendar-settings__tab__header__buy-pro-btn',
				'text'   => esc_html__( 'Upgrade to Sugar Calendar Pro', 'sugar-calendar-lite' ),
				'size'   => 'lg',
				'link'   => esc_url(
					Helpers::get_upgrade_link(
						[
							'medium'  => 'settings-general',
							'content' => 'Organizers and Speakers',
						]
					)
				),
				'target' => '_blank',
			]
		);
	}

	/**
	 * Output the disabled Contact Details switches of the preview.
	 *
	 * @since 3.19.0
	 */
	private function render_toggles() {

		$toggles = [
			'hide_organizer_contact_details' => [ false, esc_html__( 'Hide Organizer Contact', 'sugar-calendar-lite' ), esc_html__( 'Hide contact details like Email and Phone for your Organizers on your site', 'sugar-calendar-lite' ) ],
			'hide_speaker_contact_details'   => [ false, esc_html__( 'Hide Speaker Contact', 'sugar-calendar-lite' ), esc_html__( 'Hide contact details like Email and Phone for your Speakers on your site', 'sugar-calendar-lite' ) ],
		];

		foreach ( $toggles as $id => [ $value, $label, $description ] ) {
			UI::toggle_control(
				[
					'id'          => $id,
					'class'       => 'sugar-calendar--pro-only',
					'value'       => $value,
					'disabled'    => true,
					'label'       => $label,
					'description' => $description,
				]
			);
		}
	}
}
