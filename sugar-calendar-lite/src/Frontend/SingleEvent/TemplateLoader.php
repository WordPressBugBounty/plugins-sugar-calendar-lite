<?php

namespace Sugar_Calendar\Frontend\SingleEvent;

use Sugar_Calendar\Block\SingleEvent\DescriptionBlock;
use Sugar_Calendar\Block\SingleEvent\DetailsBlock;
use Sugar_Calendar\Block\SingleEvent\ImageBlock;
use Sugar_Calendar\Block\SingleEvent\RegistrationBlock;
use Sugar_Calendar\Block\SingleEvent\TitleBlock;
use Sugar_Calendar\Integrations\Elementor\Helpers as ElementorHelpers;
use WP_Post;

/**
 * The event page as a PHP file: classic themes, and block themes with the block template switched off.
 *
 * @since 3.20.0
 */
class TemplateLoader {

	/**
	 * Block that draws each part of the page.
	 *
	 * @since 3.20.0
	 *
	 * @var string[]
	 */
	const PARTS = [
		'image'        => ImageBlock::NAME,
		'title'        => TitleBlock::NAME,
		'details'      => DetailsBlock::NAME,
		'description'  => DescriptionBlock::NAME,
		'registration' => RegistrationBlock::NAME,
	];

	/**
	 * Register hooks.
	 *
	 * @since 3.20.0
	 */
	public function hooks() {

		add_filter( 'template_include', [ $this, 'template' ] );
		add_filter( 'template_include', [ $this, 'confirm' ], PHP_INT_MAX );

		( new PageFrame() )->hooks();
	}

	/**
	 * Our page file (or the theme's copy) for event pages.
	 *
	 * @since 3.20.0
	 *
	 * @param string $template Template WordPress picked.
	 *
	 * @return string
	 */
	public function template( $template ) {

		if ( ! $this->is_enabled() ) {
			return $template;
		}

		// A theme's own event page wins.
		if ( $this->theme_has_event_template() ) {
			return $template;
		}

		$file = TemplateParts::locate( 'single-event' );

		if ( $file === '' ) {
			return $template;
		}

		// The title row's styles must print in the head; the Title block enqueues after wp_head().
		wp_enqueue_style( 'sugar-calendar-frontend-tailwind' );

		return $file;
	}

	/**
	 * Whether the classic page applies to this request.
	 *
	 * @since 3.20.0
	 *
	 * @return bool
	 */
	private function is_enabled(): bool {

		if ( Template::use_legacy_template() ) {
			return false;
		}

		// An event built with Elementor shows its Elementor layout alone, as before.
		if ( ElementorHelpers::should_remove_frontend_display_hooks() ) {
			return false;
		}

		// Block themes use the block template (WordPress 6.7+), unless it is switched off.
		if ( Template::is_block_template_used() ) {
			return false;
		}

		return ! is_embed() && is_singular( sugar_calendar_allowed_post_types() );
	}

	/**
	 * Whether the theme ships its own template for the current event.
	 *
	 * @since 3.20.0
	 *
	 * @return bool
	 */
	private function theme_has_event_template(): bool {

		$post = get_queried_object();

		if ( ! $post instanceof WP_Post ) {
			return false;
		}

		$slugs = [ "single-{$post->post_type}-{$post->post_name}", "single-{$post->post_type}" ];

		// A template picked for this event in the editor's Template dropdown.
		$picked = (string) get_page_template_slug( $post );

		// On a block theme WordPress has already resolved the theme's own `.html` event template, if it ships one.
		if ( wp_is_block_theme() ) {
			global $_wp_current_template_id;

			$parts = explode( '//', (string) $_wp_current_template_id );

			$template_slugs = array_filter( array_merge( $slugs, [ $picked ] ) );

			return in_array( end( $parts ), $template_slugs, true );
		}

		return locate_template( array_filter( [ $picked, $slugs[0] . '.php', $slugs[1] . '.php' ] ) ) !== '';
	}

	/**
	 * Raise the flag once WordPress settled on our page file or the theme's copy of it.
	 *
	 * @since 3.20.0
	 *
	 * @param string $template Final template.
	 *
	 * @return string
	 */
	public function confirm( $template ) {

		if ( $template === TemplateParts::locate( 'single-event' ) ) {
			Template::mark_php_page();
		}

		return $template;
	}

	/**
	 * Print one part of the current event, drawn by its block.
	 *
	 * @since 3.20.0
	 *
	 * @param string $name Part name: `image`, `title`, `details`, `description` or `registration`.
	 */
	public static function part( string $name ) {

		if ( ! isset( self::PARTS[ $name ] ) ) {
			return;
		}

		echo render_block( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Block output.
			[
				'blockName'    => self::PARTS[ $name ],
				'attrs'        => [],
				'innerBlocks'  => [],
				'innerHTML'    => '',
				'innerContent' => [],
			]
		);
	}
}
