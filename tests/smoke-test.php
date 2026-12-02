<?php
// Smoke test for Contributor Hub against a real WordPress install.
// Usage: php smoke-test.php C:/xampp/htdocs/wp-beta-test
error_reporting( E_ALL );
ini_set( 'display_errors', '1' );

$notices = array();
set_error_handler(
	function ( $no, $str, $file, $line ) use ( &$notices ) {
		if ( false !== strpos( $file, 'contributor-hub' ) ) {
			$notices[] = "$str @ " . basename( $file ) . ":$line";
		}
		return false;
	}
);

$_SERVER['HTTP_HOST']   = 'localhost';
$_SERVER['REQUEST_URI'] = '/wp-beta-test/wp-admin/admin.php?page=contributor-hub';
define( 'WP_ADMIN', true );
require rtrim( $argv[1], '/' ) . '/wp-load.php';
require_once ABSPATH . 'wp-admin/includes/admin.php';
require_once ABSPATH . 'wp-admin/includes/plugin.php';

function step( $label, $ok, $detail = '' ) {
	echo ( $ok ? 'PASS ' : 'FAIL ' ) . $label . ( $detail ? " — $detail" : '' ) . "\n";
}

$result = activate_plugin( 'contributor-hub/contributor-hub.php' );
step( 'activate plugin', ! is_wp_error( $result ), is_wp_error( $result ) ? $result->get_error_message() : '' );
if ( ! class_exists( 'ContributorHub\\Admin_Page' ) ) {
	require WP_PLUGIN_DIR . '/contributor-hub/contributor-hub.php';
	ContributorHub\bootstrap();
}

$admins = get_users( array( 'role' => 'administrator', 'number' => 1 ) );
wp_set_current_user( $admins[0]->ID );

use ContributorHub\Cache;
use ContributorHub\Meetings;
use ContributorHub\Starter_Tasks;
use ContributorHub\Admin_Page;
use ContributorHub\Dashboard_Widget;

Cache::forget( array( Meetings::CACHE_KEY, Starter_Tasks::CACHE_KEY ) );

// Dashboard widget before any fetch: must not hit the network.
$before = 0;
add_action( 'http_api_debug', function () use ( &$before ) { $before++; } );
ob_start();
( new Dashboard_Widget() )->render();
$widget_empty = ob_get_clean();
step( 'widget with empty cache makes no requests', 0 === $before, "$before requests" );
step( 'widget with empty cache links to hub', false !== strpos( $widget_empty, 'page=contributor-hub' ) );

$t = microtime( true );
$m = Meetings::get();
step( 'meetings fetched', ! $m['error'] && count( $m['data'] ) > 0, count( $m['data'] ) . ' occurrences in ' . round( microtime( true ) - $t, 1 ) . 's' . ( $m['error'] ? ' ERR ' . $m['error'] : '' ) );
$teams = Meetings::teams( $m['data'] );
step( 'team names merged (no Core/core duplicate)', 1 === count( array_filter( $teams, function ( $n ) { return 'core' === strtolower( $n ); } ) ), implode( ', ', $teams ) );
$up = Meetings::upcoming( $m['data'], '', 7 );
step( 'upcoming 7 days sorted', $up === wp_list_sort( $up, 'timestamp' ), count( $up ) . ' in next 7 days' );
foreach ( array_slice( $up, 0, 4 ) as $o ) {
	echo '     ' . gmdate( 'D Y-m-d H:i', $o['timestamp'] ) . ' UTC | ' . $o['team'] . ' | ' . $o['title'] . ' | ' . Meetings::describe_recurrence( $o ) . "\n";
}
$a11y = array_values( array_filter( $m['data'], function ( $o ) { return 'accessibility' === $o['team_key']; } ) );
if ( $a11y ) {
	echo '     a11y: ' . gmdate( 'D Y-m-d H:i', $a11y[0]['timestamp'] ) . ' UTC ' . Meetings::describe_recurrence( $a11y[0] ) . "\n";
}

$t = microtime( true );
$s = Starter_Tasks::get();
step( 'starter tasks fetched', ! $s['error'] && count( $s['data'] ) > 0, count( $s['data'] ) . ' tasks in ' . round( microtime( true ) - $t, 1 ) . 's' . ( $s['error'] ? ' ERR ' . $s['error'] : '' ) );
$open = Starter_Tasks::filter( $s['data'] );
step( 'claimed tasks hidden by default', count( $open ) < count( $s['data'] ), count( $open ) . ' unclaimed' );
$reviews = Starter_Tasks::filter( $s['data'], '', 'review', false );
step( 'review filter', count( $reviews ) > 0 && ! array_filter( $reviews, function ( $x ) { return 'review' !== $x['kind']; } ), count( $reviews ) . ' reviews' );
$counts = array_count_values( wp_list_pluck( $s['data'], 'team' ) );
arsort( $counts );
echo '     teams: ' . http_build_query( $counts, '', ', ' ) . "\n";
$other = array_unique( wp_list_pluck( wp_list_filter( $s['data'], array( 'team' => 'Other' ) ), 'repo' ) );
echo '     repos mapped to Other: ' . implode( ', ', $other ) . "\n";

// Cache: second call must not fetch.
$count = 0;
add_action( 'http_api_debug', function () use ( &$count ) { $count++; } );
Meetings::get();
Starter_Tasks::get();
step( 'second load served from cache', 0 === $count, "$count requests" );

// Failure keeps stale data and throttles retries.
$entry         = get_option( Cache::PREFIX . Meetings::CACHE_KEY );
$entry['time'] = 1;
update_option( Cache::PREFIX . Meetings::CACHE_KEY, $entry, false );
$block = function () { return new WP_Error( 'blocked', 'simulated outage' ); };
add_filter( 'pre_http_request', $block );
$failed = Meetings::get();
step( 'outage keeps stale data with error', count( $failed['data'] ) === count( $m['data'] ) && 'simulated outage' === $failed['error'] );
$count = 0;
Meetings::get();
step( 'outage retry throttled', 0 === $count, "$count requests" );
remove_filter( 'pre_http_request', $block );
Cache::forget( array( Meetings::CACHE_KEY ) );
Meetings::get();

// Render every tab and the widget.
global $wp_scripts;
foreach ( array( 'meetings', 'tasks', 'teams' ) as $tab ) {
	$_GET = array( 'page' => 'contributor-hub', 'tab' => $tab );
	ob_start();
	( new Admin_Page() )->render();
	$html = ob_get_clean();
	$rows = substr_count( $html, '<tr>' ) - 1;
	step( "render tab $tab", strlen( $html ) > 1000 && false !== strpos( $html, 'nav-tab-active' ), "$rows rows, " . strlen( $html ) . ' bytes' );
}
$_GET = array( 'page' => 'contributor-hub', 'tab' => 'meetings', 'team' => 'accessibility', 'days' => '60' );
ob_start();
( new Admin_Page() )->render();
$html = ob_get_clean();
preg_match_all( '#<td>([^<]*Accessibility[^<]*)</td>#', $html, $mm );
step( 'team filter on meetings', substr_count( $html, '<tr>' ) - 1 === count( $mm[1] ), count( $mm[1] ) . ' accessibility rows' );
$_GET = array( 'page' => 'contributor-hub', 'tab' => 'meetings', 'team' => '<script>', 'days' => '999' );
ob_start();
( new Admin_Page() )->render();
$html = ob_get_clean();
step( 'bad filter values ignored and escaped', false === strpos( $html, '<script>' ) );

ob_start();
( new Dashboard_Widget() )->render();
$widget = ob_get_clean();
step( 'widget lists meetings from cache', substr_count( $widget, '<li>' ) > 0, substr_count( $widget, '<li>' ) . ' items' );

step( 'no PHP notices from plugin', ! $notices, implode( ' | ', $notices ) );
