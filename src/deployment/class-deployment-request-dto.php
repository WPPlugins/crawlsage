<?php
/**
 * Deployment request DTO for CrawlSage.
 *
 * @package CrawlSage
 */

namespace CrawlSage\Deployment;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * CrawlSage deployment request DTO.
 */
class Deployment_Request_DTO {

	/**
	 * Recommendation id.
	 *
	 * @var string
	 */
	public string $recommendation_id;
	/**
	 * Audit id.
	 *
	 * @var string
	 */
	public string $audit_id;
	/**
	 * Url id.
	 *
	 * @var string
	 */
	public string $url_id;
	/**
	 * Object id.
	 *
	 * @var int
	 */
	public int $object_id;
	/**
	 * Field type.
	 *
	 * @var string
	 */
	public string $field_type;
	/**
	 * New value.
	 *
	 * @var string
	 */
	public string $new_value;
	/**
	 * Expected old value.
	 *
	 * @var string
	 */
	public string $expected_old_value;
	/**
	 * Provider.
	 *
	 * @var string
	 */
	public string $provider;

	/**
	 * Initialize the deployment request DTO.
	 *
	 * @param array $data Parameter value.
	 */
	public function __construct( array $data = array() ) {
		$this->recommendation_id  = (string) ( $data['recommendation_id'] ?? '' );
		$this->audit_id           = (string) ( $data['audit_id'] ?? '' );
		$this->url_id             = (string) ( $data['url_id'] ?? '' );
		$this->object_id          = (int) ( $data['object_id'] ?? 0 );
		$this->field_type         = (string) ( $data['field_type'] ?? 'title' );
		$this->new_value          = (string) ( $data['new_value'] ?? '' );
		$this->expected_old_value = (string) ( $data['expected_old_value'] ?? '' );
		$this->provider           = (string) ( $data['provider'] ?? 'auto' );
	}
}
