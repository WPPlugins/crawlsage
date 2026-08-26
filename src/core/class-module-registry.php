<?php
/**
 * Module Registry for CrawlSage.
 *
 * @package CrawlSage
 */

namespace CrawlSage\Core;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * CrawlSage module registry component.
 */
class Module_Registry {

	/**
	 * Registered modules map.
	 *
	 * @var array<string, array{name: string, class: string, enabled: bool}>
	 */
	private array $modules = array();

	/**
	 * Constructor registers default known modules.
	 */
	public function __construct() {
		$known = array( 'Dashboard', 'Discovery', 'Audit', 'AI', 'Deployment', 'History', 'Settings', 'Queue' );
		foreach ( $known as $module ) {
			$key                   = strtolower( $module );
			$this->modules[ $key ] = array(
				'name'    => $module,
				'class'   => "\\CrawlSage\\{$module}\\{$module}_Module",
				'enabled' => true,
			);
		}
	}

	/**
	 * Register a new module.
	 *
	 * @param string $id Module identifier.
	 * @param string $name Module display name.
	 * @param string $class_name Class name.
	 * @param bool   $enabled Initial state.
	 * @return void
	 */
	public function register( string $id, string $name, string $class_name, bool $enabled = true ): void {
		$this->modules[ strtolower( $id ) ] = array(
			'name'    => $name,
			'class'   => $class_name,
			'enabled' => $enabled,
		);
	}

	/**
	 * Enable a module.
	 *
	 * @param string $id Module identifier.
	 * @return void
	 */
	public function enable( string $id ): void {
		$key = strtolower( $id );
		if ( isset( $this->modules[ $key ] ) ) {
			$this->modules[ $key ]['enabled'] = true;
		}
	}

	/**
	 * Disable a module.
	 *
	 * @param string $id Module identifier.
	 * @return void
	 */
	public function disable( string $id ): void {
		$key = strtolower( $id );
		if ( isset( $this->modules[ $key ] ) ) {
			$this->modules[ $key ]['enabled'] = false;
		}
	}

	/**
	 * Check if a module is enabled.
	 *
	 * @param string $id Module identifier.
	 * @return bool
	 */
	public function is_enabled( string $id ): bool {
		$key = strtolower( $id );
		return ! empty( $this->modules[ $key ]['enabled'] );
	}

	/**
	 * Get all registered modules.
	 *
	 * @return array<string, array{name: string, class: string, enabled: bool}>
	 */
	public function get_modules(): array {
		return $this->modules;
	}
}
