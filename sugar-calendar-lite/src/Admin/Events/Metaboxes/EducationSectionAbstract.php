<?php

namespace Sugar_Calendar\Admin\Events\Metaboxes;

use Sugar_Calendar\Helpers\Helpers;

/**
 * Shared base of the faded Lite event-editor tabs for Pro features.
 *
 * @since 3.19.0
 */
abstract class EducationSectionAbstract {

	/**
	 * The tab's section, sample field and upgrade text.
	 *
	 * `singular` names the row's style classes and the Add New link id.
	 *
	 * @since 3.19.0
	 *
	 * @return array Keys `section` (id, label, icon, order), `singular`, `sample`, `desc`, `add_new`, `feat_name`, `medium` and `upgrade`.
	 */
	abstract protected function get_education();

	/**
	 * Register the section on the Event metabox.
	 *
	 * @since 3.19.0
	 *
	 * @param object $metabox Event metabox instance.
	 */
	public function register_section( $metabox ) {

		$education = $this->get_education();
		$section   = $education['section'];

		$section['callback'] = [ $this, 'display' ];

		$metabox->add_section( $section );
	}

	/**
	 * Metabox section callback.
	 *
	 * @since 3.19.0
	 *
	 * @return void
	 */
	public function display() {

		$education = $this->get_education();

		$this->display_fields( $education );
		$this->display_upgrade_row( $education );
	}

	/**
	 * Echo the faded field row.
	 *
	 * @since 3.19.0
	 *
	 * @param array $education The tab's data.
	 *
	 * @return void
	 */
	private function display_fields( $education ) {

		$id  = $education['section']['id'];
		$row = $education['singular'];

		?>
		<div class="sugar-calendar-metabox__field-row sugar-calendar-metabox__field-row--<?php echo esc_attr( $row ); ?> sugar-calendar-metabox__field-row--education">
			<label for="<?php echo esc_attr( $id ); ?>"><?php echo esc_html( $education['section']['label'] ); ?></label>
			<div class="sugar-calendar-metabox__field sugar-calendar-event-<?php echo esc_attr( $row ); ?>-selection">
				<div id="sugar-calendar-setting-row-<?php echo esc_attr( $id ); ?>" class="sugar-calendar-setting-row sugar-calendar-clear sugar-calendar-field--event-<?php echo esc_attr( $row ); ?>-selection sugar-calendar-setting-row-select">
					<span class="sugar-calendar-setting-field">
						<?php $this->display_choices( $education ); ?>
						<p class="desc"><?php echo esc_html( $education['desc'] ); ?></p>
					</span>
				</div>
			</div>
			<span id="<?php echo esc_attr( $row ); ?>-add-new" class="sce-lite-education-modal-link" data-feat-id="<?php echo esc_attr( 'event-' . $id ); ?>" data-feat-name="<?php echo esc_attr( $education['feat_name'] ); ?>"><?php echo esc_html( $education['add_new'] ); ?></span>
		</div>
		<?php
	}

	/**
	 * Echo the static Choices.js lookalike holding the sample item.
	 *
	 * @since 3.19.0
	 *
	 * @param array $education The tab's data.
	 *
	 * @return void
	 */
	private function display_choices( $education ) {

		?>
		<span class="choicesjs-select-wrap">
			<div class="choices" data-type="select-multiple" role="combobox" aria-autocomplete="list" aria-haspopup="true" aria-expanded="false">
				<div class="choices__inner">
					<select id="sugar-calendar-setting-<?php echo esc_attr( $education['section']['id'] ); ?>" class="sugar-calendar-field--event-<?php echo esc_attr( $education['singular'] ); ?>-selection choices__input" multiple hidden tabindex="-1" data-choice="active">
						<option><?php echo esc_html( $education['sample'] ); ?></option>
					</select>
					<div class="choices__list choices__list--multiple">
						<div class="choices__item choices__item--selectable" aria-selected="true" data-deletable="">
							<?php echo esc_html( $education['sample'] ); ?>
							<button type="button" class="choices__button" data-button=""></button>
						</div>
					</div>
				</div>
			</div>
		</span>
		<?php
	}

	/**
	 * Echo the upgrade line under the faded fields.
	 *
	 * @since 3.19.0
	 *
	 * @param array $education The tab's data.
	 *
	 * @return void
	 */
	private function display_upgrade_row( $education ) {

		?>
		<div class="sugar-calendar-metabox__field-row sugar-calendar-metabox__field-row--upgrade">
			<p class="desc"><?php echo $this->get_upgrade_html( $education ); //phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></p>
		</div>
		<?php
	}

	/**
	 * Build the escaped upgrade link and trailing text.
	 *
	 * @since 3.19.0
	 *
	 * @param array $education The tab's data.
	 *
	 * @return string
	 */
	private function get_upgrade_html( $education ) {

		$url = Helpers::get_upgrade_link(
			[
				'medium'  => $education['medium'],
				'content' => 'Upgrade to Sugar Calendar Pro',
			]
		);

		return wp_kses(
			sprintf( /* translators: %1$s - SugarCalendar.com upgrade URL; %2$s - link text; %3$s - paragraph text. */
				'<a href="%1$s" target="_blank" rel="noopener noreferrer">%2$s</a> %3$s',
				esc_url( $url ),
				esc_html__( 'Upgrade to Sugar Calendar Pro', 'sugar-calendar-lite' ),
				esc_html( $education['upgrade'] )
			),
			[
				'a' => [
					'href'   => [],
					'rel'    => [],
					'target' => [],
				],
			]
		);
	}
}
