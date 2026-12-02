<?php

namespace Sugar_Calendar\Admin\Pages\Terms;

use Sugar_Calendar\Helpers\UI;
use WP_Term;

/**
 * Edit page of a tag-like taxonomy term.
 *
 * @since 3.19.0
 */
abstract class TermEditAbstract extends TermPageAbstract {

	/**
	 * Page label.
	 *
	 * @since 3.19.0
	 *
	 * @return string
	 */
	public static function get_label() {

		return static::get_taxonomy_label( 'edit_item' );
	}

	/**
	 * Load the term from `tag_id`, or stop when it does not exist.
	 *
	 * @since 3.19.0
	 */
	public function init() {

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only lookup of the term to show.
		if ( isset( $_GET['tag_id'] ) ) {
			$this->term = get_term( absint( $_GET['tag_id'] ), static::get_taxonomy_id(), OBJECT, 'edit' ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		}

		if ( ! $this->term instanceof WP_Term ) {
			wp_die( esc_html__( 'You attempted to edit an item that does not exist. Perhaps it was deleted?', 'sugar-calendar-lite' ) );
		}
	}

	/**
	 * Print the hidden form fields.
	 *
	 * @since 3.19.0
	 */
	public function form_hidden_fields() {

		?>
		<input type="hidden" name="action" value="editedtag"/>
		<input type="hidden" name="tag_ID" value="<?php echo esc_attr( (string) $this->term->term_id ); ?>"/>
		<input type="hidden" name="taxonomy" value="<?php echo esc_attr( static::get_taxonomy_id() ); ?>"/>
		<?php wp_nonce_field( 'update-tag_' . $this->term->term_id ); ?>
		<?php
	}

	/**
	 * Print the name field.
	 *
	 * @since 3.19.0
	 */
	public function form_name_field() {

		UI::text_input(
			[
				'name'        => 'name',
				'id'          => 'name',
				'value'       => $this->term->name,
				'placeholder' => static::get_taxonomy_label( 'new_item_name' ),
			],
			true
		);
	}

	/**
	 * Print additional fields.
	 *
	 * @since 3.19.0
	 */
	public function form_additional_fields() {

		/**
		 * Fires after the Edit Tag form fields are displayed.
		 *
		 * @since 3.7.0
		 *
		 * @param WP_Term $term     Current taxonomy term object.
		 * @param string  $taxonomy Current taxonomy slug.
		 */
		do_action( 'sugar_calendar_features_tags_admin_pages_tag_edit_form_fields', $this->term, static::get_taxonomy_id() ); // phpcs:ignore WPForms.PHP.ValidateHooks.InvalidHookName -- Released in 3.7.0 under this name.
	}

	/**
	 * Print the submit button.
	 *
	 * @since 3.19.0
	 */
	public function form_submit() {

		?>
		<p class="submit">
			<?php
			UI::button(
				[
					'name' => 'submit',
					'text' => static::get_taxonomy_label( 'update_item' ),
				]
			);
			?>
		</p>
		<?php
	}
}
