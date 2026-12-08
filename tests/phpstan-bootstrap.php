<?php
/**
 * PHPStan bootstrap stubs.
 *
 * @package Cokama\SpeedMonitor
 */

if ( ! defined( 'ABSPATH' ) ) {
	define( 'ABSPATH', '/tmp/wordpress/' );
}
if ( ! defined( 'COKAMA_SM_VERSION' ) ) {
	define( 'COKAMA_SM_VERSION', '1.2.21' );
}
if ( ! defined( 'COKAMA_SM_FILE' ) ) {
	define( 'COKAMA_SM_FILE', '/tmp/cokama-speed-monitor/cokama-speed-monitor.php' );
}
if ( ! defined( 'COKAMA_SM_PATH' ) ) {
	define( 'COKAMA_SM_PATH', '/tmp/cokama-speed-monitor/' );
}
if ( ! defined( 'COKAMA_SM_URL' ) ) {
	define( 'COKAMA_SM_URL', 'https://example.com/wp-content/plugins/cokama-speed-monitor/' );
}
if ( ! defined( 'COKAMA_SM_MIN_PHP' ) ) {
	define( 'COKAMA_SM_MIN_PHP', '7.4' );
}
if ( ! defined( 'COKAMA_SM_MIN_WP' ) ) {
	define( 'COKAMA_SM_MIN_WP', '6.5' );
}

if ( ! class_exists( '\Cokama\SpeedMonitor\Vendor\Cokama\Core\Core' ) && is_readable( dirname( __DIR__ ) . '/vendor-prefixed/autoload.php' ) ) {
	require_once dirname( __DIR__ ) . '/vendor-prefixed/autoload.php';
}
