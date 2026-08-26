<?php
/**
 * Archive target resolver.
 *
 * @package CrawlSage
 */

namespace CrawlSage\Discovery;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * CrawlSage archive resolver component.
 */
final class Archive_Resolver {
	/**
	 * Homepage resolver.
	 *
	 * @var \CrawlSage\Discovery\Homepage_Resolver
	 */
	private \CrawlSage\Discovery\Homepage_Resolver $homepage_resolver;
	/**
	 * Content resolver.
	 *
	 * @var \CrawlSage\Discovery\Content_Resolver
	 */
	private \CrawlSage\Discovery\Content_Resolver $content_resolver;

	/**
	 * Initialize the archive resolver.
	 *
	 * @param \CrawlSage\Discovery\Homepage_Resolver $homepage_resolver Parameter value.
	 * @param \CrawlSage\Discovery\Content_Resolver  $content_resolver Parameter value.
	 */
	public function __construct( \CrawlSage\Discovery\Homepage_Resolver $homepage_resolver, \CrawlSage\Discovery\Content_Resolver $content_resolver ) {
		$this->homepage_resolver = $homepage_resolver;
		$this->content_resolver  = $content_resolver;
	}

	/**
	 * Target.
	 *
	 * @param array<string,mixed> $target Structured target.
	 * @param string              $url URL fallback.
	 * @param callable            $url_fallback URL fallback callable.
	 * @return array<string,mixed>|\WP_Error
	 */
	public function resolve( array $target, string $url, callable $url_fallback ) {
		$subtype = strtolower( sanitize_text_field( (string) ( $target['object_subtype'] ?? $target['subtype'] ?? '' ) ) );
		if ( 'homepage' === $subtype || 'home' === $subtype ) {
			return $this->homepage_resolver->resolve( array( 'object_type' => 'front_page' ) );
		}
		if ( in_array( $subtype, array( 'product_archive', 'shop', 'product_shop' ), true ) ) {
			$shop_page_id = absint( get_option( 'woocommerce_shop_page_id', 0 ) );
			if ( $shop_page_id > 0 ) {
				return $this->content_resolver->resolve_by_id( $shop_page_id );
			}
			return new \WP_Error( 'POST_NOT_FOUND', 'WooCommerce shop page was not found.' );
		}

		if ( '' !== $url ) {
			return $url_fallback( $url );
		}

		return new \WP_Error( 'INVALID_TARGET', 'Could not resolve archive target.' );
	}
}
