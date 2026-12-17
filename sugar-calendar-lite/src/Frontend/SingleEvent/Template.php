<?php

namespace Sugar_Calendar\Frontend\SingleEvent;

use Sugar_Calendar\Block\SingleEvent\DescriptionBlock;
use Sugar_Calendar\Block\SingleEvent\DetailsBlock;
use Sugar_Calendar\Block\SingleEvent\ImageBlock;
use Sugar_Calendar\Block\SingleEvent\TitleBlock;
use Sugar_Calendar\Block\SingleEvent\RegistrationBlock;
use Sugar_Calendar\Block\SingleEvent\SingleEventBlock;
use Sugar_Calendar\Integrations\Elementor\Helpers as ElementorHelpers;
use WP_Block_Template;

/**
 * The Single Event block template of the event page.
 *
 * @since 3.20.0
 */
class Template {

	/**
	 * Template slug.
	 *
	 * @since 3.20.0
	 *
	 * @var string
	 */
	const SLUG = 'single-sc_event';

	/**
	 * Template name, `<plugin>//<slug>`.
	 *
	 * @since 3.20.0
	 *
	 * @var string
	 */
	const NAME = 'sugar-calendar//' . self::SLUG;

	/**
	 * Whether our PHP page draws this request.
	 *
	 * @since 3.20.0
	 *
	 * @var bool
	 */
	private static $php_page = false;

	/**
	 * Register hooks.
	 *
	 * @since 3.20.0
	 */
	public function hooks() {

		add_action( 'init', [ $this, 'register' ] );

		add_filter( 'get_block_templates', [ $this, 'skip_for_elementor' ], 10, 3 );
	}

	/**
	 * Leave an event built with Elementor to the theme's template, as before.
	 *
	 * @since 3.20.0
	 *
	 * @param array  $templates     Block templates.
	 * @param array  $query         Query.
	 * @param string $template_type Template type.
	 *
	 * @return array
	 */
	public function skip_for_elementor( $templates, $query, $template_type ) {

		if ( $template_type !== 'wp_template' || is_admin() || ! ElementorHelpers::should_remove_frontend_display_hooks() ) {
			return $templates;
		}

		$kept = [];

		foreach ( $templates as $template ) {
			if ( ! $this->is_ours( $template ) ) {
				$kept[] = $template;
			}
		}

		return $kept;
	}

	/**
	 * Whether a listed template is our Single Event template.
	 *
	 * WordPress lists a plugin template under the theme's id, so match the slug and our blocks.
	 *
	 * @since 3.20.0
	 *
	 * @param WP_Block_Template $template Block template.
	 *
	 * @return bool
	 */
	private function is_ours( $template ): bool {

		return $template->slug === self::SLUG && has_block( DetailsBlock::NAME, (string) $template->content );
	}

	/**
	 * Register the template on a block theme running WordPress 6.7 or later.
	 *
	 * @since 3.20.0
	 */
	public function register() {

		if ( ! self::is_block_template_used() ) {
			return;
		}

		register_block_template(
			self::NAME,
			[
				'title'       => __( 'Single Event', 'sugar-calendar-lite' ),
				'description' => __( 'Displays a single event.', 'sugar-calendar-lite' ),
				'post_types'  => [ sugar_calendar_get_event_post_type_id() ],
				'content'     => $this->get_content(),
			]
		);
	}

	/**
	 * Whether event pages keep the old layout: the theme's own template with the details added to the content.
	 *
	 * @since 3.20.0
	 *
	 * @return bool
	 */
	public static function use_legacy_template(): bool {

		/**
		 * Filters whether event pages keep the old layout instead of the new block template or PHP template. Default false.
		 *
		 * @since 3.20.0
		 *
		 * @param bool $use_legacy Whether to use the old layout.
		 */
		return (bool) apply_filters( 'sugar_calendar_single_event_use_legacy_template', false ); // phpcs:ignore WPForms.PHP.ValidateHooks.InvalidHookName
	}

	/**
	 * Whether block themes draw event pages with the Single Event block template.
	 *
	 * @since 3.20.0
	 *
	 * @return bool
	 */
	public static function is_enabled(): bool {

		if ( self::use_legacy_template() ) {
			return false;
		}

		/**
		 * Filters whether block themes use the Single Event block template. Off: they get the PHP page instead.
		 *
		 * @since 3.20.0
		 *
		 * @param bool $enabled Whether the block template is used. Default true.
		 */
		return (bool) apply_filters( 'sugar_calendar_single_event_block_template_enabled', true ); // phpcs:ignore WPForms.PHP.ValidateHooks.InvalidHookName -- Name agreed in the spec.
	}

	/**
	 * Whether this site draws event pages with the block template: a block theme, WordPress 6.7 or later, not switched off.
	 *
	 * @since 3.20.0
	 *
	 * @return bool
	 */
	public static function is_block_template_used(): bool {

		return function_exists( 'register_block_template' ) && wp_is_block_theme() && self::is_enabled();
	}

	/**
	 * Note that our PHP page draws this request.
	 *
	 * @since 3.20.0
	 */
	public static function mark_php_page() {

		self::$php_page = true;
	}

	/**
	 * Whether the event page is rendered by a Single Event template.
	 *
	 * True when our PHP page draws it, or the resolved template of an event page holds the given block.
	 *
	 * @since 3.20.0
	 *
	 * @param string $block_name Block to look for. Default the Details block.
	 *
	 * @return bool
	 */
	public static function is_in_use( $block_name = DetailsBlock::NAME ) {

		global $_wp_current_template_id, $_wp_current_template_content;

		if ( self::$php_page ) {
			return true;
		}

		if ( empty( $_wp_current_template_id ) || empty( $_wp_current_template_content ) ) {
			return false;
		}

		if ( ! is_singular( sugar_calendar_get_event_post_type_id() ) ) {
			return false;
		}

		return has_block( $block_name, (string) $_wp_current_template_content );
	}

	/**
	 * The template markup.
	 *
	 * @since 3.20.0
	 *
	 * @return string
	 */
	private function get_content() {

		return '<!-- wp:template-part {"slug":"header","tagName":"header"} /-->'
			. '<!-- wp:' . SingleEventBlock::NAME . ' -->'
			. '<!-- wp:group {"tagName":"main","style":{"spacing":{"blockGap":"50px"}},"layout":{"type":"constrained","contentSize":"960px"}} -->'
			. '<main class="wp-block-group">'
			. '<!-- wp:' . ImageBlock::NAME . ' /-->'
			. '<!-- wp:group {"style":{"spacing":{"blockGap":"30px"}},"layout":{"type":"constrained","contentSize":"700px"}} -->'
			. '<div class="wp-block-group">'
			. '<!-- wp:' . TitleBlock::NAME . ' /-->'
			. '<!-- wp:' . DetailsBlock::NAME . ' /-->'
			. '<!-- wp:' . DescriptionBlock::NAME . ' /-->'
			. '<!-- wp:' . RegistrationBlock::NAME . ' /-->'
			. '</div>'
			. '<!-- /wp:group -->'
			. '</main>'
			. '<!-- /wp:group -->'
			. '<!-- /wp:' . SingleEventBlock::NAME . ' -->'
			. '<!-- wp:template-part {"slug":"footer","tagName":"footer"} /-->';
	}
}
