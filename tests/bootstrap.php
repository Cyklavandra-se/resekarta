<?php
/**
 * Unit tests for the pure logic. No WordPress needed.
 */

define( 'ABSPATH', __DIR__ . '/' );

require_once dirname( __DIR__ ) . '/vendor/autoload.php';

$cvrk_dir = dirname( __DIR__ ) . '/includes/';
foreach ( array( 'class-languages.php', 'class-tags.php', 'class-destinations.php', 'class-rules.php', 'class-trips.php', 'class-list-parser.php', 'class-csv.php', 'class-settings.php', 'class-descriptions.php', 'class-map-data.php', 'class-map-compare.php', 'class-shortcode.php', 'class-day-program.php', 'class-geocoder.php', 'class-automation.php', 'class-transition.php' ) as $cvrk_file ) {
	require_once $cvrk_dir . $cvrk_file;
}
require_once $cvrk_dir . 'admin/class-trip-box.php';

// Minimal stand-ins for the few WordPress functions the tested code touches.
if ( ! function_exists( 'admin_url' ) ) {
	function admin_url( $path = '' ) {
		return 'https://example.org/wp-admin/' . $path;
	}
}
if ( ! function_exists( 'wp_parse_url' ) ) {
	function wp_parse_url( $url, $component = -1 ) {
		return parse_url( $url, $component ); // phpcs:ignore WordPress.WP.AlternativeFunctions
	}
}
