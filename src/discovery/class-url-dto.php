<?php
/**
 * URL Data Transfer Object (DTO) for CrawlSage Discovery Engine.
 *
 * @package CrawlSage
 */

namespace CrawlSage\Discovery;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * CrawlSage url dto component.
 */
class URL_DTO {

	/**
	 * Url id.
	 *
	 * @var string
	 */
	public string $url_id;
	/**
	 * Object type.
	 *
	 * @var string
	 */
	public string $object_type;
	/**
	 * Object subtype.
	 *
	 * @var string
	 */
	public string $object_subtype;
	/**
	 * Object id.
	 *
	 * @var int
	 */
	public int $object_id;
	/**
	 * Permalink.
	 *
	 * @var string
	 */
	public string $permalink;
	/**
	 * Slug.
	 *
	 * @var string
	 */
	public string $slug;
	/**
	 * Title.
	 *
	 * @var string
	 */
	public string $title;
	/**
	 * Status.
	 *
	 * @var string
	 */
	public string $status;
	/**
	 * Is indexable.
	 *
	 * @var bool
	 */
	public bool $is_indexable;
	/**
	 * Post type.
	 *
	 * @var string
	 */
	public string $post_type;
	/**
	 * Taxonomy.
	 *
	 * @var string
	 */
	public string $taxonomy;
	/**
	 * Language.
	 *
	 * @var string
	 */
	public string $language;
	/**
	 * Canonical url.
	 *
	 * @var string
	 */
	public string $canonical_url;
	/**
	 * Last modified.
	 *
	 * @var string
	 */
	public string $last_modified;
	/**
	 * Seo provider.
	 *
	 * @var string
	 */
	public string $seo_provider;
	/**
	 * Is editable.
	 *
	 * @var bool
	 */
	public bool $is_editable;
	/**
	 * Hash.
	 *
	 * @var string
	 */
	public string $hash;

	/**
	 * Constructor to initialize DTO payload.
	 *
	 * @param array<string, mixed> $data Raw URL data.
	 */
	public function __construct( array $data = array() ) {
		$this->url_id         = (string) ( $data['url_id'] ?? '' );
		$this->object_type    = (string) ( $data['object_type'] ?? 'post' );
		$this->object_subtype = (string) ( $data['object_subtype'] ?? '' );
		$this->object_id      = (int) ( $data['object_id'] ?? 0 );
		$this->permalink      = (string) ( $data['url'] ?? $data['permalink'] ?? '' );
		$this->slug           = (string) ( $data['slug'] ?? '' );
		$this->title          = (string) ( $data['title'] ?? '' );
		$this->status         = (string) ( $data['status'] ?? 'publish' );
		$this->is_indexable   = ! empty( $data['indexable'] );
		$this->post_type      = (string) ( $data['post_type'] ?? $this->object_subtype );
		$this->taxonomy       = (string) ( $data['taxonomy'] ?? '' );
		$this->language       = (string) ( $data['language'] ?? 'en' );
		$this->canonical_url  = (string) ( $data['canonical_url'] ?? $this->permalink );
		$this->last_modified  = (string) ( $data['last_modified'] ?? current_time( 'mysql', true ) );
		$this->seo_provider   = (string) ( $data['seo_provider'] ?? 'native' );
		$this->is_editable    = ! empty( $data['editable'] );
		$this->hash           = (string) ( $data['hash'] ?? md5( $this->permalink . '|' . $this->title . '|' . $this->last_modified ) );
	}

	/**
	 * Convert DTO to array map.
	 *
	 * @return array<string, mixed>
	 */
	public function to_array(): array {
		return array(
			'url_id'         => $this->url_id,
			'url'            => $this->permalink,
			'object_type'    => $this->object_type,
			'object_subtype' => $this->object_subtype,
			'object_id'      => $this->object_id,
			'slug'           => $this->slug,
			'title'          => $this->title,
			'status'         => $this->status,
			'indexable'      => $this->is_indexable ? 1 : 0,
			'post_type'      => $this->post_type,
			'taxonomy'       => $this->taxonomy,
			'language'       => $this->language,
			'canonical_url'  => $this->canonical_url,
			'last_modified'  => $this->last_modified,
			'seo_provider'   => $this->seo_provider,
			'editable'       => $this->is_editable ? 1 : 0,
			'hash'           => $this->hash,
		);
	}
}
