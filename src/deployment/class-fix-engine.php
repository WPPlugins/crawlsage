<?php
/**
 * Fix execution engine.
 */

namespace CrawlSage\Deployment;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// phpcs:ignoreFile WordPress.DB.PreparedSQL.InterpolatedNotPrepared
// phpcs:ignoreFile WordPress.DB.DirectDatabaseQuery.DirectQuery
// phpcs:ignoreFile WordPress.DB.DirectDatabaseQuery.NoCaching
// phpcs:ignoreFile WordPress.DB.SlowDBQuery.slow_db_query_meta_key

class Fix_Engine {

	/**
	 * Repository.
	 *
	 * @var \CrawlSage\Deployment\Fix_Repository
	 */
	private \CrawlSage\Deployment\Fix_Repository $repo;

	/**
	 * Adapters.
	 *
	 * @var array<int,\CrawlSage\Deployment\SEO_Adapter>
	 */
	private array $adapters;

	/**
	 * Target resolver.
	 *
	 * @var \CrawlSage\Discovery\Target_Resolver
	 */
	private \CrawlSage\Discovery\Target_Resolver $target_resolver;
	/**
	 * Media resolver.
	 *
	 * @var \CrawlSage\Discovery\Media_Resolver
	 */
	private \CrawlSage\Discovery\Media_Resolver $media_resolver;
	/**
	 * Validation helper service.
	 *
	 * @var \CrawlSage\Deployment\Fix_Validation_Service
	 */
	private \CrawlSage\Deployment\Fix_Validation_Service $validation_service;
	/**
	 * Provider dispatch service.
	 *
	 * @var \CrawlSage\Deployment\Provider_Dispatch_Service
	 */
	private \CrawlSage\Deployment\Provider_Dispatch_Service $provider_dispatch;
	/**
	 * Logging service.
	 *
	 * @var \CrawlSage\History\Fix_Logging_Service
	 */
	private \CrawlSage\History\Fix_Logging_Service $logging_service;

	/**
	 * Constructor.
	 */
	public function __construct() {
		$this->repo               = new \CrawlSage\Deployment\Fix_Repository();
		$this->target_resolver    = new \CrawlSage\Discovery\Target_Resolver();
		$this->media_resolver     = new \CrawlSage\Discovery\Media_Resolver();
		$this->validation_service = new \CrawlSage\Deployment\Fix_Validation_Service();
		$this->provider_dispatch  = new \CrawlSage\Deployment\Provider_Dispatch_Service();
		$this->logging_service    = new \CrawlSage\History\Fix_Logging_Service();
		$this->adapters           = array(
			new \CrawlSage\Deployment\Yoast_Adapter(),
			new \CrawlSage\Deployment\RankMath_Adapter(),
			new \CrawlSage\Deployment\Native_Adapter(),
		);
	}

	/**
	 * Execute fix request.
	 *
	 * @param array $payload Request payload.
	 * @return array<string,mixed>
	 */
	public function execute( array $payload ): array {
		$input      = $this->sanitize_payload( $payload );
		$validation = $this->validate_payload( $input );
		if ( is_wp_error( $validation ) ) {
			$code = strtoupper( (string) $validation->get_error_code() );
			if ( '' !== $input['fix_id'] && in_array( $code, array( 'UNSUPPORTED_FIX_TYPE', 'TARGET_NOT_FOUND', 'INVALID_TARGET', 'HOMEPAGE_NOT_FOUND', 'POST_NOT_FOUND', 'URL_RESOLUTION_FAILED' ), true ) ) {
				return $this->fail_and_store( $input, $code, $validation->get_error_message(), null, '' );
			}
			$this->logging_service->log( 'fix_failed', $validation->get_error_message(), array( 'code' => $code ) );
			return $this->error_result( $input['fix_id'], $code, $validation->get_error_message(), 400 );
		}

		$fix_id   = $input['fix_id'];
		$existing = $this->repo->find_by_fix_id( $fix_id );
		if ( is_array( $existing ) && 'processing' === (string) $existing['status'] ) {
			return $this->error_result( $fix_id, 'FIX_IN_PROGRESS', 'This fix is already being processed.', 409 );
		}
		if ( is_array( $existing ) && 'applied' === (string) $existing['status'] ) {
			$allow_overwrite = ! empty( $input['safety']['allow_overwrite'] )
				|| ! empty( $payload['allow_overwrite'] )
				|| ! empty( $payload['safety']['allow_overwrite'] )
				|| 'apply_' === $fix_id
				|| empty( $fix_id );
			if ( ! $allow_overwrite ) {
				return $this->error_result( $fix_id, 'DUPLICATE_FIX', 'Fix was already applied.', 409 );
			}
		}
		$overwrite_existing = is_array( $existing ) && 'applied' === (string) $existing['status'] && ( ! empty( $input['allow_overwrite'] ) || ! empty( $payload['allow_overwrite'] ) || ! empty( $payload['safety']['allow_overwrite'] ) || 'apply_' === $fix_id );
		if ( '' !== $fix_id && ! $overwrite_existing && ! $this->repo->claim_processing( $input ) ) {
			$claimed = $this->repo->find_by_fix_id( $fix_id );
			if ( is_array( $claimed ) && 'applied' === (string) $claimed['status'] ) {
				return $this->error_result( $fix_id, 'DUPLICATE_FIX', 'Fix was already applied.', 409 );
			}
			return $this->error_result( $fix_id, 'FIX_IN_PROGRESS', 'This fix is already being processed.', 409 );
		}

		$target = $this->resolve_target( $input );
		if ( is_wp_error( $target ) ) {
			$code = strtoupper( sanitize_text_field( (string) $target->get_error_code() ) );
			if ( '' === $code ) {
				$code = 'TARGET_NOT_FOUND';
			}
			$error_data = $target->get_error_data();
			\CrawlSage\Shared\Logger::log(
				'target_resolution_failed',
				$target->get_error_message(),
				array(
					'incoming_target' => $input['target'],
					'url'             => $input['url'],
					'is_homepage_url' => '' !== $input['url'] ? $this->is_homepage_url( $input['url'] ) : false,
					'fix_type'        => $input['fix_type'],
					'error_code'      => $code,
					'debug'           => is_array( $error_data ) ? $error_data : array(),
				)
			);
			$result = $this->fail_and_store( $input, $code, $target->get_error_message(), null, '' );
			if ( is_array( $error_data ) && ! empty( $error_data ) ) {
				$result['debug'] = $error_data;
			}
			return $result;
		}

		$this->log_target_resolution( $input, $target );
		$apply_validation = $this->validate_apply_target( $input, $target );
		if ( is_wp_error( $apply_validation ) ) {
			$code = strtoupper( sanitize_text_field( (string) $apply_validation->get_error_code() ) );
			if ( '' === $code ) {
				$code = 'TARGET_VALIDATION_FAILED';
			}
			return $this->fail_and_store( $input, $code, $apply_validation->get_error_message(), $target, '' );
		}

		if ( \CrawlSage\Shared\Fix_Types::IMAGE_ALT_TEXT === $input['fix_type'] ) {
			return $this->execute_image_alt_text_fix( $input, $target );
		}
		if ( in_array( $input['fix_type'], array( \CrawlSage\Shared\Fix_Types::IMAGE_TITLE, \CrawlSage\Shared\Fix_Types::IMAGE_CAPTION, \CrawlSage\Shared\Fix_Types::IMAGE_DESCRIPTION ), true ) ) {
			return $this->execute_media_text_fix( $input, $target );
		}

		if ( \CrawlSage\Shared\Fix_Types::FOCUS_KEYWORD === $input['fix_type'] ) {
			return $this->execute_focus_keyword_fix( $input, $target );
		}

		$current        = '';
		$adapter_name   = '';
		$write_mode     = 'meta';
		$adapter        = null;
		$rollback_state = array(
			'existed'   => true,
			'old_value' => '',
			'meta_key'  => '',
		);

		if ( 'post' === $target['type'] && 'meta_title' === $input['fix_type'] && 'post_title' === $input['field'] ) {
			$current                     = $this->get_post_title_value( (int) $target['id'] );
			$adapter_name                = 'wordpress_post';
			$write_mode                  = 'post_title';
			$rollback_state['existed']   = true;
			$rollback_state['old_value'] = $current;
		} else {
			$adapter = $this->select_adapter( $target, $input['fix_type'] );
			if ( ! $adapter ) {
				return $this->fail_and_store( $input, 'UNSUPPORTED_TARGET_TYPE', 'No adapter is available for this target/fix.', $target, '' );
			}
			$current        = $adapter->get_value( $target, $input['fix_type'] );
			$adapter_name   = $adapter->get_name();
			$rollback_state = $this->get_meta_state( $target, $adapter_name, $input['fix_type'], $current );
		}

		$allow_ow = ! empty( $input['allow_overwrite'] ) || ( is_string( $fix_id ) && 0 === strpos( $fix_id, 'apply_' ) );
		if ( '' !== $input['before'] && $current !== $input['before'] && ! $allow_ow ) {
			return $this->fail_and_store( $input, 'BEFORE_VALUE_MISMATCH', 'Current value does not match expected before value.', $target, $adapter_name );
		}

		$rollback_data = wp_json_encode(
			array(
				'fix_id'      => $fix_id,
				'target'      => $target,
				'fix_type'    => $input['fix_type'],
				'field'       => $input['field'],
				'before'      => $current,
				'existed'     => ! empty( $rollback_state['existed'] ),
				'old_value'   => (string) $rollback_state['old_value'],
				'meta_key'    => (string) $rollback_state['meta_key'],
				'adapter'     => $adapter_name,
				'write_mode'  => $write_mode,
				'captured_at' => current_time( 'mysql', true ),
			)
		);

		$applied = false;
		if ( 'post_title' === $write_mode ) {
			$applied = $this->set_post_title_value( (int) $target['id'], $input['after'] );
		} elseif ( $adapter instanceof \CrawlSage\Deployment\SEO_Adapter ) {
			$applied = $adapter->set_value( $target, $input['fix_type'], $input['after'] );
		}
		// WordPress update_* APIs return false when the stored value is already
		// identical. Treat that as an idempotent success after verification.
		if ( ! $applied && $current === $input['after'] ) {
			$applied = true;
		}

		if ( ! $applied ) {
			return $this->fail_and_store( $input, 'APPLY_FAILED', 'Failed to write value to the target.', $target, $adapter_name, $current, $rollback_data );
		}

		$verified = '';
		if ( 'post_title' === $write_mode ) {
			$verified = $this->get_post_title_value( (int) $target['id'] );
		} elseif ( $adapter instanceof \CrawlSage\Deployment\SEO_Adapter ) {
			$verified = $adapter->get_value( $target, $input['fix_type'] );
		}

		if ( $verified !== $input['after'] ) {
			return $this->fail_and_store( $input, 'VERIFY_FAILED', 'Value verification failed after apply.', $target, $adapter_name, $current, $rollback_data );
		}

		$this->upsert_fix_row(
			$fix_id,
			array(
				'fix_id'         => $fix_id,
				'issue_id'       => $input['issue_id'],
				'url'            => $input['url'],
				'url_hash'       => '' !== $input['url'] ? hash( 'sha256', $this->normalize_url( $input['url'] ) ) : '',
				'target_type'    => $target['type'],
				'target_subtype' => $target['subtype'],
				'target_id'      => $target['id'],
				'fix_type'       => $input['fix_type'],
				'field_name'     => $input['field'],
				'adapter'        => $adapter_name,
				'before_value'   => $current,
				'after_value'    => $input['after'],
				'status'         => 'applied',
				'error_message'  => '',
				'rollback_data'  => $rollback_data,
				'applied_at'     => current_time( 'mysql', true ),
				'updated_at'     => current_time( 'mysql', true ),
				'created_at'     => current_time( 'mysql', true ),
			)
		);

		\CrawlSage\Shared\Logger::log(
			'fix_applied',
			'Fix applied successfully.',
			array(
				'fix_id'         => $fix_id,
				'fix_type'       => $input['fix_type'],
				'target'         => $target,
				'adapter'        => $adapter_name,
				'provider'       => $adapter_name,
				'updated_fields' => array( $input['field'] ),
				'taxonomy'       => 'term' === $target['type'] ? $target['subtype'] : '',
				'term_id'        => 'term' === $target['type'] ? (int) $target['id'] : 0,
				'author_slug'    => 'author' === $target['type'] ? $input['target_slug'] : '',
				'author_id'      => 'author' === $target['type'] ? (int) $target['id'] : 0,
				'slug'           => $input['target_slug'],
			)
		);

		return array(
			'success'            => true,
			'fix_id'             => $fix_id,
			'status'             => 'applied',
			'message'            => 'Fix applied successfully.',
			'target'             => $target,
			'rollback_available' => true,
			'http_status'        => 200,
		);
	}

	/**
	 * Get fix status by id.
	 *
	 * @param string $fix_id Fix ID.
	 * @return array<string,mixed>
	 */
	public function get_fix_status( string $fix_id ): array {
		$row = $this->repo->find_by_fix_id( sanitize_text_field( $fix_id ) );
		if ( ! is_array( $row ) ) {
			return array(
				'success'     => false,
				'code'        => 'FIX_NOT_FOUND',
				'message'     => 'Fix not found.',
				'http_status' => 404,
			);
		}

		return array(
			'success'     => true,
			'fix_id'      => sanitize_text_field( (string) $row['fix_id'] ),
			'status'      => sanitize_text_field( (string) $row['status'] ),
			'fix_type'    => sanitize_text_field( (string) $row['fix_type'] ),
			'target_type' => sanitize_text_field( (string) $row['target_type'] ),
			'target_id'   => (int) $row['target_id'],
			'adapter'     => sanitize_text_field( (string) $row['adapter'] ),
			'applied_at'  => sanitize_text_field( (string) $row['applied_at'] ),
			'error'       => sanitize_textarea_field( (string) $row['error_message'] ),
			'http_status' => 200,
		);
	}

	/**
	 * Rollback a previously applied fix.
	 *
	 * @param array $payload Rollback payload.
	 * @return array<string,mixed>
	 */
	public function rollback_fix( array $payload ): array {
		$fix_id            = sanitize_text_field( (string) ( $payload['fix_id'] ?? '' ) );
		$issue_id          = sanitize_text_field( (string) ( $payload['issue_id'] ?? '' ) );
		$applied_change_id = sanitize_text_field( (string) ( $payload['applied_change_id'] ?? '' ) );
		$body_keys         = array_map( 'sanitize_text_field', array_keys( $payload ) );

		\CrawlSage\Shared\Logger::log(
			'rollback_requested',
			'Rollback requested.',
			array(
				'fix_id'            => $fix_id,
				'issue_id'          => $issue_id,
				'applied_change_id' => $applied_change_id,
				'body_keys'         => $body_keys,
			)
		);

		if ( '' === $fix_id ) {
			return $this->error_result( '', 'INVALID_PAYLOAD', 'Fix ID is required.', 400 );
		}

		$row = $this->repo->find_by_fix_id( $fix_id );
		if ( ! is_array( $row ) && '' !== $issue_id ) {
			$row = $this->repo->find_latest_by_issue_id( $issue_id );
		}
		if ( ! is_array( $row ) && '' !== $applied_change_id ) {
			$row = $this->repo->find_latest_by_applied_change_id( $applied_change_id );
		}
		if ( ! is_array( $row ) ) {
			$page_url  = sanitize_text_field( (string) ( $payload['page_url'] ?? $payload['url'] ?? '' ) );
			$field     = sanitize_text_field( (string) ( $payload['field'] ?? $payload['fix_type'] ?? '' ) );
			$old_value = sanitize_text_field( (string) ( $payload['old_value'] ?? $payload['before_value'] ?? '' ) );
			$post_id   = ! empty( $page_url ) ? url_to_postid( $page_url ) : absint( $payload['target_id'] ?? 0 );

			if ( $post_id > 0 && '' !== $field && get_post( $post_id ) ) {
				$fix_type = strtolower( $field );
				if ( in_array( $fix_type, array( 'seo_title', 'title', 'meta_title' ), true ) ) {
					$fix_type = 'meta_title';
				} elseif ( in_array( $fix_type, array( 'meta_description', 'meta', 'description' ), true ) ) {
					$fix_type = 'meta_description';
				} elseif ( in_array( $fix_type, array( 'keywords', 'keyword', 'focus_keyword' ), true ) ) {
					$fix_type = 'focus_keyword';
				} elseif ( in_array( $fix_type, array( 'alt_text', 'image', 'image_alt_text' ), true ) ) {
					$fix_type = 'image_alt_text';
				}

				$adapters      = array( 'rank_math', 'yoast', 'crawlsage' );
				$old_val_lower = strtolower( trim( $old_value ) );
				// Exact audit placeholders only; real values such as "Missing Persons Guide" must be restored.
				$is_empty = in_array( $old_val_lower, array( '', 'missing', 'not set', 'none', 'n/a', 'missing or invalid' ), true );

				foreach ( $adapters as $adapter ) {
					$meta_key = $this->resolve_meta_key_by_adapter( $adapter, 'post', $fix_type );
					if ( '' !== $meta_key ) {
						if ( $is_empty ) {
							delete_post_meta( $post_id, $meta_key );
						} elseif ( 'crawlsage' === $adapter || metadata_exists( 'post', $post_id, $meta_key ) ) {
							// Don't create Yoast / Rank Math keys a post never had.
							update_post_meta( $post_id, $meta_key, $old_value );
						}
					}
				}

				if ( 'meta_description' === $fix_type ) {
					if ( $is_empty ) {
						delete_post_meta( $post_id, '_crawlsage_meta_description' );
					} else {
						update_post_meta( $post_id, '_crawlsage_meta_description', $old_value );
					}
				} elseif ( 'meta_title' === $fix_type ) {
					if ( $is_empty ) {
						delete_post_meta( $post_id, '_crawlsage_meta_title' );
					} else {
						update_post_meta( $post_id, '_crawlsage_meta_title', $old_value );
					}
				} elseif ( 'focus_keyword' === $fix_type ) {
					if ( $is_empty ) {
						delete_post_meta( $post_id, '_crawlsage_focus_keyword' );
					} else {
						update_post_meta( $post_id, '_crawlsage_focus_keyword', $old_value );
					}
				}

				return array(
					'success'      => true,
					'fix_id'       => $fix_id,
					'status'       => 'rolled_back',
					'message'      => 'Fix rolled back successfully via fallback.',
					'before_value' => $old_value,
					'http_status'  => 200,
				);
			}

			$result = $this->error_result( $fix_id, 'FIX_NOT_FOUND', 'Fix record was not found.', 404 );
			if ( $this->is_local_debug_mode() ) {
				$result['debug'] = array(
					'fix_id_received'            => $fix_id,
					'issue_id_received'          => $issue_id,
					'applied_change_id_received' => $applied_change_id,
				);
			}
			return $result;
		}

		if ( ! empty( $row['fix_id'] ) ) {
			$fix_id = (string) $row['fix_id'];
		}

		if ( 'rolled_back' === (string) $row['status'] ) {
			return $this->error_result( $fix_id, 'ALREADY_ROLLED_BACK', 'Fix is already rolled back.', 409 );
		}
		if ( 'applied' !== (string) $row['status'] || ! $this->repo->transition_status( $fix_id, 'applied', 'rolling_back' ) ) {
			return $this->error_result( $fix_id, 'ROLLBACK_IN_PROGRESS', 'This fix is being changed by another request.', 409 );
		}

		$rollback_data = json_decode( (string) $row['rollback_data'], true );
		if ( ! is_array( $rollback_data ) ) {
			$this->repo->transition_status( $fix_id, 'rolling_back', 'applied' );
			return $this->error_result( $fix_id, 'ROLLBACK_DATA_MISSING', 'Rollback data is missing.', 400 );
		}

		$target_type = sanitize_text_field( (string) $row['target_type'] );
		$target_id   = absint( $row['target_id'] );
		$fix_type    = sanitize_text_field( (string) $row['fix_type'] );
		$field_name  = sanitize_text_field( (string) $row['field_name'] );
		$adapter     = sanitize_text_field( (string) $row['adapter'] );
		$subtype     = sanitize_text_field( (string) $row['target_subtype'] );

		$old_value  = array_key_exists( 'old_value', $rollback_data ) ? (string) $rollback_data['old_value'] : (string) $row['before_value'];
		$existed    = isset( $rollback_data['existed'] ) ? (bool) $rollback_data['existed'] : true;
		$write_mode = isset( $rollback_data['write_mode'] ) ? sanitize_text_field( (string) $rollback_data['write_mode'] ) : 'meta';

		// For post-type targets, always look up the EARLIEST fix record for this
		// post + fix_type combination. This guarantees we restore the true original
		// value (captured before the very first CrawlSage deployment), rather than
		// a value from a previous AI re-application that may have been stored as
		// before_value in subsequent fix rows.
		if ( 'post' === $target_type && $target_id > 0 ) {
			$earliest = $this->repo->find_earliest_by_target( $target_id, $fix_type );
			if ( is_array( $earliest ) && '' !== (string) $earliest['fix_id'] ) {
				// Use the earliest before_value as the canonical original
				$earliest_before = (string) $earliest['before_value'];
				$earliest_rd     = json_decode( (string) $earliest['rollback_data'], true );
				$earliest_before_rd = is_array( $earliest_rd ) && array_key_exists( 'old_value', $earliest_rd )
					? (string) $earliest_rd['old_value']
					: $earliest_before;

				// Only use earliest if it is different from the current after_value
				// (prevents loops where the earliest record itself was a re-apply)
				$earliest_after = (string) $earliest['after_value'];
				if ( $earliest_before_rd !== $earliest_after ) {
					$old_value = $earliest_before_rd;
					$existed   = is_array( $earliest_rd ) && isset( $earliest_rd['existed'] )
						? (bool) $earliest_rd['existed']
						: ( '' !== $earliest_before_rd );
				}
			}
		}

		$restored = false;
		if ( 'post' === $target_type && 'meta_title' === $fix_type && 'post_title' === $field_name ) {
			$restored = $this->set_post_title_value( $target_id, $old_value );
		} elseif ( 'attachment_post_field' === $write_mode && 'attachment' === $target_type ) {
			$restored = $this->restore_attachment_post_field( $target_id, $field_name, $old_value );
		} else {
			$meta_key = $this->resolve_meta_key_by_adapter( $adapter, $target_type, $fix_type );
			if ( '' === $meta_key ) {
				$this->repo->transition_status( $fix_id, 'rolling_back', 'applied' );
				return $this->error_result( $fix_id, 'ROLLBACK_FAILED', 'Failed to restore previous value.', 400 );
			}

			if ( 'term' === $target_type ) {
				$restored = $this->restore_term_meta_value( $target_id, $meta_key, $old_value, $existed );
			} elseif ( 'author' === $target_type ) {
				$restored = $this->restore_user_meta_value( $target_id, $meta_key, $old_value, $existed );
			} elseif ( 'homepage' === $target_type ) {
				$restored = $this->restore_homepage_option_value( $meta_key, $old_value, $existed );
			} else {
				$restored = $this->restore_post_meta_value( $target_id, $meta_key, $old_value, $existed );
			}

			// Always sync back the native _crawlsage_* mirror keys so the
			// plugin's frontend hooks and Puppeteer verification both pick up
			// the rolled-back (original) value.
			if ( 'post' === $target_type && $target_id > 0 ) {
				if ( 'meta_description' === $fix_type ) {
					if ( '' === $old_value || ! $existed ) {
						delete_post_meta( $target_id, '_crawlsage_meta_description' );
					} else {
						update_post_meta( $target_id, '_crawlsage_meta_description', $old_value );
					}
				} elseif ( 'meta_title' === $fix_type ) {
					if ( '' === $old_value || ! $existed ) {
						delete_post_meta( $target_id, '_crawlsage_meta_title' );
					} else {
						update_post_meta( $target_id, '_crawlsage_meta_title', $old_value );
					}
				} elseif ( 'focus_keyword' === $fix_type ) {
					if ( '' === $old_value || ! $existed ) {
						delete_post_meta( $target_id, '_crawlsage_focus_keyword' );
					} else {
						update_post_meta( $target_id, '_crawlsage_focus_keyword', $old_value );
					}
				}
			}
		}

		if ( ! $restored ) {
			$this->repo->transition_status( $fix_id, 'rolling_back', 'applied' );
			return $this->error_result( $fix_id, 'ROLLBACK_FAILED', 'Failed to restore previous value.', 400 );
		}

		if ( ! $this->repo->transition_status( $fix_id, 'rolling_back', 'rolled_back' ) ) {
			return $this->error_result( $fix_id, 'ROLLBACK_IN_PROGRESS', 'This fix is being changed by another request.', 409 );
		}

		// Notify SaaS Cloud Backend of Rollback
		try {
			$client             = new \CrawlSage\API\Client();
			$audit_id_to_notify = ! empty( $row['audit_id'] ) ? (string) $row['audit_id'] : ( ! empty( $rollback_data['audit_id'] ) ? (string) $rollback_data['audit_id'] : '' );
			$issue_id_to_notify = ! empty( $applied_change_id ) ? $applied_change_id : ( ! empty( $issue_id ) ? $issue_id : ( ! empty( $rollback_data['applied_change_id'] ) ? (string) $rollback_data['applied_change_id'] : ( ! empty( $row['issue_id'] ) ? (string) $row['issue_id'] : $fix_id ) ) );
			$client->rollback_issue( $audit_id_to_notify, $issue_id_to_notify );
		} catch ( \Throwable $e ) {
			\CrawlSage\Shared\Logger::log( 'rollback_backend_notify_failed', $e->getMessage() );
		}

		\CrawlSage\Shared\Logger::log(
			'fix_rolled_back',
			'image_alt_text' === $fix_type ? 'Image alt text rolled back successfully' : 'Fix rolled back successfully',
			array(
				'fix_id'      => $fix_id,
				'issue_id'    => $issue_id,
				'fix_type'    => $fix_type,
				'target_type' => $target_type,
				'target_id'   => $target_id,
				'adapter'     => $adapter,
			)
		);

		return array(
			'success'      => true,
			'fix_id'       => $fix_id,
			'status'       => 'rolled_back',
			'message'      => 'Fix rolled back successfully.',
			'before_value' => $old_value,
			'http_status'  => 200,
		);
	}

	/**
	 * Determine whether local/dev debug output can be included.
	 *
	 * @return bool
	 */
	private function is_local_debug_mode(): bool {
		if ( function_exists( 'wp_get_environment_type' ) ) {
			$env = wp_get_environment_type();
			if ( in_array( $env, array( 'local', 'development' ), true ) ) {
				return true;
			}
		}

		return defined( 'WP_DEBUG' ) && WP_DEBUG;
	}

	private function sanitize_payload( array $payload ): array {
		$target = isset( $payload['target'] ) && is_array( $payload['target'] ) ? $this->sanitize_target_payload( $payload['target'] ) : array();
		$fix    = isset( $payload['fix'] ) && is_array( $payload['fix'] ) ? $payload['fix'] : array();
		$safety = isset( $payload['safety'] ) && is_array( $payload['safety'] ) ? $payload['safety'] : array();

		$fix_id   = sanitize_text_field( (string) ( $payload['fix_id'] ?? $payload['pluginFixId'] ?? $payload['id'] ?? $fix['fix_id'] ?? $fix['id'] ?? '' ) );
		$issue_id = sanitize_text_field( (string) ( $payload['issue_id'] ?? $payload['issueId'] ?? $fix['issue_id'] ?? '' ) );
		if ( '' === $fix_id && '' !== $issue_id ) {
			$fix_id = 'apply_' . $issue_id;
		}

		$raw_type = (string) ( $fix['type'] ?? $fix['field'] ?? $payload['fix_type'] ?? $payload['type'] ?? $payload['field'] ?? '' );
		$fix_type = $this->normalize_fix_type( sanitize_text_field( $raw_type ) );
		$field    = sanitize_text_field( (string) ( $fix['field'] ?? $payload['field'] ?? $payload['field_name'] ?? $fix_type ) );
		if ( \CrawlSage\Shared\Fix_Types::FOCUS_KEYWORD === $fix_type ) {
			$field = \CrawlSage\Shared\Fix_Types::FOCUS_KEYWORD;
		}

		$before = sanitize_textarea_field( (string) ( $fix['before'] ?? $payload['before'] ?? $payload['before_value'] ?? $payload['current_value'] ?? $fix['current_value'] ?? '' ) );
		$after  = sanitize_textarea_field( (string) ( $fix['after'] ?? $payload['after'] ?? $payload['after_value'] ?? $payload['value'] ?? $fix['value'] ?? $payload['suggestedContent'] ?? $fix['suggestedContent'] ?? $payload['suggested_value'] ?? $fix['suggested_value'] ?? '' ) );

		return array(
			'fix_id'           => $fix_id,
			'issue_id'         => $issue_id,
			'url'              => esc_url_raw( (string) ( $payload['url'] ?? $payload['normalized_url'] ?? $payload['target_url'] ?? '' ) ),
			'target'           => $target,
			'target_type'      => sanitize_text_field( (string) ( $target['type'] ?? '' ) ),
			'target_subtype'   => sanitize_text_field( (string) ( $target['subtype'] ?? $target['object_subtype'] ?? '' ) ),
			'taxonomy'         => sanitize_text_field( (string) ( $target['taxonomy'] ?? '' ) ),
			'target_id'        => absint( $target['id'] ?? $target['object_id'] ?? 0 ),
			'target_slug'      => sanitize_title( (string) ( $target['slug'] ?? '' ) ),
			'target_image_url' => esc_url_raw( (string) ( $target['image_url'] ?? '' ) ),
			'fix_type'         => $fix_type,
			'field'            => $field,
			'before'           => $before,
			'after'            => $after,
			'allow_overwrite'  => ! empty( $safety['allow_overwrite'] ) || ! empty( $payload['allow_overwrite'] ),
		);
	}

	private function validate_payload( array $input ) {
		$basic_validation = $this->validation_service->validate_required_fields( $input );
		if ( is_wp_error( $basic_validation ) ) {
			if ( 'UNSUPPORTED_FIX_TYPE' === (string) $basic_validation->get_error_code() ) {
				return new \WP_Error( 'UNSUPPORTED_FIX_TYPE', 'Unsupported fix type.' );
			}
			return $basic_validation;
		}

		$has_target = ! empty( $input['target'] );
		if ( $has_target ) {
			if ( ! in_array( $input['target_type'], array( 'homepage', 'post', 'page', 'cpt', 'content', 'term', 'category', 'tag', 'taxonomy', 'archive', 'author', 'media', 'attachment' ), true ) ) {
				return new \WP_Error( 'UNSUPPORTED_TARGET_TYPE', 'Unsupported target type.' );
			}
			if ( in_array( $input['target_type'], array( 'post', 'page', 'cpt' ), true ) && 0 === $input['target_id'] ) {
				return new \WP_Error( 'INVALID_PAYLOAD', 'Target ID is required when target is provided.' );
			}
			if ( 'content' === $input['target_type'] && 0 === $input['target_id'] && '' === $input['target_slug'] ) {
				return new \WP_Error( 'INVALID_PAYLOAD', 'Content target requires object ID or slug.' );
			}
			if ( in_array( $input['target_type'], array( 'term', 'category', 'tag', 'taxonomy' ), true ) && 0 === $input['target_id'] && '' === $input['target_slug'] ) {
				return new \WP_Error( 'INVALID_PAYLOAD', 'Term ID or slug is required for taxonomy targets.' );
			}
			if ( 'author' === $input['target_type'] && 0 === $input['target_id'] && '' === $input['target_slug'] ) {
				return new \WP_Error( 'INVALID_PAYLOAD', 'Author target requires user ID or slug.' );
			}
			if ( in_array( $input['target_type'], array( 'media', 'attachment' ), true ) && 0 === $input['target_id'] && '' === $input['target_image_url'] && '' === $input['url'] ) {
				return new \WP_Error( 'INVALID_PAYLOAD', 'Media target requires attachment ID or image URL.' );
			}
		} elseif ( '' === $input['url'] ) {
			return new \WP_Error( 'INVALID_PAYLOAD', 'Target object or URL is required.' );
		}

		return true;
	}

	private function normalize_fix_type( string $fix_type ): string {
		$normalized = strtolower( trim( $fix_type ) );
		if ( in_array( $normalized, array( 'meta_description', 'meta_desc', 'meta_desc_length', 'description' ), true ) ) {
			return 'meta_description';
		}
		if ( in_array( $normalized, array( 'meta_title', 'title', 'title_length', 'post_title' ), true ) ) {
			return 'meta_title';
		}
		if ( in_array( $normalized, array( 'alt_text', 'image_alt', 'missing_alt_text', 'image_alt_attribute' ), true ) ) {
			return 'image_alt_text';
		}
		if ( in_array( $normalized, array( 'focus_keyword', 'keyword', 'focus_keywords', 'seo_keyword', 'primary_keyword' ), true ) ) {
			return 'focus_keyword';
		}
		if ( in_array( $normalized, array( 'attachment_title', 'media_title' ), true ) ) {
			return 'image_title';
		}
		if ( in_array( $normalized, array( 'attachment_caption', 'media_caption' ), true ) ) {
			return 'image_caption';
		}
		if ( in_array( $normalized, array( 'attachment_description', 'media_description', 'image_desc' ), true ) ) {
			return 'image_description';
		}
		return $normalized;
	}

	private function resolve_target( array $input ) {
		if ( in_array( $input['fix_type'], array( \CrawlSage\Shared\Fix_Types::IMAGE_ALT_TEXT, \CrawlSage\Shared\Fix_Types::IMAGE_TITLE, \CrawlSage\Shared\Fix_Types::IMAGE_CAPTION, \CrawlSage\Shared\Fix_Types::IMAGE_DESCRIPTION ), true ) ) {
			$media_target = ! empty( $input['target'] ) ? $input['target'] : array();
			if ( '' === (string) ( $media_target['image_url'] ?? '' ) ) {
				$media_target['image_url'] = $input['target_image_url'] ?: $input['url'];
			}
			return $this->media_resolver->resolve_attachment( $media_target );
		}

		return $this->target_resolver->resolve_target( $input );
	}

	/**
	 * Resolve attachment target from URL.
	 *
	 * @param string $url Image URL.
	 * @return array<string,mixed>|\WP_Error
	 */
	private function resolve_attachment_target_from_url( string $url ) {
		$resolution    = $this->resolve_attachment_id_from_url( $url );
		$attachment_id = (int) ( $resolution['attachment_id'] ?? 0 );
		if ( $attachment_id <= 0 ) {
			return new \WP_Error( 'TARGET_NOT_FOUND', 'Could not resolve image attachment from URL.' );
		}

		$attachment = get_post( $attachment_id );
		if ( ! $attachment instanceof \WP_Post || 'attachment' !== $attachment->post_type ) {
			return new \WP_Error( 'TARGET_NOT_FOUND', 'Could not resolve image attachment from URL.' );
		}

		\CrawlSage\Shared\Logger::log(
			'attachment_resolved',
			'Image attachment resolved successfully.',
			array(
				'input_url'     => trim( html_entity_decode( $url ) ),
				'attachment_id' => $attachment_id,
				'method'        => sanitize_text_field( (string) ( $resolution['method'] ?? 'native' ) ),
			)
		);

		return array(
			'type'    => 'attachment',
			'subtype' => 'image',
			'id'      => $attachment_id,
		);
	}

	/**
	 * Resolve attachment ID from image URL, including resized image URLs.
	 *
	 * @param string $url Image URL.
	 * @return array<string,mixed>
	 */
	private function resolve_attachment_id_from_url( string $url ): array {
		global $wpdb;

		$input_url       = trim( html_entity_decode( (string) $url ) );
		$clean_url       = strtok( $input_url, '?' );
		$clean_url       = false === $clean_url ? $input_url : $clean_url;
		$clean_url       = trim( urldecode( (string) $clean_url ) );
		$normalized_url  = $this->normalize_attachment_url_for_lookup( $clean_url );
		$uploads         = wp_upload_dir();
		$uploads_baseurl = isset( $uploads['baseurl'] ) ? rtrim( (string) $uploads['baseurl'], '/' ) : '';
		$parsed          = wp_parse_url( $normalized_url );
		$path            = is_array( $parsed ) && isset( $parsed['path'] ) ? (string) $parsed['path'] : '';
		$basename        = '' !== $path ? wp_basename( $path ) : '';
		$stripped_name   = $this->strip_image_size_suffix( $basename );
		$original_url    = '';
		$relative_path   = '';
		$tried_native    = false;
		$tried_stripped  = false;

		if ( '' === $normalized_url ) {
			\CrawlSage\Shared\Logger::log(
				'attachment_resolution_failed',
				'Could not resolve image attachment from URL.',
				array(
					'input_url'           => $input_url,
					'normalized_url'      => $normalized_url,
					'basename'            => $basename,
					'relative_path'       => $relative_path,
					'original_candidate'  => $original_url,
					'tried_native'        => $tried_native,
					'tried_size_stripped' => $tried_stripped,
					'uploads_baseurl'     => $uploads_baseurl,
				)
			);

			return array(
				'attachment_id' => 0,
				'method'        => 'not_found',
			);
		}

		$tried_native  = true;
		$attachment_id = absint( attachment_url_to_postid( $normalized_url ) );
		if ( $attachment_id > 0 ) {
			return array(
				'attachment_id' => $attachment_id,
				'method'        => 'native',
			);
		}

		if ( '' !== $basename && '' !== $stripped_name && $stripped_name !== $basename ) {
			$tried_stripped = true;
			$original_url   = str_replace( $basename, $stripped_name, $normalized_url );
			$attachment_id  = absint( attachment_url_to_postid( $original_url ) );
			if ( $attachment_id > 0 ) {
				return array(
					'attachment_id' => $attachment_id,
					'method'        => 'size_stripped',
				);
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
				return array(
					'attachment_id' => $attachment_id,
					'method'        => 'attached_file',
				);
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
					$original_url = '' !== $original_url ? $original_url : str_replace( $basename, $stripped_name, $normalized_url );
					return array(
						'attachment_id' => $attachment_id,
						'method'        => 'attached_file',
					);
				}
			}
		}

		$attachment_ids = $wpdb->get_col(
			"SELECT ID FROM {$wpdb->posts}
			WHERE post_type = 'attachment'
			AND post_mime_type LIKE 'image/%'"
		);
		if ( is_array( $attachment_ids ) ) {
			foreach ( $attachment_ids as $attachment_post_id ) {
				$meta = wp_get_attachment_metadata( (int) $attachment_post_id );
				if ( ! is_array( $meta ) ) {
					continue;
				}

				$file_name = isset( $meta['file'] ) ? wp_basename( (string) $meta['file'] ) : '';
				if ( '' !== $basename && '' !== $file_name && $file_name === $basename ) {
					return array(
						'attachment_id' => (int) $attachment_post_id,
						'method'        => 'metadata_sizes',
					);
				}

				if ( isset( $meta['sizes'] ) && is_array( $meta['sizes'] ) ) {
					foreach ( $meta['sizes'] as $size ) {
						$size_file = is_array( $size ) && isset( $size['file'] ) ? (string) $size['file'] : '';
						if ( '' !== $basename && '' !== $size_file && $size_file === $basename ) {
							return array(
								'attachment_id' => (int) $attachment_post_id,
								'method'        => 'metadata_sizes',
							);
						}
					}
				}
			}
		}

		$fallback_basename = '' !== $stripped_name ? $stripped_name : $basename;
		$title_stem        = pathinfo( $fallback_basename, PATHINFO_FILENAME );
		if ( '' !== $fallback_basename || '' !== $title_stem ) {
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
		}

		\CrawlSage\Shared\Logger::log(
			'attachment_resolution_failed',
			'Could not resolve image attachment from URL.',
			array(
				'input_url'           => $input_url,
				'normalized_url'      => $normalized_url,
				'basename'            => $basename,
				'relative_path'       => $relative_path,
				'original_candidate'  => $original_url,
				'tried_native'        => $tried_native,
				'tried_size_stripped' => $tried_stripped,
				'uploads_baseurl'     => $uploads_baseurl,
			)
		);

		return array(
			'attachment_id' => 0,
			'method'        => 'not_found',
		);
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
		$known_hosts = array_filter(
			array(
				$host,
				$site_host,
				$home_host,
			)
		);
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

	private function sanitize_target_payload( array $target ): array {
		return array(
			'type'           => sanitize_text_field( (string) ( $target['type'] ?? '' ) ),
			'object_type'    => sanitize_text_field( (string) ( $target['object_type'] ?? '' ) ),
			'object_id'      => absint( $target['object_id'] ?? 0 ),
			'object_subtype' => sanitize_text_field( (string) ( $target['object_subtype'] ?? '' ) ),
			'id'             => absint( $target['id'] ?? 0 ),
			'user_id'        => absint( $target['user_id'] ?? 0 ),
			'term_id'        => absint( $target['term_id'] ?? 0 ),
			'slug'           => sanitize_title( (string) ( $target['slug'] ?? '' ) ),
			'subtype'        => sanitize_text_field( (string) ( $target['subtype'] ?? '' ) ),
			'taxonomy'       => sanitize_text_field( (string) ( $target['taxonomy'] ?? '' ) ),
			'image_url'      => esc_url_raw( (string) ( $target['image_url'] ?? '' ) ),
			'attachment_id'  => absint( $target['attachment_id'] ?? 0 ),
			'image_class'    => sanitize_text_field( (string) ( $target['image_class'] ?? $target['class'] ?? '' ) ),
			'image_html'     => sanitize_textarea_field( (string) ( $target['image_html'] ?? '' ) ),
			'block_name'     => sanitize_text_field( (string) ( $target['block_name'] ?? '' ) ),
		);
	}

	private function is_ignored_image_candidate( string $image_url, array $target ): bool {
		$url   = strtolower( trim( $image_url ) );
		$class = strtolower( (string) ( $target['image_class'] ?? $target['class'] ?? '' ) );
		$html  = strtolower( (string) ( $target['image_html'] ?? '' ) );

		$needles = array(
			'gravatar.com',
			'gravatar.',
			'/avatar/',
			'avatar.',
			'wp-includes/images/smilies',
			'emoji',
			'/wp-content/plugins/',
			'/wp-content/themes/',
		);
		foreach ( $needles as $needle ) {
			if ( ( '' !== $url && false !== strpos( $url, $needle ) ) || ( '' !== $class && false !== strpos( $class, $needle ) ) || ( '' !== $html && false !== strpos( $html, $needle ) ) ) {
				return true;
			}
		}

		$avatar_markers = array( 'avatar', 'gravatar', 'emoji', 'comment-author' );
		foreach ( $avatar_markers as $marker ) {
			if ( false !== strpos( $class, $marker ) || false !== strpos( $html, $marker ) ) {
				return true;
			}
		}

		return false;
	}

	private function resolve_context_post_id( array $input ): int {
		$target  = isset( $input['target'] ) && is_array( $input['target'] ) ? $input['target'] : array();
		$post_id = absint( $target['post_id'] ?? 0 );
		if ( $post_id > 0 ) {
			return $post_id;
		}

		if ( in_array( (string) ( $target['type'] ?? '' ), array( 'post', 'page', 'cpt', 'content' ), true ) ) {
			$post_id = absint( $target['id'] ?? $target['object_id'] ?? 0 );
			if ( $post_id > 0 ) {
				return $post_id;
			}
		}

		$post_id = absint( $input['target_id'] ?? 0 );
		if ( $post_id > 0 ) {
			return $post_id;
		}

		$url = (string) ( $input['url'] ?? '' );
		if ( '' !== $url ) {
			return absint( url_to_postid( $url ) );
		}

		return 0;
	}

	private function can_update_attachment_for_context( int $attachment_id, int $post_id ): bool {
		if ( ! function_exists( 'current_user_can' ) ) {
			return true;
		}
		if ( is_user_logged_in() ) {
			return current_user_can( 'edit_post', $attachment_id ) && current_user_can( 'edit_post', $post_id );
		}
		return true;
	}

	private function verify_attachment_association_with_post( int $attachment_id, int $post_id, string $image_url ): array {
		$post = get_post( $post_id );
		if ( ! $post instanceof \WP_Post ) {
			return array(
				'valid'  => false,
				'source' => 'none',
			);
		}

		if ( (int) get_post_thumbnail_id( $post_id ) === $attachment_id ) {
			return array(
				'valid'  => true,
				'source' => 'featured_image',
			);
		}

		$content = (string) $post->post_content;
		if ( '' === $content ) {
			return array(
				'valid'  => false,
				'source' => 'none',
			);
		}
		if ( preg_match( '/wp-image-' . preg_quote( (string) $attachment_id, '/' ) . '\b/i', $content ) ) {
			return array(
				'valid'  => true,
				'source' => 'wp-image-class',
			);
		}
		if ( preg_match( '/"id"\s*:\s*' . preg_quote( (string) $attachment_id, '/' ) . '\b/', $content ) ) {
			return array(
				'valid'  => true,
				'source' => 'gutenberg-image-block',
			);
		}
		if ( preg_match( '/data-id=["\']' . preg_quote( (string) $attachment_id, '/' ) . '["\']/i', $content ) ) {
			return array(
				'valid'  => true,
				'source' => 'content-data-id',
			);
		}

		$attachment_url = wp_get_attachment_url( $attachment_id );
		if ( '' !== $attachment_url && false !== strpos( $content, $attachment_url ) ) {
			return array(
				'valid'  => true,
				'source' => 'content-attachment-url',
			);
		}
		if ( '' !== $image_url && false !== strpos( $content, $image_url ) ) {
			return array(
				'valid'  => true,
				'source' => 'content-image-url',
			);
		}

		return array(
			'valid'  => false,
			'source' => 'none',
		);
	}

	private function sync_content_image_alt( int $post_id, int $attachment_id, string $alt_text ): void {
		$post = get_post( $post_id );
		if ( ! $post instanceof \WP_Post ) {
			return;
		}

		$content = (string) $post->post_content;
		if ( '' === $content || ! preg_match( '/<img\b/i', $content ) ) {
			return;
		}

		$escaped_alt = esc_attr( $alt_text );
		$updated     = preg_replace_callback(
			'/<img\b[^>]*>/i',
			static function ( array $matches ) use ( $attachment_id, $escaped_alt ): string {
				$tag = (string) ( $matches[0] ?? '' );
				if ( '' === $tag ) {
					return $tag;
				}
				$has_wp_image = (bool) preg_match( '/wp-image-' . preg_quote( (string) $attachment_id, '/' ) . '\b/i', $tag );
				$has_data_id  = (bool) preg_match( '/data-id=["\']' . preg_quote( (string) $attachment_id, '/' ) . '["\']/i', $tag );
				if ( ! $has_wp_image && ! $has_data_id ) {
					return $tag;
				}
				if ( preg_match( '/\salt=(["\']).*?\1/i', $tag ) ) {
					return (string) preg_replace( '/\salt=(["\']).*?\1/i', ' alt="' . $escaped_alt . '"', $tag, 1 );
				}
				return (string) preg_replace( '/<img\b/i', '<img alt="' . $escaped_alt . '"', $tag, 1 );
			},
			$content
		);

		if ( ! is_string( $updated ) || $updated === $content ) {
			return;
		}

		$result = wp_update_post(
			array(
				'ID'           => $post_id,
				'post_content' => $updated,
			),
			true
		);
		if ( is_wp_error( $result ) ) {
			\CrawlSage\Shared\Logger::log(
				'image_alt_update_failed',
				'Failed to sync content image alt text.',
				array(
					'post_id'       => $post_id,
					'attachment_id' => $attachment_id,
				)
			);
		}
	}

	private function log_target_resolution( array $input, array $target ): void {
		\CrawlSage\Shared\Logger::log(
			'target_resolved',
			'Fix target resolved.',
			array(
				'incoming_target'  => $input['target'],
				'url'              => $input['url'],
				'is_homepage_url'  => '' !== $input['url'] ? $this->is_homepage_url( $input['url'] ) : false,
				'resolved_target'  => $target,
				'resolved_post_id' => isset( $target['id'] ) ? (int) $target['id'] : 0,
				'resolved_user_id' => 'author' === (string) ( $target['type'] ?? '' ) ? (int) ( $target['id'] ?? 0 ) : 0,
				'seo_provider'     => $this->detect_provider_name( $target, $input['fix_type'] ),
			)
		);
	}

	private function is_homepage_url( string $url ): bool {
		$normalized_url = $this->normalize_url( $url );
		return '' !== $normalized_url && in_array(
			$normalized_url,
			array(
				$this->normalize_url( home_url( '/' ) ),
				$this->normalize_url( site_url( '/' ) ),
			),
			true
		);
	}

	private function detect_provider_name( array $target, string $fix_type ): string {
		if ( 'image_alt_text' === $fix_type ) {
			return 'wordpress_media';
		}
		$adapter = $this->select_adapter( $target, $fix_type );
		if ( $adapter instanceof \CrawlSage\Deployment\SEO_Adapter ) {
			return $adapter->get_name();
		}
		return 'none';
	}

	/**
	 * Normalize URL for matching.
	 *
	 * @param string $url URL.
	 * @return string
	 */
	private function normalize_url( string $url ): string {
		$raw = trim( (string) $url );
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

	private function execute_focus_keyword_fix( array $input, array $target ): array {
		$fix_id       = $input['fix_id'];
		$value        = $input['after'];
		$adapter_name = $this->focus_keyword_adapter_name( $target );
		$primary_key  = $this->focus_keyword_primary_meta_key( $target );
		$current      = $this->get_focus_keyword_value( $target, $primary_key );
		$old_values   = $this->get_focus_keyword_old_values( $target );

		$rollback_data = wp_json_encode(
			array(
				'fix_id'      => $fix_id,
				'target'      => $target,
				'fix_type'    => 'focus_keyword',
				'field'       => 'focus_keyword',
				'before'      => $current,
				'meta_values' => $old_values,
				'adapter'     => $adapter_name,
				'write_mode'  => 'meta',
				'captured_at' => current_time( 'mysql', true ),
			)
		);

		$applied = $this->set_focus_keyword_value( $target, $value );
		if ( ! $applied ) {
			return $this->fail_and_store( $input, 'APPLY_FAILED', 'Failed to write focus keyword to the target.', $target, $adapter_name, $current, $rollback_data );
		}

		$verified = $this->get_focus_keyword_value( $target, $primary_key );
		if ( $verified !== $value ) {
			return $this->fail_and_store( $input, 'VERIFY_FAILED', 'Focus keyword verification failed after apply.', $target, $adapter_name, $current, $rollback_data );
		}

		$this->upsert_fix_row(
			$fix_id,
			array(
				'fix_id'         => $fix_id,
				'issue_id'       => $input['issue_id'],
				'url'            => $input['url'],
				'url_hash'       => '' !== $input['url'] ? hash( 'sha256', $this->normalize_url( $input['url'] ) ) : '',
				'target_type'    => $target['type'],
				'target_subtype' => $target['subtype'],
				'target_id'      => $target['id'],
				'fix_type'       => 'focus_keyword',
				'field_name'     => 'focus_keyword',
				'adapter'        => $adapter_name,
				'before_value'   => $current,
				'after_value'    => $value,
				'status'         => 'applied',
				'error_message'  => '',
				'rollback_data'  => $rollback_data,
				'applied_at'     => current_time( 'mysql', true ),
				'updated_at'     => current_time( 'mysql', true ),
				'created_at'     => current_time( 'mysql', true ),
			)
		);

		\CrawlSage\Shared\Logger::log(
			'fix_applied',
			'Focus keyword applied successfully',
			array(
				'fix_id'   => $fix_id,
				'fix_type' => 'focus_keyword',
				'target'   => $target,
				'adapter'  => $adapter_name,
			)
		);

		return array(
			'success'            => true,
			'fix_id'             => $fix_id,
			'status'             => 'applied',
			'message'            => 'Focus keyword applied successfully.',
			'fix_type'           => 'focus_keyword',
			'rollback_available' => true,
			'http_status'        => 200,
		);
	}

	/**
	 * Execute image alt text fix.
	 *
	 * @param array $input Input payload.
	 * @param array $target Resolved target.
	 * @return array<string,mixed>
	 */
	private function execute_image_alt_text_fix( array $input, array $target ): array {
		if ( 'attachment' !== $target['type'] ) {
			return $this->fail_and_store( $input, 'UNSUPPORTED_TARGET_TYPE', 'Image alt text fixes require an attachment target.', $target, 'native' );
		}

		$fix_id         = $input['fix_id'];
		$attachment_id  = (int) $target['id'];
		$sanitized_alt  = sanitize_text_field( (string) $input['after'] );
		$meta_key       = '_wp_attachment_image_alt';
		$current_alt    = (string) get_post_meta( $attachment_id, $meta_key, true );
		$existing_state = metadata_exists( 'post', $attachment_id, $meta_key );
		$request_before = (string) $input['before'];
		$image_url      = (string) ( $input['target_image_url'] ?: $input['url'] );

		$attachment = get_post( $attachment_id );
		if ( ! $attachment instanceof \WP_Post || 'attachment' !== $attachment->post_type || 0 !== strpos( (string) $attachment->post_mime_type, 'image/' ) ) {
			\CrawlSage\Shared\Logger::log(
				'image_alt_update_skipped',
				'Skipped non-image or invalid attachment target.',
				array(
					'fix_id'        => $fix_id,
					'attachment_id' => $attachment_id,
					'image_url'     => $image_url,
				)
			);
			return $this->fail_and_store( $input, 'INVALID_ATTACHMENT', 'Target is not a valid image attachment.', $target, 'native' );
		}

		if ( $this->is_ignored_image_candidate( $image_url, $input['target'] ) ) {
			\CrawlSage\Shared\Logger::log(
				'ignored_avatar',
				'Skipped ignored avatar/external/plugin/theme image candidate.',
				array(
					'fix_id'        => $fix_id,
					'attachment_id' => $attachment_id,
					'image_url'     => $image_url,
				)
			);
			return $this->fail_and_store( $input, 'IGNORED_IMAGE', 'Image ignored due to avatar/external/plugin/theme rules.', $target, 'native' );
		}

		// Image alt text fixes are always allowed to replace current value in this phase.
		// We intentionally do not reject when request `before` is non-empty and differs.
		unset( $request_before );

		$rollback_data = wp_json_encode(
			array(
				'fix_id'      => $fix_id,
				'target'      => $target,
				'fix_type'    => 'image_alt_text',
				'field'       => 'alt_text',
				'before'      => $current_alt,
				'meta_key'    => $meta_key,
				'old_value'   => $current_alt,
				'existed'     => (bool) $existing_state,
				'adapter'     => 'native',
				'write_mode'  => 'meta',
				'captured_at' => current_time( 'mysql', true ),
			)
		);

		if ( ! $this->media_resolver->apply_alt_text( $attachment_id, $sanitized_alt ) && (string) get_post_meta( $attachment_id, $meta_key, true ) !== $sanitized_alt ) {
			return $this->fail_and_store( $input, 'APPLY_FAILED', 'Failed to apply image alt text.', $target, 'native', $current_alt, $rollback_data );
		}

		$verified = (string) get_post_meta( $attachment_id, $meta_key, true );
		if ( $verified !== $sanitized_alt ) {
			return $this->fail_and_store( $input, 'VERIFY_FAILED', 'Image alt text verification failed after apply.', $target, 'native', $current_alt, $rollback_data );
		}

		$this->upsert_fix_row(
			$fix_id,
			array(
				'fix_id'         => $fix_id,
				'issue_id'       => $input['issue_id'],
				'url'            => $input['url'],
				'url_hash'       => '' !== $input['url'] ? hash( 'sha256', $this->normalize_url( $input['url'] ) ) : '',
				'target_type'    => 'attachment',
				'target_subtype' => 'image',
				'target_id'      => $attachment_id,
				'fix_type'       => 'image_alt_text',
				'field_name'     => 'alt_text',
				'adapter'        => 'native',
				'before_value'   => $current_alt,
				'after_value'    => $sanitized_alt,
				'status'         => 'applied',
				'error_message'  => '',
				'rollback_data'  => $rollback_data,
				'applied_at'     => current_time( 'mysql', true ),
				'updated_at'     => current_time( 'mysql', true ),
				'created_at'     => current_time( 'mysql', true ),
			)
		);

		\CrawlSage\Shared\Logger::log(
			'fix_applied',
			'Image alt text applied successfully',
			array(
				'fix_id'                 => $fix_id,
				'fix_type'               => 'image_alt_text',
				'target'                 => $target,
				'adapter'                => 'native',
				'provider'               => 'wordpress_media',
				'image_url'              => $input['target_image_url'] ?: $input['url'],
				'resolved_attachment_id' => $attachment_id,
				'resolution_method'      => sanitize_text_field( (string) ( $target['resolution_method'] ?? 'unknown' ) ),
				'updated_fields'         => array( 'alt_text' ),
			)
		);

		return array(
			'success'            => true,
			'type'               => 'media_alt_updated',
			'fix_id'             => $fix_id,
			'status'             => 'applied',
			'message'            => 'Image alt text applied successfully.',
			'target'             => $target,
			'attachment_id'      => $attachment_id,
			'image_url'          => $image_url,
			'previous_alt'       => $current_alt,
			'updated_alt'        => $sanitized_alt,
			'rollback_available' => true,
			'http_status'        => 200,
		);
	}

	/**
	 * Execute media text field fix (title/caption/description).
	 *
	 * @param array $input Input payload.
	 * @param array $target Resolved target.
	 * @return array<string,mixed>
	 */
	private function execute_media_text_fix( array $input, array $target ): array {
		if ( 'attachment' !== $target['type'] ) {
			return $this->fail_and_store( $input, 'UNSUPPORTED_TARGET_TYPE', 'Media text fixes require an attachment target.', $target, 'native' );
		}

		$attachment_id = (int) $target['id'];
		$fix_id        = $input['fix_id'];
		$field_map     = array(
			'image_title'       => 'post_title',
			'image_caption'     => 'post_excerpt',
			'image_description' => 'post_content',
		);
		$post_field    = isset( $field_map[ $input['fix_type'] ] ) ? $field_map[ $input['fix_type'] ] : '';
		if ( '' === $post_field ) {
			return $this->fail_and_store( $input, 'UNSUPPORTED_FIX_TYPE', 'Unsupported media fix type.', $target, 'native' );
		}

		$attachment = get_post( $attachment_id );
		if ( ! $attachment instanceof \WP_Post || 'attachment' !== $attachment->post_type ) {
			return $this->fail_and_store( $input, 'TARGET_NOT_FOUND', 'Attachment could not be loaded.', $target, 'native' );
		}

		$current       = (string) $attachment->{$post_field};
		$rollback_data = wp_json_encode(
			array(
				'fix_id'      => $fix_id,
				'target'      => $target,
				'fix_type'    => $input['fix_type'],
				'field'       => $post_field,
				'before'      => $current,
				'old_value'   => $current,
				'existed'     => true,
				'adapter'     => 'native',
				'write_mode'  => 'attachment_post_field',
				'captured_at' => current_time( 'mysql', true ),
			)
		);

		$applied = false;
		if ( 'image_title' === $input['fix_type'] ) {
			$applied = $this->media_resolver->apply_image_title( $attachment_id, $input['after'] );
		} elseif ( 'image_caption' === $input['fix_type'] ) {
			$applied = $this->media_resolver->apply_caption( $attachment_id, $input['after'] );
		} elseif ( 'image_description' === $input['fix_type'] ) {
			$applied = $this->media_resolver->apply_description( $attachment_id, $input['after'] );
		}

		if ( ! $applied ) {
			return $this->fail_and_store( $input, 'APPLY_FAILED', 'Failed to apply media field update.', $target, 'native', $current, $rollback_data );
		}

		$verified_post = get_post( $attachment_id );
		$verified      = $verified_post instanceof \WP_Post ? (string) $verified_post->{$post_field} : '';
		if ( $verified !== $input['after'] ) {
			return $this->fail_and_store( $input, 'VERIFY_FAILED', 'Media field verification failed after apply.', $target, 'native', $current, $rollback_data );
		}

		$this->upsert_fix_row(
			$fix_id,
			array(
				'fix_id'         => $fix_id,
				'issue_id'       => $input['issue_id'],
				'url'            => $input['url'],
				'url_hash'       => '' !== $input['url'] ? hash( 'sha256', $this->normalize_url( $input['url'] ) ) : '',
				'target_type'    => 'attachment',
				'target_subtype' => 'image',
				'target_id'      => $attachment_id,
				'fix_type'       => $input['fix_type'],
				'field_name'     => $post_field,
				'adapter'        => 'native',
				'before_value'   => $current,
				'after_value'    => $input['after'],
				'status'         => 'applied',
				'error_message'  => '',
				'rollback_data'  => $rollback_data,
				'applied_at'     => current_time( 'mysql', true ),
				'updated_at'     => current_time( 'mysql', true ),
				'created_at'     => current_time( 'mysql', true ),
			)
		);

		\CrawlSage\Shared\Logger::log(
			'fix_applied',
			'Media field applied successfully',
			array(
				'fix_id'                 => $fix_id,
				'fix_type'               => $input['fix_type'],
				'target'                 => $target,
				'provider'               => 'wordpress_media',
				'image_url'              => $input['target_image_url'] ?: $input['url'],
				'resolved_attachment_id' => $attachment_id,
				'resolution_method'      => sanitize_text_field( (string) ( $target['resolution_method'] ?? 'unknown' ) ),
				'updated_fields'         => array( $post_field ),
			)
		);

		return array(
			'success'            => true,
			'fix_id'             => $fix_id,
			'status'             => 'applied',
			'message'            => 'Media field applied successfully.',
			'target'             => $target,
			'rollback_available' => true,
			'http_status'        => 200,
		);
	}

	private function focus_keyword_adapter_name( array $target ): string {
		if ( $this->is_rankmath_available() ) {
			return 'rankmath';
		}
		if ( 'post' === $target['type'] && $this->is_yoast_available() ) {
			return 'yoast';
		}
		return 'native';
	}

	private function focus_keyword_primary_meta_key( array $target ): string {
		if ( $this->is_rankmath_available() ) {
			return 'rank_math_focus_keyword';
		}
		if ( 'post' === $target['type'] && $this->is_yoast_available() ) {
			return '_yoast_wpseo_focuskw';
		}
		return '_crawlsage_focus_keyword';
	}

	private function get_focus_keyword_value( array $target, string $meta_key ): string {
		if ( 'post' === $target['type'] ) {
			return (string) get_post_meta( (int) $target['id'], $meta_key, true );
		}
		if ( 'homepage' === $target['type'] ) {
			return (string) get_option( $meta_key, '' );
		}
		return (string) get_term_meta( (int) $target['id'], $meta_key, true );
	}

	private function set_focus_keyword_value( array $target, string $value ): bool {
		$raw_parts   = array_map( 'trim', explode( ',', $value ) );
		$filtered    = array_values( array_filter( $raw_parts, 'strlen' ) );
		$primary_kw  = ! empty( $filtered ) ? $filtered[0] : trim( $value );
		$full_kw_str = ! empty( $filtered ) ? implode( ', ', $filtered ) : trim( $value );

		$meta_map = array(
			'rank_math_focus_keyword'         => $full_kw_str,
			'_yoast_wpseo_focuskw'            => $primary_kw,
			'_yoast_wpseo_focuskw_text_input' => $full_kw_str,
			'_seopress_analysis_target_kw'    => $full_kw_str,
			'_aioseo_keywords'                => $full_kw_str,
			'_crawlsage_focus_keyword'        => $full_kw_str,
		);

		$all_applied = false;
		foreach ( $meta_map as $meta_key => $val_to_set ) {
			if ( 'post' === $target['type'] ) {
				$result = update_post_meta( (int) $target['id'], $meta_key, $val_to_set );
			} elseif ( 'homepage' === $target['type'] ) {
				$result = update_option( $meta_key, $val_to_set );
			} else {
				$result = update_term_meta( (int) $target['id'], $meta_key, $val_to_set );
			}

			if ( false !== $result || $this->get_focus_keyword_value( $target, $meta_key ) === $val_to_set ) {
				$all_applied = true;
			}
		}

		return $all_applied;
	}

	private function get_focus_keyword_old_values( array $target ): array {
		$keys = array( '_crawlsage_focus_keyword' );

		if ( $this->is_rankmath_available() || 'homepage' === (string) ( $target['type'] ?? '' ) ) {
			$keys[] = 'rank_math_focus_keyword';
		}
		if ( in_array( (string) ( $target['type'] ?? '' ), array( 'post', 'homepage' ), true ) && $this->is_yoast_available() ) {
			$keys[] = '_yoast_wpseo_focuskw';
			$keys[] = '_yoast_wpseo_focuskw_text_input';
		}

		$values = array();
		foreach ( array_unique( $keys ) as $meta_key ) {
			$values[ $meta_key ] = $this->get_focus_keyword_value( $target, $meta_key );
		}

		return $values;
	}

	private function is_rankmath_available(): bool {
		return $this->provider_dispatch->is_rankmath_available();
	}

	private function is_yoast_available(): bool {
		return $this->provider_dispatch->is_yoast_available();
	}

	private function get_post_title_value( int $post_id ): string {
		$post = get_post( $post_id );
		if ( ! $post instanceof \WP_Post ) {
			return '';
		}
		return (string) $post->post_title;
	}

	private function set_post_title_value( int $post_id, string $new_title ): bool {
		$result = wp_update_post(
			array(
				'ID'         => $post_id,
				'post_title' => $new_title,
			),
			true
		);
		return ! is_wp_error( $result ) && (int) $result > 0;
	}

	/**
	 * Capture metadata existence state for rollback.
	 *
	 * @param array  $target Target.
	 * @param string $adapter_name Adapter name.
	 * @param string $fix_type Fix type.
	 * @param string $current Current value.
	 * @return array<string,mixed>
	 */
	private function get_meta_state( array $target, string $adapter_name, string $fix_type, string $current ): array {
		$meta_key = $this->resolve_meta_key_by_adapter( $adapter_name, $target['type'], $fix_type );
		if ( '' === $meta_key ) {
			return array(
				'existed'   => true,
				'old_value' => $current,
				'meta_key'  => '',
			);
		}

		if ( 'homepage' === (string) $target['type'] ) {
			$existing = get_option( $meta_key, null );

			return array(
				'existed'   => null !== $existing,
				'old_value' => $current,
				'meta_key'  => $meta_key,
			);
		}

		$object_id = (int) $target['id'];
		$meta_type = 'post';
		if ( 'term' === $target['type'] ) {
			$meta_type = 'term';
		} elseif ( 'author' === $target['type'] ) {
			$meta_type = 'user';
		}
		$existed = metadata_exists( $meta_type, $object_id, $meta_key );

		// For post targets, read the raw database value directly to capture the
		// true original value before any adapter or mirror key may have already
		// overwritten it in a previous apply cycle. This ensures rollback
		// restores the actual pre-fix content, not a previously set AI value.
		$raw_old_value = $current;
		if ( 'post' === $target['type'] && $object_id > 0 ) {
			if ( 'meta_description' === $fix_type ) {
				// Read from RankMath/Yoast key, then fall back to native
				$raw_old_value = (string) get_post_meta( $object_id, $meta_key, true );
			} elseif ( 'meta_title' === $fix_type ) {
				$raw_old_value = (string) get_post_meta( $object_id, $meta_key, true );
			} elseif ( 'focus_keyword' === $fix_type ) {
				$raw_old_value = (string) get_post_meta( $object_id, $meta_key, true );
			}
		}

		return array(
			'existed'   => (bool) $existed,
			'old_value' => $raw_old_value,
			'meta_key'  => $meta_key,
		);
	}

	/**
	 * Resolve meta key by adapter + fix type.
	 *
	 * @param string $adapter Adapter name.
	 * @param string $target_type Target type.
	 * @param string $fix_type Fix type.
	 * @return string
	 */
	private function resolve_meta_key_by_adapter( string $adapter, string $target_type, string $fix_type ): string {
		$is_term   = 'term' === $target_type;
		$is_author = 'author' === $target_type;

		if ( 'yoast' === $adapter ) {
			if ( 'meta_title' === $fix_type ) {
				return $is_author ? 'wpseo_title' : '_yoast_wpseo_title';
			}
			if ( 'meta_description' === $fix_type ) {
				return $is_author ? 'wpseo_metadesc' : '_yoast_wpseo_metadesc';
			}
			if ( 'focus_keyword' === $fix_type ) {
				return $is_term ? '_crawlsage_focus_keyword' : '_yoast_wpseo_focuskw';
			}
			if ( 'image_alt_text' === $fix_type ) {
				return '_wp_attachment_image_alt';
			}
			return '';
		}

		if ( in_array( $adapter, array( 'rankmath', 'rank_math' ), true ) ) {
			if ( 'meta_title' === $fix_type ) {
				return 'rank_math_title';
			}
			if ( 'meta_description' === $fix_type ) {
				return 'rank_math_description';
			}
			if ( 'focus_keyword' === $fix_type ) {
				return 'rank_math_focus_keyword';
			}
			if ( 'image_alt_text' === $fix_type ) {
				return '_wp_attachment_image_alt';
			}
			return '';
		}

		if ( 'meta_title' === $fix_type ) {
			return '_crawlsage_meta_title';
		}
		if ( 'meta_description' === $fix_type ) {
			return '_crawlsage_meta_description';
		}
		if ( 'focus_keyword' === $fix_type ) {
			return '_crawlsage_focus_keyword';
		}
		if ( 'image_alt_text' === $fix_type ) {
			return '_wp_attachment_image_alt';
		}
		if ( 'schema_markup' === $fix_type ) {
			return '_crawlsage_schema_markup';
		}

		return '';
	}

	/**
	 * Restore post meta value.
	 *
	 * @param int    $post_id Post ID.
	 * @param string $meta_key Meta key.
	 * @param string $old_value Old value.
	 * @param bool   $existed Whether key existed before.
	 * @return bool
	 */
	private function restore_post_meta_value( int $post_id, string $meta_key, string $old_value, bool $existed ): bool {
		if ( ! $existed ) {
			// Meta did not exist before the fix was applied. Delete it so the SEO
			// plugin falls back to its native default. delete_post_meta returns
			// false when the key is already absent — treat that as success since
			// the desired end-state (key not present) is already achieved.
			delete_post_meta( $post_id, $meta_key );
			return true;
		}
		$result = update_post_meta( $post_id, $meta_key, $old_value );
		// update_post_meta also returns false when the new value is identical to
		// the stored value — that is still a success.
		if ( false === $result ) {
			$current = get_post_meta( $post_id, $meta_key, true );
			return (string) $current === $old_value;
		}
		return true;
	}

	/**
	 * Restore term meta value.
	 *
	 * @param int    $term_id Term ID.
	 * @param string $meta_key Meta key.
	 * @param string $old_value Old value.
	 * @param bool   $existed Whether key existed before.
	 * @return bool
	 */
	private function restore_term_meta_value( int $term_id, string $meta_key, string $old_value, bool $existed ): bool {
		if ( ! $existed ) {
			return false !== delete_term_meta( $term_id, $meta_key );
		}
		return false !== update_term_meta( $term_id, $meta_key, $old_value );
	}

	/**
	 * Restore user meta value.
	 *
	 * @param int    $user_id User ID.
	 * @param string $meta_key Meta key.
	 * @param string $old_value Old value.
	 * @param bool   $existed Whether key existed before.
	 * @return bool
	 */
	private function restore_user_meta_value( int $user_id, string $meta_key, string $old_value, bool $existed ): bool {
		if ( ! $existed ) {
			return false !== delete_user_meta( $user_id, $meta_key );
		}
		return false !== update_user_meta( $user_id, $meta_key, $old_value );
	}

	/**
	 * Restore a homepage option value.
	 *
	 * Homepage SEO values are stored as WordPress options because the front
	 * page does not have a post/term object ID.
	 *
	 * @param string $option_key Option name.
	 * @param string $old_value Old value.
	 * @param bool   $existed Whether the option existed before.
	 * @return bool
	 */
	private function restore_homepage_option_value( string $option_key, string $old_value, bool $existed ): bool {
		if ( ! $existed ) {
			return false !== delete_option( $option_key );
		}
		return false !== update_option( $option_key, $old_value );
	}

	/**
	 * Restore attachment post field value.
	 *
	 * @param int    $attachment_id Attachment ID.
	 * @param string $field_name Field name.
	 * @param string $old_value Old value.
	 * @return bool
	 */
	private function restore_attachment_post_field( int $attachment_id, string $field_name, string $old_value ): bool {
		if ( ! in_array( $field_name, array( 'post_title', 'post_excerpt', 'post_content' ), true ) ) {
			return false;
		}

		$result = wp_update_post(
			array(
				'ID'        => $attachment_id,
				$field_name => $old_value,
			),
			true
		);

		return ! is_wp_error( $result ) && (int) $result > 0;
	}

	private function select_adapter( array $target, string $fix_type ): ?\CrawlSage\Deployment\SEO_Adapter {
		foreach ( $this->adapters as $adapter ) {
			if ( $adapter->is_available() && $adapter->supports( $target, $fix_type ) ) {
				return $adapter;
			}
		}
		return null;
	}

	private function upsert_fix_row( string $fix_id, array $row ): void {
		$existing = $this->repo->find_by_fix_id( $fix_id );
		if ( ! $existing && ! empty( $row['target_id'] ) && ! empty( $row['fix_type'] ) ) {
			$existing = $this->repo->find_earliest_by_target( (int) $row['target_id'], (string) $row['fix_type'] );
		}

		if ( is_array( $existing ) && isset( $existing['before_value'] ) ) {
			$existing_before = (string) $existing['before_value'];
			$new_after       = (string) ( $row['after_value'] ?? '' );
			if ( $existing_before !== $new_after ) {
				$row['before_value'] = $existing_before;
				if ( ! empty( $row['rollback_data'] ) ) {
					$rb = json_decode( (string) $row['rollback_data'], true );
					if ( is_array( $rb ) ) {
						$rb['before']         = $existing_before;
						$row['rollback_data'] = wp_json_encode( $rb );
					}
				}
			}
		}

		$existing_by_id = $this->repo->find_by_fix_id( $fix_id );
		if ( is_array( $existing_by_id ) ) {
			unset( $row['created_at'] );
			$this->repo->update_fix_by_id( $fix_id, $row );
			return;
		}
		$this->repo->insert_fix( $row );
	}

	private function fail_and_store( array $input, string $code, string $message, ?array $target = null, string $adapter = '', string $before = '', string $rollback_data = '' ): array {
		$fix_id = $input['fix_id'];
		$this->upsert_fix_row(
			$fix_id,
			array(
				'fix_id'         => $fix_id,
				'issue_id'       => $input['issue_id'],
				'url'            => $input['url'],
				'url_hash'       => '' !== $input['url'] ? hash( 'sha256', $this->normalize_url( $input['url'] ) ) : '',
				'target_type'    => is_array( $target ) ? $target['type'] : $input['target_type'],
				'target_subtype' => is_array( $target ) ? $target['subtype'] : $input['target_subtype'],
				'target_id'      => is_array( $target ) ? $target['id'] : $input['target_id'],
				'fix_type'       => $input['fix_type'],
				'field_name'     => $input['field'],
				'adapter'        => $adapter,
				'before_value'   => $before,
				'after_value'    => $input['after'],
				'status'         => 'failed',
				'error_message'  => $message,
				'rollback_data'  => $rollback_data,
				'applied_at'     => null,
				'updated_at'     => current_time( 'mysql', true ),
				'created_at'     => current_time( 'mysql', true ),
			)
		);

		\CrawlSage\Shared\Logger::log(
			'fix_failed',
			$message,
			array(
				'fix_id' => $fix_id,
				'code'   => $code,
			)
		);

		$http_status = in_array( $code, array( 'DUPLICATE_FIX' ), true ) ? 409 : 400;
		return $this->error_result( $fix_id, $code, $message, $http_status );
	}

	private function error_result( string $fix_id, string $code, string $message, int $http_status ): array {
		return array(
			'success'     => false,
			'fix_id'      => $fix_id,
			'code'        => $code,
			'status'      => 'failed',
			'message'     => $message,
			'http_status' => $http_status,
		);
	}

	private function validate_apply_target( array $input, array $target ) {
		$supported_fix_types = array( 'meta_title', 'meta_description', 'focus_keyword', 'image_alt_text', 'image_title', 'image_caption', 'image_description' );
		if ( ! in_array( (string) $input['fix_type'], $supported_fix_types, true ) ) {
			return new \WP_Error( 'UNSUPPORTED_FIX_TYPE', 'Unsupported target field/fix type.' );
		}

		if ( 'post' === (string) $target['type'] ) {
			$post = get_post( (int) $target['id'] );
			if ( ! $post instanceof \WP_Post ) {
				return new \WP_Error( 'TARGET_NOT_FOUND', 'Target post was not found.' );
			}
			$post_type_obj = get_post_type_object( (string) $post->post_type );
			if ( ! $post_type_obj || ! $post_type_obj->public ) {
				return new \WP_Error( 'INVALID_TARGET', 'Target post is not public.' );
			}
			if ( function_exists( 'current_user_can' ) && is_user_logged_in() && ! current_user_can( 'edit_post', (int) $post->ID ) ) {
				return new \WP_Error( 'INSUFFICIENT_CAPABILITY', 'User does not have permission to edit target post.' );
			}
		}

		if ( 'term' === (string) $target['type'] ) {
			$taxonomy = sanitize_key( (string) ( $target['subtype'] ?? '' ) );
			$term     = '' !== $taxonomy ? get_term( (int) $target['id'], $taxonomy ) : null;
			if ( ! $term instanceof \WP_Term ) {
				return new \WP_Error( 'TARGET_NOT_FOUND', 'Target taxonomy term was not found.' );
			}
			if ( function_exists( 'current_user_can' ) && is_user_logged_in() ) {
				$tax_obj = get_taxonomy( $taxonomy );
				$cap     = $tax_obj instanceof \WP_Taxonomy ? (string) ( $tax_obj->cap->edit_terms ?? 'manage_categories' ) : 'manage_categories';
				if ( ! current_user_can( $cap ) ) {
					return new \WP_Error( 'INSUFFICIENT_CAPABILITY', 'User does not have permission to edit target taxonomy.' );
				}
			}
		}

		return true;
	}
}
