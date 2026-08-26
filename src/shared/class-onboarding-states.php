<?php
/**
 * Onboarding state constants.
 *
 * @package CrawlSage
 */

namespace CrawlSage\Shared;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * CrawlSage onboarding states component.
 */
final class Onboarding_States {
	public const NOT_INSTALLED  = 'NOT_INSTALLED';
	public const LOGIN_REQUIRED = 'LOGIN_REQUIRED';
	public const CONNECTING     = 'CONNECTING';
	public const VERIFYING      = 'VERIFYING';
	public const SYNCING        = 'SYNCING';
	public const DISCOVERING    = 'DISCOVERING';
	public const READY          = 'READY';
}
