<?php
/**
 * Provider availability and dispatch helper service.
 *
 * @package CrawlSage
 */

namespace CrawlSage\Deployment;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * CrawlSage provider dispatch service component.
 */
final class Provider_Dispatch_Service implements \CrawlSage\Deployment\Provider_Dispatch {
	/**
	 * Rankmath available.
	 *
	 * @var ?bool
	 */
	private ?bool $rankmath_available = null;
	/**
	 * Yoast available.
	 *
	 * @var ?bool
	 */
	private ?bool $yoast_available = null;

	/**
	 * Seopress available.
	 *
	 * @var ?bool
	 */
	private ?bool $seopress_available = null;

	/**
	 * Aioseo available.
	 *
	 * @var ?bool
	 */
	private ?bool $aioseo_available = null;

	/**
	 * Handle the is rankmath available operation.
	 */
	public function is_rankmath_available(): bool {
		if ( null !== $this->rankmath_available ) {
			return $this->rankmath_available;
		}

		$this->rankmath_available = defined( 'RANK_MATH_VERSION' ) || class_exists( 'RankMath' );
		return $this->rankmath_available;
	}

	/**
	 * Handle the is yoast available operation.
	 */
	public function is_yoast_available(): bool {
		if ( null !== $this->yoast_available ) {
			return $this->yoast_available;
		}

		$this->yoast_available = defined( 'WPSEO_VERSION' ) || class_exists( 'WPSEO_Options' );
		return $this->yoast_available;
	}

	/**
	 * Handle the is seopress available operation.
	 */
	public function is_seopress_available(): bool {
		if ( null !== $this->seopress_available ) {
			return $this->seopress_available;
		}

		$this->seopress_available = defined( 'SEOPRESS_VERSION' ) || class_exists( 'SEOPress' );
		return $this->seopress_available;
	}

	/**
	 * Handle the is aioseo available operation.
	 */
	public function is_aioseo_available(): bool {
		if ( null !== $this->aioseo_available ) {
			return $this->aioseo_available;
		}

		$this->aioseo_available = defined( 'AIOSEO_VERSION' ) || class_exists( 'AIOSEO' );
		return $this->aioseo_available;
	}

	/**
	 * Handle the get active provider operation.
	 */
	public function get_active_provider(): string {
		if ( $this->is_rankmath_available() ) {
			return 'rank_math';
		}
		if ( $this->is_yoast_available() ) {
			return 'yoast';
		}
		if ( $this->is_seopress_available() ) {
			return 'seopress';
		}
		if ( $this->is_aioseo_available() ) {
			return 'aioseo';
		}
		return 'native';
	}
}
