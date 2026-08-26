<?php
/**
 * Container Interface for CrawlSage.
 *
 * @package CrawlSage
 */

namespace CrawlSage\Contracts;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

interface Container_Interface {

	/**
	 * Register a binding with the container.
	 *
	 * @param string $binding Binding type or name.
	 * @param mixed  $concrete Concrete implementation or closure.
	 * @param bool   $shared   Whether to share instance (singleton).
	 * @return void
	 */
	public function bind( string $binding, $concrete = null, bool $shared = false ): void;

	/**
	 * Register a shared binding (singleton) in the container.
	 *
	 * @param string $binding Binding type or name.
	 * @param mixed  $concrete Concrete implementation or closure.
	 * @return void
	 */
	public function singleton( string $binding, $concrete = null ): void;

	/**
	 * Resolve the given type from the container.
	 *
	 * @param string $binding Binding type or interface.
	 * @param array  $parameters Dynamic constructor parameters.
	 * @return mixed
	 */
	public function make( string $binding, array $parameters = array() );

	/**
	 * Determine if the given abstract type has been bound.
	 *
	 * @param string $binding Binding type.
	 * @return bool
	 */
	public function has( string $binding ): bool;
}
