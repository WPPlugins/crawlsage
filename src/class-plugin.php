<?php
/**
 * Main plugin orchestration class.
 *
 * @package CrawlSage
 */

namespace CrawlSage;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * CrawlSage plugin component.
 */
class Plugin {


	/**
	 * Singleton instance.
	 *
	 * @var self|null
	 */
	private static ?self $instance = null;

	/**
	 * Admin handler.
	 *
	 * @var \CrawlSage\Admin\Admin
	 */
	private \CrawlSage\Admin\Admin $admin;

	/**
	 * REST controller.
	 *
	 * @var \CrawlSage\API\REST_Controller
	 */
	private \CrawlSage\API\REST_Controller $rest_controller;
	/**
	 * Discovery scheduler.
	 *
	 * @var \CrawlSage\Discovery\Discovery_Scheduler
	 */
	private \CrawlSage\Discovery\Discovery_Scheduler $discovery_scheduler;

	/**
	 * Automation hooks.
	 *
	 * @var \CrawlSage\Audit\Automation_Hooks
	 */
	private \CrawlSage\Audit\Automation_Hooks $automation_hooks;

	/**
	 * Native WordPress extensions.
	 *
	 * @var \CrawlSage\Admin\Native_Actions
	 */
	private \CrawlSage\Admin\Native_Actions $native_actions;

	/**
	 * Private constructor.
	 */
	private function __construct() {
		$this->admin               = new \CrawlSage\Admin\Admin();
		$this->rest_controller     = new \CrawlSage\API\REST_Controller();
		$this->discovery_scheduler = new \CrawlSage\Discovery\Discovery_Scheduler();
		$this->automation_hooks    = new \CrawlSage\Audit\Automation_Hooks();
		$this->native_actions      = new \CrawlSage\Admin\Native_Actions();
	}

	/**
	 * Get singleton instance.
	 *
	 * @return self
	 */
	public static function instance(): self {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}

		return self::$instance;
	}

	/**
	 * Register plugin hooks.
	 *
	 * @return void
	 */
	public function run(): void {
		add_action( 'plugins_loaded', array( $this, 'maybe_upgrade' ) );
		add_action( 'crawlsage_cleanup_logs', array( '\CrawlSage\Shared\Logger', 'cleanup_retention' ) );
		add_action( 'rest_api_init', array( $this->rest_controller, 'register_routes' ) );
		add_filter( 'rest_pre_dispatch', array( $this, 'refresh_jwt_before_rest_request' ), 10, 3 );
		add_filter( 'pre_get_document_title', array( $this, 'filter_native_document_title' ), 999999 );
		add_filter( 'rank_math/frontend/title', array( $this, 'filter_native_document_title' ), 999999 );
		add_filter( 'rank_math/paper/title', array( $this, 'filter_native_document_title' ), 999999 );
		add_filter( 'wpseo_title', array( $this, 'filter_native_document_title' ), 999999 );

		add_filter( 'rank_math/frontend/description', array( $this, 'filter_rank_math_meta_description' ), 999 );
		add_filter( 'rank_math/paper/description', array( $this, 'filter_rank_math_meta_description' ), 999 );
		add_filter( 'wpseo_metadesc', array( $this, 'filter_yoast_meta_description' ), 999 );

		add_action( 'wp_head', array( $this, 'render_native_meta_description' ), 1 );
		add_action( 'wp_head', array( $this, 'render_native_focus_keyword' ), 1 );
		add_action( 'wp_head', array( $this, 'inject_schema_markup' ) );
		add_filter( 'the_content', array( $this, 'filter_content_image_alts' ), 999 );
		add_filter( 'wp_get_attachment_image_attributes', array( $this, 'filter_attachment_image_attributes' ), 10, 2 );

		if ( is_admin() ) {
			add_action( 'admin_menu', array( $this->admin, 'register_menu' ) );
			add_action( 'admin_init', array( $this->admin, 'register_settings' ) );
			add_action( 'admin_init', array( $this->admin, 'handle_disconnect' ) );
			add_action( 'admin_init', array( $this->admin, 'handle_legacy_redirects' ) );
			add_action( 'admin_head', array( $this->admin, 'render_favicon' ) );
			add_action( 'admin_init', array( $this->admin, 'maybe_refresh_jwt' ) );
			add_action( 'admin_init', array( $this->admin, 'maybe_redirect_onboarding' ) );
			add_action( 'admin_notices', array( $this->admin, 'render_admin_notices' ) );
			add_action( 'admin_enqueue_scripts', array( $this->admin, 'enqueue_assets' ) );
			add_action( 'wp_ajax_crawlsage_disconnect_site', array( $this->admin, 'ajax_disconnect_site' ) );
			add_action( 'wp_ajax_crawlsage_discover_urls', array( $this->admin, 'ajax_discover_urls' ) );
			add_action( 'wp_ajax_crawlsage_rollback_fix', array( $this->admin, 'ajax_rollback_fix' ) );
			add_action( 'wp_ajax_crawlsage_media_alt_gen', array( $this->admin, 'ajax_media_alt_gen' ) );
			add_action( 'wp_ajax_crawlsage_export_logs', array( $this->admin, 'ajax_export_logs' ) );
			add_action( 'admin_footer', array( $this->admin, 'render_admin_footer_widgets' ) );
			add_filter( 'admin_footer_text', array( $this->admin, 'filter_admin_footer_text' ) );
			add_filter( 'update_footer', array( $this->admin, 'filter_update_footer' ) );
			$this->native_actions->register_hooks();
		}

		$this->discovery_scheduler->register_hooks();
		$this->automation_hooks->register_hooks();
	}

	/**
	 * Refresh an expiring CrawlSage access token before the plugin's own REST
	 * routes run. admin_init does not fire for REST requests, and dashboard
	 * actions (start audit, deploy, rollback) call the CrawlSage API from there.
	 * Runs after REST authentication, so the current user is known; the refresh
	 * itself is admin-only, locked and backed off.
	 *
	 * @param mixed            $result  Response to replace the requested version with.
	 * @param \WP_REST_Server  $server  Server instance.
	 * @param \WP_REST_Request $request Request used to generate the response.
	 * @return mixed
	 */
	public function refresh_jwt_before_rest_request( $result, $server, $request ) {
		if ( null === $result && $request instanceof \WP_REST_Request && 0 === strpos( (string) $request->get_route(), '/crawlsage/v1/' ) ) {
			$this->admin->maybe_refresh_jwt();
		}
		return $result;
	}

	/**
	 * Filter Rank Math frontend description output.
	 *
	 * @param string $desc Current description.
	 * @return string
	 */
	public function filter_rank_math_meta_description( $desc = '' ): string {
		$cs_desc = $this->get_native_metadata_value( '_crawlsage_meta_description' );
		return '' !== $cs_desc ? $cs_desc : (string) $desc;
	}

	/**
	 * Filter Yoast SEO frontend description output.
	 *
	 * @param string $desc Current description.
	 * @return string
	 */
	public function filter_yoast_meta_description( $desc = '' ): string {
		$cs_desc = $this->get_native_metadata_value( '_crawlsage_meta_description' );
		return '' !== $cs_desc ? $cs_desc : (string) $desc;
	}

	/**
	 * Render CrawlSage's native SEO title when no supported SEO plugin is active.
	 *
	 * @param string $title Current document title.
	 * @return string
	 */
	public function filter_native_document_title( string $title ): string {
		if ( is_admin() ) {
			return $title;
		}

		$native_title = $this->get_native_metadata_value( '_crawlsage_meta_title' );
		if ( '' !== $native_title ) {
			if ( false !== strpos( $native_title, '%' ) && class_exists( '\RankMath\Helper' ) && method_exists( '\RankMath\Helper', 'replace_vars' ) ) {
				$native_title = \RankMath\Helper::replace_vars( $native_title );
			}
			return $native_title;
		}
		return $title;
	}

	/**
	 * Output CrawlSage's native meta description on the front end.
	 *
	 * @return void
	 */
	public function render_native_meta_description(): void {
		// Yoast and Rank Math print the description themselves; the
		// wpseo_metadesc / rank_math description filters pass ours through.
		if ( ! $this->native_metadata_is_active() ) {
			return;
		}

		static $rendered = false;
		if ( $rendered ) {
			return;
		}

		$description = $this->get_native_metadata_value( '_crawlsage_meta_description' );
		if ( '' !== $description ) {
			$rendered = true;
			echo "\n" . '<meta name="description" content="' . esc_attr( $description ) . '">' . "\n";
		}
	}

	/**
	 * Output CrawlSage's native focus keyword meta tag on the front end.
	 *
	 * @return void
	 */
	public function render_native_focus_keyword(): void {
		if ( ! $this->native_metadata_is_active() ) {
			return;
		}

		$keyword = $this->get_native_metadata_value( '_crawlsage_focus_keyword' );
		if ( '' !== $keyword ) {
			echo "\n" . '<meta name="keywords" content="' . esc_attr( $keyword ) . '">' . "\n";
		}
	}

	/**
	 * Whether CrawlSage should provide native title and description output.
	 *
	 * @return bool
	 */
	private function native_metadata_is_active(): bool {
		if ( is_admin() ) {
			return false;
		}

		return ! defined( 'RANK_MATH_VERSION' )
			&& ! class_exists( 'RankMath' )
			&& ! defined( 'WPSEO_VERSION' )
			&& ! class_exists( 'WPSEO_Options' );
	}

	/**
	 * Read native metadata for the current post, term, author archive, or front page.
	 *
	 * @param string $key Metadata key.
	 * @return string
	 */
	private function get_native_metadata_value( string $key ): string {
		$value     = '';
		$short_key = str_replace( '_crawlsage_', '', $key );

		// Check front page / homepage metadata first if on home or front page.
		if ( is_front_page() || is_home() ) {
			// 1. Check front page post meta if static front page is configured
			$page_on_front_id = (int) get_option( 'page_on_front' );
			if ( $page_on_front_id > 0 ) {
				if ( '_crawlsage_meta_description' === $key ) {
					$v1 = (string) get_post_meta( $page_on_front_id, '_crawlsage_meta_description', true );
					if ( '' !== $v1 ) {
						return trim( wp_strip_all_tags( $v1 ) );
					}
					$v2 = (string) get_post_meta( $page_on_front_id, 'rank_math_description', true );
					if ( '' !== $v2 ) {
						return trim( wp_strip_all_tags( $v2 ) );
					}
					$v3 = (string) get_post_meta( $page_on_front_id, '_yoast_wpseo_metadesc', true );
					if ( '' !== $v3 ) {
						return trim( wp_strip_all_tags( $v3 ) );
					}
				} elseif ( '_crawlsage_meta_title' === $key ) {
					$v1 = (string) get_post_meta( $page_on_front_id, '_crawlsage_meta_title', true );
					if ( '' !== $v1 ) {
						return trim( wp_strip_all_tags( $v1 ) );
					}
					$v2 = (string) get_post_meta( $page_on_front_id, 'rank_math_title', true );
					if ( '' !== $v2 ) {
						return trim( wp_strip_all_tags( $v2 ) );
					}
					$v3 = (string) get_post_meta( $page_on_front_id, '_yoast_wpseo_title', true );
					if ( '' !== $v3 ) {
						return trim( wp_strip_all_tags( $v3 ) );
					}
				}
			}

			// 2. Check direct CrawlSage homepage options
			$value = (string) get_option( '_crawlsage_homepage_' . $short_key, '' );
			if ( empty( $value ) ) {
				$value = (string) get_option( 'crawlsage_homepage_' . $short_key, '' );
			}
			if ( empty( $value ) ) {
				$value = (string) get_option( '_crawlsage_' . $short_key, '' );
			}
			if ( empty( $value ) ) {
				$value = (string) get_option( 'crawlsage_' . $short_key, '' );
			}

			// 3. Check Rank Math / Yoast homepage options
			if ( empty( $value ) ) {
				$rm_options = get_option( 'rank-math-options-titles', array() );
				$rm_key     = '_crawlsage_meta_title' === $key ? 'homepage_title' : ( '_crawlsage_meta_description' === $key ? 'homepage_description' : '' );
				if ( '' !== $rm_key && ! empty( $rm_options[ $rm_key ] ) ) {
					$value = (string) $rm_options[ $rm_key ];
				}
			}
			if ( empty( $value ) ) {
				$yoast_options = get_option( 'wpseo_titles', array() );
				$yoast_key     = '_crawlsage_meta_title' === $key ? 'title-home-wpseo' : ( '_crawlsage_meta_description' === $key ? 'metadesc-home-wpseo' : '' );
				if ( '' !== $yoast_key && ! empty( $yoast_options[ $yoast_key ] ) ) {
					$value = (string) $yoast_options[ $yoast_key ];
				}
			}

			if ( ! empty( $value ) ) {
				if ( false !== strpos( $value, '%' ) && class_exists( '\RankMath\Helper' ) && method_exists( '\RankMath\Helper', 'replace_vars' ) ) {
					$value = \RankMath\Helper::replace_vars( $value );
				}
				return is_string( $value ) ? trim( wp_strip_all_tags( $value ) ) : '';
			}
		}

		// Single post / page / taxonomy / author fallback.
		$post_id = get_queried_object_id();
		if ( ! $post_id && is_singular() ) {
			$post_id = get_the_ID();
		}

		if ( $post_id > 0 ) {
			$value = (string) get_post_meta( $post_id, $key, true );
			if ( empty( $value ) && '_crawlsage_meta_title' === $key ) {
				$value = (string) get_post_meta( $post_id, 'rank_math_title', true );
			} elseif ( empty( $value ) && '_crawlsage_meta_description' === $key ) {
				$value = (string) get_post_meta( $post_id, 'rank_math_description', true );
			}
		}

		$object = get_queried_object();
		if ( empty( $value ) && $object instanceof \WP_Term ) {
			$value = (string) get_term_meta( $object->term_id, $key, true );
		} elseif ( empty( $value ) && $object instanceof \WP_User ) {
			$value = (string) get_user_meta( $object->ID, $key, true );
		}

		if ( '' !== $value && false !== strpos( $value, '%' ) && class_exists( '\RankMath\Helper' ) && method_exists( '\RankMath\Helper', 'replace_vars' ) ) {
			$value = \RankMath\Helper::replace_vars( $value );
		}

		return is_string( $value ) ? trim( wp_strip_all_tags( $value ) ) : '';
	}

	/**
	 * Inject deployed schema markup in wp_head.
	 *
	 * @return void
	 */
	public function inject_schema_markup(): void {
		$post_id = get_queried_object_id();
		if ( ! $post_id ) {
			$post_id = get_the_ID();
		}
		if ( ! $post_id && isset( $GLOBALS['post']->ID ) ) {
			$post_id = (int) $GLOBALS['post']->ID;
		}

		if ( $post_id > 0 ) {
			$schema     = get_post_meta( $post_id, '_crawlsage_schema_markup', true );
			$normalized = \CrawlSage\Shared\JSON_LD_Validator::normalize( $schema );
			if ( ! is_wp_error( $normalized ) && '' !== $normalized ) {
				echo "\n<!-- CrawlSage AI Schema Markup -->\n";
				// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- JSON_LD_Validator encodes with JSON_HEX_TAG, JSON_HEX_AMP, JSON_HEX_APOS, and JSON_HEX_QUOT for script context.
				echo '<script type="application/ld+json">' . $normalized . "</script>\n";
			}
		}
	}

	/**
	 * Filter post content on frontend to dynamically ensure <img> tags output updated attachment alt text.
	 *
	 * @param string $content Post content HTML.
	 * @return string Filtered content HTML.
	 */
	public function filter_content_image_alts( string $content ): string {
		if ( empty( $content ) || false === strpos( $content, '<img' ) ) {
			return $content;
		}

		return (string) preg_replace_callback(
			'/<img\s+[^>]*>/i',
			function ( array $matches ): string {
				$img_html = $matches[0];

				// Extract attachment ID from class="... wp-image-{ID} ...".
				$attachment_id = 0;
				if ( preg_match( '/wp-image-(\d+)/i', $img_html, $class_match ) ) {
					$attachment_id = (int) $class_match[1];
				}

				// Fallback: If no wp-image-ID class, try extracting src URL and mapping to attachment ID.
				if ( ! $attachment_id && preg_match( '/src=["\']([^"\']+)["\']/i', $img_html, $src_match ) ) {
					$src_url = $src_match[1];
					if ( function_exists( 'attachment_url_to_postid' ) ) {
						$attachment_id = attachment_url_to_postid( $src_url );
					}
				}

				if ( $attachment_id > 0 ) {
					$alt_text = get_post_meta( $attachment_id, '_wp_attachment_image_alt', true );
					if ( is_string( $alt_text ) && '' !== $alt_text ) {
						$escaped_alt = esc_attr( $alt_text );
						if ( preg_match( '/alt=["\'][^"\']*["\']/i', $img_html ) ) {
							$img_html = preg_replace( '/alt=["\'][^"\']*["\']/i', 'alt="' . $escaped_alt . '"', $img_html );
						} else {
							$img_html = preg_replace( '/<img\s+/i', '<img alt="' . $escaped_alt . '" ', $img_html );
						}
					}
				}

				return $img_html;
			},
			$content
		);
	}

	/**
	 * Filter attachment image attributes to ensure updated alt text is used.
	 *
	 * @param array<string,string> $attr       Attributes.
	 * @param \WP_Post             $attachment Attachment post.
	 * @return array<string,string> Filtered attributes.
	 */
	public function filter_attachment_image_attributes( array $attr, \WP_Post $attachment ): array {
		if ( isset( $attachment->ID ) ) {
			$alt = get_post_meta( $attachment->ID, '_wp_attachment_image_alt', true );
			if ( is_string( $alt ) && '' !== $alt ) {
				$attr['alt'] = $alt;
			}
		}
		return $attr;
	}

	/**
	 * Sync stored plugin version.
	 *
	 * @return void
	 */
	public function maybe_upgrade(): void {
		$stored_version = (string) get_option( 'crawlsage_connector_version', '' );
		$stored_schema  = (string) get_option( 'crawlsage_db_schema_version', '' );

		if (
			'' !== $stored_version
			&& version_compare( $stored_version, CRAWLSAGE_VERSION, '>=' )
			&& version_compare( $stored_schema, \CrawlSage\Audit\Audit_Repository::SCHEMA_VERSION, '>=' )
			&& \CrawlSage\Audit\Audit_Repository::recommendations_schema_is_current()
		) {
			return;
		}

		$lock_name = 'crawlsage_schema_migration_lock';
		$token     = wp_generate_uuid4();
		$lock      = get_option( $lock_name, array() );
		$now       = time();

		if ( is_array( $lock ) && ! empty( $lock['expires_at'] ) && (int) $lock['expires_at'] <= $now ) {
			delete_option( $lock_name );
			$lock = array();
		}
		if ( is_array( $lock ) && ! empty( $lock['token'] ) ) {
			return;
		}
		if ( ! add_option(
			$lock_name,
			array(
				'token'      => $token,
				'expires_at' => $now + 300,
			),
			'',
			'no'
		) ) {
			return;
		}

		$completed = false;
		try {
			\CrawlSage\Shared\Token_Vault::ensure_non_autoloaded_options();
			\CrawlSage\Discovery\URL_Repository::create_table();
			\CrawlSage\Deployment\Fix_Repository::create_table();
			\CrawlSage\Discovery\Discovery_Repository::create_table();
			\CrawlSage\Audit\Audit_Repository::create_table();
			if ( ! \CrawlSage\Audit\Audit_Repository::ensure_recommendations_schema() ) {
				\CrawlSage\Shared\Logger::log( 'schema_migration_warning', 'Recommendations schema repair returned false.' );
			}
			update_option( 'crawlsage_db_schema_version', \CrawlSage\Audit\Audit_Repository::SCHEMA_VERSION );
			update_option( 'crawlsage_connector_version', CRAWLSAGE_VERSION );
			$completed = true;
		} catch ( \Throwable $error ) {
			\CrawlSage\Shared\Logger::log( 'schema_migration_failed', $error->getMessage() );
		} finally {
			$current_lock = get_option( $lock_name, array() );
			if ( is_array( $current_lock ) && hash_equals( (string) ( $current_lock['token'] ?? '' ), $token ) ) {
				delete_option( $lock_name );
			}
		}

		if ( ! $completed ) {
			return;
		}
	}
}
