<?php
/**
 * Native metadata adapter.
 *
 * @package CrawlSage
 */

namespace CrawlSage\Deployment;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * CrawlSage native adapter component.
 */
class Native_Adapter implements \CrawlSage\Deployment\SEO_Adapter {

	/**
	 * Handle the get name operation.
	 *
	 * @inheritDoc
	 */
	public function get_name(): string {
		return 'native';
	}

	/**
	 * Handle the is available operation.
	 *
	 * @inheritDoc
	 */
	public function is_available(): bool {
		return true;
	}

	/**
	 * Handle the supports operation.
	 *
	 * @inheritDoc
	 * @param array  $target Parameter value.
	 * @param string $fix_type Parameter value.
	 */
	public function supports( array $target, string $fix_type ): bool {
		return in_array( $fix_type, array( 'meta_title', 'meta_description', 'focus_keyword' ), true )
			&& in_array( $target['type'], array( 'post', 'term', 'author', 'homepage' ), true );
	}

	/**
	 * Handle the get value operation.
	 *
	 * @inheritDoc
	 * @param array  $target Parameter value.
	 * @param string $fix_type Parameter value.
	 */
	public function get_value( array $target, string $fix_type ): string {
		$key = $this->meta_key_for_fix( $fix_type );
		if ( '' === $key ) {
			return '';
		}

		if ( 'homepage' === $target['type'] ) {
			$short_key = 'meta_title' === $fix_type ? 'meta_title' : ( 'meta_description' === $fix_type ? 'meta_description' : 'focus_keyword' );
			$val       = (string) get_option( '_crawlsage_homepage_' . $short_key, '' );
			if ( '' === $val && (int) get_option( 'page_on_front' ) > 0 ) {
				$val = (string) get_post_meta( (int) get_option( 'page_on_front' ), '_crawlsage_' . $short_key, true );
			}
			return $val;
		}

		if ( 'post' === $target['type'] ) {
			return (string) get_post_meta( (int) $target['id'], $key, true );
		}
		if ( 'author' === $target['type'] ) {
			return (string) get_user_meta( (int) $target['id'], $key, true );
		}

		return (string) get_term_meta( (int) $target['id'], $key, true );
	}

	/**
	 * Handle the set value operation.
	 *
	 * @inheritDoc
	 * @param array  $target Parameter value.
	 * @param string $fix_type Parameter value.
	 * @param string $value Parameter value.
	 */
	public function set_value( array $target, string $fix_type, string $value ): bool {
		$key = $this->meta_key_for_fix( $fix_type );
		if ( '' === $key ) {
			return false;
		}

		if ( 'homepage' === $target['type'] ) {
			$short_key = 'meta_title' === $fix_type ? 'meta_title' : ( 'meta_description' === $fix_type ? 'meta_description' : 'focus_keyword' );
			update_option( '_crawlsage_homepage_' . $short_key, $value );
			$page_on_front = (int) get_option( 'page_on_front' );
			if ( $page_on_front > 0 ) {
				update_post_meta( $page_on_front, '_crawlsage_' . $short_key, $value );
			}
			return true;
		}

		if ( 'post' === $target['type'] ) {
			return false !== update_post_meta( (int) $target['id'], $key, $value );
		}
		if ( 'author' === $target['type'] ) {
			return false !== update_user_meta( (int) $target['id'], $key, $value );
		}

		return false !== update_term_meta( (int) $target['id'], $key, $value );
	}

	/**
	 * Resolve meta key.
	 *
	 * @param string $fix_type Fix type.
	 * @return string
	 */
	private function meta_key_for_fix( string $fix_type ): string {
		if ( 'meta_title' === $fix_type ) {
			return '_crawlsage_meta_title';
		}
		if ( 'meta_description' === $fix_type ) {
			return '_crawlsage_meta_description';
		}
		if ( 'focus_keyword' === $fix_type ) {
			return '_crawlsage_focus_keyword';
		}
		return '';
	}
}
