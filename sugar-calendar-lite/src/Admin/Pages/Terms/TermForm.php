<?php

namespace Sugar_Calendar\Admin\Pages\Terms;

use Sugar_Calendar\Helpers\UI;
use Sugar_Calendar\Helpers\WP;
use WP_Term;

/**
 * Draws a tag-like taxonomy's Add/Edit page: the header, the form and its Options box.
 *
 * @since 3.19.0
 */
class TermForm {

	/**
	 * The page being drawn.
	 *
	 * @since 3.19.0
	 *
	 * @var TermPageAbstract
	 */
	private $page;

	/**
	 * Constructor.
	 *
	 * @since 3.19.0
	 *
	 * @param TermPageAbstract $page The page being drawn.
	 */
	public function __construct( TermPageAbstract $page ) {

		$this->page = $page;
	}

	/**
	 * Print the hidden fields of an Add form, as WordPress's own Add form sends them.
	 *
	 * @since 3.19.0
	 *
	 * @param string $taxonomy Taxonomy name.
	 */
	public static function render_add_hidden_fields( $taxonomy ) {

		?>
		<input type="hidden" name="action" value="add-tag"/>
		<input type="hidden" name="taxonomy" value="<?php echo esc_attr( $taxonomy ); ?>"/>
		<?php // WordPress's add-tag handler renders a list row for this screen. ?>
		<input type="hidden" name="screen" value="<?php echo esc_attr( 'edit-' . $taxonomy ); ?>"/>
		<?php wp_nonce_field( 'add-tag', '_wpnonce_add-tag' ); ?>
		<?php
	}

	/**
	 * Draw the header and the form.
	 *
	 * @since 3.19.0
	 */
	public function render() {

		$page = $this->page;

		$this->render_header();
		?>
		<div id="sugar-calendar-calendar" class="wrap sugar-calendar-admin-wrap">
			<div class="sugar-calendar-admin-content">
				<h1 class="screen-reader-text"><?php echo esc_html( $page::get_label() ); ?></h1>

				<form method="post" action="<?php echo esc_url( WP::admin_url( 'edit-tags.php' ) ); ?>" class="sugar-calendar-calendar-form">
					<?php $this->render_form_fields(); ?>
				</form>
			</div>
		</div>
		<?php
	}

	/**
	 * Draw the Options box: slug, description, then the page's own fields.
	 *
	 * @since 3.19.0
	 *
	 * @param WP_Term $term Term being added or edited.
	 */
	public function render_options( $term ) {

		$page = $this->page;

		foreach ( $this->get_option_fields( $term ) as $id => $field ) {
			$this->render_field_row( $id, $field['label'], $field['render'], $field['args'] );
		}

		$page->form_additional_fields();

		/**
		 * Fires when displaying tag edit form fields.
		 *
		 * @since 3.7.0
		 *
		 * @param WP_Term $term     Current taxonomy term object.
		 * @param string  $taxonomy Current taxonomy slug.
		 */
		do_action( 'sugar_calendar_features_tags_admin_pages_tag_abstract_edit_form', $term, $page::get_taxonomy_id() ); // phpcs:ignore WPForms.PHP.ValidateHooks.InvalidHookName -- Released in 3.7.0 under this name.
	}

	/**
	 * Draw the inside of the form: hidden fields, name, the Options box, submit.
	 *
	 * @since 3.19.0
	 */
	private function render_form_fields() {

		$page = $this->page;
		$slug = $page::get_slug();

		$page->form_hidden_fields();
		$page->form_name_field();

		/**
		 * Fires when adding meta boxes on the tag add/edit page.
		 *
		 * @since 3.7.0
		 *
		 * @param string $slug The current page slug.
		 * @param null   $null Null value.
		 */
		do_action( 'sugar_calendar_tags_admin_pages_add_meta_boxes', $slug, null ); // phpcs:ignore WPForms.PHP.ValidateHooks.InvalidHookName -- Released in 3.7.0 under this name.

		do_meta_boxes( $slug, 'normal', null );

		$page->form_submit();
	}

	/**
	 * The slug and description fields of the Options box, keyed by field ID.
	 *
	 * @since 3.19.0
	 *
	 * @param WP_Term $term Term being added or edited.
	 *
	 * @return array Each entry has `label`, `render` (a UI method) and `args`.
	 */
	private function get_option_fields( $term ) {

		return [
			'tag-slug'        => [
				'label'  => __( 'Slug', 'sugar-calendar-lite' ),
				'render' => [ UI::class, 'text_input' ],
				'args'   => [
					'name'        => 'slug',
					'value'       => $term->slug,
					'description' => esc_html__( 'The "slug" is the URL-friendly version of the name. It is usually all lowercase and contains only letters, numbers, and hyphens.', 'sugar-calendar-lite' ),
				],
			],
			'tag-description' => [
				'label'  => __( 'Description', 'sugar-calendar-lite' ),
				'render' => [ UI::class, 'textarea' ],
				'args'   => [
					'name'        => 'description',
					// The edit context already escaped it, and the textarea escapes again.
					'value'       => wp_specialchars_decode( $term->description, ENT_QUOTES ),
					'description' => esc_html__( 'The description is not prominent by default; however, some themes may show it.', 'sugar-calendar-lite' ),
				],
			],
		];
	}

	/**
	 * Draw the page title and the button back to the list.
	 *
	 * @since 3.19.0
	 */
	private function render_header() {

		$page = $this->page;
		?>
		<div class="sugar-calendar-admin-subheader sugar-calendar-admin-subheader--details">
			<h4><?php echo esc_html( $page::get_label() ); ?></h4>
			<?php
			UI::button(
				[
					'text'  => $page::get_taxonomy_label( 'back_to_items' ),
					'size'  => 'sm',
					'class' => 'sugar-calendar-btn-new-item',
					'link'  => $page::get_list_url(),
				]
			);
			?>
		</div>
		<?php
	}

	/**
	 * Draw one labelled row of the Options box.
	 *
	 * @since 3.19.0
	 *
	 * @param string   $id     Field ID.
	 * @param string   $label  Field label.
	 * @param callable $render UI method that draws the control.
	 * @param array    $args   Control arguments.
	 */
	private function render_field_row( $id, $label, $render, $args ) {

		?>
		<div class="sugar-calendar-metabox__field-row">
			<label for="<?php echo esc_attr( $id ); ?>"><?php echo esc_html( $label ); ?></label>
			<div class="sugar-calendar-metabox__field">
				<?php
                call_user_func(
                    $render,
                    array_merge(
                        $args,
                        [
							'id'        => $id,
							'preserved' => true,
                        ]
                    ),
                    true
                );
?>
			</div>
		</div>
		<?php
	}
}
