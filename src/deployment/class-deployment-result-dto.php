<?php
/**
 * Deployment result DTO for CrawlSage.
 *
 * @package CrawlSage
 */

namespace CrawlSage\Deployment;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * CrawlSage deployment result DTO.
 */
class Deployment_Result_DTO {

	/**
	 * Success.
	 *
	 * @var bool
	 */
	public bool $success;
	/**
	 * Deployment id.
	 *
	 * @var string
	 */
	public string $deployment_id;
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
	 * Provider used.
	 *
	 * @var string
	 */
	public string $provider_used;
	/**
	 * Message.
	 *
	 * @var string
	 */
	public string $message;
	/**
	 * Timestamp.
	 *
	 * @var string
	 */
	public string $timestamp;

	/**
	 * Initialize the deployment result DTO.
	 *
	 * @param array $data Parameter value.
	 */
	public function __construct( array $data = array() ) {
		$this->success       = ! empty( $data['success'] );
		$this->deployment_id = (string) ( $data['deployment_id'] ?? 'dep_' . wp_generate_password( 10, false ) );
		$this->field_type    = (string) ( $data['field_type'] ?? '' );
		$this->old_value     = (string) ( $data['old_value'] ?? '' );
		$this->new_value     = (string) ( $data['new_value'] ?? '' );
		$this->provider_used = (string) ( $data['provider_used'] ?? 'native' );
		$this->message       = (string) ( $data['message'] ?? '' );
		$this->timestamp     = (string) ( $data['timestamp'] ?? current_time( 'mysql', true ) );
	}

	/**
	 * Handle the to array operation.
	 */
	public function to_array(): array {
		return array(
			'success'       => $this->success,
			'deployment_id' => $this->deployment_id,
			'field_type'    => $this->field_type,
			'old_value'     => $this->old_value,
			'new_value'     => $this->new_value,
			'provider_used' => $this->provider_used,
			'message'       => $this->message,
			'timestamp'     => $this->timestamp,
		);
	}
}
