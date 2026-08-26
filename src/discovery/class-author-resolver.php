<?php
/**
 * Author resolution and provider helper service.
 *
 * @package CrawlSage
 */

namespace CrawlSage\Discovery;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * CrawlSage author resolver component.
 */
class Author_Resolver {

	/**
	 * Resolve author target from payload.
	 *
	 * @param array<string,mixed> $target Target payload.
	 * @return array<string,mixed>|\WP_Error
	 */
	public function resolve_author( array $target ) {
		$author_id = absint( $target['id'] ?? $target['object_id'] ?? $target['user_id'] ?? 0 );
		$slug      = sanitize_title( (string) ( $target['slug'] ?? '' ) );

		if ( $author_id > 0 ) {
			$user = get_user_by( 'id', $author_id );
			if ( $user instanceof \WP_User ) {
				return array(
					'type'    => 'author',
					'subtype' => 'user',
					'id'      => (int) $user->ID,
				);
			}
		}

		if ( '' !== $slug ) {
			$user = get_user_by( 'slug', $slug );
			if ( ! $user instanceof \WP_User ) {
				$user = get_user_by( 'login', $slug );
			}
			if ( ! $user instanceof \WP_User ) {
				$user = get_user_by( 'nicename', $slug );
			}
			if ( $user instanceof \WP_User ) {
				return array(
					'type'    => 'author',
					'subtype' => 'user',
					'id'      => (int) $user->ID,
				);
			}
		}

		return new \WP_Error( 'AUTHOR_NOT_FOUND', 'Could not resolve author target.' );
	}

	/**
	 * Helper reserved for future author-specific apply paths.
	 *
	 * @param array<string,mixed>               $target Author target.
	 * @param string                            $fix_type Fix type.
	 * @param string                            $value Value.
	 * @param \CrawlSage\Deployment\SEO_Adapter $adapter Adapter.
	 * @return bool
	 */
	public function apply_author_meta( array $target, string $fix_type, string $value, \CrawlSage\Deployment\SEO_Adapter $adapter ): bool {
		return $adapter->set_value( $target, $fix_type, $value );
	}

	/**
	 * Detect provider label for logs.
	 *
	 * @param \CrawlSage\Deployment\SEO_Adapter $adapter Adapter.
	 * @return string
	 */
	public function detect_provider( \CrawlSage\Deployment\SEO_Adapter $adapter ): string {
		return $adapter->get_name();
	}
}
