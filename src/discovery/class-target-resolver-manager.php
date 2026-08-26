<?php
/**
 * Target resolver manager.
 *
 * @package CrawlSage
 */

namespace CrawlSage\Discovery;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * CrawlSage target resolver manager component.
 */
final class Target_Resolver_Manager {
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
	 * Taxonomy resolver.
	 *
	 * @var \CrawlSage\Discovery\Taxonomy_Resolver
	 */
	private \CrawlSage\Discovery\Taxonomy_Resolver $taxonomy_resolver;
	/**
	 * Author resolver.
	 *
	 * @var \CrawlSage\Discovery\Author_Resolver
	 */
	private \CrawlSage\Discovery\Author_Resolver $author_resolver;
	/**
	 * Media resolver.
	 *
	 * @var \CrawlSage\Discovery\Media_Resolver
	 */
	private \CrawlSage\Discovery\Media_Resolver $media_resolver;
	/**
	 * Archive resolver.
	 *
	 * @var \CrawlSage\Discovery\Archive_Resolver
	 */
	private \CrawlSage\Discovery\Archive_Resolver $archive_resolver;

	/**
	 * Initialize the target resolver manager.
	 *
	 * @param \CrawlSage\Discovery\Homepage_Resolver $homepage_resolver Parameter value.
	 * @param \CrawlSage\Discovery\Content_Resolver  $content_resolver Parameter value.
	 * @param \CrawlSage\Discovery\Taxonomy_Resolver $taxonomy_resolver Parameter value.
	 * @param \CrawlSage\Discovery\Author_Resolver   $author_resolver Parameter value.
	 * @param \CrawlSage\Discovery\Media_Resolver    $media_resolver Parameter value.
	 * @param \CrawlSage\Discovery\Archive_Resolver  $archive_resolver Parameter value.
	 */
	public function __construct(
		\CrawlSage\Discovery\Homepage_Resolver $homepage_resolver,
		\CrawlSage\Discovery\Content_Resolver $content_resolver,
		\CrawlSage\Discovery\Taxonomy_Resolver $taxonomy_resolver,
		\CrawlSage\Discovery\Author_Resolver $author_resolver,
		\CrawlSage\Discovery\Media_Resolver $media_resolver,
		\CrawlSage\Discovery\Archive_Resolver $archive_resolver
	) {
		$this->homepage_resolver = $homepage_resolver;
		$this->content_resolver  = $content_resolver;
		$this->taxonomy_resolver = $taxonomy_resolver;
		$this->author_resolver   = $author_resolver;
		$this->media_resolver    = $media_resolver;
		$this->archive_resolver  = $archive_resolver;
	}

	/**
	 * Target.
	 *
	 * @param array<string,mixed> $target Structured target.
	 * @param string              $url URL fallback context.
	 * @param callable            $url_fallback URL fallback callback.
	 * @return array<string,mixed>|\WP_Error
	 */
	public function resolve( array $target, string $url, callable $url_fallback ) {
		$type = strtolower( sanitize_text_field( (string) ( $target['type'] ?? '' ) ) );

		if ( '' === $type ) {
			return new \WP_Error( 'INVALID_TARGET', 'Target type is required.' );
		}

		if ( \CrawlSage\Shared\Target_Types::HOMEPAGE === $type ) {
			return $this->homepage_resolver->resolve( $target );
		}

		if ( in_array( $type, array( \CrawlSage\Shared\Target_Types::POST, \CrawlSage\Shared\Target_Types::PAGE, \CrawlSage\Shared\Target_Types::CPT ), true ) ) {
			$object_id = absint( $target['object_id'] ?? $target['id'] ?? 0 );
			if ( $object_id <= 0 && ! empty( $url ) ) {
				$object_id = url_to_postid( $url );
			}
			if ( $object_id <= 0 && ! empty( $url ) ) {
				$home_host   = wp_parse_url( home_url(), PHP_URL_HOST );
				$target_host = wp_parse_url( $url, PHP_URL_HOST );
				$target_path = trim( (string) wp_parse_url( $url, PHP_URL_PATH ), '/' );
				if ( $home_host === $target_host && '' === $target_path ) {
					return $this->homepage_resolver->resolve( $target );
				}
			}
			if ( $object_id <= 0 ) {
				return new \WP_Error( 'INVALID_TARGET', 'Target object ID is required for post targets.' );
			}
			return $this->content_resolver->resolve_by_id( $object_id );
		}

		if ( \CrawlSage\Shared\Target_Types::CONTENT === $type ) {
			$subtype   = sanitize_key( (string) ( $target['subtype'] ?? $target['object_subtype'] ?? '' ) );
			$slug      = sanitize_title( (string) ( $target['slug'] ?? '' ) );
			$object_id = absint( $target['object_id'] ?? $target['id'] ?? 0 );
			return $this->content_resolver->resolve_content( $subtype, $slug, $object_id );
		}

		if ( in_array( $type, array( \CrawlSage\Shared\Target_Types::TERM, \CrawlSage\Shared\Target_Types::CATEGORY, \CrawlSage\Shared\Target_Types::TAG, \CrawlSage\Shared\Target_Types::TAXONOMY ), true ) ) {
			$taxonomy  = sanitize_text_field( (string) ( $target['taxonomy'] ?? $target['object_subtype'] ?? $target['subtype'] ?? '' ) );
			$slug      = sanitize_title( (string) ( $target['slug'] ?? '' ) );
			$object_id = absint( $target['term_id'] ?? $target['object_id'] ?? $target['id'] ?? 0 );
			if ( \CrawlSage\Shared\Target_Types::CATEGORY === $type ) {
				$taxonomy = 'category';
			}
			if ( \CrawlSage\Shared\Target_Types::TAG === $type ) {
				$taxonomy = 'post_tag';
			}

			if ( $object_id > 0 ) {
				return $this->taxonomy_resolver->resolve_by_id( $object_id, $taxonomy );
			}

			if ( '' !== $slug ) {
				return $this->taxonomy_resolver->resolve_by_slug( $slug, $taxonomy );
			}

			return new \WP_Error( 'INVALID_TARGET', 'Target term_id or slug is required for taxonomy targets.' );
		}

		if ( \CrawlSage\Shared\Target_Types::ARCHIVE === $type ) {
			return $this->archive_resolver->resolve( $target, $url, $url_fallback );
		}
		if ( \CrawlSage\Shared\Target_Types::AUTHOR === $type ) {
			return $this->author_resolver->resolve_author( $target );
		}
		if ( \CrawlSage\Shared\Target_Types::MEDIA === $type || \CrawlSage\Shared\Target_Types::ATTACHMENT === $type ) {
			return $this->media_resolver->resolve_attachment( $target );
		}

		return new \WP_Error( 'INVALID_TARGET', 'Unsupported target type.' );
	}
}
