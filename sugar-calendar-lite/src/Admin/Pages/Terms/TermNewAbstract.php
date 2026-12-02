<?php

namespace Sugar_Calendar\Admin\Pages\Terms;

use stdClass;
use Sugar_Calendar\Helpers\UI;
use WP_Term;

/**
 * Add New page of a tag-like taxonomy term.
 *
 * @since 3.19.0
 */
abstract class TermNewAbstract extends TermPageAbstract {

	/**
	 * URL of the matching Edit page, without the term ID.
	 *
	 * @since 3.19.0
	 *
	 * @return string
	 */
	abstract protected static function get_edit_url();

	/**
	 * Page label.
	 *
	 * @since 3.19.0
	 *
	 * @return string
	 */
	public static function get_label() {

		return static::get_taxonomy_label( 'add_new_item' );
	}

	/**
	 * Start from an empty term.
	 *
	 * @since 3.19.0
	 */
	public function init() {

		$this->term = new WP_Term( new stdClass() );
	}

	/**
	 * Print the hidden form fields.
	 *
	 * @since 3.19.0
	 */
	public function form_hidden_fields() {

		TermForm::render_add_hidden_fields( static::get_taxonomy_id() );
	}

	/**
	 * Enqueue assets, and the background save of the form.
	 *
	 * @since 3.19.0
	 */
	public function enqueue_assets() {

		parent::enqueue_assets();

		TermMessages::enqueue_add_script(
			TermMessages::get_messages(),
			add_query_arg(
				[
					'tag_id'  => '__ID__',
					'message' => 1,
				],
				static::get_edit_url()
			)
		);
	}

	/**
	 * Print the name field.
	 *
	 * @since 3.19.0
	 */
	public function form_name_field() {

		UI::text_input(
			[
				'name'        => 'tag-name',
				'id'          => 'tag-name',
				'value'       => $this->term->name,
				'placeholder' => static::get_taxonomy_label( 'new_item_name' ),
				'required'    => true,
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
		 * Fires after the Add Tag form fields are displayed.
		 *
		 * @since 3.7.0
		 *
		 * @param WP_Term $term     Current taxonomy term object.
		 * @param string  $taxonomy Current taxonomy slug.
		 */
		do_action( 'sugar_calendar_features_tags_admin_pages_tag_new_form_fields', $this->term, static::get_taxonomy_id() ); // phpcs:ignore WPForms.PHP.ValidateHooks.InvalidHookName -- Released in 3.7.0 under this name.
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
					'text' => static::get_taxonomy_label( 'add_new_item' ),
				]
			);
			?>
		</p>
		<?php
	}
}
