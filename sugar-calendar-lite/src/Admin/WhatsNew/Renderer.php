<?php

namespace Sugar_Calendar\Admin\WhatsNew;

use Sugar_Calendar\Helpers\Helpers;

/**
 * Prints the What's New modal markup.
 *
 * Replaces WPForms' admin/splash templates. The markup sits in a `text/html`
 * script block that admin-whats-new.js reads with `.html()`, never `wp.template()`
 * (which would evaluate `{{ }}` in feed text). jquery-confirm inserts it with
 * jQuery `.append()`, which runs any `<script>` it finds, so escaping every feed
 * value here is the security boundary.
 *
 * @since 3.20.0
 */
class Renderer {

	/**
	 * Tags a block's content may use.
	 *
	 * No class, id, style or data-*: some admin screens run click handlers that act on those
	 * attributes (the Pro add-on installer reads data-plugin), so feed HTML could drive them.
	 *
	 * @since 3.20.0
	 *
	 * @var array
	 */
	private const CONTENT_ALLOWED_TAGS = [
		'a'      => [
			'href' => [],
			'rel'  => [],
		],
		'b'      => [],
		'br'     => [],
		'em'     => [],
		'i'      => [],
		'li'     => [],
		'ol'     => [],
		'p'      => [],
		'strong' => [],
		'ul'     => [],
	];

	/**
	 * Print the template block.
	 *
	 * @since 3.20.0
	 *
	 * @param Blocks $blocks Blocks for the current user.
	 */
	public function render( Blocks $blocks ) {
		?>
		<script type="text/html" id="sugar-calendar-whats-new-template">
			<div class="sugar-calendar-whats-new">
				<?php $this->render_header(); ?>
				<div class="sugar-calendar-whats-new__blocks">
					<?php
					foreach ( $blocks->get() as $block ) {
						$this->render_block( $block );
					}
					?>
				</div>
				<?php $this->render_footer(); ?>
			</div>
		</script>
		<?php
	}

	/**
	 * Header: mascot, title, intro.
	 *
	 * @since 3.20.0
	 */
	private function render_header() {
		?>
		<div class="sugar-calendar-whats-new__header">
			<?php // The stylesheet swaps in the winking drawing while the pointer is inside the modal. ?>
			<span class="sugar-calendar-whats-new__mascot">
				<img class="sugar-calendar-whats-new__mascot-open" src="<?php echo esc_url( SC_PLUGIN_ASSETS_URL . 'images/whats-new/header-mascot.svg' ); ?>" alt="">
				<img class="sugar-calendar-whats-new__mascot-wink" src="<?php echo esc_url( SC_PLUGIN_ASSETS_URL . 'images/whats-new/header-mascot-wink.svg' ); ?>" alt="">
			</span>
			<div class="sugar-calendar-whats-new__intro">
				<h2 id="sugar-calendar-whats-new-title"><?php esc_html_e( 'What’s New in Sugar Calendar', 'sugar-calendar-lite' ); ?></h2>
				<p><?php esc_html_e( 'Since your last update, we’ve added new features to help you manage events and grow your attendance. Here are the highlights.', 'sugar-calendar-lite' ); ?></p>
			</div>
		</div>
		<?php
	}

	/**
	 * One hero or feature block.
	 *
	 * @since 3.20.0
	 *
	 * @param array $block Prepared block from Blocks::get().
	 */
	private function render_block( array $block ) {

		$classes = [
			'sugar-calendar-whats-new__block',
			'sugar-calendar-whats-new__block--' . $block['layout'],
		];

		if ( $block['icon'] ) {
			$classes[] = 'sugar-calendar-whats-new__block--icon';
		}
		?>
		<section class="<?php echo esc_attr( implode( ' ', $classes ) ); ?>">
			<div class="sugar-calendar-whats-new__content">
				<?php if ( $block['new'] ) : ?>
					<span class="sugar-calendar-whats-new__badge"><?php esc_html_e( 'New Feature', 'sugar-calendar-lite' ); ?></span>
				<?php endif; ?>
				<h3><?php echo esc_html( $block['title'] ); ?></h3>
				<div class="sugar-calendar-whats-new__text"><?php echo wp_kses( $block['content'] ?? '', self::CONTENT_ALLOWED_TAGS ); ?></div>
				<?php $this->render_buttons( $block['buttons'] ); ?>
			</div>
			<div class="sugar-calendar-whats-new__image">
				<img src="<?php echo esc_url( $block['img']['url'] ); ?>" alt="" loading="lazy" decoding="async">
			</div>
		</section>
		<?php
	}

	/**
	 * Main and alt buttons, main first.
	 *
	 * @since 3.20.0
	 *
	 * @param array $buttons Prepared buttons.
	 */
	private function render_buttons( array $buttons ) {

		if ( empty( $buttons ) ) {
			return;
		}
		?>
		<div class="sugar-calendar-whats-new__buttons">
			<?php foreach ( [ 'main', 'alt' ] as $key ) : ?>
				<?php
				// Empty for a missing button, or for a scheme esc_url() rejects, such as javascript:.
				$href = esc_url( $buttons[ $key ]['url'] ?? '' );

				if ( $href === '' ) {
					continue;
				}
				?>
				<a href="<?php echo $href; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped with esc_url() above. ?>"
					class="sugar-calendar-whats-new__button sugar-calendar-whats-new__button--<?php echo esc_attr( $key ); ?>"
					<?php if ( $buttons[ $key ]['external'] ) : ?>
						target="_blank" rel="noopener noreferrer"
					<?php endif; ?>
				>
					<?php echo esc_html( $buttons[ $key ]['text'] ); ?>
				</a>
			<?php endforeach; ?>
		</div>
		<?php
	}

	/**
	 * Footer: closing line and View All Updates.
	 *
	 * @since 3.20.0
	 */
	private function render_footer() {

		$url = Helpers::get_utm_url(
			'https://sugarcalendar.com/category/news/',
			[
				'medium'  => 'whats-new',
				'content' => 'View All Updates',
			]
		);
		?>
		<div class="sugar-calendar-whats-new__footer">
			<img class="sugar-calendar-whats-new__mascot" src="<?php echo esc_url( SC_PLUGIN_ASSETS_URL . 'images/whats-new/footer-mascot.svg' ); ?>" alt="">
			<p><?php esc_html_e( 'These are just the highlights. See everything that’s new in Sugar Calendar!', 'sugar-calendar-lite' ); ?></p>
			<a href="<?php echo esc_url( $url ); ?>" class="sugar-calendar-whats-new__button sugar-calendar-whats-new__button--main" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'View All Updates', 'sugar-calendar-lite' ); ?></a>
		</div>
		<?php
	}
}
