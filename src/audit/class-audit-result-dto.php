<?php
/**
 * Audit Result DTO for CrawlSage SEO Audit Engine.
 *
 * @package CrawlSage
 */

namespace CrawlSage\Audit;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * CrawlSage audit result dto component.
 */
class Audit_Result_DTO {

	/**
	 * Rule name.
	 *
	 * @var string
	 */
	public string $rule_name;
	/**
	 * Severity.
	 *
	 * @var string
	 */
	public string $severity;
	/**
	 * Category.
	 *
	 * @var string
	 */
	public string $category;
	/**
	 * Status.
	 *
	 * @var string
	 */
	public string $status;
	/**
	 * Score impact.
	 *
	 * @var int
	 */
	public int $score_impact;
	/**
	 * Description.
	 *
	 * @var string
	 */
	public string $description;
	/**
	 * Evidence.
	 *
	 * @var string
	 */
	public string $evidence;
	/**
	 * Recommendation.
	 *
	 * @var string
	 */
	public string $recommendation;
	/**
	 * Documentation url.
	 *
	 * @var string
	 */
	public string $documentation_url;

	/**
	 * Constructor.
	 *
	 * @param array<string, mixed> $data Result data.
	 */
	public function __construct( array $data = array() ) {
		$this->rule_name         = (string) ( $data['rule_name'] ?? '' );
		$this->severity          = (string) ( $data['severity'] ?? 'medium' );
		$this->category          = (string) ( $data['category'] ?? 'technical' );
		$this->status            = (string) ( $data['status'] ?? 'pass' );
		$this->score_impact      = (int) ( $data['score_impact'] ?? 0 );
		$this->description       = (string) ( $data['description'] ?? '' );
		$this->evidence          = (string) ( $data['evidence'] ?? '' );
		$this->recommendation    = (string) ( $data['recommendation'] ?? '' );
		$this->documentation_url = (string) ( $data['documentation_url'] ?? 'https://crawlsage.com/docs/seo-rules' );
	}

	/**
	 * Convert DTO to array map.
	 *
	 * @return array<string, mixed>
	 */
	public function to_array(): array {
		return array(
			'rule_name'         => $this->rule_name,
			'severity'          => $this->severity,
			'category'          => $this->category,
			'status'            => $this->status,
			'score_impact'      => $this->score_impact,
			'description'       => $this->description,
			'evidence'          => $this->evidence,
			'recommendation'    => $this->recommendation,
			'documentation_url' => $this->documentation_url,
		);
	}
}
