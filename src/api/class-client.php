<?php
/**
 * CrawlSage API HTTP client.
 *
 * @package CrawlSage
 */

namespace CrawlSage\API;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * CrawlSage client component.
 */
class Client {
	/**
	 * Default production API base URL.
	 */
	public const DEFAULT_API_BASE_URL = \CrawlSage\Shared\Environment::URL_PRODUCTION;

	/**
	 * Default production dashboard URL.
	 */
	public const DEFAULT_APP_BASE_URL = \CrawlSage\Shared\Environment::APP_PRODUCTION;

	/**
	 * Local development Dashboard App URL.
	 */
	public const LOCAL_APP_BASE_URL = \CrawlSage\Shared\Environment::APP_LOCAL;

	/**
	 * Local development API URL.
	 */
	public const LOCAL_API_BASE_URL = \CrawlSage\Shared\Environment::URL_LOCAL;

	/**
	 * Resolve Dashboard App base URL.
	 *
	 * @return string
	 */
	public static function get_app_base_url(): string {
		return \CrawlSage\Shared\Environment::get_app_base_url();
	}

	/**
	 * Build full API endpoint from path, handling /api/v1 prefix gracefully.
	 *
	 * @param string $path Relative path.
	 * @return string Full URL.
	 */
	public static function build_endpoint( string $path ): string {
		$base = rtrim( self::get_api_base_url(), '/' );

		// Ensure base ends with /api/v1 if not present.
		if ( ! preg_match( '#/api/v1$#i', $base ) ) {
			$base .= '/api/v1';
		}

		$clean_path = '/' . ltrim( $path, '/' );
		if ( 0 === strpos( strtolower( $clean_path ), '/api/v1/' ) ) {
			$clean_path = substr( $clean_path, 7 );
		} elseif ( '/api/v1' === strtolower( $clean_path ) ) {
			$clean_path = '';
		}

		return $base . $clean_path;
	}

	/**
	 * Resolve API base URL.
	 *
	 * @return string
	 */
	public static function get_api_base_url(): string {
		return \CrawlSage\Shared\Environment::get_api_base_url();
	}

	/**
	 * Whether WordPress is explicitly running in a local/development environment.
	 *
	 * @return bool
	 */
	public static function is_local_environment(): bool {
		return \CrawlSage\Shared\Environment::is_local();
	}

	/**
	 * Compare normalized URLs without making trailing slashes significant.
	 *
	 * @param string $left Left URL.
	 * @param string $right Right URL.
	 * @return bool
	 */
	private static function urls_match( string $left, string $right ): bool {
		return rtrim( strtolower( $left ), '/' ) === rtrim( strtolower( $right ), '/' );
	}

	/**
	 * Redeem a short-lived OAuth authorization code server-to-server.
	 *
	 * The browser never receives or submits the resulting credentials.
	 *
	 * @param string $code Authorization code.
	 * @param string $state Server-issued state binding.
	 * @param string $site_url WordPress site URL.
	 * @param string $site_id Expected CrawlSage site ID.
	 * @return array|\WP_Error
	 */
	public function exchange_oauth_code( string $code, string $state, string $site_url, string $site_id = '' ) {
		if ( '' === $code || strlen( $code ) > 512 || preg_match( '/[\x00-\x1F\x7F\s]/', $code ) || '' === $state || strlen( $state ) > 512 ) {
			return new \WP_Error( 'crawlsage_invalid_oauth_code', __( 'Invalid authorization code.', 'crawlsage' ) );
		}

		$api_base_url = self::get_api_base_url();
		$endpoint     = self::build_endpoint( '/auth/wordpress/exchange' );
		\CrawlSage\Shared\Logger::log(
			'oauth_exchange_started',
			'Starting server-to-server authorization exchange.',
			array(
				'endpoint'        => $endpoint,
				'has_code'        => '' !== $code,
				'has_state'       => '' !== $state,
				'site_id_present' => '' !== $site_id,
			)
		);
		if ( ! $this->is_valid_api_base_url( $api_base_url ) ) {
			return new \WP_Error( 'crawlsage_invalid_api_base_url', __( 'Invalid CrawlSage API Base URL.', 'crawlsage' ) );
		}

		$response = wp_remote_post(
			$endpoint,
			array(
				'timeout'             => 20,
				'redirection'         => 0,
				'limit_response_size' => 262144,
				'headers'             => array( 'Content-Type' => 'application/json' ),
				'body'                => wp_json_encode(
					array(
						'authorization_code' => $code,
						'state'              => $state,
						'site_url'           => esc_url_raw( $site_url ),
						'site_id'            => sanitize_text_field( $site_id ),
						'plugin_version'     => CRAWLSAGE_VERSION,
					)
				),
			)
		);

		if ( is_wp_error( $response ) ) {
			\CrawlSage\Shared\Logger::log( 'oauth_exchange_failed', 'Authorization exchange HTTP request failed.', array( 'error_code' => $response->get_error_code() ), \CrawlSage\Shared\Logger::LEVEL_ERROR );
			return new \WP_Error( 'crawlsage_oauth_exchange_failed', __( 'CrawlSage authorization exchange failed.', 'crawlsage' ) );
		}

		$raw_body = (string) wp_remote_retrieve_body( $response );
		if ( strlen( $raw_body ) > 262144 ) {
			return new \WP_Error( 'crawlsage_oauth_exchange_failed', __( 'CrawlSage returned an oversized authorization response.', 'crawlsage' ) );
		}
		$body = json_decode( $raw_body, true );
		if ( ! is_array( $body ) || JSON_ERROR_NONE !== json_last_error() ) {
			return new \WP_Error( 'crawlsage_oauth_exchange_failed', __( 'CrawlSage returned an invalid authorization response.', 'crawlsage' ) );
		}

		$status = (int) wp_remote_retrieve_response_code( $response );
		\CrawlSage\Shared\Logger::log(
			'oauth_exchange_response',
			'Authorization exchange response received.',
			array(
				'status'     => $status,
				'body_bytes' => strlen( $raw_body ),
			)
		);
		if ( $status < 200 || $status >= 300 ) {
			return new \WP_Error( 'crawlsage_oauth_exchange_failed', __( 'CrawlSage rejected the authorization exchange.', 'crawlsage' ) );
		}

		$data    = is_array( $body['data'] ?? null ) ? $body['data'] : $body;
		$jwt     = sanitize_text_field( (string) ( $data['jwt_token'] ?? $data['access_token'] ?? '' ) );
		$refresh = sanitize_text_field( (string) ( $data['refresh_token'] ?? '' ) );
		if ( '' === $jwt || '' === $refresh ) {
			return new \WP_Error( 'crawlsage_oauth_exchange_failed', __( 'CrawlSage returned incomplete authorization credentials.', 'crawlsage' ) );
		}

		return array(
			'jwt_token'          => $jwt,
			'refresh_token'      => $refresh,
			'expires_in'         => max( 60, min( DAY_IN_SECONDS, absint( $data['expires_in'] ?? 3600 ) ) ),
			'site_id'            => sanitize_text_field( (string) ( $data['site_id'] ?? $data['siteId'] ?? '' ) ),
			'email'              => sanitize_email( (string) ( $data['email'] ?? '' ) ),
			'credits'            => max( 0, absint( $data['credits'] ?? 0 ) ),
			'plan'               => sanitize_text_field( (string) ( $data['plan'] ?? '' ) ),
			'issuer'             => sanitize_text_field( (string) ( $data['issuer'] ?? '' ) ),
			'audience'           => $data['audience'] ?? '',
			'signature_verified' => ! empty( $data['signature_verified'] ),
			'hmac_secret'        => sanitize_text_field( (string) ( $data['hmac_secret'] ?? '' ) ),
		);
	}

	/**
	 * Fetch live credit balance from CrawlSage backend.
	 *
	 * @return int|null Credit balance or null on error.
	 */
	public function fetch_credits(): ?int {
		$site_id   = (string) get_option( 'crawlsage_site_id', '' );
		$jwt_token = \CrawlSage\Shared\Token_Vault::get_jwt_token();
		$endpoint  = self::build_endpoint( '/wordpress/plugin/credits' );
		if ( '' === $jwt_token ) {
			return null;
		}

		$response = wp_remote_post(
			$endpoint,
			array(
				'timeout' => 10,
				'headers' => array(
					'Content-Type'        => 'application/json',
					'X-CrawlSage-Site-Id' => $site_id,
					'Authorization'       => 'Bearer ' . $jwt_token,
				),
				'body'    => wp_json_encode(
					array(
						'site_id' => $site_id,
					)
				),
			)
		);

		if ( is_wp_error( $response ) ) {
			return null;
		}

		$status_code = (int) wp_remote_retrieve_response_code( $response );
		if ( $status_code < 200 || $status_code >= 300 ) {
			return null;
		}

		$body = json_decode( (string) wp_remote_retrieve_body( $response ), true );
		if ( isset( $body['credits'] ) ) {
			$credits = max( 0, (int) $body['credits'] );
			update_option( 'crawlsage_credits', $credits );
			update_option( 'crawlsage_credits_last_synced_at', time() );
			return $credits;
		}

		return null;
	}

	/**
	 * Fetch the live wallet balance and available top-up packs.
	 *
	 * @return array|null Billing payload or null on error.
	 */
	public function fetch_billing(): ?array {
		$site_id   = (string) get_option( 'crawlsage_site_id', '' );
		$jwt_token = \CrawlSage\Shared\Token_Vault::get_jwt_token();
		$endpoint  = self::build_endpoint( '/wordpress/plugin/billing' );
		if ( '' === $jwt_token ) {
			return null;
		}

		$response = wp_remote_post(
			$endpoint,
			array(
				'timeout' => 10,
				'headers' => array(
					'Content-Type'        => 'application/json',
					'X-CrawlSage-Site-Id' => $site_id,
					'Authorization'       => 'Bearer ' . $jwt_token,
				),
				'body'    => wp_json_encode(
					array(
						'site_id' => $site_id,
					)
				),
			)
		);

		if ( is_wp_error( $response ) ) {
			return null;
		}

		$status_code = (int) wp_remote_retrieve_response_code( $response );
		$body        = json_decode( (string) wp_remote_retrieve_body( $response ), true );
		if ( $status_code < 200 || $status_code >= 300 || ! is_array( $body ) || empty( $body['success'] ) ) {
			return null;
		}

		$credits = max( 0, (int) ( $body['credits'] ?? 0 ) );
		update_option( 'crawlsage_credits', $credits );
		update_option( 'crawlsage_credits_last_synced_at', time() );

		return array(
			'credits'    => $credits,
			'currency'   => sanitize_text_field( (string) ( $body['currency'] ?? 'INR' ) ),
			'details'    => is_array( $body['details'] ?? null ) ? $body['details'] : array(),
			'topupPacks' => is_array( $body['topupPacks'] ?? null ) ? $body['topupPacks'] : array(),
		);
	}

	/**
	 * Start audit on CrawlSage SaaS backend engine.
	 *
	 * @param array $payload Audit params (url, type, categories, etc.).
	 * @return array|\WP_Error
	 */
	public function start_audit( array $payload ) {
		$site_id      = (string) get_option( 'crawlsage_site_id', '' );
		$access_token = \CrawlSage\Shared\Token_Vault::get_jwt_token();
		$endpoint     = self::build_endpoint( '/audit/start' );

		$body_data = array_merge(
			array(
				'url'          => site_url(),
				'type'         => 'single-optimization',
				'categories'   => array( 'performance', 'seo', 'accessibility', 'best-practices' ),
				'platformType' => 'wordpress',
			),
			$payload
		);

		$headers = array(
			'Content-Type'        => 'application/json',
			'X-CrawlSage-Site-Id' => $site_id,
		);
		if ( '' !== $access_token ) {
			$headers['Authorization'] = 'Bearer ' . $access_token;
		}

		$response = wp_remote_post(
			$endpoint,
			array(
				'timeout' => 30,
				'headers' => $headers,
				'body'    => wp_json_encode( $body_data ),
			)
		);

		if ( is_wp_error( $response ) ) {
			return $response;
		}

		$status_code = (int) wp_remote_retrieve_response_code( $response );
		$raw_body    = (string) wp_remote_retrieve_body( $response );
		$body        = json_decode( $raw_body, true );

		if ( $status_code < 200 || $status_code >= 300 ) {
			$msg        = $this->extract_backend_message( $body, $raw_body );
			$error_body = is_array( $body['error'] ?? null ) ? $body['error'] : $body;
			$error_code = sanitize_key( (string) ( $body['code'] ?? $error_body['code'] ?? 'crawlsage_audit_start_failed' ) );
			$error_data = array(
				'status_code' => $status_code,
				'code'        => $error_code,
			);
			if ( is_array( $error_body['details'] ?? null ) ) {
				$error_data['details'] = $error_body['details'];
			}
			return new \WP_Error( 'crawlsage_audit_start_failed', $msg, $error_data );
		}

		return is_array( $body ) ? $body : array();
	}

	/**
	 * Fetch live audit status from SaaS backend engine.
	 *
	 * @param string $audit_id Real backend Audit UUID.
	 * @return array|\WP_Error
	 */
	public function get_audit_status( string $audit_id ) {
		$site_id      = (string) get_option( 'crawlsage_site_id', '' );
		$access_token = \CrawlSage\Shared\Token_Vault::get_jwt_token();
		$endpoint     = self::build_endpoint( sprintf( '/audit/%s/audit-status', rawurlencode( $audit_id ) ) );

		$headers = array(
			'Content-Type'        => 'application/json',
			'X-CrawlSage-Site-Id' => $site_id,
		);
		if ( '' !== $access_token ) {
			$headers['Authorization'] = 'Bearer ' . $access_token;
		}

		$response = wp_remote_get(
			$endpoint,
			array(
				'timeout' => 15,
				'headers' => $headers,
			)
		);

		if ( is_wp_error( $response ) ) {
			return $response;
		}

		$status_code = (int) wp_remote_retrieve_response_code( $response );
		$raw_body    = (string) wp_remote_retrieve_body( $response );
		$body        = json_decode( $raw_body, true );

		if ( $status_code < 200 || $status_code >= 300 ) {
			$msg = $this->extract_backend_message( $body, $raw_body );
			return new \WP_Error( 'crawlsage_audit_status_failed', $msg, array( 'status_code' => $status_code ) );
		}

		return is_array( $body ) ? $body : array();
	}

	/**
	 * Fetch optimization issues & solutions from SaaS backend engine.
	 *
	 * @param string $audit_id Real backend Audit UUID.
	 * @param string $category Issue category.
	 * @param int    $page Page number.
	 * @param int    $limit Limit per page.
	 * @return array|\WP_Error
	 */
	public function get_optimization_status( string $audit_id, string $category = 'title', int $page = 1, int $limit = 20 ) {
		$site_id      = (string) get_option( 'crawlsage_site_id', '' );
		$access_token = \CrawlSage\Shared\Token_Vault::get_jwt_token();
		$endpoint     = add_query_arg(
			array(
				'category' => $category,
				'page'     => $page,
				'limit'    => $limit,
				'severity' => 'all',
			),
			self::build_endpoint( sprintf( '/audit/%s/optimization-status', rawurlencode( $audit_id ) ) )
		);

		$headers = array(
			'Content-Type'        => 'application/json',
			'X-CrawlSage-Site-Id' => $site_id,
		);
		if ( '' !== $access_token ) {
			$headers['Authorization'] = 'Bearer ' . $access_token;
		}

		$response = wp_remote_get(
			$endpoint,
			array(
				'timeout' => 15,
				'headers' => $headers,
			)
		);

		if ( is_wp_error( $response ) ) {
			return $response;
		}

		$status_code = (int) wp_remote_retrieve_response_code( $response );
		$raw_body    = (string) wp_remote_retrieve_body( $response );
		$body        = json_decode( $raw_body, true );

		if ( $status_code < 200 || $status_code >= 300 ) {
			$msg = $this->extract_backend_message( $body, $raw_body );
			return new \WP_Error( 'crawlsage_optimization_status_failed', $msg, array( 'status_code' => $status_code ) );
		}

		return is_array( $body ) ? $body : array();
	}

	/**
	 * Fetch applied changes for an audit from SaaS backend engine.
	 *
	 * @param string $audit_id Real backend Audit UUID.
	 * @param int    $page Page number.
	 * @param int    $limit Max items per page.
	 * @return array|\WP_Error
	 * @param string $status Parameter value.
	 */
	public function get_applied_changes( string $audit_id, int $page = 1, int $limit = 100, string $status = 'all' ) {
		$site_id      = (string) get_option( 'crawlsage_site_id', '' );
		$access_token = \CrawlSage\Shared\Token_Vault::get_jwt_token();
		$endpoint     = add_query_arg(
			array(
				'page'   => $page,
				'limit'  => $limit,
				'status' => $status,
			),
			self::build_endpoint( sprintf( '/audit/%s/applied-changes', rawurlencode( $audit_id ) ) )
		);

		$headers = array(
			'Content-Type'        => 'application/json',
			'X-CrawlSage-Site-Id' => $site_id,
		);
		if ( '' !== $access_token ) {
			$headers['Authorization'] = 'Bearer ' . $access_token;
		}

		$response = wp_remote_get(
			$endpoint,
			array(
				'timeout' => 15,
				'headers' => $headers,
			)
		);

		if ( is_wp_error( $response ) ) {
			return $response;
		}

		$status_code = (int) wp_remote_retrieve_response_code( $response );
		$raw_body    = (string) wp_remote_retrieve_body( $response );
		$body        = json_decode( $raw_body, true );

		if ( $status_code < 200 || $status_code >= 300 ) {
			$msg = $this->extract_backend_message( $body, $raw_body );
			return new \WP_Error( 'crawlsage_applied_changes_failed', $msg, array( 'status_code' => $status_code ) );
		}

		return is_array( $body ) ? $body : array();
	}

	/**
	 * Fetch completed audits for current website from SaaS backend.
	 *
	 * @param int $page Page index.
	 * @param int $limit Items limit.
	 * @return array|\WP_Error
	 */
	public function get_completed_audits( int $page = 1, int $limit = 20 ) {
		$site_id = (string) get_option( 'crawlsage_site_id', '' );
		$domain  = wp_parse_url( home_url(), PHP_URL_HOST );
		if ( empty( $domain ) ) {
			$domain = '';
		}

		$identifier = ! empty( $site_id ) ? $site_id : $domain;
		if ( '' === $identifier ) {
			return new \WP_Error(
				'crawlsage_missing_site_identifier',
				__( 'Unable to load reports until this site is connected.', 'crawlsage' )
			);
		}
		$endpoint = add_query_arg(
			array(
				'page'      => $page,
				'limit'     => $limit,
				'sortBy'    => 'completedAt',
				'sortOrder' => 'desc',
			),
			self::build_endpoint( sprintf( '/websites/%s/audits/completed', rawurlencode( $identifier ) ) )
		);

		$access_token = \CrawlSage\Shared\Token_Vault::get_jwt_token();
		$headers      = array( 'Accept' => 'application/json' );
		if ( '' !== $site_id ) {
			$headers['X-CrawlSage-Site-Id'] = $site_id;
		}
		if ( '' !== $access_token ) {
			$headers['Authorization'] = 'Bearer ' . $access_token;
		}

		$response = wp_remote_get(
			$endpoint,
			array(
				'headers' => $headers,
				'timeout' => 15,
			)
		);

		if ( is_wp_error( $response ) ) {
			return $response;
		}

		$status_code = wp_remote_retrieve_response_code( $response );
		$raw_body    = wp_remote_retrieve_body( $response );
		$body        = json_decode( $raw_body, true );

		if ( ( $status_code < 200 || $status_code >= 300 || empty( $body['data']['audits'] ) ) && $identifier !== $domain && '' !== $domain ) {
			$fallback_endpoint = add_query_arg(
				array(
					'page'      => $page,
					'limit'     => $limit,
					'sortBy'    => 'completedAt',
					'sortOrder' => 'desc',
				),
				self::build_endpoint( sprintf( '/websites/%s/audits/completed', rawurlencode( $domain ) ) )
			);
			$fb_res            = wp_remote_get(
				$fallback_endpoint,
				array(
					'headers' => $headers,
					'timeout' => 15,
				)
			);
			if ( ! is_wp_error( $fb_res ) && wp_remote_retrieve_response_code( $fb_res ) === 200 ) {
				$fb_body = json_decode( wp_remote_retrieve_body( $fb_res ), true );
				if ( is_array( $fb_body ) && ! empty( $fb_body['data']['audits'] ) ) {
					return $fb_body;
				}
			}
		}

		if ( $status_code < 200 || $status_code >= 300 ) {
			$msg = $this->extract_backend_message( $body, $raw_body );
			return new \WP_Error( 'crawlsage_completed_audits_failed', $msg, array( 'status_code' => $status_code ) );
		}

		return is_array( $body ) ? $body : array();
	}

	/**
	 * Delete audit report entry by audit ID.
	 *
	 * @param string $audit_id Audit UUID.
	 * @return array|\WP_Error
	 */
	public function delete_audit( string $audit_id ) {
		$endpoint = self::build_endpoint( sprintf( '/audit/%s', rawurlencode( $audit_id ) ) );
		$site_id  = (string) get_option( 'crawlsage_site_id', '' );
		$token    = \CrawlSage\Shared\Token_Vault::get_jwt_token();

		$headers = array(
			'Accept'       => 'application/json',
			'Content-Type' => 'application/json',
		);
		if ( '' !== $site_id ) {
			$headers['X-CrawlSage-Site-Id'] = $site_id;
		}
		if ( '' !== $token ) {
			$headers['Authorization'] = 'Bearer ' . $token;
		}

		$response = wp_remote_request(
			$endpoint,
			array(
				'method'  => 'DELETE',
				'headers' => $headers,
				'timeout' => 20,
			)
		);

		if ( is_wp_error( $response ) ) {
			return $response;
		}

		$raw_body = wp_remote_retrieve_body( $response );
		$body     = json_decode( $raw_body, true );
		return is_array( $body ) ? $body : array( 'success' => true );
	}

	/**
	 * Fetch the canonical, website-scoped dashboard projection from CrawlSage.
	 *
	 * @return array|\WP_Error
	 */
	public function get_website_dashboard() {
		$site_id = (string) get_option( 'crawlsage_site_id', '' );
		$domain  = (string) wp_parse_url( home_url(), PHP_URL_HOST );

		// Get only the OAuth JWT from the Token Vault for Bearer authentication.
		$jwt_token = \CrawlSage\Shared\Token_Vault::get_jwt_token();

		// Build headers with OAuth authentication and website identifiers.
		$headers = array( 'Accept' => 'application/json' );
		if ( '' !== $site_id ) {
			$headers['X-CrawlSage-Site-Id'] = $site_id;
		}
		if ( '' !== $domain ) {
			$headers['X-CrawlSage-Domain'] = $domain;
		}
		if ( '' !== $jwt_token ) {
			$headers['Authorization'] = 'Bearer ' . $jwt_token;
		}

		// Try domain-based identifier first — the backend resolveWebsiteContext
		// matches by URL/name which is reliable across environments.
		$identifiers = array_unique( array_filter( array( $domain, $site_id ) ) );

		$response   = null;
		$last_error = null;
		foreach ( $identifiers as $identifier ) {
			$endpoint = self::build_endpoint( sprintf( '/websites/%s/dashboard', rawurlencode( $identifier ) ) );
			\CrawlSage\Shared\Logger::log( 'dashboard_query', 'Trying endpoint: ' . $endpoint . ' | site_id=' . $site_id . ' | domain=' . $domain . ' | has_jwt=' . ( '' !== $jwt_token ? 'yes' : 'no' ), array(), \CrawlSage\Shared\Logger::LEVEL_DEBUG );
			$candidate = wp_remote_get(
				$endpoint,
				array(
					'headers' => $headers,
					'timeout' => 15,
				)
			);
			if ( is_wp_error( $candidate ) ) {
				\CrawlSage\Shared\Logger::log( 'dashboard_query', 'wp_remote_get WP_Error for ' . $endpoint . ': ' . $candidate->get_error_message(), array(), \CrawlSage\Shared\Logger::LEVEL_ERROR );
				$last_error = $candidate;
				continue;
			}
			$http_code = (int) wp_remote_retrieve_response_code( $candidate );
			\CrawlSage\Shared\Logger::log( 'dashboard_query', 'HTTP ' . $http_code . ' from ' . $endpoint, array(), \CrawlSage\Shared\Logger::LEVEL_DEBUG );
			if ( 200 === $http_code ) {
				$response = $candidate;
				break;
			}
			\CrawlSage\Shared\Logger::log( 'dashboard_query', 'Non-200 body snippet: ' . substr( (string) wp_remote_retrieve_body( $candidate ), 0, 300 ), array(), \CrawlSage\Shared\Logger::LEVEL_DEBUG );
			$last_error = $candidate;
		}

		if ( null === $response ) {
			$response = $last_error;
		}

		if ( is_wp_error( $response ) ) {
			return $response;
		}

		$status_code = (int) wp_remote_retrieve_response_code( $response );
		$raw_body    = (string) wp_remote_retrieve_body( $response );
		$body        = json_decode( $raw_body, true );

		if ( $status_code < 200 || $status_code >= 300 || ! is_array( $body ) ) {
			return new \WP_Error(
				'crawlsage_dashboard_failed',
				$this->extract_backend_message( is_array( $body ) ? $body : array(), $raw_body ),
				array( 'status_code' => $status_code )
			);
		}

		return $body;
	}

	/**
	 * Apply/deploy optimization issue fix directly via SaaS backend.
	 *
	 * @param string $audit_id Real backend Audit UUID.
	 * @param string $issue_id Issue ID.
	 * @param array  $payload Additional details.
	 * @return array|\WP_Error
	 */
	public function apply_issue( string $audit_id, string $issue_id, array $payload = array() ) {
		$site_id      = (string) get_option( 'crawlsage_site_id', '' );
		$access_token = \CrawlSage\Shared\Token_Vault::get_jwt_token();
		$endpoint     = ( '' !== $audit_id && '' !== $issue_id )
			? self::build_endpoint( sprintf( '/audit/%s/issues/%s/apply', rawurlencode( $audit_id ), rawurlencode( $issue_id ) ) )
			: self::build_endpoint( '/audit/apply-issue' );

		$body_data = array_merge(
			array(
				'auditId' => $audit_id,
				'issueId' => $issue_id,
			),
			$payload
		);

		$headers = array(
			'Content-Type'        => 'application/json',
			'X-CrawlSage-Site-Id' => $site_id,
		);
		if ( '' !== $access_token ) {
			$headers['Authorization'] = 'Bearer ' . $access_token;
		}

		$response = wp_remote_post(
			$endpoint,
			array(
				'timeout' => 30,
				'headers' => $headers,
				'body'    => wp_json_encode( $body_data ),
			)
		);

		if ( is_wp_error( $response ) ) {
			return $response;
		}

		$status_code = (int) wp_remote_retrieve_response_code( $response );
		$raw_body    = (string) wp_remote_retrieve_body( $response );
		$body        = json_decode( $raw_body, true );

		if ( $status_code < 200 || $status_code >= 300 ) {
			$msg = $this->extract_backend_message( $body, $raw_body );
			return new \WP_Error( 'crawlsage_apply_issue_failed', $msg, array( 'status_code' => $status_code ) );
		}

		return is_array( $body ) ? $body : array();
	}

	/**
	 * Rollback / unapply issue via SaaS backend.
	 * POST /api/v1/audit/unapply-issue
	 *
	 * @param string $audit_id Audit UUID.
	 * @param string $issue_id Issue UUID.
	 * @return array|\WP_Error
	 */
	public function rollback_issue( string $audit_id, string $issue_id ) {
		$site_id      = (string) get_option( 'crawlsage_site_id', '' );
		$access_token = \CrawlSage\Shared\Token_Vault::get_jwt_token();
		$endpoint     = self::build_endpoint( '/audit/unapply-issue' );

		$body_data = array(
			'auditId' => $audit_id,
			'issueId' => $issue_id,
		);

		$headers = array(
			'Content-Type'        => 'application/json',
			'X-CrawlSage-Site-Id' => $site_id,
		);
		if ( '' !== $access_token ) {
			$headers['Authorization'] = 'Bearer ' . $access_token;
		}

		$response = wp_remote_post(
			$endpoint,
			array(
				'timeout' => 15,
				'headers' => $headers,
				'body'    => wp_json_encode( $body_data ),
			)
		);

		if ( is_wp_error( $response ) ) {
			return $response;
		}

		$raw_body = (string) wp_remote_retrieve_body( $response );
		$body     = json_decode( $raw_body, true );
		return is_array( $body ) ? $body : array();
	}

	/**
	 * Preview apply issue details via SaaS backend endpoint.
	 * GET /api/v1/audit/:auditId/issues/:issueId/preview-apply?overrideSuggestedValue=...
	 *
	 * @param string $audit_id Audit UUID.
	 * @param string $issue_id Issue UUID.
	 * @param string $override_suggested_value Optional override value.
	 * @return array|\WP_Error
	 */
	public function preview_apply_issue( string $audit_id, string $issue_id, string $override_suggested_value = '' ) {
		$site_id      = (string) get_option( 'crawlsage_site_id', '' );
		$access_token = \CrawlSage\Shared\Token_Vault::get_jwt_token();

		$clean_issue_id = $issue_id;
		if ( false !== strpos( $issue_id, ':' ) ) {
			$parts          = explode( ':', $issue_id );
			$clean_issue_id = end( $parts );
		}

		$path = sprintf( '/audit/%s/issues/%s/preview-apply', rawurlencode( $audit_id ), rawurlencode( $clean_issue_id ) );
		if ( '' !== $override_suggested_value ) {
			$path .= '?overrideSuggestedValue=' . rawurlencode( $override_suggested_value );
		}

		$endpoint = self::build_endpoint( $path );

		$headers = array(
			'Content-Type'        => 'application/json',
			'X-CrawlSage-Site-Id' => $site_id,
		);
		if ( '' !== $access_token ) {
			$headers['Authorization'] = 'Bearer ' . $access_token;
		}

		$response = wp_remote_get(
			$endpoint,
			array(
				'timeout' => 15,
				'headers' => $headers,
			)
		);

		if ( is_wp_error( $response ) ) {
			return $response;
		}

		$status_code = (int) wp_remote_retrieve_response_code( $response );
		$raw_body    = (string) wp_remote_retrieve_body( $response );
		$body        = json_decode( $raw_body, true );

		if ( $status_code < 200 || $status_code >= 300 ) {
			$msg = $this->extract_backend_message( $body, $raw_body );
			return new \WP_Error( 'crawlsage_preview_apply_failed', $msg, array( 'status_code' => $status_code ) );
		}

		return is_array( $body ) ? $body : array();
	}

	/**
	 * Normalize API base URL.
	 *
	 * @param string $url Raw URL.
	 * @return string
	 */
	public static function normalize_api_base_url_value( string $url ): string {
		$normalized = trim( wp_unslash( $url ) );
		$normalized = esc_url_raw( $normalized );
		if ( '' === $normalized ) {
			return '';
		}
		return untrailingslashit( $normalized );
	}

	/**
	 * Validate API base URL for production and local development usage.
	 *
	 * @param string $url URL.
	 * @return bool
	 */
	public function is_valid_api_base_url( string $url ): bool {
		return \CrawlSage\Shared\Environment::validate_api_url( $url );
	}

	/**
	 * Whether local/private API URLs are allowed.
	 *
	 * @return bool
	 */
	private function is_local_api_allowed(): bool {
		if ( defined( 'CRAWLSAGE_ALLOW_LOCAL_API' ) && CRAWLSAGE_ALLOW_LOCAL_API ) {
			return true;
		}

		$current_base = self::get_api_base_url();
		$parts        = wp_parse_url( $current_base );
		if ( is_array( $parts ) && isset( $parts['host'] ) ) {
			$host = strtolower( (string) $parts['host'] );
			return \CrawlSage\Shared\Environment::is_local_host( $host );
		}

		return false;
	}

	/**
	 * Extract backend error message from response body.
	 *
	 * @param array|string $body Decoded JSON body or empty.
	 * @param string       $raw_body Raw body.
	 * @return string
	 */
	private function extract_backend_message( $body, string $raw_body ): string {
		if ( is_array( $body ) ) {
			if ( isset( $body['message'] ) && is_string( $body['message'] ) && '' !== trim( $body['message'] ) ) {
				return sanitize_textarea_field( $body['message'] );
			}
			if ( isset( $body['error'] ) && is_string( $body['error'] ) && '' !== trim( $body['error'] ) ) {
				return sanitize_textarea_field( $body['error'] );
			}
		}

		$raw_message = sanitize_textarea_field( wp_strip_all_tags( $raw_body ) );
		if ( '' !== trim( $raw_message ) ) {
			return $raw_message;
		}

		return __( 'Connection request failed.', 'crawlsage' );
	}

	/**
	 * Log connection failure without secrets.
	 *
	 * @param string   $api_base_url API base URL.
	 * @param string   $endpoint Endpoint.
	 * @param string   $error_message Error message.
	 * @param int|null $status_code Optional status code.
	 * @return void
	 */
	private function log_connection_failure( string $api_base_url, string $endpoint, string $error_message, ?int $status_code = null ): void {
		$context = array(
			'api_base_url' => esc_url_raw( $api_base_url ),
			'endpoint'     => esc_url_raw( $endpoint ),
			'error'        => sanitize_textarea_field( $error_message ),
		);

		if ( null !== $status_code ) {
			$context['status_code'] = $status_code;
		}

		\CrawlSage\Shared\Logger::log( 'connection_failed', sanitize_textarea_field( $error_message ), $context );
	}
}
