<?php
/**
 * Synchronization DTO for CrawlSage App Sync Engine.
 *
 * @package CrawlSage
 */

namespace CrawlSage\Services;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * CrawlSage sync dto component.
 */
class Sync_DTO {


	/**
	 * Site id.
	 *
	 * @var string
	 */
	public string $site_id;
	/**
	 * Workspace id.
	 *
	 * @var string
	 */
	public string $workspace_id;
	/**
	 * Batch id.
	 *
	 * @var string
	 */
	public string $batch_id;
	/**
	 * Url items.
	 *
	 * @var array
	 */
	public array $url_items;
	/**
	 * Hash deltas.
	 *
	 * @var array
	 */
	public array $hash_deltas;
	/**
	 * Plugin version.
	 *
	 * @var string
	 */
	public string $plugin_version;
	/**
	 * Wp version.
	 *
	 * @var string
	 */
	public string $wp_version;

	/**
	 * Constructor.
	 *
	 * @param array<string, mixed> $data Sync payload data.
	 */
	public function __construct( array $data = array() ) {
		$this->site_id        = (string) ( $data['site_id'] ?? get_option( 'crawlsage_site_id', '' ) );
		$this->workspace_id   = (string) ( $data['workspace_id'] ?? get_option( 'crawlsage_workspace_id', '' ) );
		$this->batch_id       = (string) ( $data['batch_id'] ?? 'batch_' . wp_generate_password( 10, false ) );
		$this->url_items      = (array) ( $data['url_items'] ?? array() );
		$this->hash_deltas    = (array) ( $data['hash_deltas'] ?? array() );
		$this->plugin_version = CRAWLSAGE_VERSION;
		$this->wp_version     = get_bloginfo( 'version' );
	}

	/**
	 * Convert DTO to payload array map.
	 *
	 * @return array<string, mixed>
	 */
	public function to_array(): array {
		return array(
			'site_id'        => $this->site_id,
			'workspace_id'   => $this->workspace_id,
			'batch_id'       => $this->batch_id,
			'url_items'      => $this->url_items,
			'hash_deltas'    => $this->hash_deltas,
			'plugin_version' => $this->plugin_version,
			'wp_version'     => $this->wp_version,
		);
	}
}
