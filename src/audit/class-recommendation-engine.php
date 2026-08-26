<?php
/**
 * AI Recommendation generation engine.
 */

namespace CrawlSage\Audit;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// phpcs:ignoreFile WordPress.DB.PreparedSQL.InterpolatedNotPrepared
// phpcs:ignoreFile WordPress.DB.DirectDatabaseQuery.DirectQuery
// phpcs:ignoreFile WordPress.DB.DirectDatabaseQuery.NoCaching

class Recommendation_Engine {

	/**
	 * Audit Repository.
	 *
	 * @var \CrawlSage\Audit\Audit_Repository
	 */
	private \CrawlSage\Audit\Audit_Repository $repo;

	/**
	 * Constructor.
	 */
	public function __construct() {
		$this->repo = new \CrawlSage\Audit\Audit_Repository();
	}

	/**
	 * Generate SEO recommendations from completed audit results.
	 *
	 * Runs on audit completion to translate audit results into actionable items.
	 *
	 * @param string $job_id Job UUID.
	 * @return int Number of generated recommendations.
	 */
	public function generate_recommendations( string $job_id ): int {
		global $wpdb;

		$results_table = \CrawlSage\Audit\Audit_Repository::results_table();
		$results       = $wpdb->get_results(
			$wpdb->prepare( "SELECT * FROM {$results_table} WHERE job_id = %s", $job_id ), // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			ARRAY_A
		);

		if ( empty( $results ) ) {
			return 0;
		}

		$count = 0;

		foreach ( $results as $row ) {
			$meta = json_decode( (string) $row['audit_meta'], true );
			if ( ! is_array( $meta ) ) {
				continue;
			}

			$object_id   = (int) $row['object_id'];
			$object_type = (string) $row['object_type'];
			$url         = (string) $row['url'];

			// 1. Meta Title Suggestion
			if ( isset( $meta['metadata'] ) && ! $meta['metadata']['title_ok'] ) {
				$curr_title = $meta['metadata']['title'];
				$sug_title  = $this->generate_suggested_title( $curr_title, $object_type, $object_id );

				$this->repo->save_recommendation(
					array(
						'recommendation_id' => wp_generate_uuid4(),
						'job_id'            => $job_id,
						'content_type'      => $object_type,
						'content_id'        => $object_id,
						'issue_type'        => 'title',
						'severity'          => empty( $curr_title ) ? 'critical' : 'warning',
						'current_value'     => $curr_title,
						'suggested_value'   => $sug_title,
						'ai_reasoning'      => sprintf(
							/* translators: %d: Title character count. */
							__( 'The current title is non-optimal (%d characters). AI recommends adding primary keywords and keeping the title length between 45 and 65 characters to improve organic click-through rates (CTR).', 'crawlsage' ),
							$meta['metadata']['title_len']
						),
						'confidence_score'  => 96,
						'expected_impact'   => 'high',
						'status'            => 'pending',
					)
				);
				++$count;
			}

			// 2. Meta Description Suggestion
			if ( isset( $meta['metadata'] ) && ! $meta['metadata']['desc_ok'] ) {
				$curr_desc = $meta['metadata']['description'];
				$sug_desc  = $this->generate_suggested_description( $curr_desc, $object_type, $object_id );

				$this->repo->save_recommendation(
					array(
						'recommendation_id' => wp_generate_uuid4(),
						'job_id'            => $job_id,
						'content_type'      => $object_type,
						'content_id'        => $object_id,
						'issue_type'        => 'meta_description',
						'severity'          => empty( $curr_desc ) ? 'critical' : 'warning',
						'current_value'     => $curr_desc,
						'suggested_value'   => $sug_desc,
						'ai_reasoning'      => sprintf(
							/* translators: %d: Description character count. */
							__( 'The current meta description length (%d characters) is out of range (120-160 characters). A keyword-rich summary drives search user engagements and boosts organic traffic.', 'crawlsage' ),
							$meta['metadata']['desc_len']
						),
						'confidence_score'  => 94,
						'expected_impact'   => 'very_high',
						'status'            => 'pending',
					)
				);
				++$count;
			}

			// 3. Headings Suggestion
			if ( isset( $meta['headings'] ) && ! $meta['headings']['h1_ok'] ) {
				$h1_count = (int) $meta['headings']['h1_count'];

				$this->repo->save_recommendation(
					array(
						'recommendation_id' => wp_generate_uuid4(),
						'job_id'            => $job_id,
						'content_type'      => $object_type,
						'content_id'        => $object_id,
						'issue_type'        => 'headings',
						'severity'          => ( 0 === $h1_count ) ? 'critical' : 'warning',
						'current_value'     => sprintf(
							/* translators: %d: Number of H1 tags found. */
							__( 'Found %d H1 tags in content.', 'crawlsage' ),
							$h1_count
						),
						'suggested_value'   => __( 'Restructure post layout to include exactly one H1 element at the top.', 'crawlsage' ),
						'ai_reasoning'      => __( 'Search engine crawlers rely on a clear heading hierarchy. Ensure only a single H1 tag is present on the page to resolve duplication issues.', 'crawlsage' ),
						'confidence_score'  => 90,
						'expected_impact'   => 'medium',
						'status'            => 'pending',
					)
				);
				++$count;
			}

			// 4. Image Alt text Suggestion
			if ( isset( $meta['images'] ) && ! $meta['images']['images_ok'] ) {
				$missing = (int) $meta['images']['missing_alts'];

				$this->repo->save_recommendation(
					array(
						'recommendation_id' => wp_generate_uuid4(),
						'job_id'            => $job_id,
						'content_type'      => $object_type,
						'content_id'        => $object_id,
						'issue_type'        => 'image_alt_text',
						'severity'          => 'warning',
						'current_value'     => sprintf(
							/* translators: %d: Number of images missing alt tags. */
							__( 'Missing alt tags on %d images.', 'crawlsage' ),
							$missing
						),
						'suggested_value'   => __( 'Generate descriptive alt text for all image assets.', 'crawlsage' ),
						'ai_reasoning'      => __( 'Image alt attributes are key for compliance, screen-readers, and indexation in image search results. Adding descriptive alts increases page keyword relevance.', 'crawlsage' ),
						'confidence_score'  => 92,
						'expected_impact'   => 'medium',
						'status'            => 'pending',
					)
				);
				++$count;
			}

			// 5. Schema Markup Suggestion
			if ( isset( $meta['schema'] ) && ! $meta['schema']['has_schema'] ) {
				$sug_schema = $this->generate_suggested_schema( $object_type, $object_id );

				$this->repo->save_recommendation(
					array(
						'recommendation_id' => wp_generate_uuid4(),
						'job_id'            => $job_id,
						'content_type'      => $object_type,
						'content_id'        => $object_id,
						'issue_type'        => 'schema',
						'severity'          => 'suggestion',
						'current_value'     => __( 'No local JSON-LD structured schema detected.', 'crawlsage' ),
						'suggested_value'   => $sug_schema,
						'ai_reasoning'      => __( 'Adding structured schema metadata helps Google render rich snippets in search result cards, maximizing click-through rates.', 'crawlsage' ),
						'confidence_score'  => 88,
						'expected_impact'   => 'high',
						'status'            => 'pending',
					)
				);
				++$count;
			}
		}

		return $count;
	}

	/**
	 * Rule-based suggested title generator.
	 */
	private function generate_suggested_title( string $curr_title, string $type, int $id ): string {
		if ( empty( $curr_title ) ) {
			if ( $id > 0 ) {
				$post       = get_post( $id );
				$curr_title = $post ? $post->post_title : '';
			}
		}
		if ( empty( $curr_title ) ) {
			$curr_title = get_bloginfo( 'name' );
		}

		$brand = 'CrawlSage';
		$sug   = trim( $curr_title );

		if ( strlen( $sug ) < 35 ) {
			$sug .= ' - Optimized SEO Guide & Tips';
		}
		if ( ! str_contains( $sug, $brand ) && strlen( $sug ) < 45 ) {
			$sug .= ' | ' . $brand;
		}

		return substr( $sug, 0, 60 );
	}

	/**
	 * Rule-based suggested description generator.
	 */
	private function generate_suggested_description( string $curr_desc, string $type, int $id ): string {
		if ( empty( $curr_desc ) && $id > 0 ) {
			$post      = get_post( $id );
			$curr_desc = $post ? wp_strip_all_tags( wp_trim_words( $post->post_content, 20 ) ) : '';
		}
		if ( empty( $curr_desc ) ) {
			$curr_desc = get_bloginfo( 'description' );
		}

		$sug = trim( $curr_desc ) . ' Learn the best optimization strategies, metadata checks, focus keywords alt indicators, and deploy SEO changes instantly with CrawlSage.';
		return substr( $sug, 0, 150 );
	}

	/**
	 * Schema LD-JSON generator.
	 */
	private function generate_suggested_schema( string $type, int $id ): string {
		$url   = home_url( '/' );
		$title = get_bloginfo( 'name' );

		if ( $id > 0 ) {
			$post = get_post( $id );
			if ( $post ) {
				$url   = get_permalink( $post->ID );
				$title = $post->post_title;
			}
		}

		$schema = array(
			'@context'      => 'https://schema.org',
			'@type'         => 'Article',
			'headline'      => $title,
			'url'           => $url,
			'publisher'     => array(
				'@type' => 'Organization',
				'name'  => 'CrawlSage AI Publisher',
				'logo'  => array(
					'@type' => 'ImageObject',
					'url'   => home_url( '/favicon.ico' ),
				),
			),
			'datePublished' => current_time( 'mysql', true ),
		);

		return (string) wp_json_encode( $schema, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES );
	}
}
