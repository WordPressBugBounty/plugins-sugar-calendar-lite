<?php

namespace Sugar_Calendar\Admin\WhatsNew;

use Sugar_Calendar\Tasks\WhatsNewCacheUpdateTask;

/**
 * Hooks the What's New feed needs on every request.
 *
 * `sugar_calendar_post_upgrade` fires once, on whichever request comes first
 * after an update, which may be a frontend or cron hit, and Action Scheduler
 * needs the task registered outside admin. The modal itself boots from Area.
 *
 * @since 3.20.0
 */
class Listeners {

	/**
	 * Register hooks.
	 *
	 * @since 3.20.0
	 */
	public function hooks() {

		add_action( 'sugar_calendar_post_upgrade', [ $this, 'on_post_upgrade' ] );
		add_filter( 'sugar_calendar_tasks_get_tasks', [ $this, 'register_task' ] );
	}

	/**
	 * Seed fresh installs, so they do not open the modal for releases they never ran.
	 *
	 * The feed refresh after a version change is the task's own listener.
	 *
	 * @since 3.20.0
	 *
	 * @param string|false $old_version Version before the upgrade; empty on a fresh install, and on sites updating from before 3.5.0.
	 */
	public function on_post_upgrade( $old_version = false ) {

		// The activation flag tells a fresh install from a site that predates the version option.
		if ( empty( $old_version ) && get_option( 'sugar_calendar_is_first_activation' ) ) {
			add_option( WhatsNew::SHOWN_OPTION, Blocks::normalize_version( SC_PLUGIN_VERSION ), '', false );
		}
	}

	/**
	 * Add the cache refresh task.
	 *
	 * @since 3.20.0
	 *
	 * @param array $tasks Task class names.
	 *
	 * @return array
	 */
	public function register_task( $tasks ) {

		$tasks[] = WhatsNewCacheUpdateTask::class;

		return $tasks;
	}
}
