<?php
/**
 * Plugin Name: CrawlSage
 * Plugin URI: https://crawlsage.com
 * Description: Connect WordPress to CrawlSage for SEO audits, AI-powered recommendations, supported optimization deployment, verification, and rollback.
 * Version: 1.0.0
 * Author: NGOFeed
 * Author URI: https://ngofeed.com
 * License: GPLv2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: crawlsage
 * Requires at least: 6.0
 * Requires PHP: 8.1
 *
 * @package CrawlSage
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// 1. PSR-4 Compliant Autoloader for CrawlSage Namespace
spl_autoload_register(
	function ( string $class_name ) {
		$prefix   = 'CrawlSage\\';
		$base_dir = __DIR__ . '/src/';

		$len = strlen( $prefix );
		if ( 0 !== strncmp( $prefix, $class_name, $len ) ) {
			return;
		}

		$relative_class = substr( $class_name, $len );
		$parts          = explode( '\\', $relative_class );
		if ( empty( $parts ) ) {
			return;
		}

		$classname = array_pop( $parts );

		$orig_subpath  = ! empty( $parts ) ? implode( '/', $parts ) . '/' : '';
		$kebab_subpath = ! empty( $parts ) ? implode(
			'/',
			array_map(
				function ( $p ) {
					return strtolower( str_replace( '_', '-', $p ) );
				},
				$parts
			)
		) . '/' : '';
		$kebab_name    = strtolower( str_replace( '_', '-', $classname ) );

		$candidates = array(
			$base_dir . $kebab_subpath . $kebab_name . '.php',
			$base_dir . $kebab_subpath . 'class-' . $kebab_name . '.php',
			$base_dir . $kebab_subpath . 'interface-' . $kebab_name . '.php',
			$base_dir . $orig_subpath . $classname . '.php',
			$base_dir . $orig_subpath . 'class-' . $kebab_name . '.php',
			$base_dir . $orig_subpath . 'interface-' . $kebab_name . '.php',
		);

		foreach ( $candidates as $file ) {
			if ( file_exists( $file ) ) {
				require_once $file;
				return;
			}
		}
	}
);

// 2. Define Modern Constants
if ( ! defined( 'CRAWLSAGE_VERSION' ) ) {
	if ( ! defined( 'CRAWLSAGE_ENV' ) ) {
		define( 'CRAWLSAGE_ENV', 'production' );
	}
	define( 'CRAWLSAGE_VERSION', '1.0.0' );
}

if ( ! defined( 'CRAWLSAGE_FILE' ) ) {
	define( 'CRAWLSAGE_FILE', __FILE__ );
}

if ( ! defined( 'CRAWLSAGE_PATH' ) ) {
	define( 'CRAWLSAGE_PATH', plugin_dir_path( __FILE__ ) );
}

if ( ! defined( 'CRAWLSAGE_URL' ) ) {
	define( 'CRAWLSAGE_URL', plugin_dir_url( __FILE__ ) );
}

// 3. Backward Compatibility Constant Aliases
if ( ! defined( 'CRAWLSAGE_PLUGIN_VERSION' ) ) {
	define( 'CRAWLSAGE_PLUGIN_VERSION', CRAWLSAGE_VERSION );
}

if ( ! defined( 'CRAWLSAGE_CONNECTOR_VERSION' ) ) {
	define( 'CRAWLSAGE_CONNECTOR_VERSION', CRAWLSAGE_VERSION );
}

if ( ! defined( 'CRAWLSAGE_CONNECTOR_FILE' ) ) {
	define( 'CRAWLSAGE_CONNECTOR_FILE', CRAWLSAGE_FILE );
}

if ( ! defined( 'CRAWLSAGE_PLUGIN_FILE' ) ) {
	define( 'CRAWLSAGE_PLUGIN_FILE', CRAWLSAGE_FILE );
}

if ( ! defined( 'CRAWLSAGE_CONNECTOR_PATH' ) ) {
	define( 'CRAWLSAGE_CONNECTOR_PATH', CRAWLSAGE_PATH );
}

if ( ! defined( 'CRAWLSAGE_CONNECTOR_URL' ) ) {
	define( 'CRAWLSAGE_CONNECTOR_URL', CRAWLSAGE_URL );
}

// 4. Backward Compatibility Class Aliases
if ( ! class_exists( 'CrawlSage_Plugin', false ) && ! class_exists( 'CrawlSage_Plugin', true ) ) {
	class_alias( \CrawlSage\Plugin::class, 'CrawlSage_Plugin' );
}
if ( ! class_exists( 'CrawlSage_Admin', false ) && ! class_exists( 'CrawlSage_Admin', true ) ) {
	class_alias( \CrawlSage\Admin\Admin::class, 'CrawlSage_Admin' );
}
if ( ! class_exists( 'CrawlSage_Activator', false ) && ! class_exists( 'CrawlSage_Activator', true ) ) {
	class_alias( \CrawlSage\Shared\Activator::class, 'CrawlSage_Activator' );
}
if ( ! class_exists( 'CrawlSage_Deactivator', false ) && ! class_exists( 'CrawlSage_Deactivator', true ) ) {
	class_alias( \CrawlSage\Shared\Deactivator::class, 'CrawlSage_Deactivator' );
}

// 5. Activation & Deactivation Hooks
if ( function_exists( 'register_activation_hook' ) ) {
	register_activation_hook( __FILE__, array( \CrawlSage\Shared\Activator::class, 'activate' ) );
}
if ( function_exists( 'register_deactivation_hook' ) ) {
	register_deactivation_hook( __FILE__, array( \CrawlSage\Shared\Deactivator::class, 'deactivate' ) );
}

// 6. Backward Compatibility Function Alias
if ( ! function_exists( 'crawlsage_connector' ) ) {
	/**
	 * Bootstrap runtime compatibility helper.
	 *
	 * @return \CrawlSage\Plugin
	 */
	function crawlsage_connector(): \CrawlSage\Plugin {
		return \CrawlSage\Plugin::instance();
	}
}

// 7. Initialize Plugin Runtime
\CrawlSage\Plugin::instance()->run();
