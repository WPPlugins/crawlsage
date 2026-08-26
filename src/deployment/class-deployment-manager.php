<?php
/**
 * Deployment Provider Manager & Auto-Detector for CrawlSage.
 *
 * @package CrawlSage
 */

namespace CrawlSage\Deployment;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * CrawlSage deployment manager component.
 */
class Deployment_Manager {

	/**
	 * Auto-detect current active SEO provider slug.
	 *
	 * @return string ('yoast', 'rankmath', 'aioseo', 'native')
	 */
	public static function detect_provider(): string {
		if ( defined( 'WPSEO_VERSION' ) || class_exists( 'WPSEO_Options' ) ) {
			return 'yoast';
		}

		if ( class_exists( 'RankMath' ) || defined( 'RANK_MATH_VERSION' ) ) {
			return 'rankmath';
		}

		if ( defined( 'AIOSEO_VERSION' ) || class_exists( 'AIOSEO\Plugin\AIOSEO' ) ) {
			return 'aioseo';
		}

		return 'native';
	}

	/**
	 * Apply field deployment update using active provider adapter.
	 *
	 * @param int    $post_id Target Post ID.
	 * @param string $field Field name ('title', 'description', 'canonical', etc).
	 * @param string $value New value to write.
	 * @param string $provider Requested provider or 'auto'.
	 * @return bool
	 */
	public function apply( int $post_id, string $field, string $value, string $provider = 'auto' ): bool {
		$active_provider = ( 'auto' === $provider ) ? self::detect_provider() : $provider;
		$fix_type        = $this->normalize_field( $field );
		$target          = array(
			'type' => 'post',
			'id'   => $post_id,
		);
		$adapter         = $this->adapter_for_provider( $active_provider );

		if ( ! $adapter->is_available() || ! $adapter->supports( $target, $fix_type ) ) {
			$adapter         = new Native_Adapter();
			$active_provider = 'native';
		}

		if ( ! $adapter->supports( $target, $fix_type ) ) {
			return false;
		}

		return $adapter->set_value( $target, $fix_type, $value );
	}

	/**
	 * Read the current field value through the same adapter used for deployment.
	 *
	 * @param int    $post_id Target post ID.
	 * @param string $field Field name.
	 * @param string $provider Requested provider or 'auto'.
	 * @return string
	 */
	public function get( int $post_id, string $field, string $provider = 'auto' ): string {
		$active_provider = ( 'auto' === $provider ) ? self::detect_provider() : $provider;
		$fix_type        = $this->normalize_field( $field );
		$target          = array(
			'type' => 'post',
			'id'   => $post_id,
		);
		$adapter         = $this->adapter_for_provider( $active_provider );

		if ( ! $adapter->is_available() || ! $adapter->supports( $target, $fix_type ) ) {
			$adapter = new Native_Adapter();
		}

		return $adapter->supports( $target, $fix_type )
			? $adapter->get_value( $target, $fix_type )
			: '';
	}

	/**
	 * Resolve a provider to the current SEO adapter interface.
	 *
	 * AIOSEO does not yet have a dedicated adapter, so CrawlSage safely falls
	 * back to its native metadata implementation.
	 *
	 * @param string $provider Provider slug.
	 * @return SEO_Adapter
	 */
	private function adapter_for_provider( string $provider ): SEO_Adapter {
		if ( 'yoast' === $provider ) {
			return new Yoast_Adapter();
		}
		if ( 'rankmath' === $provider ) {
			return new RankMath_Adapter();
		}

		return new Native_Adapter();
	}

	/**
	 * Normalize legacy recommendation field aliases.
	 *
	 * @param string $field Field name.
	 * @return string
	 */
	private function normalize_field( string $field ): string {
		$field = strtolower( trim( $field ) );

		$aliases = array(
			'title'           => 'meta_title',
			'seo_title'       => 'meta_title',
			'description'     => 'meta_description',
			'meta'            => 'meta_description',
			'seo_description' => 'meta_description',
			'keyword'         => 'focus_keyword',
			'keywords'        => 'focus_keyword',
			'primary_keyword' => 'focus_keyword',
			'seo_keyword'     => 'focus_keyword',
		);

		return $aliases[ $field ] ?? $field;
	}
}
