<?php
/**
 * Media resolution and write helpers.
 */

namespace CrawlSage\Discovery;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// phpcs:ignoreFile WordPress.DB.PreparedSQL.InterpolatedNotPrepared
// phpcs:ignoreFile WordPress.DB.DirectDatabaseQuery.DirectQuery
// phpcs:ignoreFile WordPress.DB.DirectDatabaseQuery.NoCaching
// phpcs:ignoreFile WordPress.DB.SlowDBQuery.slow_db_query_meta_key

class Media_Resolver {
	/**
	 * Request-level cache for resolved media URLs.
	 *
	 * @var array<string,array<string,mixed>>
	 */
	private array $resolution_cache = array();

	/**
	 * Resolve attachment target from target payload.
	 *
	 * @param array<string,mixed> $target Target payload.
	 * @return array<string,mixed>|\WP_Error
	 */
	public function resolve_attachment( array $target ) {
		$attachment_id = absint( $target['attachment_id'] ?? $target['object_id'] ?? $target['id'] ?? 0 );
		$image_url     = esc_url_raw( (string) ( $target['image_url'] ?? $target['url'] ?? '' ) );
		$this->log_media( 'Received image URL', array( 'image_url' => $image_url ) );

		if ( $attachment_id > 0 ) {
			$attachment = get_post( $attachment_id );
			if ( $attachment instanceof \WP_Post && 'attachment' === $attachment->post_type ) {
				return array(
					'type'              => 'attachment',
					'subtype'           => 'image',
					'id'                => (int) $attachment->ID,
					'resolution_method' => 'attachment_id',
				);
			}
		}

		if ( '' === $image_url ) {
			return new \WP_Error( 'INVALID_TARGET', 'Media target requires attachment_id or image_url.' );
		}

		$resolution = $this->resolve_media_attachment( $image_url );
		if ( $resolution['attachment_id'] <= 0 ) {
			$this->log_media( 'Attachment resolution failed', array( 'image_url' => $image_url ) );
			return new \WP_Error( 'URL_RESOLUTION_FAILED', 'Could not resolve target from URL.' );
		}

		$resolved_id = (int) $resolution['attachment_id'];
		$attachment  = get_post( $resolved_id );
		if ( ! $attachment instanceof \WP_Post || 'attachment' !== $attachment->post_type ) {
			return new \WP_Error( 'URL_RESOLUTION_FAILED', 'Could not resolve target from URL.' );
		}

		return array(
			'type'              => 'attachment',
			'subtype'           => 'image',
			'id'                => (int) $attachment->ID,
			'resolution_method' => sanitize_text_field( (string) ( $resolution['method'] ?? 'unknown' ) ),
		);
	}

	/**
	 * Dedicated media-attachment resolver for image/media fixes.
	 *
	 * @param string $image_url Image URL.
	 * @return array<string,mixed>
	 */
	public function resolve_media_attachment( string $image_url ): array {
		return $this->resolve_by_attachment_url( $image_url );
	}

	/**
	 * Resolve attachment by URL with dedicated media fallbacks.
	 *
	 * @param string $url URL.
	 * @return array<string,mixed>
	 */
	public function resolve_by_attachment_url( string $url ): array {
		global $wpdb;

		$input_url           = trim( html_entity_decode( (string) $url ) );
		$clean_url           = strtok( $input_url, '?' );
		$clean_url           = false === $clean_url ? $input_url : $clean_url;
		$clean_url           = trim( urldecode( (string) $clean_url ) );
		$normalized_url      = $this->normalize_attachment_url_for_lookup( $clean_url );
		$uploads             = wp_upload_dir();
		$uploads_baseurl     = isset( $uploads['baseurl'] ) ? rtrim( (string) $uploads['baseurl'], '/' ) : '';
		$parsed              = wp_parse_url( $normalized_url );
		$path                = is_array( $parsed ) && isset( $parsed['path'] ) ? (string) $parsed['path'] : '';
		$basename            = '' !== $path ? wp_basename( $path ) : '';
		$stripped_name       = $this->strip_image_size_suffix( $basename );
		$relative_path       = '';
		$filename_candidates = $this->build_filename_candidates( $basename );

		if ( '' === $normalized_url ) {
			return array(
				'attachment_id' => 0,
				'method'        => 'not_found',
			);
		}

		$cache_key = hash( 'sha256', $normalized_url );
		if ( isset( $this->resolution_cache[ $cache_key ] ) ) {
			return $this->resolution_cache[ $cache_key ];
		}

		$attachment_id = absint( attachment_url_to_postid( $normalized_url ) );
		if ( $attachment_id > 0 ) {
			$this->log_media(
				'attachment_url_to_postid success',
				array(
					'image_url'     => $normalized_url,
					'attachment_id' => $attachment_id,
				)
			);
			$result                               = array(
				'attachment_id' => $attachment_id,
				'method'        => 'native',
			);
			$this->resolution_cache[ $cache_key ] = $result;
			return $result;
		}
		$this->log_media( 'attachment_url_to_postid failed', array( 'image_url' => $normalized_url ) );

		if ( '' !== $basename && '' !== $stripped_name && $stripped_name !== $basename ) {
			$original_url  = str_replace( $basename, $stripped_name, $normalized_url );
			$attachment_id = absint( attachment_url_to_postid( $original_url ) );
			if ( $attachment_id > 0 ) {
				$this->log_media(
					'attachment_url_to_postid success',
					array(
						'image_url'     => $original_url,
						'attachment_id' => $attachment_id,
					)
				);
				$result                               = array(
					'attachment_id' => $attachment_id,
					'method'        => 'size_stripped',
				);
				$this->resolution_cache[ $cache_key ] = $result;
				return $result;
			}
		}

		if ( '' !== $uploads_baseurl && 0 === strpos( $normalized_url, $uploads_baseurl ) ) {
			$relative_path = ltrim( (string) substr( $normalized_url, strlen( $uploads_baseurl ) ), '/' );
		} elseif ( '' !== $path ) {
			$uploads_index = strpos( $path, '/uploads/' );
			if ( false !== $uploads_index ) {
				$relative_path = ltrim( (string) substr( $path, $uploads_index + strlen( '/uploads/' ) ), '/' );
			}
		}

		if ( '' !== $relative_path ) {
			$this->log_media(
				'Trying normalized filename',
				array(
					'relative_path' => $relative_path,
					'candidates'    => $filename_candidates,
				)
			);
			$attachment_id = (int) $wpdb->get_var(
				$wpdb->prepare(
					"SELECT post_id FROM {$wpdb->postmeta}
					WHERE meta_key = %s AND meta_value = %s
					ORDER BY post_id DESC LIMIT 1",
					'_wp_attached_file',
					$relative_path
				)
			);
			if ( $attachment_id > 0 ) {
				$this->log_media(
					'Resolved attachment ID',
					array(
						'attachment_id' => $attachment_id,
						'method'        => 'attached_file',
					)
				);
				$result                               = array(
					'attachment_id' => $attachment_id,
					'method'        => 'attached_file',
				);
				$this->resolution_cache[ $cache_key ] = $result;
				return $result;
			}

			if ( '' !== $basename && '' !== $stripped_name && $stripped_name !== $basename ) {
				$relative_original = str_replace( $basename, $stripped_name, $relative_path );
				$attachment_id     = (int) $wpdb->get_var(
					$wpdb->prepare(
						"SELECT post_id FROM {$wpdb->postmeta}
						WHERE meta_key = %s AND meta_value = %s
						ORDER BY post_id DESC LIMIT 1",
						'_wp_attached_file',
						$relative_original
					)
				);
				if ( $attachment_id > 0 ) {
					$this->log_media(
						'Resolved attachment ID',
						array(
							'attachment_id' => $attachment_id,
							'method'        => 'attached_file',
						)
					);
					$result                               = array(
						'attachment_id' => $attachment_id,
						'method'        => 'attached_file',
					);
					$this->resolution_cache[ $cache_key ] = $result;
					return $result;
				}
			}

			if ( $attachment_id <= 0 && ! empty( $filename_candidates ) ) {
				foreach ( $filename_candidates as $candidate_filename ) {
					$attachment_id = (int) $wpdb->get_var(
						$wpdb->prepare(
							"SELECT post_id FROM {$wpdb->postmeta}
							WHERE meta_key = %s AND meta_value LIKE %s
							ORDER BY post_id DESC LIMIT 1",
							'_wp_attached_file',
							'%' . $wpdb->esc_like( $candidate_filename )
						)
					);
					if ( $attachment_id > 0 ) {
						$this->log_media(
							'Resolved attachment ID',
							array(
								'attachment_id' => $attachment_id,
								'method'        => 'attached_file_like',
								'candidate'     => $candidate_filename,
							)
						);
						$result                               = array(
							'attachment_id' => $attachment_id,
							'method'        => 'attached_file_like',
						);
						$this->resolution_cache[ $cache_key ] = $result;
						return $result;
					}
				}
			}
		}

		$this->log_media(
			'Trying metadata lookup',
			array(
				'basename'   => $basename,
				'candidates' => $filename_candidates,
			)
		);
		$attachment_ids = $this->find_attachment_ids_by_candidates( $filename_candidates );
		if ( is_array( $attachment_ids ) ) {
			foreach ( $attachment_ids as $attachment_post_id ) {
				$meta = wp_get_attachment_metadata( (int) $attachment_post_id );
				if ( ! is_array( $meta ) ) {
					continue;
				}

				$file_name = isset( $meta['file'] ) ? wp_basename( (string) $meta['file'] ) : '';
				if ( '' !== $file_name && in_array( $file_name, $filename_candidates, true ) ) {
					$this->log_media(
						'Resolved attachment ID',
						array(
							'attachment_id' => (int) $attachment_post_id,
							'method'        => 'metadata_sizes',
						)
					);
					$result                               = array(
						'attachment_id' => (int) $attachment_post_id,
						'method'        => 'metadata_sizes',
					);
					$this->resolution_cache[ $cache_key ] = $result;
					return $result;
				}

				if ( isset( $meta['sizes'] ) && is_array( $meta['sizes'] ) ) {
					foreach ( $meta['sizes'] as $size ) {
						$size_file = is_array( $size ) && isset( $size['file'] ) ? (string) $size['file'] : '';
						if ( '' !== $size_file && in_array( $size_file, $filename_candidates, true ) ) {
							$this->log_media(
								'Resolved attachment ID',
								array(
									'attachment_id' => (int) $attachment_post_id,
									'method'        => 'metadata_sizes',
								)
							);
							$result                               = array(
								'attachment_id' => (int) $attachment_post_id,
								'method'        => 'metadata_sizes',
							);
							$this->resolution_cache[ $cache_key ] = $result;
							return $result;
						}
					}
				}
			}
		}

		$this->log_media(
			'Trying GUID lookup',
			array(
				'basename'   => $basename,
				'candidates' => $filename_candidates,
			)
		);
		$guid_resolution = $this->resolve_by_guid( $basename, $stripped_name );
		if ( $guid_resolution['attachment_id'] > 0 ) {
			$this->log_media(
				'Resolved attachment ID',
				array(
					'attachment_id' => (int) $guid_resolution['attachment_id'],
					'method'        => 'guid_fallback',
				)
			);
			$this->resolution_cache[ $cache_key ] = $guid_resolution;
			return $guid_resolution;
		}

		$this->log_media(
			'Final attachment ID',
			array(
				'attachment_id' => 0,
				'image_url'     => $url,
			)
		);
		$this->log_media( 'Attachment resolution failed', array( 'image_url' => $url ) );
		$result                               = array(
			'attachment_id' => 0,
			'method'        => 'not_found',
		);
		$this->resolution_cache[ $cache_key ] = $result;
		return $result;
	}

	/**
	 * Resolve fallback by guid/title basename.
	 *
	 * @param string $basename URL basename.
	 * @param string $stripped_name size-stripped basename.
	 * @return array<string,mixed>
	 */
	public function resolve_by_guid( string $basename, string $stripped_name = '' ): array {
		global $wpdb;

		$fallback_basename = '' !== $stripped_name ? $stripped_name : $basename;
		$title_stem        = pathinfo( $fallback_basename, PATHINFO_FILENAME );
		if ( '' === $fallback_basename && '' === $title_stem ) {
			return array(
				'attachment_id' => 0,
				'method'        => 'not_found',
			);
		}

		$attachment_id = (int) $wpdb->get_var(
			$wpdb->prepare(
				"SELECT ID FROM {$wpdb->posts}
				WHERE post_type = 'attachment'
				AND (guid LIKE %s OR post_title LIKE %s)
				ORDER BY ID DESC
				LIMIT 1",
				'%' . $wpdb->esc_like( $fallback_basename ) . '%',
				'%' . $wpdb->esc_like( $title_stem ) . '%'
			)
		);

		if ( $attachment_id > 0 ) {
			return array(
				'attachment_id' => $attachment_id,
				'method'        => 'guid_fallback',
			);
		}

		return array(
			'attachment_id' => 0,
			'method'        => 'not_found',
		);
	}

	/**
	 * Apply image alt text.
	 *
	 * @param int    $attachment_id Attachment ID.
	 * @param string $value Alt text.
	 * @return bool
	 */
	public function apply_alt_text( int $attachment_id, string $value ): bool {
		$updated = false !== update_post_meta( $attachment_id, '_wp_attachment_image_alt', $value );
		if ( $updated ) {
			$this->log_media( 'Updated _wp_attachment_image_alt', array( 'attachment_id' => $attachment_id ) );
		}
		return $updated;
	}

	private function log_media( string $message, array $context = array() ): void {
		\CrawlSage\Shared\Logger::log( 'media_resolver_debug', '[MediaResolver] ' . $message, $context, \CrawlSage\Shared\Logger::LEVEL_DEBUG );
	}

	/**
	 * Apply image title.
	 *
	 * @param int    $attachment_id Attachment ID.
	 * @param string $value Title.
	 * @return bool
	 */
	public function apply_image_title( int $attachment_id, string $value ): bool {
		$result = wp_update_post(
			array(
				'ID'         => $attachment_id,
				'post_title' => $value,
			),
			true
		);
		return ! is_wp_error( $result ) && (int) $result > 0;
	}

	/**
	 * Apply image caption.
	 *
	 * @param int    $attachment_id Attachment ID.
	 * @param string $value Caption.
	 * @return bool
	 */
	public function apply_caption( int $attachment_id, string $value ): bool {
		$result = wp_update_post(
			array(
				'ID'           => $attachment_id,
				'post_excerpt' => $value,
			),
			true
		);
		return ! is_wp_error( $result ) && (int) $result > 0;
	}

	/**
	 * Apply image description.
	 *
	 * @param int    $attachment_id Attachment ID.
	 * @param string $value Description.
	 * @return bool
	 */
	public function apply_description( int $attachment_id, string $value ): bool {
		$result = wp_update_post(
			array(
				'ID'           => $attachment_id,
				'post_content' => $value,
			),
			true
		);
		return ! is_wp_error( $result ) && (int) $result > 0;
	}

	/**
	 * Normalize attachment URL for lookup.
	 *
	 * @param string $url Raw URL.
	 * @return string
	 */
	private function normalize_attachment_url_for_lookup( string $url ): string {
		$normalized = trim( $url );
		if ( '' === $normalized ) {
			return '';
		}

		$parts = wp_parse_url( $normalized );
		if ( ! is_array( $parts ) ) {
			return '';
		}

		$path = isset( $parts['path'] ) ? trim( (string) $parts['path'] ) : '';
		if ( '' === $path ) {
			return '';
		}

		$site_parts = wp_parse_url( site_url() );
		$home_parts = wp_parse_url( home_url() );
		$base_parts = is_array( $home_parts ) ? $home_parts : $site_parts;
		if ( ! is_array( $base_parts ) ) {
			return '';
		}

		$scheme = isset( $parts['scheme'] ) ? strtolower( (string) $parts['scheme'] ) : '';
		$host   = isset( $parts['host'] ) ? strtolower( (string) $parts['host'] ) : '';
		$port   = isset( $parts['port'] ) ? ':' . absint( $parts['port'] ) : '';

		$site_host   = is_array( $site_parts ) && isset( $site_parts['host'] ) ? strtolower( (string) $site_parts['host'] ) : '';
		$home_host   = is_array( $home_parts ) && isset( $home_parts['host'] ) ? strtolower( (string) $home_parts['host'] ) : '';
		$known_hosts = array_filter( array( $host, $site_host, $home_host ) );
		$known_hosts = array_map(
			static function ( string $value ): string {
				return (string) preg_replace( '/^www\./i', '', $value );
			},
			$known_hosts
		);
		$known_hosts = array_unique( $known_hosts );

		$base_scheme = isset( $base_parts['scheme'] ) ? strtolower( (string) $base_parts['scheme'] ) : 'http';
		$base_host   = isset( $base_parts['host'] ) ? strtolower( (string) $base_parts['host'] ) : '';
		$base_port   = isset( $base_parts['port'] ) ? ':' . absint( $base_parts['port'] ) : '';

		if ( '' === $host ) {
			$host = $base_host;
			$port = $base_port;
		}
		if ( '' === $scheme ) {
			$scheme = $base_scheme;
		}

		$host_no_www = preg_replace( '/^www\./i', '', $host );
		if ( in_array( $host_no_www, $known_hosts, true ) ) {
			$host = $base_host;
			$port = $base_port;
		}

		if ( '' === $host || '' === $scheme ) {
			return '';
		}

		return $scheme . '://' . $host . $port . $path;
	}

	/**
	 * Strip WordPress intermediate image size suffix.
	 *
	 * @param string $filename Basename.
	 * @return string
	 */
	private function strip_image_size_suffix( string $filename ): string {
		return (string) preg_replace( '/-\d+x\d+(?=\.(jpe?g|png|gif|webp|avif)$)/i', '', $filename );
	}

	/**
	 * Build normalized filename candidates for variant matching.
	 *
	 * @param string $basename Basename from URL.
	 * @return array<int,string>
	 */
	private function build_filename_candidates( string $basename ): array {
		$basename = trim( (string) $basename );
		if ( '' === $basename ) {
			return array();
		}

		$basename = (string) preg_replace( '/-\d+x\d+(?=\.[a-z0-9]+$)/i', '', $basename );
		$basename = (string) preg_replace( '/-scaled(?=\.[a-z0-9]+$)/i', '', $basename );
		$info     = pathinfo( $basename );
		$name     = isset( $info['filename'] ) ? (string) $info['filename'] : '';
		$ext      = isset( $info['extension'] ) ? strtolower( (string) $info['extension'] ) : '';
		if ( '' === $name ) {
			return array( $basename );
		}

		$candidates = array();
		$extensions = array_unique(
			array_filter(
				array(
					$ext,
					'webp',
					'jpg',
					'jpeg',
					'png',
					'gif',
					'avif',
				)
			)
		);

		foreach ( $extensions as $candidate_ext ) {
			$candidates[] = $name . '.' . $candidate_ext;
		}

		return array_values( array_unique( $candidates ) );
	}

	/**
	 * Narrow metadata candidates before reading attachment metadata rows.
	 *
	 * @param array<int,string> $filename_candidates Candidate filenames.
	 * @return array<int,int>
	 */
	private function find_attachment_ids_by_candidates( array $filename_candidates ): array {
		global $wpdb;

		if ( empty( $filename_candidates ) ) {
			return array();
		}

		$meta_conditions  = array();
		$title_conditions = array();
		$meta_params      = array();
		$title_params     = array();

		foreach ( array_values( array_unique( $filename_candidates ) ) as $candidate ) {
			$meta_conditions[]  = 'pm.meta_value LIKE %s';
			$title_conditions[] = 'p.post_title LIKE %s';
			$meta_params[]      = '%' . $wpdb->esc_like( (string) $candidate ) . '%';
			$title_params[]     = '%' . $wpdb->esc_like( (string) pathinfo( (string) $candidate, PATHINFO_FILENAME ) ) . '%';
		}
		$params = array_merge( $meta_params, $title_params );

		$sql  = "SELECT DISTINCT p.ID FROM {$wpdb->posts} p ";
		$sql .= "LEFT JOIN {$wpdb->postmeta} pm ON pm.post_id = p.ID ";
		$sql .= "AND pm.meta_key IN ('_wp_attached_file', '_wp_attachment_metadata') ";
		$sql .= "WHERE p.post_type = 'attachment' ";
		$sql .= "AND p.post_mime_type LIKE 'image/%%' ";
		$sql .= 'AND ((' . implode( ' OR ', $meta_conditions ) . ') OR (' . implode( ' OR ', $title_conditions ) . ')) ';
		$sql .= 'ORDER BY p.ID DESC LIMIT 200';

		$prepared = $wpdb->prepare( $sql, $params ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
		$results  = $wpdb->get_col( $prepared ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
		if ( ! is_array( $results ) ) {
			return array();
		}

		return array_map( 'intval', $results );
	}
}
