<?php
/**
 * Fix type constants.
 *
 * @package CrawlSage
 */

namespace CrawlSage\Shared;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * CrawlSage fix types component.
 */
final class Fix_Types {
	public const META_TITLE        = 'meta_title';
	public const META_DESCRIPTION  = 'meta_description';
	public const FOCUS_KEYWORD     = 'focus_keyword';
	public const IMAGE_ALT_TEXT    = 'image_alt_text';
	public const IMAGE_TITLE       = 'image_title';
	public const IMAGE_CAPTION     = 'image_caption';
	public const IMAGE_DESCRIPTION = 'image_description';

	/**
	 * Handle the all operation.
	 *
	 * @return array<int,string>
	 */
	public static function all(): array {
		return array(
			self::META_TITLE,
			self::META_DESCRIPTION,
			self::FOCUS_KEYWORD,
			self::IMAGE_ALT_TEXT,
			self::IMAGE_TITLE,
			self::IMAGE_CAPTION,
			self::IMAGE_DESCRIPTION,
		);
	}
}
