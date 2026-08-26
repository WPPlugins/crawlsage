<?php
/**
 * Homepage target resolver.
 *
 * @package CrawlSage
 */

namespace CrawlSage\Discovery;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * CrawlSage homepage resolver component.
 */
final class Homepage_Resolver {
	/**
	 * Content resolver.
	 *
	 * @var \CrawlSage\Discovery\Content_Resolver
	 */
	private \CrawlSage\Discovery\Content_Resolver $content_resolver;

	/**
	 * Initialize the homepage resolver.
	 *
	 * @param \CrawlSage\Discovery\Content_Resolver $content_resolver Parameter value.
	 */
	public function __construct( \CrawlSage\Discovery\Content_Resolver $content_resolver ) {
		$this->content_resolver = $content_resolver;
	}

	/**
	 * Target.
	 *
	 * @param array<string,mixed> $target Structured target.
	 * @return array<string,mixed>|\WP_Error
	 */
	public function resolve( array $target ) {
		$object_type   = strtolower( sanitize_text_field( (string) ( $target['object_type'] ?? '' ) ) );
		$show_on_front = (string) get_option( 'show_on_front', 'posts' );

		if ( 'front_page' === $object_type || 'page' === $show_on_front ) {
			$page_on_front = absint( get_option( 'page_on_front', 0 ) );
			if ( $page_on_front > 0 ) {
				return $this->content_resolver->resolve_by_id( $page_on_front );
			}
		}

		$page_for_posts = absint( get_option( 'page_for_posts', 0 ) );
		if ( $page_for_posts > 0 ) {
			return $this->content_resolver->resolve_by_id( $page_for_posts );
		}

		// A site using the default "Your latest posts" homepage has no page ID.
		// Keep it as a first-class target so SEO-plugin homepage settings remain editable.
		return array(
			'type'    => 'homepage',
			'subtype' => 'front_page',
			'id'      => 0,
		);
	}
}
