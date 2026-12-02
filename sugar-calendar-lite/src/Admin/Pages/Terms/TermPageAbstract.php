<?php

namespace Sugar_Calendar\Admin\Pages\Terms;

use Sugar_Calendar\Admin\PageAbstract;
use Sugar_Calendar\Helpers as BaseHelpers;
use Sugar_Calendar\Helpers\WP;
use WP_Term;

/**
 * Add/Edit page of a tag-like taxonomy term (Event Tags, Organizer Tags).
 *
 * @since 3.19.0
 */
abstract class TermPageAbstract extends PageAbstract {

	/**
	 * Current term.
	 *
	 * @since 3.19.0
	 *
	 * @var WP_Term
	 */
	protected $term;

	/**
	 * Taxonomy name of the terms this page adds or edits.
	 *
	 * @since 3.19.0
	 *
	 * @return string
	 */
	abstract public static function get_taxonomy_id();

	/**
	 * One label of the taxonomy, for example `add_new_item`.
	 *
	 * @since 3.19.0
	 *
	 * @param string $key Label key.
	 *
	 * @return string
	 */
	abstract public static function get_taxonomy_label( $key );

	/**
	 * URL of the list of terms, for the back button.
	 *
	 * @since 3.19.0
	 *
	 * @return string
	 */
	abstract public static function get_list_url();

	/**
	 * Load the term the page works on.
	 *
	 * @since 3.19.0
	 */
	abstract public function init();

	/**
	 * Print the hidden form fields.
	 *
	 * @since 3.19.0
	 */
	abstract public function form_hidden_fields();

	/**
	 * Print the name field.
	 *
	 * @since 3.19.0
	 */
	abstract public function form_name_field();

	/**
	 * Print additional fields.
	 *
	 * @since 3.19.0
	 */
	abstract public function form_additional_fields();

	/**
	 * Print the submit button.
	 *
	 * @since 3.19.0
	 */
	abstract public function form_submit();

	/**
	 * Whether the page appears in menus.
	 *
	 * @since 3.19.0
	 *
	 * @return bool
	 */
	public static function has_menu_item() {

		return false;
	}

	/**
	 * Get list of tag update messages.
	 *
	 * @since 3.19.0
	 *
	 * @return array
	 */
	public static function get_tag_updated_messages() {

		return TermMessages::get_messages();
	}

	/**
	 * Register page hooks.
	 *
	 * @since 3.19.0
	 */
	public function hooks() {

		add_action( 'admin_init', [ $this, 'init' ] );
		add_filter( 'screen_options_show_screen', '__return_false' );
		add_action( 'sugar_calendar_tags_admin_pages_add_meta_boxes', [ $this, 'add_meta_boxes' ] );
		add_action( 'sugar_calendar_admin_area_enqueue_assets', [ $this, 'enqueue_assets' ] );

		( new TermMessages( static::get_taxonomy_id() ) )->hooks();
	}

	/**
	 * Register metaboxes.
	 *
	 * @since 3.19.0
	 */
	public function add_meta_boxes() {

		add_meta_box(
			'tag_settings',
			esc_html__( 'Options', 'sugar-calendar-lite' ),
			[ $this, 'display_settings' ],
			static::get_slug(),
			'normal',
			'high'
		);
	}

	/**
	 * Display page.
	 *
	 * @since 3.19.0
	 */
	public function display() {

		( new TermForm( $this ) )->render();
	}

	/**
	 * Display the Options metabox.
	 *
	 * @since 3.19.0
	 */
	public function display_settings() {

		( new TermForm( $this ) )->render_options( $this->term );
	}

	/**
	 * Enqueue assets.
	 *
	 * @since 3.19.0
	 */
	public function enqueue_assets() {

		wp_enqueue_style( 'sugar-calendar-admin-calendar' );

		wp_enqueue_style(
			'sugar-calendar-admin-tags',
			SC_PLUGIN_ASSETS_URL . 'css/admin-tags' . WP::asset_min() . '.css',
			[ 'sugar-calendar-admin-settings', 'sugar-calendar-admin-education' ],
			BaseHelpers::get_asset_version()
		);
	}
}
