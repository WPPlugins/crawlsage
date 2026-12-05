<?php
/**
 * Secure token vault for CrawlSage.
 */

namespace CrawlSage\Shared;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// phpcs:ignoreFile WordPress.DB.PreparedSQL.InterpolatedNotPrepared
// phpcs:ignoreFile WordPress.DB.DirectDatabaseQuery.DirectQuery

class Token_Vault {

	/**
	 * Credential options that must never be loaded into WordPress alloptions.
	 *
	 * @var array<string,mixed>
	 */
	private const CREDENTIAL_OPTIONS = array(
		'crawlsage_hmac_secret'       => '',
		'crawlsage_jwt_token'         => '',
		'crawlsage_refresh_token'     => '',
		'crawlsage_token_expires_at'  => 0,
	);

	/**
	 * Ensure credential options exist and are explicitly non-autoloaded.
	 *
	 * This is also a safe migration for installations created before the
	 * options were marked with autoload='no'.
	 *
	 * @return void
	 */
	public static function ensure_non_autoloaded_options(): void {
		global $wpdb;

		$option_names = array_values( array_keys( self::CREDENTIAL_OPTIONS ) );
		if ( ! empty( $option_names ) && is_object( $wpdb ) && method_exists( $wpdb, 'query' ) && method_exists( $wpdb, 'prepare' ) ) {
			$placeholders = implode( ', ', array_fill( 0, count( $option_names ), '%s' ) );
			$wpdb->query(
				$wpdb->prepare(
					"UPDATE {$wpdb->options} SET autoload = 'no' WHERE option_name IN ({$placeholders}) AND autoload <> 'no'", // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
					$option_names
				)
			);
		}

		foreach ( self::CREDENTIAL_OPTIONS as $name => $default ) {
			if ( false === get_option( $name, false ) && function_exists( 'add_option' ) ) {
				add_option( $name, $default, '', 'no' );
			}
		}

		if ( function_exists( 'wp_cache_delete' ) ) {
			wp_cache_delete( 'alloptions', 'options' );
		}
		foreach ( $option_names as $name ) {
			if ( function_exists( 'wp_cache_delete' ) ) {
				wp_cache_delete( $name, 'options' );
			}
		}
	}

	/**
	 * Prefix to identify encrypted secret strings in wp_options.
	 */
	private const ENCRYPTED_PREFIX = 'enc_v1:';

	/**
	 * Encryption cipher method.
	 */
	private const METHOD = 'AES-256-CBC';

	/**
	 * Store encrypted auth credentials.
	 *
	 * @param string $jwt Access token.
	 * @param string $refresh Refresh token.
	 * @param int    $expires_in Seconds to live.
	 * @return void
	 */
	public static function store_tokens( string $jwt, string $refresh, int $expires_in ): void {
		self::ensure_non_autoloaded_options();
		update_option( 'crawlsage_jwt_token', self::encrypt( $jwt ) );
		update_option( 'crawlsage_refresh_token', self::encrypt( $refresh ) );
		update_option( 'crawlsage_token_expires_at', time() + $expires_in );
	}

	/**
	 * Retrieve decrypted JWT access token.
	 *
	 * @return string
	 */
	public static function get_jwt_token(): string {
		$encrypted = (string) get_option( 'crawlsage_jwt_token', '' );
		return self::decrypt( $encrypted );
	}

	/**
	 * Retrieve decrypted refresh token.
	 *
	 * @return string
	 */
	public static function get_refresh_token(): string {
		$encrypted = (string) get_option( 'crawlsage_refresh_token', '' );
		return self::decrypt( $encrypted );
	}

	/**
	 * Safely retrieve a secret option with backward-compatible migration from legacy plaintext.
	 *
	 * @param string $option_name Option name in wp_options.
	 * @return string Decrypted secret value.
	 */
	public static function get_secret( string $option_name ): string {
		$raw = (string) get_option( $option_name, '' );
		if ( '' === $raw ) {
			return '';
		}

		if ( 0 === strpos( $raw, self::ENCRYPTED_PREFIX ) ) {
			return self::decrypt( $raw );
		}

		// Attempt decrypting without prefix (legacy encrypted token format)
		$decrypted = self::decrypt( $raw );
		if ( '' !== $decrypted ) {
			return $decrypted;
		}

		// It is a legacy plaintext secret: Migrate it safely!
		$encrypted = self::encrypt( $raw );
		if ( '' !== $encrypted && self::decrypt( $encrypted ) === $raw ) {
			self::ensure_non_autoloaded_options();
			update_option( $option_name, $encrypted, false );
		}

		return $raw;
	}

	/**
	 * Safely store an encrypted secret option with autoload='no'.
	 *
	 * @param string $option_name Option name.
	 * @param string $secret Secret value.
	 * @return bool True if stored successfully.
	 */
	public static function set_secret( string $option_name, string $secret ): bool {
		self::ensure_non_autoloaded_options();
		if ( '' === $secret ) {
			return update_option( $option_name, '', false );
		}

		$encrypted = self::encrypt( $secret );
		if ( '' === $encrypted ) {
			return false;
		}

		return update_option( $option_name, $encrypted, false );
	}

	/**
	 * Retrieve decrypted HMAC signing secret.
	 *
	 * @return string
	 */
	public static function get_hmac_secret(): string {
		return self::get_secret( 'crawlsage_hmac_secret' );
	}

	/**
	 * Store encrypted HMAC signing secret.
	 *
	 * @param string $secret HMAC signing secret.
	 * @return bool
	 */
	public static function set_hmac_secret( string $secret ): bool {
		return self::set_secret( 'crawlsage_hmac_secret', $secret );
	}

	/**
	 * Verify if active access token is expired or expiring soon.
	 *
	 * @phpstan-impure
	 * @return bool
	 */
	public static function is_expired(): bool {
		$expires_at = (int) get_option( 'crawlsage_token_expires_at', 0 );
		// Expired or expiring within next 5 minutes
		return ( time() + 300 ) >= $expires_at;
	}

	/**
	 * Clear all stored credentials.
	 *
	 * @return void
	 */
	public static function clear_tokens(): void {
		delete_option( 'crawlsage_jwt_token' );
		delete_option( 'crawlsage_refresh_token' );
		delete_option( 'crawlsage_token_expires_at' );
		delete_option( 'crawlsage_access_token' );
		delete_option( 'crawlsage_hmac_secret' );
		delete_option( 'crawlsage_connection_key' );
	}

	/**
	 * Encrypt value.
	 *
	 * @param string $value Clear string.
	 * @return string Base64 encrypted payload.
	 */
	public static function encrypt( string $value ): string {
		if ( '' === $value ) {
			return '';
		}
		if ( 0 === strpos( $value, self::ENCRYPTED_PREFIX ) ) {
			return $value;
		}

		$key = self::get_encryption_key();
		$iv  = openssl_random_pseudo_bytes( openssl_cipher_iv_length( self::METHOD ) );

		$encrypted = openssl_encrypt( $value, self::METHOD, $key, 0, $iv );
		if ( false === $encrypted ) {
			return '';
		}

		return self::ENCRYPTED_PREFIX . base64_encode( $iv . $encrypted ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode
	}

	/**
	 * Decrypt value.
	 *
	 * @param string $value Base64 encrypted payload.
	 * @return string Clear string.
	 */
	public static function decrypt( string $value ): string {
		if ( '' === $value ) {
			return '';
		}

		if ( 0 === strpos( $value, self::ENCRYPTED_PREFIX ) ) {
			$value = substr( $value, strlen( self::ENCRYPTED_PREFIX ) );
		}

		$key    = self::get_encryption_key();
		$raw    = base64_decode( $value ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode
		$iv_len = openssl_cipher_iv_length( self::METHOD );

		if ( false === $raw || strlen( $raw ) <= $iv_len ) {
			return '';
		}

		$iv        = substr( $raw, 0, $iv_len );
		$encrypted = substr( $raw, $iv_len );

		$decrypted = openssl_decrypt( $encrypted, self::METHOD, $key, 0, $iv );
		return false !== $decrypted ? $decrypted : '';
	}

	/**
	 * Get encryption key based on WordPress security salts.
	 *
	 * @return string
	 */
	private static function get_encryption_key(): string {
		$key = defined( 'SECURE_AUTH_KEY' ) ? SECURE_AUTH_KEY : '';
		if ( '' === $key ) {
			$key = defined( 'AUTH_KEY' ) ? AUTH_KEY : 'crawlsage_secret_vault_fallback_salt';
		}
		return hash( 'sha256', $key );
	}
}
