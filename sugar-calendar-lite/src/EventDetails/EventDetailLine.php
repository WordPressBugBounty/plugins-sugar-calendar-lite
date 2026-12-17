<?php

namespace Sugar_Calendar\EventDetails;

/**
 * One detail line as pieces: key, icon name, text parts and priority; each screen turns them into markup.
 *
 * @since 3.20.0
 */
final class EventDetailLine {

	/**
	 * Line key, such as `place`.
	 *
	 * @since 3.20.0
	 *
	 * @var string
	 */
	private $key;

	/**
	 * Icon name, such as `location`.
	 *
	 * @since 3.20.0
	 *
	 * @var string
	 */
	private $icon;

	/**
	 * Text parts, each `[ 'text' => string, 'url' => string ]`.
	 *
	 * @since 3.20.0
	 *
	 * @var array
	 */
	private $parts;

	/**
	 * Sort priority, lower first.
	 *
	 * @since 3.20.0
	 *
	 * @var int
	 */
	private $priority;

	/**
	 * Constructor.
	 *
	 * @since 3.20.0
	 *
	 * @param string $key      Line key.
	 * @param string $icon     Icon name.
	 * @param array  $parts    Text parts.
	 * @param int    $priority Sort priority.
	 */
	public function __construct( string $key, string $icon, array $parts, int $priority ) {

		$this->key      = $key;
		$this->icon     = $icon;
		$this->parts    = $parts;
		$this->priority = $priority;
	}

	/**
	 * Line key.
	 *
	 * @since 3.20.0
	 *
	 * @return string
	 */
	public function key(): string {

		return $this->key;
	}

	/**
	 * Icon name.
	 *
	 * @since 3.20.0
	 *
	 * @return string
	 */
	public function icon(): string {

		return $this->icon;
	}

	/**
	 * Text parts.
	 *
	 * @since 3.20.0
	 *
	 * @return array
	 */
	public function parts(): array {

		return $this->parts;
	}

	/**
	 * Sort priority.
	 *
	 * @since 3.20.0
	 *
	 * @return int
	 */
	public function priority(): int {

		return $this->priority;
	}
}
