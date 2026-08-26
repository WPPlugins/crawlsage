<?php
/**
 * Central error codes/constants.
 *
 * @package CrawlSage
 */

namespace CrawlSage\Shared;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * CrawlSage error codes component.
 */
class Error_Codes {
	public const INVALID_PAYLOAD          = 'INVALID_PAYLOAD';
	public const URL_RESOLUTION_FAILED    = 'URL_RESOLUTION_FAILED';
	public const TARGET_RESOLUTION_FAILED = 'TARGET_RESOLUTION_FAILED';
	public const CRAWLSAGE_UNAUTHORIZED   = 'crawlsage_unauthorized';
	public const SITE_NOT_FOUND           = 'site_not_found';
	public const SECRET_MISSING           = 'secret_missing';
	public const MISSING_HEADERS          = 'missing_headers';
	public const SITE_ID_MISMATCH         = 'site_id_mismatch';
	public const INVALID_SIGNATURE        = 'invalid_signature';
	public const REPLAY_DETECTED          = 'replay_detected';
	public const INVALID_TIMESTAMP        = 'invalid_timestamp';
	public const REQUEST_EXPIRED          = 'request_expired';
	public const DEBUG_DISABLED           = 'debug_disabled';
}
