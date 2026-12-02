<?php

namespace Sugar_Calendar\Features\Tags\Admin\Pages;

use Sugar_Calendar\Features\Tags\Admin\TagsBox;
use Sugar_Calendar\Features\Tags\Common\Helpers;
use Sugar_Calendar\Features\Tags\Common\Helpers as TagsHelpers;

/**
 * Abstract Event page.
 *
 * @since 3.7.0
 */
abstract class EventAbstract {

	/**
	 * Marks a picker value as the name of a tag to create, so a name made of digits is not read as a term ID.
	 *
	 * @since 3.19.0
	 */
	const NEW_TAG_PREFIX = TagsBox::NEW_TAG_PREFIX;

	/**
	 * Additional localized scripts for the events page.
	 *
	 * @since 3.7.0
	 *
	 * @param array $localize_script Localize script.
	 *
	 * @return array
	 */
	public function localize_script( $localize_script ) {

		$localize_script['choicesjs_config'] = $this->get_choicesjs_column_config();
		$localize_script['all_tags_choices'] = $this->get_all_tags_choices();
		$localize_script['new_tag_prefix']   = self::NEW_TAG_PREFIX;
		$localize_script['strings']          = $this->get_localize_strings();

		return $localize_script;
	}

	/**
	 * Get Choices.js configuration for column values.
	 *
	 * @since 3.7.0
	 * @since 3.8.2 Add search placeholder and search submit.
	 *
	 * @return array
	 */
	public function get_choicesjs_column_config() {

		return TagsBox::get_choicesjs_config( TagsHelpers::get_tags_taxonomy_labels( 'name' ) );
	}

	/**
	 * Get all tags as choices for Choices.js.
	 *
	 * @since 3.7.0
	 *
	 * @return array
	 */
	public function get_all_tags_choices() {

		static $choices = null;

		if ( ! is_array( $choices ) ) {
			$choices = TagsBox::get_choices( Helpers::get_tags_taxonomy_id() );
		}

		return $choices;
	}

	/**
	 * Get localized strings for JavaScript.
	 *
	 * @since 3.7.0
	 *
	 * @return array
	 */
	public function get_localize_strings() {

		return [
			'nonce'                => wp_create_nonce( 'sugar-calendar-events-tags-nonce' ),
			'add_new_tag'          => esc_html__( 'Press Enter or "," key to add new tag', 'sugar-calendar-lite' ),
			'no_results_text'      => esc_html__( 'No results found', 'sugar-calendar-lite' ),
			'error'                => esc_html__( 'Something went wrong. Please try again.', 'sugar-calendar-lite' ),
			'bulk_edit_tags_title' => esc_html__( 'Bulk Edit Tags', 'sugar-calendar-lite' ),
			'bulk_edit_one_event'  => wp_kses(
				__( '<strong>1 event</strong> selected for Bulk Edit.', 'sugar-calendar-lite' ),
				[ 'strong' => [] ]
			),
			'bulk_edit_n_events'   => wp_kses( /* translators: %d - number of events selected for Bulk Edit. */
				__( '<strong>%d events</strong> selected for Bulk Edit.', 'sugar-calendar-lite' ),
				[ 'strong' => [] ]
			),
			'select_events'        => esc_html__( 'Please select events to edit.', 'sugar-calendar-lite' ),
			'cancel'               => esc_html__( 'Cancel', 'sugar-calendar-lite' ),
			'save'                 => esc_html__( 'Save Changes', 'sugar-calendar-lite' ),
			// Not HTML-escaped: the script sets it as an attribute, where an entity would be read out literally.
			/* translators: %s - tag name. */
			'remove_tag'           => __( 'Remove tag: %s', 'sugar-calendar-lite' ),
		];
	}

	/**
	 * Get tags select2 form.
	 *
	 * @since 3.7.0
	 *
	 * @param array  $tags         Tags.
	 * @param string $name         Name of the form.
	 * @param bool   $with_buttons Whether to include buttons.
	 *
	 * @return string
	 */
	public function get_tags_form( $tags, $name, $with_buttons = true ) {

		return TagsBox::get_form( $tags, $name, $with_buttons );
	}

	/**
	 * Get tags options.
	 *
	 * @since 3.7.0
	 *
	 * @param array $tags Tags.
	 *
	 * @return string
	 */
	public function get_tags_options( $tags ) {

		return TagsBox::get_options( $tags );
	}

	/**
	 * Process AJAX request to save event tags.
	 *
	 * @since 3.7.0
	 *
	 * @return void
	 */
	public function ajax_save_tags() {

		// Check nonce.
		if ( ! check_ajax_referer( 'sugar-calendar-events-tags-nonce', 'nonce', false ) ) {
			wp_send_json_error( esc_html__( 'Security check failed.', 'sugar-calendar-lite' ) );
		}

		// Check capabilities.
		if ( ! current_user_can( 'edit_posts' ) ) {
			wp_send_json_error( esc_html__( 'You do not have permission to edit events.', 'sugar-calendar-lite' ) );
		}

		// Get event IDs.
		$event_ids = isset( $_POST['events'] ) ? array_map( 'absint', (array) $_POST['events'] ) : [];

		if ( empty( $event_ids ) ) {
			wp_send_json_error( esc_html__( 'No event specified.', 'sugar-calendar-lite' ) );
		}

		// Per-event object-level cap check. $event_id is already the WordPress
		// post ID (matches the ?post= URL parameter on Edit Event), so it can
		// be passed directly to current_user_can without resolving against the
		// sc_events table.
		$editable_events = array_filter(
			$event_ids,
			function( $event_id ) {
				return current_user_can( 'edit_post', $event_id );
			}
		);

		if ( empty( $editable_events ) ) {
			wp_send_json_error( esc_html__( 'You do not have permission to edit the selected events.', 'sugar-calendar-lite' ) );
		}

		// Get tags data.
		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- ajax_sanitize_tag() sanitizes both fields of each tag.
		$tags_data = isset( $_POST['tags'] ) ? array_map( [ $this, 'ajax_sanitize_tag' ], wp_unslash( (array) $_POST['tags'] ) ) : [];

		// wp_insert_term() checks no capability, so creating a tag needs the manage_terms right the taxonomy declares.
		$tag_ids = $this->get_tag_ids( array_map( [ $this, 'get_posted_tag_value' ], $tags_data ), current_user_can( 'manage_event_calendars' ) );

		// Update event tags. Iterate $editable_events so we never touch an
		// event the caller cannot edit.
		foreach ( $editable_events as $event_id ) {
			wp_set_object_terms( $event_id, $tag_ids, Helpers::get_tags_taxonomy_id() );
		}

		// Get updated tags. Iterate $editable_events so the response only
		// describes events that were authorized for this request.
		$tags = [];

		foreach ( $editable_events as $event_id ) {

			$terms = get_the_terms( $event_id, Helpers::get_tags_taxonomy_id() );

			if ( is_array( $terms ) && ! empty( $terms ) ) {

				foreach ( $terms as $term ) {

					$tags[ $term->term_id ] = $term;
				}
			}
		}

		// Get tag data for response.
		$tags_html    = '';
		$tags_ids     = [];
		$tags_options = '';

		if ( is_array( $tags ) && ! empty( $tags ) ) {

			$tags_links = [];

			foreach ( $tags as $tag_id => $tag ) {
				$tags_links[]  = wp_sprintf( '<a href="%1$s">%2$s</a>', get_term_link( $tag ), $tag->name );
				$tags_ids[]    = $tag_id;
				$tags_options .= wp_sprintf( '<option value="%1$s" selected>%2$s</option>', $tag_id, $tag->name );
			}

			$tags_html = implode( ', ', $tags_links );

		} else {
			$tags_html = '—';
		}

		// Filters html.
		$tags_html = wp_kses(
			$tags_html,
			[
				'a' => [
					'href' => [],
				],
			]
		);

		// Update all tags choices.
		$all_tags_choices = $this->get_all_tags_choices();

		// Send response.
		wp_send_json_success(
			[
				'tags_links'       => $tags_html,
				'tags_ids'         => implode( ',', array_filter( $tags_ids ) ),
				'tags_options'     => $tags_options,
				'all_tags_choices' => $all_tags_choices,
			]
		);
	}

	/**
	 * Sanitize tag data.
	 *
	 * @since 3.7.0
	 *
	 * @param array $tag Tag data.
	 *
	 * @return array
	 */
	public function ajax_sanitize_tag( $tag ) {

		$tag = [
			'value' => isset( $tag['value'] ) ? sanitize_text_field( $tag['value'] ) : '',
			'label' => isset( $tag['label'] ) ? sanitize_text_field( $tag['label'] ) : '',
		];

		return $tag;
	}

	/**
	 * The picker value of a tag the AJAX save received: its term ID, or its label marked as a new tag.
	 *
	 * @since 3.19.0
	 *
	 * @param array $tag Sanitized `value` and `label`.
	 *
	 * @return string
	 */
	private function get_posted_tag_value( $tag ) {

		return is_numeric( $tag['value'] ) ? $tag['value'] : self::NEW_TAG_PREFIX . $tag['label'];
	}

	/**
	 * Turn the values a Tags picker posted into term IDs, creating the tags it names when allowed.
	 *
	 * @since 3.19.0
	 *
	 * @param string[] $values     Term IDs, and names of tags to create, unslashed.
	 * @param bool     $can_create Whether the user may create tags.
	 *
	 * @return int[]
	 */
	protected function get_tag_ids( array $values, $can_create ) {

		$tag_ids = [];

		foreach ( $values as $value ) {

			if ( is_numeric( $value ) ) {
				$tag_ids[] = absint( $value );
			} elseif ( $can_create ) {
				$tag_ids[] = $this->insert_tag( TagsBox::strip_new_tag_prefix( $value ) );
			}
		}

		return array_values( array_filter( $tag_ids ) );
	}

	/**
	 * Create a tag, or find the existing tag WordPress matches to the name.
	 *
	 * @since 3.19.0
	 *
	 * @param string $name Tag name, unslashed.
	 *
	 * @return int Term ID, or 0 when no tag could be created.
	 */
	private function insert_tag( $name ) {

		// wp_insert_term() unslashes the name it gets, which drops a backslash from an unslashed one.
		$term = wp_insert_term( wp_slash( $name ), Helpers::get_tags_taxonomy_id() );

		if ( ! is_wp_error( $term ) ) {
			return (int) $term['term_id'];
		}

		// WordPress matches tag names without regard to case, so "jazz" finds "Jazz".
		return $term->get_error_code() === 'term_exists' ? (int) $term->get_error_data() : 0;
	}
}
