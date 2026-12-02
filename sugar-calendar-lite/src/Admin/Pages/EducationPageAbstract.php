<?php

namespace Sugar_Calendar\Admin\Pages;

use Sugar_Calendar\Admin\PageAbstract;
use Sugar_Calendar\Helpers\Helpers;
use Sugar_Calendar\Helpers\UI;

/**
 * Shared layout of the Lite upsell pages for Pro features.
 *
 * @since 3.19.0
 */
abstract class EducationPageAbstract extends PageAbstract {

	/**
	 * Page slug.
	 *
	 * @since 3.19.0
	 *
	 * @return string
	 */
	abstract public static function get_slug();

	/**
	 * Page label.
	 *
	 * @since 3.19.0
	 *
	 * @return string
	 */
	abstract public static function get_label();

	/**
	 * Page strings, images, UTM medium and markup class names.
	 *
	 * @since 3.19.0
	 *
	 * @return array
	 */
	abstract protected function get_education();

	/**
	 * Enqueue the page stylesheet.
	 *
	 * @since 3.19.0
	 *
	 * @return void
	 */
	abstract public static function enqueue_assets();

	/**
	 * Hooks.
	 *
	 * @since 3.19.0
	 */
	public function hooks() {

		add_action( 'sugar_calendar_admin_area_enqueue_assets', [ $this, 'enqueue_assets' ] );
		add_action( 'in_admin_header', [ $this, 'display_admin_subheader' ] );
		add_filter( 'screen_options_show_screen', '__return_false' );
		add_filter( 'sugar_calendar_helpers_ui_help_url', [ $this, 'help_url' ] );
	}

	/**
	 * Filter the help URL in the education page.
	 *
	 * @since 3.19.0
	 *
	 * @param string $help_url The help URL.
	 *
	 * @return string
	 */
	public function help_url( $help_url ) {

		$education = $this->get_education();

		return Helpers::get_utm_url(
			$education['help_url'],
			[
				'content' => 'Help',
				'medium'  => $education['help_medium'],
			]
		);
	}

	/**
	 * Display admin subheader.
	 *
	 * @since 3.19.0
	 *
	 * @return void
	 */
	public function display_admin_subheader() {}

	/**
	 * Display page.
	 *
	 * @since 3.19.0
	 *
	 * @return void
	 */
	public function display() {

		$education = $this->get_education();

		?>
		<div id="<?php echo esc_attr( $education['id'] ); ?>" class="wrap sugar-calendar-admin-wrap sugar-calendar-admin-page-education">
			<div class="sugar-calendar-admin-page-education__content sugar-calendar-admin-content <?php echo esc_attr( $education['content_class'] ); ?>">
				<?php
				$this->display_header( $education );
				$this->display_screenshots( $education['screenshots'] );
				$this->display_features( $education );
				$this->display_upgrade_button( $education['medium'], 'Upgrade to Sugar Calendar Pro Bottom', '' );
				?>
			</div>
		</div>
		<?php
	}

	/**
	 * Display the heading, description and top upgrade button.
	 *
	 * @since 3.19.0
	 *
	 * @param array $education Page data.
	 *
	 * @return void
	 */
	private function display_header( $education ) {

		?>
		<div class="sugar-calendar-admin-page-education__content__header <?php echo esc_attr( $education['header_class'] ); ?>">

			<h1 class="screen-reader-text"><?php echo static::get_label(); //phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></h1>

			<?php
			UI::heading(
				[
					'id'    => $education['heading_id'],
					'title' => static::get_label(),
				]
			);
			?>

			<p class="description"><?php echo esc_html( $education['description'] ); ?></p>

			<?php $this->display_upgrade_button( $education['medium'], 'Upgrade to Sugar Calendar Pro Top', 'sugar-calendar-admin-page-education__content__header__buy-pro-btn' ); ?>
		</div>
		<?php
	}

	/**
	 * Display the screenshot thumbnails.
	 *
	 * @since 3.19.0
	 *
	 * @param array $screenshots Screenshots with url, url_thumbnail and title.
	 *
	 * @return void
	 */
	private function display_screenshots( $screenshots ) {

		?>
		<div class="sugar-calendar-education-preview">

			<?php foreach ( $screenshots as $screenshot ) : ?>

				<figure>
					<a href="<?php echo esc_url( $screenshot['url'] ); ?>" data-lity data-lity-desc="<?php echo esc_attr( $screenshot['title'] ); ?>">
						<img src="<?php echo esc_url( $screenshot['url_thumbnail'] ); ?>" alt="">
					</a>
					<figcaption>
						<?php echo esc_html( $screenshot['title'] ); ?>
					</figcaption>
				</figure>

			<?php endforeach; ?>
		</div>
		<?php
	}

	/**
	 * Display the feature list.
	 *
	 * @since 3.19.0
	 *
	 * @param array $education Page data.
	 *
	 * @return void
	 */
	private function display_features( $education ) {

		?>
		<div class="sugar-calendar-settings-education">
			<h4><?php echo esc_html( $education['features_title'] ); ?></h4>

			<ul>
				<?php foreach ( $education['features'] as $feature ) : ?>
					<li><?php echo esc_html( $feature ); ?></li>
				<?php endforeach; ?>
			</ul>
		</div>
		<?php
	}

	/**
	 * Display an upgrade button.
	 *
	 * @since 3.19.0
	 *
	 * @param string $medium       UTM medium.
	 * @param string $content      UTM content.
	 * @param string $button_class Extra button class.
	 *
	 * @return void
	 */
	private function display_upgrade_button( $medium, $content, $button_class ) {

		$args = [
			'text'   => esc_html__( 'Upgrade to Sugar Calendar Pro', 'sugar-calendar-lite' ),
			'size'   => 'lg',
			'link'   => esc_url(
				Helpers::get_upgrade_link(
					[
						'medium'  => $medium,
						'content' => $content,
					]
				)
			),
			'target' => '_blank',
		];

		if ( $button_class !== '' ) {
			$args['class'] = $button_class;
		}

		UI::button( $args );
	}
}
