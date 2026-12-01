<?php
/**
 * Plugin Name:       Cokama Speed Monitor
 * Plugin URI:        https://iworks.ie/wp-tools/speed-monitor/
 * Description:       Track your site's speed over time using Google PageSpeed Insights: scheduled tests, history, drop alerts, and plain-English fixes. Real-visitor and lab numbers are clearly labelled.
 * Version:           1.2.20
 * Requires at least: 6.5
 * Requires PHP:      7.4
 * Author:            iWorks Ireland
 * Author URI:        https://iworks.ie/
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       cokama-speed-monitor
 * Domain Path:       /languages
 *
 * @package Cokama\SpeedMonitor
 */

defined( 'ABSPATH' ) || exit;

define( 'COKAMA_SM_VERSION', '1.2.20' );
define( 'COKAMA_SM_FILE', __FILE__ );
define( 'COKAMA_SM_PATH', plugin_dir_path( __FILE__ ) );
define( 'COKAMA_SM_URL', plugin_dir_url( __FILE__ ) );
define( 'COKAMA_SM_MIN_PHP', '7.4' );
define( 'COKAMA_SM_MIN_WP', '6.5' );

/**
 * Admin notice when requirements are not met.
 *
 * @param string $message Notice text.
 * @return void
 */
function cokama_sm_requirements_notice( $message ) {
	add_action(
		'admin_notices',
		static function () use ( $message ) {
			echo '<div class="notice notice-error"><p>' . esc_html( $message ) . '</p></div>';
		}
	);
}

if ( version_compare( PHP_VERSION, COKAMA_SM_MIN_PHP, '<' ) ) {
	cokama_sm_requirements_notice(
		sprintf(
			/* translators: 1: required PHP version, 2: current PHP version */
			__( 'Cokama Speed Monitor requires PHP %1$s or higher. This site is running PHP %2$s.', 'cokama-speed-monitor' ),
			COKAMA_SM_MIN_PHP,
			PHP_VERSION
		)
	);
	return;
}

global $wp_version;
if ( isset( $wp_version ) && version_compare( $wp_version, COKAMA_SM_MIN_WP, '<' ) ) {
	cokama_sm_requirements_notice(
		sprintf(
			/* translators: 1: required WordPress version, 2: current WordPress version */
			__( 'Cokama Speed Monitor requires WordPress %1$s or higher. This site is running WordPress %2$s.', 'cokama-speed-monitor' ),
			COKAMA_SM_MIN_WP,
			$wp_version
		)
	);
	return;
}

$cokama_sm_prefixed = COKAMA_SM_PATH . 'vendor-prefixed/autoload.php';
if ( ! is_readable( $cokama_sm_prefixed ) ) {
	cokama_sm_requirements_notice(
		__( 'Cokama Speed Monitor is missing its vendor-prefixed library. Run composer install, or install the release zip from wordpress.org.', 'cokama-speed-monitor' )
	);
	return;
}
require_once $cokama_sm_prefixed;

$cokama_sm_autoload = COKAMA_SM_PATH . 'vendor/autoload.php';
if ( is_readable( $cokama_sm_autoload ) ) {
	require_once $cokama_sm_autoload;
} else {
	spl_autoload_register(
		static function ( $class_name ) {
			$prefix = 'Cokama\\SpeedMonitor\\';
			if ( 0 !== strpos( $class_name, $prefix ) ) {
				return;
			}
			$relative = substr( $class_name, strlen( $prefix ) );
			$file     = COKAMA_SM_PATH . 'src/' . str_replace( '\\', '/', $relative ) . '.php';
			if ( is_readable( $file ) ) {
				require_once $file;
			}
		}
	);
}

register_activation_hook( __FILE__, array( '\Cokama\SpeedMonitor\Installer', 'activate' ) );
register_deactivation_hook( __FILE__, array( '\Cokama\SpeedMonitor\Scheduler', 'deactivate' ) );

add_action(
	'plugins_loaded',
	static function () {
		if ( ! class_exists( '\Cokama\SpeedMonitor\Vendor\Cokama\Core\Core' ) ) {
			cokama_sm_requirements_notice(
				__( 'Cokama Speed Monitor could not load its shared tools library.', 'cokama-speed-monitor' )
			);
			return;
		}
		// Cron handlers must exist on every request, not only in admin.
		\Cokama\SpeedMonitor\Scheduler::hooks();

		// Boot the admin UI after init so translations are not loaded too early (WP 6.7+).
		add_action(
			'init',
			static function () {
				\Cokama\SpeedMonitor\Plugin::instance()->boot();
			},
			5
		);
	},
	5
);
