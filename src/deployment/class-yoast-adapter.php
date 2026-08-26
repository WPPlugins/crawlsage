<?php
/**
 * Yoast SEO adapter.
 *
 * @package CrawlSage
 */

namespace CrawlSage\Deployment;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * CrawlSage yoast adapter component.
 */
class Yoast_Adapter implements \CrawlSage\Deployment\SEO_Adapter {

	/**
	 * Handle the get name operation.
	 *
	 * @inheritDoc
	 */
	public function get_name(): string {
		return 'yoast';
	}

	/**
	 * Handle the is available operation.
	 *
	 * @inheritDoc
	 */
	public function is_available(): bool {
		return defined( 'WPSEO_VERSION' );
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
		if ( ! in_array( $fix_type, array( 'meta_title', 'meta_description', 'focus_keyword' ), true ) ) {
			return false;
		}
		return in_array( $target['type'], array( 'post', 'term', 'author', 'homepage' ), true );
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

		if ( 'term' === $target['type'] ) {
			return $this->get_term_value( (int) $target['id'], (string) ( $target['subtype'] ?? '' ), $fix_type );
		}
		if ( 'author' === $target['type'] ) {
			return $this->get_author_value( (int) $target['id'], $fix_type );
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
			$options    = get_option( 'wpseo_titles', array() );
			$option_key = 'meta_title' === $fix_type ? 'title-home-wpseo' : ( 'meta_description' === $fix_type ? 'metadesc-home-wpseo' : '' );
			return '' !== $option_key ? (string) ( $options[ $option_key ] ?? '' ) : '';
		}

		return (string) get_post_meta( (int) $target['id'], $key, true );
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

		if ( 'term' === $target['type'] ) {
			return $this->set_term_value( (int) $target['id'], (string) ( $target['subtype'] ?? '' ), $fix_type, $value );
		}
		if ( 'author' === $target['type'] ) {
			return $this->set_author_value( (int) $target['id'], $fix_type, $value );
		}
		if ( 'homepage' === $target['type'] ) {
			$options    = get_option( 'wpseo_titles', array() );
			$option_key = 'meta_title' === $fix_type ? 'title-home-wpseo' : ( 'meta_description' === $fix_type ? 'metadesc-home-wpseo' : '' );
			if ( '' !== $option_key ) {
				$options[ $option_key ] = $value;
				update_option( 'wpseo_titles', $options, false );
			}

			$short_key = 'meta_title' === $fix_type ? 'meta_title' : ( 'meta_description' === $fix_type ? 'meta_description' : 'focus_keyword' );
			update_option( '_crawlsage_homepage_' . $short_key, $value );

			$page_on_front = (int) get_option( 'page_on_front' );
			if ( $page_on_front > 0 ) {
				update_post_meta( $page_on_front, '_crawlsage_' . $short_key, $value );
				if ( 'meta_description' === $fix_type ) {
					update_post_meta( $page_on_front, '_yoast_wpseo_metadesc', $value );
				} elseif ( 'meta_title' === $fix_type ) {
					update_post_meta( $page_on_front, '_yoast_wpseo_title', $value );
				}
			}
			return true;
		}

		if ( 'post' === $target['type'] ) {
			if ( 'meta_description' === $fix_type ) {
				update_post_meta( (int) $target['id'], '_crawlsage_meta_description', $value );
			} elseif ( 'meta_title' === $fix_type ) {
				update_post_meta( (int) $target['id'], '_crawlsage_meta_title', $value );
			} elseif ( 'focus_keyword' === $fix_type ) {
				update_post_meta( (int) $target['id'], '_crawlsage_focus_keyword', $value );
			}
		}

		return false !== update_post_meta( (int) $target['id'], $key, $value );
	}

	/**
	 * Read author-level Yoast value.
	 *
	 * @param int    $author_id Author ID.
	 * @param string $fix_type Fix type.
	 * @return string
	 */
	private function get_author_value( int $author_id, string $fix_type ): string {
		$key = 'meta_title' === $fix_type ? 'wpseo_title' : ( 'meta_description' === $fix_type ? 'wpseo_metadesc' : '' );
		if ( '' === $key ) {
			return '';
		}
		return (string) get_user_meta( $author_id, $key, true );
	}

	/**
	 * Write author-level Yoast value.
	 *
	 * @param int    $author_id Author ID.
	 * @param string $fix_type Fix type.
	 * @param string $value Value.
	 * @return bool
	 */
	private function set_author_value( int $author_id, string $fix_type, string $value ): bool {
		$key = 'meta_title' === $fix_type ? 'wpseo_title' : ( 'meta_description' === $fix_type ? 'wpseo_metadesc' : '' );
		if ( '' === $key ) {
			return false;
		}
		return false !== update_user_meta( $author_id, $key, $value );
	}

	/**
	 * Read Yoast taxonomy meta value.
	 *
	 * @param int    $term_id Term ID.
	 * @param string $taxonomy Taxonomy.
	 * @param string $fix_type Fix type.
	 * @return string
	 */
	private function get_term_value( int $term_id, string $taxonomy, string $fix_type ): string {
		$tax_key = $this->taxonomy_meta_key_for_fix( $fix_type );
		if ( '' === $taxonomy || '' === $tax_key ) {
			return '';
		}

		$option = get_option( 'wpseo_taxonomy_meta', array() );
		if ( ! is_array( $option ) ) {
			return '';
		}

		$tax_data = isset( $option[ $taxonomy ] ) && is_array( $option[ $taxonomy ] ) ? $option[ $taxonomy ] : array();
		$term_key = (string) $term_id;
		if ( empty( $tax_data[ $term_key ] ) || ! is_array( $tax_data[ $term_key ] ) ) {
			return '';
		}

		return isset( $tax_data[ $term_key ][ $tax_key ] ) ? (string) $tax_data[ $term_key ][ $tax_key ] : '';
	}

	/**
	 * Write Yoast taxonomy meta value.
	 *
	 * @param int    $term_id Term ID.
	 * @param string $taxonomy Taxonomy.
	 * @param string $fix_type Fix type.
	 * @param string $value Value.
	 * @return bool
	 */
	private function set_term_value( int $term_id, string $taxonomy, string $fix_type, string $value ): bool {
		$tax_key = $this->taxonomy_meta_key_for_fix( $fix_type );
		if ( '' === $taxonomy || '' === $tax_key ) {
			return false;
		}

		$option = get_option( 'wpseo_taxonomy_meta', array() );
		if ( ! is_array( $option ) ) {
			$option = array();
		}
		if ( empty( $option[ $taxonomy ] ) || ! is_array( $option[ $taxonomy ] ) ) {
			$option[ $taxonomy ] = array();
		}

		$term_key = (string) $term_id;
		if ( empty( $option[ $taxonomy ][ $term_key ] ) || ! is_array( $option[ $taxonomy ][ $term_key ] ) ) {
			$option[ $taxonomy ][ $term_key ] = array();
		}

		$option[ $taxonomy ][ $term_key ][ $tax_key ] = $value;

		return false !== update_option( 'wpseo_taxonomy_meta', $option, false );
	}

	/**
	 * Resolve Yoast meta key.
	 *
	 * @param string $fix_type Fix type.
	 * @return string
	 */
	private function meta_key_for_fix( string $fix_type ): string {
		if ( 'meta_title' === $fix_type ) {
			return '_yoast_wpseo_title';
		}
		if ( 'meta_description' === $fix_type ) {
			return '_yoast_wpseo_metadesc';
		}
		return '';
	}

	/**
	 * Resolve Yoast taxonomy option key.
	 *
	 * @param string $fix_type Fix type.
	 * @return string
	 */
	private function taxonomy_meta_key_for_fix( string $fix_type ): string {
		if ( 'meta_title' === $fix_type ) {
			return 'wpseo_title';
		}
		if ( 'meta_description' === $fix_type ) {
			return 'wpseo_desc';
		}
		return '';
	}
}
