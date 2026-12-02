<?php

namespace Sugar_Calendar\Features\Tags\Admin;

use Sugar_Calendar\Helpers as BaseHelpers;
use Sugar_Calendar\Helpers\WP;

/**
 * The Tags metabox: a Choices.js picker where typing a name and pressing Enter adds a tag.
 *
 * One instance per taxonomy and post type. The markup and the Choices.js settings are also
 * used by the Events list inline editor through the Tags `EventAbstract` page.
 *
 * @since 3.19.0
 */
class TagsBox {

	/**
	 * Marks a picker value as the name of a tag to create, so a name made of digits is not read as a term ID.
	 *
	 * @since 3.19.0
	 */
	const NEW_TAG_PREFIX = 'new:';

	/**
	 * Taxonomy the box edits.
	 *
	 * @since 3.19.0
	 *
	 * @var string
	 */
	private $taxonomy;

	/**
	 * Base name of the box: field `{field}[]`, metabox `{field}_metabox`, nonce `{field}_metabox_nonce`.
	 *
	 * @since 3.19.0
	 *
	 * @var string
	 */
	private $field;

	/**
	 * Constructor.
	 *
	 * @since 3.19.0
	 *
	 * @param string $taxonomy Taxonomy the box edits.
	 * @param string $field    Base name of the field, metabox and nonce.
	 */
	public function __construct( $taxonomy, $field ) {

		$this->taxonomy = $taxonomy;
		$this->field    = $field;
	}

	/**
	 * Replace WordPress's tags box with this one and load its assets.
	 *
	 * @since 3.19.0
	 *
	 * @param string $post_type Post type.
	 * @param string $title     Box title.
	 */
	public function register( $post_type, $title ) {

		remove_meta_box( 'tagsdiv-' . $this->taxonomy, $post_type, 'side' );

		add_meta_box( $this->field . '_metabox', $title, [ $this, 'render' ], $post_type, 'side', 'default' );

		self::enqueue_assets();
	}

	/**
	 * Register the box styles and script.
	 *
	 * @since 3.19.0
	 */
	public static function enqueue_assets() {

		wp_enqueue_style(
			'sugar-calendar-admin-tags-box',
			SC_PLUGIN_ASSETS_URL . 'css/admin-tags-box' . WP::asset_min() . '.css',
			[],
			BaseHelpers::get_asset_version()
		);

		wp_enqueue_script(
			'sugar-calendar-admin-tags-box',
			SC_PLUGIN_ASSETS_URL . 'js/admin-tags-box' . WP::asset_min() . '.js',
			[ 'jquery', 'underscore', 'sugar-calendar-vendor-choices' ],
			BaseHelpers::get_asset_version(),
			true
		);
	}

	/**
	 * Render the box.
	 *
	 * @since 3.19.0
	 *
	 * @param object $post Post object.
	 */
	public function render( $post ) {

		$settings = [
			'choicesjs_config' => self::get_choicesjs_config( __( 'Select Tags', 'sugar-calendar-lite' ) ),
			'all_tags_choices' => self::get_choices( $this->taxonomy ),
			'new_tag_prefix'   => self::NEW_TAG_PREFIX,
			'strings'          => [
				'add_new_tag' => esc_html__( 'Press Enter or "," key to add new tag', 'sugar-calendar-lite' ),
				// Not HTML-escaped: the script sets it as an attribute, where an entity would be read out literally.
				/* translators: %s - tag name. */
				'remove_tag'  => __( 'Remove tag: %s', 'sugar-calendar-lite' ),
			],
		];

		printf(
			'<div class="sugar-calendar-tags-box" data-settings="%1$s">%2$s</div>',
			// Hex flags keep entities like `&quot;` in the labels from turning back into quotes inside the attribute.
			esc_attr( wp_json_encode( $settings, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT ) ),
			self::get_form( get_the_terms( (int) $post->ID, $this->taxonomy ), $this->field . '[]', false ) // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped piece by piece in get_form().
		);

		printf( '<p class="howto">%s</p>', esc_html__( 'Separate tags with commas.', 'sugar-calendar-lite' ) );

		wp_nonce_field( $this->field . '_metabox', $this->field . '_metabox_nonce' );
	}

	/**
	 * Save the box: existing tags by ID, new tags by name.
	 *
	 * @since 3.19.0
	 *
	 * @param int $post_id Post ID.
	 */
	public function save( $post_id ) {

		$nonce = isset( $_POST[ $this->field . '_metabox_nonce' ] ) ? sanitize_text_field( wp_unslash( $_POST[ $this->field . '_metabox_nonce' ] ) ) : '';

		$taxonomy = get_taxonomy( $this->taxonomy );

		// Not assign_terms: it maps to publish_posts, and a Contributor must still tag their own drafts.
		if ( ! wp_verify_nonce( $nonce, $this->field . '_metabox' ) || ! $taxonomy || ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}

		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Each value is sanitized below.
		$tags = isset( $_POST[ $this->field ] ) && is_array( $_POST[ $this->field ] ) ? array_map( 'sanitize_text_field', wp_unslash( $_POST[ $this->field ] ) ) : [];

		wp_set_object_terms( $post_id, $this->get_term_ids( $tags, current_user_can( $taxonomy->cap->manage_terms ) ), $this->taxonomy );
	}

	/**
	 * Turn the posted values into term IDs of this taxonomy, creating new tags from names.
	 *
	 * @since 3.19.0
	 *
	 * @param string[] $tags       Posted values: term IDs, or `new:`-prefixed names of tags to create.
	 * @param bool     $can_create Whether the user may create new tags.
	 *
	 * @return int[]
	 */
	private function get_term_ids( $tags, $can_create ) {

		$term_ids = [];

		foreach ( $tags as $tag ) {

			$term_id = is_numeric( $tag ) ? absint( $tag ) : $this->get_or_create_term_id( self::strip_new_tag_prefix( $tag ), $can_create );

			$term = $term_id ? get_term( $term_id, $this->taxonomy ) : null;

			if ( $term && ! is_wp_error( $term ) ) {
				$term_ids[] = (int) $term->term_id;
			}
		}

		return $term_ids;
	}

	/**
	 * The ID of a tag by name, created when it does not exist yet and the user may create tags.
	 *
	 * A save can run twice in one request, so a name posted as "new" may already exist.
	 *
	 * @since 3.19.0
	 *
	 * @param string $name       Tag name.
	 * @param bool   $can_create Whether the user may create new tags.
	 *
	 * @return int Term ID, or 0.
	 */
	private function get_or_create_term_id( $name, $can_create ) {

		$existing = term_exists( $name, $this->taxonomy );

		if ( is_array( $existing ) ) {
			return (int) $existing['term_id'];
		}

		if ( ! $can_create ) {
			return 0;
		}

		// wp_insert_term() unslashes the name it gets, which drops a backslash from an unslashed one.
		$new_tag = wp_insert_term( wp_slash( $name ), $this->taxonomy );

		return is_wp_error( $new_tag ) ? 0 : (int) $new_tag['term_id'];
	}

	/**
	 * The tag name a picker value names, without the new-tag prefix.
	 *
	 * Values from an older script carry no prefix.
	 *
	 * @since 3.19.0
	 *
	 * @param string $value Posted value.
	 *
	 * @return string
	 */
	public static function strip_new_tag_prefix( $value ) {

		return strpos( $value, self::NEW_TAG_PREFIX ) === 0 ? substr( $value, strlen( self::NEW_TAG_PREFIX ) ) : $value;
	}

	/**
	 * Choices.js settings for a tags picker.
	 *
	 * @since 3.19.0
	 *
	 * @param string $placeholder Placeholder text.
	 *
	 * @return array
	 */
	public static function get_choicesjs_config( $placeholder ) {

		return [
			'removeItemButton'  => true,
			'shouldSort'        => false,
			'loadingText'       => esc_html__( 'Loading...', 'sugar-calendar-lite' ),
			'noResultsText'     => esc_html__( 'No results found', 'sugar-calendar-lite' ),
			'noChoicesText'     => esc_html__( 'No tags to choose from', 'sugar-calendar-lite' ),
			'itemSelectText'    => '',
			'placeholderValue'  => $placeholder,
			'searchEnabled'     => true,
			'searchChoices'     => true,
			'searchFloor'       => 1,
			'searchResultLimit' => 100,
			'searchFields'      => [ 'label' ],
			// Tag names are user content: render them as text, never as markup.
			'allowHTML'         => false,
			'fuseOptions'       => [
				'threshold' => 0.1,
				'distance'  => 1000,
				'location'  => 2,
			],
		];
	}

	/**
	 * All terms of a taxonomy as Choices.js choices.
	 *
	 * @since 3.19.0
	 *
	 * @param string $taxonomy Taxonomy.
	 *
	 * @return array
	 */
	public static function get_choices( $taxonomy ) {

		$tags = get_terms(
			[
				'taxonomy'   => $taxonomy,
				'hide_empty' => false,
			]
		);

		if ( is_wp_error( $tags ) || empty( $tags ) ) {
			return [];
		}

		return array_map(
			static function ( $tag ) {

				return [
					'value' => (string) $tag->term_id,
					'slug'  => $tag->slug,
					'label' => html_entity_decode( $tag->name, ENT_QUOTES, 'UTF-8' ),
					'count' => (int) $tag->count,
				];
			},
			$tags
		);
	}

	/**
	 * The picker markup.
	 *
	 * @since 3.19.0
	 *
	 * @param array|false $tags         Selected terms.
	 * @param string      $name         Field name.
	 * @param bool        $with_buttons Whether to add the inline Cancel/Save buttons.
	 *
	 * @return string
	 */
	public static function get_form( $tags, $name, $with_buttons = true ) {

		$name_attr = $name ? sprintf( 'name="%s"', esc_attr( $name ) ) : '';

		$buttons = wp_sprintf(
			'<i class="dashicons dashicons-dismiss sugar-calendar-column-tags-edit-cancel" title="%1$s"></i>
			<i class="dashicons dashicons-yes-alt sugar-calendar-column-tags-edit-save" title="%2$s"></i>
			<i class="sugar-calendar-spinner spinner sugar-calendar-hidden"></i>',
			esc_attr__( 'Cancel', 'sugar-calendar-lite' ),
			esc_attr__( 'Save changes', 'sugar-calendar-lite' )
		);

		return sprintf(
			'<span class="choicesjs-select-wrap">
				<div class="sugar-calendar-column-tags-form sugar-calendar-hidden">
					<select %1$s multiple>%2$s</select>
					%3$s
				</div>
			</span>',
			$name_attr,
			self::get_options( $tags ),
			$with_buttons ? $buttons : ''
		);
	}

	/**
	 * The selected options of the picker.
	 *
	 * @since 3.19.0
	 *
	 * @param array|false $tags Selected terms.
	 *
	 * @return string
	 */
	public static function get_options( $tags ) {

		$options = '';

		if ( is_array( $tags ) && ! empty( $tags ) ) {
			foreach ( $tags as $tag ) {
				$options .= wp_sprintf( '<option value="%1$s" selected>%2$s</option>', $tag->term_id, $tag->name );
			}
		}

		return wp_kses(
			$options,
			[
				'option' => [
					'value'    => [],
					'selected' => [],
				],
			]
		);
	}
}
