<?php
/**
 * Fetches JSON from the public WordPress.org and GitHub APIs.
 *
 * @package ContributorHub
 */

namespace ContributorHub;

use WP_Error;

defined( 'ABSPATH' ) || exit;

/**
 * Small wrapper around the WordPress HTTP API.
 */
final class Http {

	/**
	 * Requests a URL and decodes its JSON body.
	 *
	 * @param string   $url     URL to request.
	 * @param string[] $headers Extra request headers.
	 * @return array|WP_Error {
	 *     Decoded response, or an error.
	 *
	 *     @type array $data        Decoded JSON body.
	 *     @type int   $total_pages Value of the X-WP-TotalPages header, or 0.
	 * }
	 */
	public static function get_json( $url, array $headers = array() ) {
		$response = wp_safe_remote_get(
			$url,
			array(
				'timeout'    => 15,
				'user-agent' => 'ContributorHub/' . VERSION . ' (WordPress plugin)',
				'headers'    => array_merge( array( 'Accept' => 'application/json' ), $headers ),
			)
		);

		if ( is_wp_error( $response ) ) {
			return $response;
		}

		$host = (string) wp_parse_url( $url, PHP_URL_HOST );
		$code = (int) wp_remote_retrieve_response_code( $response );

		if ( 200 !== $code ) {
			return new WP_Error(
				'contributor_hub_http_status',
				sprintf(
					/* translators: 1: Host name, such as api.github.com. 2: HTTP status code. */
					__( '%1$s responded with HTTP status %2$d.', 'contributor-hub' ),
					$host,
					$code
				)
			);
		}

		$data = json_decode( wp_remote_retrieve_body( $response ), true );

		if ( ! is_array( $data ) ) {
			return new WP_Error(
				'contributor_hub_invalid_json',
				sprintf(
					/* translators: %s: Host name, such as api.github.com. */
					__( '%s returned data that could not be read.', 'contributor-hub' ),
					$host
				)
			);
		}

		return array(
			'data'        => $data,
			'total_pages' => (int) wp_remote_retrieve_header( $response, 'x-wp-totalpages' ),
		);
	}
}
