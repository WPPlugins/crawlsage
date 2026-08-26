<?php
/**
 * Deployment history DTO for CrawlSage.
 *
 * @package CrawlSage
 */

namespace CrawlSage\Deployment;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * CrawlSage deployment history DTO.
 */
class Deployment_History_DTO {

	/**
	 * Deployment id.
	 *
	 * @var string
	 */
	public string $deployment_id;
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
	 * Old value.
	 *
	 * @var string
	 */
	public string $old_value;
	/**
	 * New value.
	 *
	 * @var string
	 */
	public string $new_value;
	/**
	 * Status.
	 *
	 * @var string
	 */
	public string $status;
	/**
	 * Created at.
	 *
	 * @var string
	 */
	public string $created_at;

	/**
	 * Initialize the deployment history DTO.
	 *
	 * @param array $data Parameter value.
	 */
	public function __construct( array $data = array() ) {
		$this->deployment_id = (string) ( $data['deployment_id'] ?? '' );
		$this->object_id     = (int) ( $data['object_id'] ?? 0 );
		$this->field_type    = (string) ( $data['field_type'] ?? '' );
		$this->old_value     = (string) ( $data['old_value'] ?? '' );
		$this->new_value     = (string) ( $data['new_value'] ?? '' );
		$this->status        = (string) ( $data['status'] ?? 'deployed' );
		$this->created_at    = (string) ( $data['created_at'] ?? '' );
	}
}
