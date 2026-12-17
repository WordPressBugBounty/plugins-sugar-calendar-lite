<?php

namespace Sugar_Calendar\Frontend\SingleEvent;

/**
 * The theme's header and footer around our page files, on classic and block themes.
 *
 * @since 3.20.0
 */
class PageFrame {

	/**
	 * The block theme's footer part, rendered before wp_head() so its styles print in the head.
	 *
	 * @since 3.20.0
	 *
	 * @var string
	 */
	private $block_footer = '';

	/**
	 * Register hooks.
	 *
	 * @since 3.20.0
	 */
	public function hooks() {

		add_action( 'sugar_calendar_template_page_header', [ $this, 'header' ] );
		add_action( 'sugar_calendar_template_page_footer', [ $this, 'footer' ] );
	}

	/**
	 * Print the theme's header: `get_header()` on classic themes, the page shell and header part on block themes.
	 *
	 * @since 3.20.0
	 */
	public function header() {

		if ( ! wp_is_block_theme() ) {
			get_header();

			return;
		}

		// Both parts render before wp_head() so their block styles print in the head.
		ob_start();
		block_header_area();
		$header = (string) ob_get_clean();

		ob_start();
		block_footer_area();
		$this->block_footer = (string) ob_get_clean();

		echo TemplateParts::render( 'page/block-header', [ 'header' => $header ] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- The part escapes its own output.
	}

	/**
	 * Print the theme's footer: `get_footer()` on classic themes, the footer part and closing shell on block themes.
	 *
	 * @since 3.20.0
	 */
	public function footer() {

		if ( ! wp_is_block_theme() ) {
			get_footer();

			return;
		}

		echo TemplateParts::render( 'page/block-footer', [ 'footer' => $this->block_footer ] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- The part escapes its own output.
	}
}
