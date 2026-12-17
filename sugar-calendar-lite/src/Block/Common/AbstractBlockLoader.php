<?php

namespace Sugar_Calendar\Block\Common;

/**
 * Shared boot, registration and asset gate of the block Loaders.
 *
 * @since 3.20.0
 */
abstract class AbstractBlockLoader {

	/**
	 * Initialize the Block.
	 *
	 * @since 3.20.0
	 */
	public function init() {

		$this->hooks();
	}

	/**
	 * Register hooks.
	 *
	 * @since 3.20.0
	 */
	abstract protected function hooks();

	/**
	 * Absolute path of the block's build folder.
	 *
	 * @since 3.20.0
	 *
	 * @return string
	 */
	abstract protected function get_build_path();

	/**
	 * Name of the filter that decides whether the assets load.
	 *
	 * @since 3.20.0
	 *
	 * @return string
	 */
	abstract protected function get_should_load_assets_filter();

	/**
	 * Render the block; `register_block()` passes it as the render callback.
	 *
	 * @since 3.20.0
	 *
	 * @param array $block_attributes Block attributes.
	 *
	 * @return string
	 */
	abstract public function render( $block_attributes );

	/**
	 * Register the Block.
	 *
	 * @since 3.20.0
	 */
	public function register_block() {

		register_block_type(
			$this->get_build_path(),
			[
				'render_callback' => [ $this, 'render' ],
			]
		);
	}

	/**
	 * Check if the assets should be loaded.
	 *
	 * @since 3.20.0
	 *
	 * @return bool
	 */
	protected function should_load_assets() {

		/**
		 * Filter to determine if the assets should be loaded.
		 *
		 * @since 3.2.1
		 *
		 * @param bool $should_load_assets Whether the assets should be loaded.
		 */
		return apply_filters( // phpcs:ignore WPForms.PHP.ValidateHooks.InvalidHookName
			$this->get_should_load_assets_filter(), // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.DynamicHooknameFound -- Subclasses supply prefixed names.
			true
		);
	}
}
