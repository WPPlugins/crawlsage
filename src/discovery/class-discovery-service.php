<?php
/**
 * Website discovery scan service.
 */

namespace CrawlSage\Discovery;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// phpcs:ignoreFile WordPress.DB.DirectDatabaseQuery.DirectQuery
// phpcs:ignoreFile WordPress.DB.DirectDatabaseQuery.NoCaching

class Discovery_Service {

	/**
	 * Repository instance.
	 *
	 * @var \CrawlSage\Discovery\Discovery_Repository
	 */
	private \CrawlSage\Discovery\Discovery_Repository $repo;

	/**
	 * Constructor.
	 */
	public function __construct() {
		$this->repo = new \CrawlSage\Discovery\Discovery_Repository();
	}

	/**
	 * Run website discovery count scan.
	 *
	 * @return int Total discovered content objects.
	 */
	public function run_discovery(): int {
		$cache = new \CrawlSage\Discovery\Discovery_Cache();
		$cache->invalidate();

		\CrawlSage\Shared\Logger::log( 'discovery_started', 'Initiating website content discovery scan...' );

		$discovered_counts = array();
		$total_objects     = 0;

		// 1. Discover Homepage
		$discovered_counts['homepage'] = array(
			'label' => __( 'Homepage', 'crawlsage' ),
			'count' => 1,
		);

		// 2. Discover Posts
		$post_counts = wp_count_posts( 'post' );
		$post_pub    = (int) ( $post_counts->publish ?? 0 );
		if ( $post_pub > 0 ) {
			$discovered_counts['post'] = array(
				'label' => __( 'Posts', 'crawlsage' ),
				'count' => $post_pub,
			);
		}

		// 3. Discover Pages
		$page_counts = wp_count_posts( 'page' );
		$page_pub    = (int) ( $page_counts->publish ?? 0 );
		if ( $page_pub > 0 ) {
			$discovered_counts['page'] = array(
				'label' => __( 'Pages', 'crawlsage' ),
				'count' => $page_pub,
			);
		}

		// 4. Discover Products (if WooCommerce is active and products exist)
		if ( post_type_exists( 'product' ) || class_exists( 'WooCommerce' ) || function_exists( 'WC' ) ) {
			$product_counts = wp_count_posts( 'product' );
			$product_pub    = (int) ( $product_counts->publish ?? 0 );
			if ( $product_pub > 0 ) {
				$discovered_counts['product'] = array(
					'label' => __( 'Products', 'crawlsage' ),
					'count' => $product_pub,
				);
			}
		}

		// 5. Discover Media (Images)
		global $wpdb;
		$attachment_count = (int) $wpdb->get_var(
			"SELECT COUNT(ID) FROM {$wpdb->posts} WHERE post_type = 'attachment' AND post_mime_type LIKE 'image/%'"
		);
		if ( $attachment_count > 0 ) {
			$discovered_counts['attachment'] = array(
				'label' => __( 'Images', 'crawlsage' ),
				'count' => $attachment_count,
			);
		}

		// 6. Discover Categories
		$category_count = (int) wp_count_terms(
			array(
				'taxonomy'   => 'category',
				'hide_empty' => false,
			)
		);
		if ( ! is_wp_error( $category_count ) && $category_count > 0 ) {
			$discovered_counts['category'] = array(
				'label' => __( 'Categories', 'crawlsage' ),
				'count' => $category_count,
			);
		}

		// 7. Discover Tags
		$tag_count = (int) wp_count_terms(
			array(
				'taxonomy'   => 'post_tag',
				'hide_empty' => false,
			)
		);
		if ( ! is_wp_error( $tag_count ) && $tag_count > 0 ) {
			$discovered_counts['tag'] = array(
				'label' => __( 'Tags', 'crawlsage' ),
				'count' => $tag_count,
			);
		}

		// 8. Discover public authors with published content.
		$authors      = get_users(
			array(
				'capability' => 'edit_posts',
				'fields'     => 'ID',
				'number'     => -1,
			)
		);
		$author_count = is_array( $authors ) ? count( $authors ) : 0;
		if ( $author_count > 0 ) {
			$discovered_counts['author'] = array(
				'label' => __( 'Authors', 'crawlsage' ),
				'count' => $author_count,
			);
		}

		// 9. Discover Dynamic Public Custom Post Types (excluding builtin & product)
		$cpts = get_post_types(
			array(
				'public'   => true,
				'_builtin' => false,
			),
			'objects'
		);

		foreach ( $cpts as $cpt_slug => $cpt_obj ) {
			if ( 'product' === $cpt_slug ) {
				continue;
			}

			$cpt_counts = wp_count_posts( $cpt_slug );
			$cpt_pub    = (int) ( $cpt_counts->publish ?? 0 );
			if ( $cpt_pub > 0 ) {
				$discovered_counts[ 'cpt_' . $cpt_slug ] = array(
					'label' => $cpt_obj->labels->name ?? ucfirst( $cpt_slug ),
					'count' => $cpt_pub,
				);
			}
		}

		// 10. Discover Dynamic Public Custom Taxonomies
		$taxonomies = get_taxonomies(
			array(
				'public'   => true,
				'_builtin' => false,
			),
			'objects'
		);

		foreach ( $taxonomies as $tax_slug => $tax_obj ) {
			$term_count = (int) wp_count_terms(
				array(
					'taxonomy'   => $tax_slug,
					'hide_empty' => false,
				)
			);
			if ( ! is_wp_error( $term_count ) && $term_count > 0 ) {
				$discovered_counts[ 'tax_' . $tax_slug ] = array(
					'label' => $tax_obj->labels->name ?? ucfirst( $tax_slug ),
					'count' => $term_count,
				);
			}
		}

		// Save discovered non-zero types to database cache
		foreach ( $discovered_counts as $type => $item ) {
			$count = (int) $item['count'];
			$label = (string) $item['label'];

			$this->repo->save_cache(
				$type,
				$count,
				array(
					'scanned_at' => current_time( 'mysql', true ),
					'label'      => $label,
				)
			);
			$total_objects += $count;
		}

		// Update last discovery timestamp
		update_option( 'crawlsage_last_url_discovery_at', current_time( 'mysql', true ) );
		update_option( 'crawlsage_discovery_schema_version', 2 );

		\CrawlSage\Shared\Logger::log(
			'url_discovery_completed',
			sprintf( 'Discovery scan completed. %d content items found across %d categories.', $total_objects, count( $discovered_counts ) ),
			array(
				'total_objects' => $total_objects,
				'categories'    => array_keys( $discovered_counts ),
			)
		);

		return $total_objects;
	}
}
