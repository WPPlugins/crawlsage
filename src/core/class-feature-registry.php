<?php
/**
 * Feature Registry for CrawlSage Capabilities.
 *
 * @package CrawlSage
 */

namespace CrawlSage\Core;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * CrawlSage feature registry component.
 */
class Feature_Registry {

	/**
	 * Capability definitions catalog.
	 *
	 * @var array<string, array{name: string, description: string, active: bool}>
	 */
	private array $capabilities = array();

	/**
	 * Constructor initializes core capabilities.
	 */
	public function __construct() {
		$defaults = array(
			'url_discovery'    => array(
				'name'        => 'URL Discovery',
				'description' => 'Scans posts, pages, categories, and custom post types.',
				'active'      => true,
			),
			'audit_rules'      => array(
				'name'        => 'SEO Rule Engine',
				'description' => 'Deterministic SEO rule checking for titles, meta, images, schema.',
				'active'      => true,
			),
			'ai_generation'    => array(
				'name'        => 'AI SEO Assistant',
				'description' => 'Generates AI-powered title tags, meta descriptions, and alt tags.',
				'active'      => true,
			),
			'deployment_fixes' => array(
				'name'        => '1-Click Deployment',
				'description' => 'Deploys fixes directly into WordPress meta with 1-click rollback.',
				'active'      => true,
			),
		);

		foreach ( $defaults as $id => $cap ) {
			$this->capabilities[ $id ] = $cap;
		}
	}

	/**
	 * Register a capability feature.
	 *
	 * @param string $id Unique feature ID.
	 * @param string $name Display name.
	 * @param string $description Description.
	 * @param bool   $active Initial state.
	 * @return void
	 */
	public function register_capability( string $id, string $name, string $description, bool $active = true ): void {
		$this->capabilities[ $id ] = array(
			'name'        => $name,
			'description' => $description,
			'active'      => $active,
		);
	}

	/**
	 * Check if a capability is available and active.
	 *
	 * @param string $id Capability ID.
	 * @return bool
	 */
	public function has_capability( string $id ): bool {
		return ! empty( $this->capabilities[ $id ]['active'] );
	}

	/**
	 * Get all registered capabilities.
	 *
	 * @return array<string, array{name: string, description: string, active: bool}>
	 */
	public function get_capabilities(): array {
		return $this->capabilities;
	}
}
