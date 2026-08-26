<?php
/**
 * Target type constants.
 *
 * @package CrawlSage
 */

namespace CrawlSage\Shared;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * CrawlSage target types component.
 */
final class Target_Types {
	public const HOMEPAGE   = 'homepage';
	public const POST       = 'post';
	public const PAGE       = 'page';
	public const CPT        = 'cpt';
	public const CONTENT    = 'content';
	public const TERM       = 'term';
	public const CATEGORY   = 'category';
	public const TAG        = 'tag';
	public const TAXONOMY   = 'taxonomy';
	public const ARCHIVE    = 'archive';
	public const AUTHOR     = 'author';
	public const MEDIA      = 'media';
	public const ATTACHMENT = 'attachment';
}
