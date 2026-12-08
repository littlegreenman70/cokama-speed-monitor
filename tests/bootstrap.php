<?php
/**
 * PHPUnit bootstrap.
 *
 * @package Cokama\SpeedMonitor
 */

$cokama_sm_root = dirname( __DIR__ );

require_once $cokama_sm_root . '/vendor/autoload.php';

$cokama_sm_prefixed = $cokama_sm_root . '/vendor-prefixed/autoload.php';
if ( is_readable( $cokama_sm_prefixed ) ) {
	require_once $cokama_sm_prefixed;
}

$cokama_sm_suite = getenv( 'COKAMA_SM_TESTSUITE' );
if ( ! $cokama_sm_suite ) {
	$cokama_sm_suite = 'unit';
}

if ( 'integration' === $cokama_sm_suite ) {
	$cokama_sm_wp_tests = getenv( 'WP_TESTS_DIR' );
	if ( ! $cokama_sm_wp_tests ) {
		$cokama_sm_wp_tests = $cokama_sm_root . '/tests/wordpress/wordpress-tests-lib';
	}
	if ( ! is_readable( $cokama_sm_wp_tests . '/includes/functions.php' ) ) {
		fwrite( STDERR, "WP test suite not found at {$cokama_sm_wp_tests}. Run bin/install-wp-tests.sh first.\n" );
		exit( 1 );
	}
	require_once $cokama_sm_wp_tests . '/includes/functions.php';

	tests_add_filter(
		'muplugins_loaded',
		static function () use ( $cokama_sm_root ) {
			$plugin = $cokama_sm_root . '/cokama-speed-monitor.php';
			if ( is_readable( $plugin ) ) {
				require $plugin;
			}
			$ex1 = dirname( $cokama_sm_root ) . '/cokama-tools-core/examples/cokama-example-one/cokama-example-one.php';
			$ex2 = dirname( $cokama_sm_root ) . '/cokama-tools-core/examples/cokama-example-two/cokama-example-two.php';
			if ( is_readable( $ex1 ) ) {
				require $ex1;
			}
			if ( is_readable( $ex2 ) ) {
				require $ex2;
			}
		}
	);

	require_once $cokama_sm_wp_tests . '/includes/bootstrap.php';
}
