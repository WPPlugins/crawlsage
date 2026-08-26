<?php
/**
 * Taxonomy target resolver.
 *
 * @package CrawlSage
 */

namespace CrawlSage\Discovery;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * CrawlSage taxonomy resolver component.
 */
final class Taxonomy_Resolver {
	/**
	 * Term id.
	 *
	 * @param int    $term_id Term ID.
	 * @param string $taxonomy Taxonomy name.
	 * @return array<string,mixed>|\WP_Error
	 */
	public function resolve_by_id( int $term_id, string $taxonomy ) {
		if ( '' === $taxonomy || ! taxonomy_exists( $taxonomy ) ) {
			return new \WP_Error( 'INVALID_TARGET', 'Taxonomy is not supported.' );
		}

		$tax_obj = get_taxonomy( $taxonomy );
		if ( ! $tax_obj || ! $tax_obj->public ) {
			return new \WP_Error( 'INVALID_TARGET', 'Taxonomy is not public.' );
		}

		$term = get_term( $term_id, $taxonomy );
		if ( ! $term instanceof \WP_Term ) {
			return new \WP_Error( 'INVALID_TARGET', 'Target term was not found.' );
		}

		return array(
			'type'    => 'term',
			'subtype' => sanitize_text_field( $taxonomy ),
			'id'      => (int) $term->term_id,
		);
	}

	/**
	 * Slug.
	 *
	 * @param string $slug Term slug.
	 * @param string $taxonomy Taxonomy.
	 * @return array<string,mixed>|\WP_Error
	 */
	public function resolve_by_slug( string $slug, string $taxonomy ) {
		if ( '' === $taxonomy ) {
			return new \WP_Error( 'INVALID_TARGET', 'Taxonomy is required when slug is provided.' );
		}
		if ( ! taxonomy_exists( $taxonomy ) ) {
			return new \WP_Error( 'INVALID_TARGET', 'Taxonomy is not supported.' );
		}

		$tax_obj = get_taxonomy( $taxonomy );
		if ( ! $tax_obj || ! $tax_obj->public ) {
			return new \WP_Error( 'INVALID_TARGET', 'Taxonomy is not public.' );
		}

		$term = get_term_by( 'slug', $slug, $taxonomy );
		if ( ! $term instanceof \WP_Term ) {
			return new \WP_Error( 'POST_NOT_FOUND', 'Target term was not found.' );
		}

		return array(
			'type'    => 'term',
			'subtype' => sanitize_text_field( $taxonomy ),
			'id'      => (int) $term->term_id,
		);
	}
}
