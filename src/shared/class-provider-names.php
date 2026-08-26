<?php
/**
 * Provider name constants.
 *
 * @package CrawlSage
 */

namespace CrawlSage\Shared;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * CrawlSage provider names component.
 */
final class Provider_Names {
	public const NATIVE         = 'native';
	public const YOAST          = 'yoast';
	public const RANKMATH       = 'rankmath';
	public const WORDPRESS_POST = 'wordpress_post';
}
