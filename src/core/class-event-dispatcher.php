<?php
/**
 * Event Dispatcher for CrawlSage.
 *
 * @package CrawlSage
 */

namespace CrawlSage\Core;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * CrawlSage event dispatcher component.
 */
class Event_Dispatcher {

	/**
	 * Event listeners catalog.
	 *
	 * @var array<string, array<int, callable>>
	 */
	private array $listeners = array();

	/**
	 * Attach listener to an event.
	 *
	 * @param string   $event    Event name.
	 * @param callable $callback Listener callback.
	 * @param int      $priority Priority (lower runs earlier).
	 * @return void
	 */
	public function listen( string $event, callable $callback, int $priority = 10 ): void {
		$this->listeners[ $event ][ $priority ][] = $callback;
		ksort( $this->listeners[ $event ] );
	}

	/**
	 * Dispatch an event with optional payload data.
	 *
	 * @param string $event Event name.
	 * @param mixed  $payload Data payload passed to listeners.
	 * @return mixed Return modified payload.
	 */
	public function dispatch( string $event, $payload = null ) {
		if ( ! isset( $this->listeners[ $event ] ) ) {
			return $payload;
		}

		foreach ( $this->listeners[ $event ] as $priority => $callbacks ) {
			foreach ( $callbacks as $callback ) {
				$result = call_user_func( $callback, $payload, $event );
				if ( null !== $result ) {
					$payload = $result;
				}
			}
		}

		return $payload;
	}

	/**
	 * Check if event has listeners attached.
	 *
	 * @param string $event Event name.
	 * @return bool
	 */
	public function has_listeners( string $event ): bool {
		return ! empty( $this->listeners[ $event ] );
	}

	/**
	 * Remove listeners for an event.
	 *
	 * @param string $event Event name.
	 * @return void
	 */
	public function remove_listener( string $event ): void {
		unset( $this->listeners[ $event ] );
	}
}
