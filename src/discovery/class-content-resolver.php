<?php
/**
 * Content resolution service for CrawlSage fixes.
 *
 * @package CrawlSage
 */

namespace CrawlSage\Discovery;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * CrawlSage content resolver component.
 */
class Content_Resolver {
	/**
	 * Request-level cache for public post types.
	 *
	 * @var array<int,string>|null
	 */
	private ?array $public_post_types = null;

	/**
	 * Resolve generic content target.
	 *
	 * @param string $subtype Post type or alias.
	 * @param string $slug Post slug/path.
	 * @param int    $object_id Optional object ID.
	 * @return array<string,mixed>|\WP_Error
	 */
	public function resolve_content( string $subtype, string $slug, int $object_id = 0 ) {
		if ( $object_id > 0 ) {
			return $this->resolve_by_id( $object_id );
		}

		$normalized_subtype = $this->normalize_subtype( $subtype );
		if ( '' === $normalized_subtype ) {
			return new \WP_Error( 'INVALID_TARGET', 'Content subtype is required.' );
		}
		if ( '' === $slug ) {
			return new \WP_Error( 'INVALID_TARGET', 'Content slug is required.' );
		}

		$post_types = $this->build_post_type_candidates( $normalized_subtype );
		$post       = get_page_by_path( $slug, OBJECT, $post_types );
		if ( ! $post instanceof \WP_Post ) {
			return new \WP_Error( 'POST_NOT_FOUND', 'Could not resolve content target from subtype and slug.' );
		}

		return $this->build_post_target( $post );
	}

	/**
	 * Resolve by post ID.
	 *
	 * @param int $post_id Post ID.
	 * @return array<string,mixed>|\WP_Error
	 */
	public function resolve_by_id( int $post_id ) {
		$post = get_post( $post_id );
		if ( ! $post instanceof \WP_Post ) {
			return new \WP_Error( 'POST_NOT_FOUND', 'Target post was not found.' );
		}
		return $this->build_post_target( $post );
	}

	/**
	 * Resolve static helper for post subtype.
	 *
	 * @param int $post_id ID.
	 * @return array<string,mixed>|\WP_Error
	 */
	public function resolve_post( int $post_id ) {
		return $this->resolve_by_id( $post_id );
	}

	/**
	 * Resolve static helper for page subtype.
	 *
	 * @param int $post_id ID.
	 * @return array<string,mixed>|\WP_Error
	 */
	public function resolve_page( int $post_id ) {
		return $this->resolve_by_id( $post_id );
	}

	/**
	 * Resolve static helper for CPT subtype.
	 *
	 * @param int $post_id ID.
	 * @return array<string,mixed>|\WP_Error
	 */
	public function resolve_cpt( int $post_id ) {
		return $this->resolve_by_id( $post_id );
	}

	/**
	 * Resolve product subtype.
	 *
	 * @param string $slug Product slug.
	 * @param int    $object_id Optional post ID.
	 * @return array<string,mixed>|\WP_Error
	 */
	public function resolve_product( string $slug, int $object_id = 0 ) {
		return $this->resolve_content( 'product', $slug, $object_id );
	}

	/**
	 * Post.
	 *
	 * @param \WP_Post $post Post object.
	 * @return array<string,mixed>|\WP_Error
	 */
	private function build_post_target( \WP_Post $post ) {
		$post_type     = (string) $post->post_type;
		$post_type_obj = get_post_type_object( $post_type );
		if ( ! $post_type_obj || ! $post_type_obj->public ) {
			return new \WP_Error( 'INVALID_TARGET', 'Target post type is not public.' );
		}

		return array(
			'type'    => 'post',
			'subtype' => sanitize_text_field( $post_type ),
			'id'      => (int) $post->ID,
		);
	}

	/**
	 * Subtype.
	 *
	 * @param string $subtype Subtype.
	 * @return string
	 */
	private function normalize_subtype( string $subtype ): string {
		$normalized = strtolower( sanitize_key( $subtype ) );
		if ( 'content' === $normalized ) {
			return 'post';
		}
		if ( 'article' === $normalized ) {
			return 'post';
		}
		return $normalized;
	}

	/**
	 * Subtype.
	 *
	 * @param string $subtype Subtype.
	 * @return array<int,string>
	 */
	private function build_post_type_candidates( string $subtype ): array {
		$public_post_types = $this->get_public_post_types();
		$candidates        = array();

		if ( 'any' === $subtype || '' === $subtype ) {
			$candidates = array_values( $public_post_types );
		} else {
			$candidates[] = $subtype;
			if ( in_array( $subtype, array( 'post', 'page', 'product' ), true ) ) {
				$candidates[] = $subtype;
			}
		}

		if ( ! in_array( 'post', $candidates, true ) ) {
			$candidates[] = 'post';
		}
		if ( ! in_array( 'page', $candidates, true ) ) {
			$candidates[] = 'page';
		}

		foreach ( $public_post_types as $post_type ) {
			if ( ! in_array( $post_type, $candidates, true ) ) {
				$candidates[] = (string) $post_type;
			}
		}

		return array_values( array_unique( array_filter( $candidates ) ) );
	}

	/**
	 * Get public post types once per request.
	 *
	 * @return array<int,string>
	 */
	private function get_public_post_types(): array {
		if ( null !== $this->public_post_types ) {
			return $this->public_post_types;
		}

		$post_types              = get_post_types( array( 'public' => true ), 'names' );
		$this->public_post_types = is_array( $post_types ) ? array_values( $post_types ) : array( 'post', 'page' );
		return $this->public_post_types;
	}
}
