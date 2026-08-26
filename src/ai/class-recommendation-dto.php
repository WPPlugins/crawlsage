<?php
/**
 * Recommendation DTO for CrawlSage AI Engine.
 *
 * @package CrawlSage
 */

namespace CrawlSage\AI;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * CrawlSage recommendation dto component.
 */
class Recommendation_DTO {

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
	 * Url.
	 *
	 * @var string
	 */
	public string $url;
	/**
	 * Content type.
	 *
	 * @var string
	 */
	public string $content_type;
	/**
	 * Content id.
	 *
	 * @var int
	 */
	public int $content_id;
	/**
	 * Issue type.
	 *
	 * @var string
	 */
	public string $issue_type;
	/**
	 * Title recommendation.
	 *
	 * @var string
	 */
	public string $title_recommendation;
	/**
	 * Meta description recommendation.
	 *
	 * @var string
	 */
	public string $meta_description_recommendation;
	/**
	 * Suggested value.
	 *
	 * @var string
	 */
	public string $suggested_value;
	/**
	 * Current value.
	 *
	 * @var string
	 */
	public string $current_value;
	/**
	 * Priority.
	 *
	 * @var string
	 */
	public string $priority;
	/**
	 * Confidence score.
	 *
	 * @var float
	 */
	public float $confidence_score;
	/**
	 * Impact score.
	 *
	 * @var int
	 */
	public int $impact_score;
	/**
	 * Reasoning.
	 *
	 * @var string
	 */
	public string $reasoning;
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
	 * Constructor.
	 *
	 * @param array<string, mixed> $data Recommendation data.
	 */
	public function __construct( array $data = array() ) {
		$this->recommendation_id               = (string) ( $data['recommendation_id'] ?? 'rec_' . wp_generate_password( 12, false ) );
		$this->audit_id                        = (string) ( $data['audit_id'] ?? '' );
		$this->url_id                          = (string) ( $data['url_id'] ?? '' );
		$this->url                             = (string) ( $data['url'] ?? '' );
		$this->content_type                    = (string) ( $data['content_type'] ?? 'post' );
		$this->content_id                      = (int) ( $data['content_id'] ?? 0 );
		$this->issue_type                      = (string) ( $data['issue_type'] ?? 'title' );
		$this->title_recommendation            = (string) ( $data['title_recommendation'] ?? '' );
		$this->meta_description_recommendation = (string) ( $data['meta_description_recommendation'] ?? '' );
		$this->suggested_value                 = (string) ( $data['suggested_value'] ?? $this->title_recommendation );
		$this->current_value                   = (string) ( $data['current_value'] ?? '' );
		$this->priority                        = (string) ( $data['priority'] ?? 'high' );
		$this->confidence_score                = (float) ( $data['confidence_score'] ?? 0.92 );
		$this->impact_score                    = (int) ( $data['impact_score'] ?? 15 );
		$this->reasoning                       = (string) ( $data['reasoning'] ?? '' );
		$this->status                          = (string) ( $data['status'] ?? 'pending' );
		$this->created_at                      = (string) ( $data['created_at'] ?? current_time( 'mysql', true ) );
	}

	/**
	 * Convert DTO to array map.
	 *
	 * @return array<string, mixed>
	 */
	public function to_array(): array {
		return array(
			'recommendation_id'               => $this->recommendation_id,
			'audit_id'                        => $this->audit_id,
			'url_id'                          => $this->url_id,
			'url'                             => $this->url,
			'content_type'                    => $this->content_type,
			'content_id'                      => $this->content_id,
			'issue_type'                      => $this->issue_type,
			'title_recommendation'            => $this->title_recommendation,
			'meta_description_recommendation' => $this->meta_description_recommendation,
			'suggested_value'                 => $this->suggested_value,
			'current_value'                   => $this->current_value,
			'priority'                        => $this->priority,
			'confidence_score'                => $this->confidence_score,
			'impact_score'                    => $this->impact_score,
			'reasoning'                       => $this->reasoning,
			'status'                          => $this->status,
			'created_at'                      => $this->created_at,
		);
	}
}
