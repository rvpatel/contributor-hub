<?php
/**
 * Keeps the last good copy of each remote source.
 *
 * @package ContributorHub
 */

namespace ContributorHub;

defined( 'ABSPATH' ) || exit;

/**
 * Option-backed cache that serves stale data when a refresh fails.
 *
 * Transients would lose the last good copy on expiry, so a failed request
 * would leave the page empty. Options keep it until a refresh succeeds.
 */
final class Cache {

	/**
	 * Prefix for the option names.
	 */
	const PREFIX = 'contributor_hub_cache_';

	/**
	 * Seconds to wait after a failed request before trying again.
	 */
	const RETRY_DELAY = 10 * MINUTE_IN_SECONDS;

	/**
	 * Returns cached data, refreshing it when older than `$ttl`.
	 *
	 * @param string   $key   Cache key.
	 * @param int      $ttl   Seconds the data stays fresh.
	 * @param callable $fetch Returns fresh data as an array, or a WP_Error.
	 * @return array {
	 *     Cached entry.
	 *
	 *     @type array  $data  The data, possibly stale.
	 *     @type int    $time  Unix time of the last successful fetch, or 0.
	 *     @type string $error Message from the last failed fetch, or ''.
	 * }
	 */
	public static function remember( $key, $ttl, callable $fetch ) {
		$option = self::PREFIX . $key;
		$entry  = get_option( $option );
		$now    = time();

		if ( ! is_array( $entry ) || ! isset( $entry['data'], $entry['time'] ) ) {
			$entry = array(
				'data'        => array(),
				'time'        => 0,
				'error'       => '',
				'retry_after' => 0,
			);
		}

		$is_fresh   = $entry['time'] && ( $now - $entry['time'] ) < $ttl;
		$is_waiting = ! empty( $entry['retry_after'] ) && $now < $entry['retry_after'];

		if ( $is_fresh || $is_waiting ) {
			return $entry;
		}

		$result = $fetch();

		if ( is_wp_error( $result ) ) {
			$entry['error']       = $result->get_error_message();
			$entry['retry_after'] = $now + self::RETRY_DELAY;
		} else {
			$entry = array(
				'data'        => $result,
				'time'        => $now,
				'error'       => '',
				'retry_after' => 0,
			);
		}

		update_option( $option, $entry, false );

		return $entry;
	}

	/**
	 * Returns cached data without ever making a request.
	 *
	 * @param string $key Cache key.
	 * @return array Cached data, possibly stale; empty when nothing is cached.
	 */
	public static function peek( $key ) {
		$entry = get_option( self::PREFIX . $key );
		return is_array( $entry ) && isset( $entry['data'] ) && is_array( $entry['data'] ) ? $entry['data'] : array();
	}

	/**
	 * Deletes cached entries so the next request fetches fresh data.
	 *
	 * @param string[] $keys Cache keys.
	 */
	public static function forget( array $keys ) {
		foreach ( $keys as $key ) {
			delete_option( self::PREFIX . $key );
		}
	}
}
