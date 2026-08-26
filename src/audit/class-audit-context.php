<?php
/**
 * Audit Context Payload for CrawlSage SEO Audit Engine.
 *
 * @package CrawlSage
 */

namespace CrawlSage\Audit;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * CrawlSage audit context component.
 */
class Audit_Context {

	/**
	 * Object id.
	 *
	 * @var int
	 */
	public int $object_id;
	/**
	 * Object type.
	 *
	 * @var string
	 */
	public string $object_type;
	/**
	 * Url.
	 *
	 * @var string
	 */
	public string $url;
	/**
	 * Title.
	 *
	 * @var string
	 */
	public string $title;
	/**
	 * Content.
	 *
	 * @var string
	 */
	public string $content;
	/**
	 * Meta title.
	 *
	 * @var string
	 */
	public string $meta_title;
	/**
	 * Meta description.
	 *
	 * @var string
	 */
	public string $meta_description;
	/**
	 * Canonical url.
	 *
	 * @var string
	 */
	public string $canonical_url;
	/**
	 * Status code.
	 *
	 * @var int
	 */
	public int $status_code;
	/**
	 * Is indexable.
	 *
	 * @var bool
	 */
	public bool $is_indexable;
	/**
	 * Images.
	 *
	 * @var array
	 */
	public array $images;
	/**
	 * Headings.
	 *
	 * @var array
	 */
	public array $headings;

	/**
	 * Create context from discovered URL record or Post object.
	 *
	 * @param int    $object_id Post or Term ID.
	 * @param string $object_type Object type ('post', 'term', 'homepage').
	 * @return self
	 */
	public static function from_object_id( int $object_id, string $object_type = 'post' ): self {
		$context              = new self();
		$context->object_id   = $object_id;
		$context->object_type = $object_type;

		if ( 'post' === $object_type && $object_id > 0 ) {
			$post = get_post( $object_id );
			if ( $post instanceof \WP_Post ) {
				$context->url              = get_permalink( $post );
				$context->title            = get_the_title( $post );
				$context->content          = $post->post_content;
				$context->meta_title       = (string) get_post_meta( $object_id, '_yoast_wpseo_title', true );
				$context->meta_description = (string) get_post_meta( $object_id, '_yoast_wpseo_metadesc', true );
				$context->canonical_url    = (string) get_post_meta( $object_id, '_yoast_wpseo_canonical', true );
				$context->status_code      = 'publish' === $post->post_status ? 200 : 404;
				$context->is_indexable     = 'publish' === $post->post_status;
			}
		} elseif ( 'homepage' === $object_type ) {
			$context->url          = home_url( '/' );
			$context->title        = get_bloginfo( 'name' );
			$context->content      = get_bloginfo( 'description' );
			$context->status_code  = 200;
			$context->is_indexable = true;
		}

		if ( empty( $context->canonical_url ) ) {
			$context->canonical_url = $context->url;
		}

		return $context;
	}
}
