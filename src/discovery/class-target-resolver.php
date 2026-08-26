<?php
/**
 * Target resolution service for CrawlSage fixes.
 */

namespace CrawlSage\Discovery;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// phpcs:ignoreFile WordPress.DB.PreparedSQL.InterpolatedNotPrepared
// phpcs:ignoreFile WordPress.DB.DirectDatabaseQuery.DirectQuery
// phpcs:ignoreFile WordPress.DB.DirectDatabaseQuery.NoCaching

class Target_Resolver {
	/**
	 * Cached public post types for this request.
	 *
	 * @var array<int,string>|null
	 */
	private ?array $public_post_types = null;

	/**
	 * Cached public taxonomy objects for this request.
	 *
	 * @var array<string,\WP_Taxonomy>|null
	 */
	private ?array $public_taxonomies = null;
	/**
	 * Content resolver.
	 *
	 * @var \CrawlSage\Discovery\Content_Resolver
	 */
	private \CrawlSage\Discovery\Content_Resolver $content_resolver;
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
	 * Homepage resolver.
	 *
	 * @var \CrawlSage\Discovery\Homepage_Resolver
	 */
	private \CrawlSage\Discovery\Homepage_Resolver $homepage_resolver;
	/**
	 * Taxonomy resolver.
	 *
	 * @var \CrawlSage\Discovery\Taxonomy_Resolver
	 */
	private \CrawlSage\Discovery\Taxonomy_Resolver $taxonomy_resolver;
	/**
	 * Archive resolver.
	 *
	 * @var \CrawlSage\Discovery\Archive_Resolver
	 */
	private \CrawlSage\Discovery\Archive_Resolver $archive_resolver;
	/**
	 * Structured resolution manager.
	 *
	 * @var \CrawlSage\Discovery\Target_Resolver_Manager
	 */
	private \CrawlSage\Discovery\Target_Resolver_Manager $resolver_manager;

	public function __construct() {
		$this->content_resolver  = new \CrawlSage\Discovery\Content_Resolver();
		$this->author_resolver   = new \CrawlSage\Discovery\Author_Resolver();
		$this->media_resolver    = new \CrawlSage\Discovery\Media_Resolver();
		$this->homepage_resolver = new \CrawlSage\Discovery\Homepage_Resolver( $this->content_resolver );
		$this->taxonomy_resolver = new \CrawlSage\Discovery\Taxonomy_Resolver();
		$this->archive_resolver  = new \CrawlSage\Discovery\Archive_Resolver( $this->homepage_resolver, $this->content_resolver );
		$this->resolver_manager  = new \CrawlSage\Discovery\Target_Resolver_Manager(
			$this->homepage_resolver,
			$this->content_resolver,
			$this->taxonomy_resolver,
			$this->author_resolver,
			$this->media_resolver,
			$this->archive_resolver
		);
	}

	/**
	 * Resolve target from structured target payload first, then URL fallback.
	 *
	 * @param array<string,mixed> $input Sanitized fix input.
	 * @return array<string,mixed>|\WP_Error
	 */
	public function resolve_target( array $input ) {
		$target = isset( $input['target'] ) && is_array( $input['target'] ) ? $input['target'] : array();
		$url    = isset( $input['url'] ) ? (string) $input['url'] : '';

		if ( ! empty( $target ) ) {
			return $this->resolve_structured_target( $target, $url );
		}

		if ( '' === $url ) {
			return new \WP_Error( 'INVALID_TARGET', 'Target or URL is required.' );
		}

		return $this->resolve_from_url( $url );
	}

	/**
	 * Resolve structured target payload.
	 *
	 * @param array<string,mixed> $target Structured target.
	 * @param string              $url URL fallback context.
	 * @return array<string,mixed>|\WP_Error
	 */
	private function resolve_structured_target( array $target, string $url ) {
		return $this->resolver_manager->resolve(
			$target,
			$url,
			function ( string $fallback_url ) {
				return $this->resolve_from_url( $fallback_url );
			}
		);
	}

	/**
	 * Resolve homepage context.
	 *
	 * @param array<string,mixed> $target Structured target.
	 * @return array<string,mixed>|\WP_Error
	 */
	public function resolve_homepage( array $target ) {
		return $this->homepage_resolver->resolve( $target );
	}

	/**
	 * Resolve post target.
	 *
	 * @param int $post_id Post ID.
	 * @return array<string,mixed>|\WP_Error
	 */
	public function resolve_post( int $post_id ) {
		return $this->content_resolver->resolve_by_id( $post_id );
	}

	/**
	 * Resolve taxonomy target.
	 *
	 * @param int    $term_id Term ID.
	 * @param string $taxonomy Taxonomy name.
	 * @return array<string,mixed>|\WP_Error
	 */
	public function resolve_taxonomy( int $term_id, string $taxonomy ) {
		return $this->taxonomy_resolver->resolve_by_id( $term_id, $taxonomy );
	}

	/**
	 * Resolve archive target.
	 *
	 * @param array<string,mixed> $target Structured target.
	 * @param string              $url URL fallback.
	 * @return array<string,mixed>|\WP_Error
	 */
	public function resolve_archive( array $target, string $url ) {
		return $this->archive_resolver->resolve(
			$target,
			$url,
			function ( string $fallback_url ) {
				return $this->resolve_from_url( $fallback_url );
			}
		);
	}

	/**
	 * Resolve by URL fallback.
	 *
	 * @param string $url URL.
	 * @return array<string,mixed>|\WP_Error
	 */
	private function resolve_from_url( string $url ) {
		$strategies_tried = array();
		$normalized_url   = $this->normalize_url( $url );
		$path             = $this->extract_pathname( $normalized_url );

		$this->log_wpresolver( 'Original URL', array( 'originalUrl' => $url ) );
		$this->log_wpresolver( 'Normalized URL', array( 'normalizedUrl' => $normalized_url ) );
		$this->log_wpresolver( 'Parsed pathname', array( 'pathname' => $path ) );

		if ( '' === $normalized_url ) {
			return $this->resolution_failed_error( $url, $normalized_url, $path, $strategies_tried );
		}

		// 1. Exact permalink match
		$strategies_tried[] = 'exact_permalink_lookup';
		$this->log_wpresolver( 'Trying exact permalink lookup', array( 'normalizedUrl' => $normalized_url ) );
		$exact = $this->resolve_exact_permalink_match( $normalized_url );
		if ( is_array( $exact ) ) {
			$this->log_wpresolver(
				'Match found',
				array(
					'strategy' => 'exact_permalink_lookup',
					'target'   => $exact,
				)
			);
			return $exact;
		}

		// 2. url_to_postid()
		$strategies_tried[] = 'url_to_postid';
		$this->log_wpresolver( 'Trying url_to_postid()', array( 'normalizedUrl' => $normalized_url ) );
		$post_id = absint( url_to_postid( $normalized_url ) );
		if ( $post_id > 0 ) {
			$target = $this->resolve_post( $post_id );
			if ( is_array( $target ) ) {
				$this->log_wpresolver(
					'Match found',
					array(
						'strategy' => 'url_to_postid',
						'target'   => $target,
					)
				);
				return $target;
			}
		}

		// 3. Path extraction
		$strategies_tried[] = 'path_extraction';
		if ( '' !== $path ) {
			$trimmed    = trim( $path, '/' );
			$post_types = $this->get_public_post_types();
			$by_path    = get_page_by_path( $trimmed, OBJECT, $post_types );
			if ( $by_path instanceof \WP_Post ) {
				$target = $this->content_resolver->resolve_by_id( (int) $by_path->ID );
				if ( is_array( $target ) ) {
					$this->log_wpresolver(
						'Match found',
						array(
							'strategy' => 'path_extraction',
							'target'   => $target,
						)
					);
					return $target;
				}
			}
		}

		// 4. Slug lookup
		$strategies_tried[] = 'slug_lookup';
		$this->log_wpresolver( 'Trying slug lookup', array( 'pathname' => $path ) );
		$slug = $this->extract_last_slug( $path );
		if ( '' !== $slug ) {
			$slug_target = $this->resolve_post_by_slug( $slug );
			if ( is_array( $slug_target ) ) {
				$this->log_wpresolver(
					'Match found',
					array(
						'strategy' => 'slug_lookup',
						'target'   => $slug_target,
					)
				);
				return $slug_target;
			}
		}

		// 5. \WP_Query by post_name
		$strategies_tried[] = 'wp_query_post_name';
		$this->log_wpresolver( 'Trying \WP_Query', array( 'slug' => $slug ) );
		if ( '' !== $slug ) {
			$query_target = $this->resolve_post_by_query( $slug );
			if ( is_array( $query_target ) ) {
				$this->log_wpresolver(
					'Match found',
					array(
						'strategy' => 'wp_query_post_name',
						'target'   => $query_target,
					)
				);
				return $query_target;
			}
		}

		// 6. WooCommerce lookup (product pages + shop page)
		$strategies_tried[] = 'woocommerce_lookup';
		$wc_target          = $this->resolve_woocommerce_from_url( $normalized_url, $path, $slug );
		if ( is_array( $wc_target ) ) {
			$this->log_wpresolver(
				'Match found',
				array(
					'strategy' => 'woocommerce_lookup',
					'target'   => $wc_target,
				)
			);
			return $wc_target;
		}

		// 7. Homepage resolution
		$strategies_tried[] = 'homepage_resolution';
		$this->log_wpresolver( 'Trying homepage resolution', array( 'normalizedUrl' => $normalized_url ) );
		$home_normalized = $this->normalize_url( home_url( '/' ) );
		$site_normalized = $this->normalize_url( site_url( '/' ) );
		if ( $normalized_url === $home_normalized || $normalized_url === $site_normalized ) {
			$homepage = $this->resolve_homepage( array() );
			if ( is_array( $homepage ) ) {
				$this->log_wpresolver(
					'Match found',
					array(
						'strategy' => 'homepage_resolution',
						'target'   => $homepage,
					)
				);
				return $homepage;
			}
		}

		// 8. Front page option lookup
		$strategies_tried[] = 'front_page_option_lookup';
		$front_page_id      = absint( get_option( 'page_on_front', 0 ) );
		if ( $front_page_id > 0 ) {
			$front_target = $this->resolve_post( $front_page_id );
			if ( is_array( $front_target ) ) {
				$front_url = get_permalink( $front_page_id );
				if ( is_string( $front_url ) && '' !== $front_url && $this->normalize_url( $front_url ) === $normalized_url ) {
					$this->log_wpresolver(
						'Match found',
						array(
							'strategy' => 'front_page_option_lookup',
							'target'   => $front_target,
						)
					);
					return $front_target;
				}
			}
		}

		// Existing fallbacks retained.
		$strategies_tried[] = 'discovery_table';
		$table_target       = $this->resolve_target_from_discovery_table( $url, $normalized_url );
		if ( is_array( $table_target ) ) {
			$this->log_wpresolver(
				'Match found',
				array(
					'strategy' => 'discovery_table',
					'target'   => $table_target,
				)
			);
			return $table_target;
		}

		$strategies_tried[] = 'taxonomy_lookup';
		$taxonomy_target    = $this->resolve_taxonomy_from_url( $normalized_url );
		if ( is_array( $taxonomy_target ) ) {
			$this->log_wpresolver(
				'Match found',
				array(
					'strategy' => 'taxonomy_lookup',
					'target'   => $taxonomy_target,
				)
			);
			return $taxonomy_target;
		}

		$strategies_tried[] = 'author_lookup';
		$author_target      = $this->resolve_author_from_url( $normalized_url );
		if ( is_array( $author_target ) ) {
			$this->log_wpresolver(
				'Match found',
				array(
					'strategy' => 'author_lookup',
					'target'   => $author_target,
				)
			);
			return $author_target;
		}

		return $this->resolution_failed_error( $url, $normalized_url, $path, $strategies_tried );
	}

	private function resolve_exact_permalink_match( string $normalized_url ): ?array {
		$post_types = $this->get_public_post_types();
		$posts      = get_posts(
			array(
				'post_type'     => $post_types,
				'post_status'   => 'publish',
				'numberposts'   => 300,
				'fields'        => 'ids',
				'no_found_rows' => true,
			)
		);
		if ( ! is_array( $posts ) ) {
			return null;
		}
		foreach ( $posts as $id ) {
			$permalink = get_permalink( (int) $id );
			if ( is_string( $permalink ) && '' !== $permalink && $this->normalize_url( $permalink ) === $normalized_url ) {
				$target = $this->resolve_post( (int) $id );
				if ( is_array( $target ) ) {
					return $target;
				}
			}
		}
		return null;
	}

	private function resolve_post_by_slug( string $slug ): ?array {
		$post_types = $this->get_public_post_types();
		foreach ( $post_types as $post_type ) {
			$post = get_page_by_path( $slug, OBJECT, array( $post_type ) );
			if ( $post instanceof \WP_Post ) {
				$target = $this->content_resolver->resolve_by_id( (int) $post->ID );
				if ( is_array( $target ) ) {
					return $target;
				}
			}
		}
		return null;
	}

	private function resolve_post_by_query( string $slug ): ?array {
		$query = new \WP_Query(
			array(
				'name'           => $slug,
				'post_type'      => $this->get_public_post_types(),
				'post_status'    => 'publish',
				'posts_per_page' => 1,
				'no_found_rows'  => true,
			)
		);
		if ( ! empty( $query->posts ) && $query->posts[0] instanceof \WP_Post ) {
			$target = $this->content_resolver->resolve_by_id( (int) $query->posts[0]->ID );
			wp_reset_postdata();
			if ( is_array( $target ) ) {
				return $target;
			}
		}
		wp_reset_postdata();
		return null;
	}

	private function resolve_woocommerce_from_url( string $normalized_url, string $path, string $slug ): ?array {
		$shop_page_id = absint( get_option( 'woocommerce_shop_page_id', 0 ) );
		if ( $shop_page_id > 0 ) {
			$shop_permalink = get_permalink( $shop_page_id );
			if ( is_string( $shop_permalink ) && '' !== $shop_permalink && $this->normalize_url( $shop_permalink ) === $normalized_url ) {
				$target = $this->content_resolver->resolve_by_id( $shop_page_id );
				if ( is_array( $target ) ) {
					return $target;
				}
			}
		}

		if ( '' === $slug ) {
			$slug = $this->extract_last_slug( $path );
		}
		if ( '' === $slug ) {
			return null;
		}

		$product = get_page_by_path( $slug, OBJECT, array( 'product' ) );
		if ( $product instanceof \WP_Post ) {
			$target = $this->content_resolver->resolve_by_id( (int) $product->ID );
			if ( is_array( $target ) ) {
				return $target;
			}
		}

		return null;
	}

	private function resolution_failed_error( string $original_url, string $normalized_url, string $path, array $strategies_tried ): \WP_Error {
		$this->log_wpresolver(
			'Resolution failed',
			array(
				'originalUrl'     => $original_url,
				'normalizedUrl'   => $normalized_url,
				'pathname'        => $path,
				'strategiesTried' => $strategies_tried,
			)
		);

		return new \WP_Error(
			'TARGET_RESOLUTION_FAILED',
			'Could not resolve target from URL.',
			array(
				'originalUrl'     => $original_url,
				'normalizedUrl'   => $normalized_url,
				'pathname'        => $path,
				'strategiesTried' => $strategies_tried,
				'matchedPostId'   => 0,
				'matchedPostType' => '',
			)
		);
	}

	private function extract_pathname( string $url ): string {
		$parts = wp_parse_url( $url );
		if ( ! is_array( $parts ) ) {
			return '';
		}
		return isset( $parts['path'] ) ? (string) $parts['path'] : '/';
	}

	private function extract_last_slug( string $path ): string {
		$segments = array_values( array_filter( explode( '/', trim( $path, '/' ) ) ) );
		if ( empty( $segments ) ) {
			return '';
		}
		return sanitize_title( (string) end( $segments ) );
	}

	private function log_wpresolver( string $message, array $context = array() ): void {
		\CrawlSage\Shared\Logger::log( 'wpresolver_debug', '[WPResolver] ' . $message, $context, \CrawlSage\Shared\Logger::LEVEL_DEBUG );
	}

	/**
	 * Resolve taxonomy term by slug.
	 *
	 * @param string $slug Term slug.
	 * @param string $taxonomy Taxonomy.
	 * @return array<string,mixed>|\WP_Error
	 */
	private function resolve_taxonomy_by_slug( string $slug, string $taxonomy ) {
		return $this->taxonomy_resolver->resolve_by_slug( $slug, $taxonomy );
	}

	/**
	 * Resolve taxonomy target directly from archive URL.
	 *
	 * @param string $normalized_url URL.
	 * @return array<string,mixed>|null
	 */
	private function resolve_taxonomy_from_url( string $normalized_url ): ?array {
		$parts = wp_parse_url( $normalized_url );
		if ( ! is_array( $parts ) ) {
			return null;
		}

		$path = isset( $parts['path'] ) ? trim( (string) $parts['path'], '/' ) : '';
		if ( '' === $path ) {
			return null;
		}

		$segments = array_values( array_filter( explode( '/', $path ) ) );
		if ( count( $segments ) < 2 ) {
			return null;
		}

		$candidate_slug = sanitize_title( (string) end( $segments ) );
		if ( '' === $candidate_slug ) {
			return null;
		}

		$taxonomies = $this->get_public_taxonomies();
		foreach ( $taxonomies as $taxonomy_name => $tax_obj ) {
			if ( ! $tax_obj instanceof \WP_Taxonomy ) {
				continue;
			}

			$rewrite_slug = '';
			if ( is_array( $tax_obj->rewrite ) && ! empty( $tax_obj->rewrite['slug'] ) ) {
				$rewrite_slug = trim( (string) $tax_obj->rewrite['slug'], '/' );
			}

			if ( '' === $rewrite_slug && in_array( $taxonomy_name, array( 'category', 'post_tag' ), true ) ) {
				$rewrite_slug = 'category' === $taxonomy_name ? 'category' : 'tag';
			}

			if ( '' === $rewrite_slug ) {
				continue;
			}

			$prefix = trim( $rewrite_slug, '/' );
			if ( count( $segments ) < 2 ) {
				continue;
			}

			if ( $segments[0] !== $prefix ) {
				continue;
			}

			$term = get_term_by( 'slug', $candidate_slug, $taxonomy_name );
			if ( $term instanceof \WP_Term ) {
				return array(
					'type'    => 'term',
					'subtype' => sanitize_text_field( (string) $taxonomy_name ),
					'id'      => (int) $term->term_id,
				);
			}
		}

		return null;
	}

	/**
	 * Fetch public post types once per request.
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

	/**
	 * Fetch public taxonomies once per request.
	 *
	 * @return array<string,\WP_Taxonomy>
	 */
	private function get_public_taxonomies(): array {
		if ( null !== $this->public_taxonomies ) {
			return $this->public_taxonomies;
		}

		$taxonomies              = get_taxonomies( array( 'public' => true ), 'objects' );
		$this->public_taxonomies = is_array( $taxonomies ) ? $taxonomies : array();
		return $this->public_taxonomies;
	}

	/**
	 * Resolve author from URL pattern.
	 *
	 * @param string $normalized_url URL.
	 * @return array<string,mixed>|null
	 */
	private function resolve_author_from_url( string $normalized_url ): ?array {
		$parts = wp_parse_url( $normalized_url );
		if ( ! is_array( $parts ) ) {
			return null;
		}

		$path = isset( $parts['path'] ) ? trim( (string) $parts['path'], '/' ) : '';
		if ( '' === $path ) {
			return null;
		}

		$segments = array_values( array_filter( explode( '/', $path ) ) );
		if ( count( $segments ) < 2 || 'author' !== sanitize_key( (string) $segments[0] ) ) {
			return null;
		}

		$slug   = sanitize_title( (string) $segments[1] );
		$target = $this->author_resolver->resolve_author(
			array(
				'type' => 'author',
				'slug' => $slug,
			)
		);

		if ( is_wp_error( $target ) ) {
			return null;
		}

		return $target;
	}

	/**
	 * Try resolving from URL inventory table.
	 *
	 * @param string $url Raw URL.
	 * @param string $normalized_url Normalized URL.
	 * @return array<string,mixed>|null
	 */
	private function resolve_target_from_discovery_table( string $url, string $normalized_url ): ?array {
		global $wpdb;

		$table_name = \CrawlSage\Discovery\URL_Repository::table_name();
		$url_hashes = array_values(
			array_unique(
				array_filter(
					array(
						hash( 'sha256', $normalized_url ),
						hash( 'sha256', esc_url_raw( $url ) ),
						hash( 'sha256', trailingslashit( $normalized_url ) ),
					)
				)
			)
		);

		if ( empty( $url_hashes ) ) {
			return null;
		}

		$placeholders = implode( ',', array_fill( 0, count( $url_hashes ), '%s' ) );
		$row          = $wpdb->get_row(
			$wpdb->prepare(
				"SELECT object_type, object_subtype, object_id FROM {$table_name} WHERE url_hash IN ({$placeholders}) LIMIT 1", // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
				$url_hashes
			),
			ARRAY_A
		);

		if ( ! is_array( $row ) ) {
			return null;
		}

		$object_type = sanitize_text_field( (string) ( $row['object_type'] ?? '' ) );
		$subtype     = sanitize_text_field( (string) ( $row['object_subtype'] ?? '' ) );
		$object_id   = absint( $row['object_id'] ?? 0 );
		if ( $object_id <= 0 ) {
			return null;
		}

		if ( 'post' === $object_type ) {
			$post = get_post( $object_id );
			if ( $post instanceof \WP_Post ) {
				return array(
					'type'    => 'post',
					'subtype' => sanitize_text_field( (string) $post->post_type ),
					'id'      => (int) $post->ID,
				);
			}
		}

		if ( 'term' === $object_type && '' !== $subtype && taxonomy_exists( $subtype ) ) {
			$term = get_term( $object_id, $subtype );
			if ( $term instanceof \WP_Term ) {
				return array(
					'type'    => 'term',
					'subtype' => $subtype,
					'id'      => (int) $term->term_id,
				);
			}
		}

		return null;
	}

	/**
	 * Normalize URL for matching.
	 *
	 * @param string $url URL.
	 * @return string
	 */
	private function normalize_url( string $url ): string {
		$raw = trim( urldecode( html_entity_decode( (string) $url ) ) );
		if ( '' === $raw ) {
			return '';
		}

		$parts = wp_parse_url( $raw );
		if ( ! is_array( $parts ) ) {
			return '';
		}

		$scheme = isset( $parts['scheme'] ) ? strtolower( (string) $parts['scheme'] ) : '';
		$host   = isset( $parts['host'] ) ? strtolower( (string) $parts['host'] ) : '';
		$path   = isset( $parts['path'] ) ? (string) $parts['path'] : '/';
		$port   = isset( $parts['port'] ) ? ':' . absint( $parts['port'] ) : '';

		$home_parts = wp_parse_url( home_url( '/' ) );
		if ( is_array( $home_parts ) ) {
			$home_scheme = isset( $home_parts['scheme'] ) ? strtolower( (string) $home_parts['scheme'] ) : 'https';
			$home_host   = isset( $home_parts['host'] ) ? strtolower( (string) $home_parts['host'] ) : '';
			if ( '' === $scheme ) {
				$scheme = $home_scheme;
			}
			if ( '' === $host ) {
				$host = $home_host;
			}
			$raw_host_no_www  = preg_replace( '/^www\./i', '', $host );
			$home_host_no_www = preg_replace( '/^www\./i', '', $home_host );
			if ( '' !== $home_host_no_www && $raw_host_no_www === $home_host_no_www ) {
				$host = $home_host;
			}
		}

		if ( '' === $scheme || '' === $host ) {
			return '';
		}

		if ( '/' !== $path ) {
			$path = untrailingslashit( $path );
		}
		if ( '' === $path ) {
			$path = '/';
		}

		return $scheme . '://' . $host . $port . $path;
	}
}
