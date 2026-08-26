<?php
/**
 * Discovery Validator for CrawlSage.
 *
 * @package CrawlSage
 */

namespace CrawlSage\Discovery;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * CrawlSage discovery validator component.
 */
class Discovery_Validator {

	/**
	 * Validate URL item payload data.
	 *
	 * @param array<string, mixed> $data Item data.
	 * @return bool
	 */
	public function is_valid( array $data ): bool {
		$url = (string) ( $data['url'] ?? $data['permalink'] ?? '' );
		if ( '' === $url || false === filter_var( $url, FILTER_VALIDATE_URL ) ) {
			return false;
		}

		$obj_type = (string) ( $data['object_type'] ?? '' );
		if ( '' === $obj_type ) {
			return false;
		}

		return true;
	}

	/**
	 * Determine if URL is indexable based on post/term properties.
	 *
	 * @param int    $object_id Object ID.
	 * @param string $object_type Object type ('post', 'term', 'author', 'homepage').
	 * @return bool
	 */
	public function is_indexable( int $object_id, string $object_type ): bool {
		if ( 'homepage' === $object_type ) {
			return '1' === (string) get_option( 'blog_public', '1' );
		}

		if ( 'post' === $object_type ) {
			$status     = get_post_status( $object_id );
			$noindex    = get_post_meta( $object_id, '_crawlsage_noindex', true );
			$wp_noindex = get_post_meta( $object_id, '_yoast_wpseo_meta-robots-noindex', true );

			if ( 'publish' !== $status || ! empty( $noindex ) || '1' === (string) $wp_noindex ) {
				return false;
			}
		}

		return true;
	}
}
