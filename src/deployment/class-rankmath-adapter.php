<?php
/**
 * Rank Math adapter.
 *
 * @package CrawlSage
 */

namespace CrawlSage\Deployment;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * CrawlSage rank math adapter component.
 */
class RankMath_Adapter implements \CrawlSage\Deployment\SEO_Adapter {

	/**
	 * Handle the get name operation.
	 *
	 * @inheritDoc
	 */
	public function get_name(): string {
		return 'rankmath';
	}

	/**
	 * Handle the is available operation.
	 *
	 * @inheritDoc
	 */
	public function is_available(): bool {
		return defined( 'RANK_MATH_VERSION' ) || class_exists( 'RankMath' );
	}

	/**
	 * Handle the supports operation.
	 *
	 * @inheritDoc
	 * @param array  $target Parameter value.
	 * @param string $fix_type Parameter value.
	 */
	public function supports( array $target, string $fix_type ): bool {
		if ( ! $this->is_available() ) {
			return false;
		}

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

		if ( 'post' === $target['type'] ) {
			return (string) get_post_meta( (int) $target['id'], $key, true );
		}
		if ( 'author' === $target['type'] ) {
			return (string) get_user_meta( (int) $target['id'], $key, true );
		}
		if ( 'homepage' === $target['type'] ) {
			$page_on_front_id = (int) get_option( 'page_on_front', 0 );
			if ( $page_on_front_id > 0 ) {
				$val = (string) get_post_meta( $page_on_front_id, $key, true );
				if ( '' !== $val ) {
					return $val;
				}
				$cs_val = (string) get_post_meta( $page_on_front_id, '_crawlsage_' . str_replace( '_crawlsage_', '', $key ), true );
				if ( '' !== $cs_val ) {
					return $cs_val;
				}
			}
			$options    = get_option( 'rank-math-options-titles', array() );
			$option_key = 'meta_title' === $fix_type ? 'homepage_title' : ( 'meta_description' === $fix_type ? 'homepage_description' : '' );
			$rm_val     = '' !== $option_key ? (string) ( $options[ $option_key ] ?? '' ) : '';
			if ( '' !== $rm_val ) {
				return $rm_val;
			}
			return (string) get_option( '_crawlsage_homepage_' . str_replace( '_crawlsage_', '', $key ), '' );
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

		if ( 'post' === $target['type'] ) {
			if ( 'meta_description' === $fix_type ) {
				update_post_meta( (int) $target['id'], '_crawlsage_meta_description', $value );
			} elseif ( 'meta_title' === $fix_type ) {
				update_post_meta( (int) $target['id'], '_crawlsage_meta_title', $value );
			} elseif ( 'focus_keyword' === $fix_type ) {
				update_post_meta( (int) $target['id'], '_crawlsage_focus_keyword', $value );
			}
			return false !== update_post_meta( (int) $target['id'], $key, $value );
		}
		if ( 'author' === $target['type'] ) {
			update_user_meta( (int) $target['id'], '_crawlsage_' . str_replace( '_crawlsage_', '', $key ), $value );
			return false !== update_user_meta( (int) $target['id'], $key, $value );
		}
		if ( 'homepage' === $target['type'] ) {
			$options    = get_option( 'rank-math-options-titles', array() );
			$option_key = 'meta_title' === $fix_type ? 'homepage_title' : ( 'meta_description' === $fix_type ? 'homepage_description' : '' );
			if ( '' !== $option_key ) {
				$options[ $option_key ] = $value;
				if ( 'homepage_title' === $option_key ) {
					$options['homepage_custom_title'] = 'on';
				}
				if ( 'homepage_description' === $option_key ) {
					$options['homepage_custom_description'] = 'on';
				}
				update_option( 'rank-math-options-titles', $options, false );
			}

			$page_on_front_id = (int) get_option( 'page_on_front', 0 );
			if ( $page_on_front_id > 0 ) {
				$post_meta_key = $this->meta_key_for_fix( $fix_type );
				if ( '' !== $post_meta_key ) {
					update_post_meta( $page_on_front_id, $post_meta_key, $value );
				}
				if ( 'meta_title' === $fix_type ) {
					update_post_meta( $page_on_front_id, '_crawlsage_meta_title', $value );
				} elseif ( 'meta_description' === $fix_type ) {
					update_post_meta( $page_on_front_id, '_crawlsage_meta_description', $value );
				} elseif ( 'focus_keyword' === $fix_type ) {
					update_post_meta( $page_on_front_id, '_crawlsage_focus_keyword', $value );
				}
			}

			$short_key = 'meta_title' === $fix_type ? 'meta_title' : ( 'meta_description' === $fix_type ? 'meta_description' : 'focus_keyword' );
			update_option( '_crawlsage_homepage_' . $short_key, $value );
			update_option( 'crawlsage_homepage_' . $short_key, $value );
			if ( 'meta_title' === $fix_type ) {
				update_option( '_crawlsage_meta_title', $value );
				update_option( 'crawlsage_meta_title', $value );
			} elseif ( 'meta_description' === $fix_type ) {
				update_option( '_crawlsage_meta_description', $value );
				update_option( 'crawlsage_meta_description', $value );
			}
			return true;
		}

		update_term_meta( (int) $target['id'], '_crawlsage_' . str_replace( '_crawlsage_', '', $key ), $value );
		return false !== update_term_meta( (int) $target['id'], $key, $value );
	}

	/**
	 * Resolve Rank Math meta key.
	 *
	 * @param string $fix_type Fix type.
	 * @return string
	 */
	private function meta_key_for_fix( string $fix_type ): string {
		if ( 'meta_title' === $fix_type ) {
			return 'rank_math_title';
		}
		if ( 'meta_description' === $fix_type ) {
			return 'rank_math_description';
		}
		if ( 'focus_keyword' === $fix_type ) {
			return 'rank_math_focus_keyword';
		}
		return '';
	}
}
