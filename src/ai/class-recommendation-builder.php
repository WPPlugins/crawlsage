<?php
/**
 * Recommendation Request Payload Builder for CrawlSage AI.
 *
 * @package CrawlSage
 */

namespace CrawlSage\AI;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * CrawlSage recommendation builder component.
 */
class Recommendation_Builder {

	/**
	 * Build structured AI prompt request payload from audit findings.
	 *
	 * @param array<string, mixed> $audit_data Structured audit data.
	 * @return array<string, mixed>
	 */
	public static function build_payload( array $audit_data ): array {
		return array(
			'url'            => (string) ( $audit_data['url'] ?? '' ),
			'object_type'    => (string) ( $audit_data['object_type'] ?? 'post' ),
			'seo_score'      => (int) ( $audit_data['overall_score'] ?? 100 ),
			'metadata_score' => (int) ( $audit_data['metadata_score'] ?? 100 ),
			'findings'       => (array) ( $audit_data['findings'] ?? array() ),
			'plugin_version' => CRAWLSAGE_VERSION,
			'wp_version'     => get_bloginfo( 'version' ),
			'language'       => get_bloginfo( 'language' ),
		);
	}
}
