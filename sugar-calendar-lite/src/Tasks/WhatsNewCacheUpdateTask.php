<?php

namespace Sugar_Calendar\Tasks;

use Exception;
use Sugar_Calendar\Admin\WhatsNew\Cache;

/**
 * Refreshes the What's New feed cache in the background.
 *
 * A failed fetch is retried a few times, then left to the next daily run or
 * plugin update. Retries and the post-update refresh run under their own action,
 * so process() can clear duplicates of the daily action without touching them.
 *
 * @since 3.20.0
 */
class WhatsNewCacheUpdateTask extends Task {

	/**
	 * Action name for this task.
	 *
	 * @since 3.20.0
	 *
	 * @var string
	 */
	const ACTION = 'sugar_calendar_whats_new_cache_update_task';

	/**
	 * Action name for a one-off fetch: a retry after a failure, or the refresh after an update.
	 *
	 * @since 3.20.0
	 *
	 * @var string
	 */
	private const ATTEMPT_ACTION = 'sugar_calendar_whats_new_cache_update_attempt';

	/**
	 * Transient counting the retries used since the last daily run that fetched, update or success.
	 *
	 * @since 3.20.0
	 *
	 * @var string
	 */
	private const RETRIES_TRANSIENT = 'sugar_calendar_whats_new_cache_retries';

	/**
	 * Retries after a failed fetch before waiting for the next daily run: three fit between two runs.
	 *
	 * @since 3.20.0
	 *
	 * @var int
	 */
	private const MAX_RETRIES = 3;

	/**
	 * Hours between retries.
	 *
	 * @since 3.20.0
	 *
	 * @var int
	 */
	private const RETRY_INTERVAL_HOURS = 6;

	/**
	 * Option holding the plugin version the post-update refresh was last queued for.
	 *
	 * @since 3.20.0
	 *
	 * @var string
	 */
	private const REFRESHED_OPTION = 'sugar_calendar_whats_new_refreshed_version';

	/**
	 * Constructor.
	 *
	 * @since 3.20.0
	 */
	public function __construct() {

		parent::__construct( self::ACTION );
	}

	/**
	 * Register the handlers and schedule the task.
	 *
	 * @since 3.20.0
	 */
	public function init() { // phpcs:ignore WPForms.PHP.HooksMethod.InvalidPlaceForAddingHooks

		add_action( self::ACTION, [ $this, 'process' ] );
		add_action( self::ATTEMPT_ACTION, [ $this, 'attempt' ] );

		// Hooked here, not from a listener's `new`: a task swapped in through the tasks filter handles this path too.
		add_action( 'sugar_calendar_post_upgrade', [ $this, 'refresh_soon' ], 10, 0 );

		if ( Tasks::is_scheduled( self::ACTION ) !== false ) {
			return;
		}

		$ttl = ( new Cache() )->get_ttl();

		// First run soon, as the notifications task does: reads never fetch, so the first fill comes from here.
		$this->recurring( time() + MINUTE_IN_SECONDS, $ttl )->register();
	}

	/**
	 * Refresh the cache; a run that fetches starts a fresh retry budget.
	 *
	 * @since 3.20.0
	 */
	public function process() {

		try {
			$this->delete_pending();
		} catch ( Exception $e ) { // phpcs:ignore Generic.CodeAnalysis.EmptyStatement.DetectedCatch
			// Leftover duplicates are harmless; refresh anyway.
		}

		$result = ( new Cache() )->update();

		// Skipped by the lock: a one-off run fetched minutes ago, and its retries keep their count.
		// A reset here gives them a fourth retry, which lands on the next daily run.
		if ( $result === null ) {
			return;
		}

		delete_transient( self::RETRIES_TRANSIENT );

		if ( $result === false ) {
			$this->schedule_retry();
		}
	}

	/**
	 * Fetch once; on failure, schedule the next retry while the budget lasts.
	 *
	 * @since 3.20.0
	 */
	public function attempt() {

		$result = ( new Cache() )->update();

		if ( $result === true ) {
			delete_transient( self::RETRIES_TRANSIENT );
		} elseif ( $result === false ) {
			$this->schedule_retry();
		}
	}

	/**
	 * Fetch in the background as soon as possible, with a fresh retry budget: once per plugin version, and not while a one-off run is pending.
	 *
	 * Queued under ATTEMPT_ACTION: an async run under ACTION goes through
	 * process(), whose delete_pending() would drop the daily chain's next instance.
	 *
	 * @since 3.20.0
	 */
	public function refresh_soon() {

		// A site whose version write does not stick runs the upgrade on every request. After a successful
		// fetch nothing is pending, so the version marker is what stops the next request from fetching again.
		if (
			get_option( self::REFRESHED_OPTION ) === SC_PLUGIN_VERSION ||
			Tasks::is_scheduled( self::ATTEMPT_ACTION ) !== false
		) {
			return;
		}

		delete_transient( self::RETRIES_TRANSIENT );

		( new Cache() )->invalidate();

		// Null means Action Scheduler is unusable: leave the marker so a later request queues the run.
		if ( ( new Task( self::ATTEMPT_ACTION ) )->async()->register() !== null ) {
			update_option( self::REFRESHED_OPTION, SC_PLUGIN_VERSION, false );
		}
	}

	/**
	 * Cancel the daily run and the one-off runs: this task owns two actions.
	 *
	 * @since 3.20.0
	 *
	 * @return null|bool|string As Task::cancel(), for the daily action.
	 */
	public function cancel() {

		( new Task( self::ATTEMPT_ACTION ) )->cancel();

		return parent::cancel();
	}

	/**
	 * Schedule the next retry, unless the budget is spent.
	 *
	 * @since 3.20.0
	 */
	private function schedule_retry() {

		$used = (int) get_transient( self::RETRIES_TRANSIENT );

		if ( $used >= self::MAX_RETRIES ) {
			return;
		}

		set_transient( self::RETRIES_TRANSIENT, $used + 1, WEEK_IN_SECONDS );

		( new Task( self::ATTEMPT_ACTION ) )->once( time() + self::RETRY_INTERVAL_HOURS * HOUR_IN_SECONDS )->register();
	}
}
