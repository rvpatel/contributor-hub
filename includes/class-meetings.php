<?php
/**
 * Upcoming meetings from the make.wordpress.org meeting calendar.
 *
 * @package ContributorHub
 */

namespace ContributorHub;

use WP_Error;

defined( 'ABSPATH' ) || exit;

/**
 * Reads the public `meeting` REST endpoint on make.wordpress.org.
 *
 * The endpoint's `future_occurrences` field lists each meeting's dates for
 * the next two months, worked out by the calendar itself, so this class does
 * not repeat the recurrence rules. Cancelled dates are not in the REST
 * response, so they still appear here.
 */
final class Meetings {

	/**
	 * Cache key.
	 */
	const CACHE_KEY = 'meetings';

	/**
	 * Endpoint for the meeting post type.
	 */
	const ENDPOINT = 'https://make.wordpress.org/wp-json/wp/v2/meeting';

	/**
	 * Most pages of 100 meetings to request.
	 */
	const MAX_PAGES = 5;

	/**
	 * Meetings that started up to this many seconds ago still show.
	 */
	const GRACE_PERIOD = 30 * MINUTE_IN_SECONDS;

	/**
	 * Returns cached meeting occurrences, refreshing them when stale.
	 *
	 * @return array Cache entry; see Cache::remember().
	 */
	public static function get() {
		/**
		 * Filters how long meeting data stays cached, in seconds.
		 *
		 * @param int $ttl Seconds. Default six hours.
		 */
		$ttl = (int) apply_filters( 'contributor_hub_meetings_ttl', 6 * HOUR_IN_SECONDS );

		return Cache::remember( self::CACHE_KEY, $ttl, array( __CLASS__, 'fetch' ) );
	}

	/**
	 * Returns the occurrences that have not finished yet.
	 *
	 * @param array  $occurrences Occurrences from get().
	 * @param string $team_key    Only this team, or '' for every team.
	 * @param int    $days        How many days ahead to include.
	 * @return array[] Matching occurrences, soonest first.
	 */
	public static function upcoming( array $occurrences, $team_key = '', $days = 14 ) {
		$from = time() - self::GRACE_PERIOD;
		$to   = time() + $days * DAY_IN_SECONDS;

		return array_values(
			array_filter(
				$occurrences,
				static function ( $occurrence ) use ( $from, $to, $team_key ) {
					if ( $occurrence['timestamp'] < $from || $occurrence['timestamp'] > $to ) {
						return false;
					}
					return '' === $team_key || $team_key === $occurrence['team_key'];
				}
			)
		);
	}

	/**
	 * Lists the teams that have meetings, keyed by team key.
	 *
	 * @param array $occurrences Occurrences from get().
	 * @return string[] Team names keyed by team key, sorted by name.
	 */
	public static function teams( array $occurrences ) {
		$teams = array();
		foreach ( $occurrences as $occurrence ) {
			$teams[ $occurrence['team_key'] ] = $occurrence['team'];
		}
		natcasesort( $teams );
		return $teams;
	}

	/**
	 * Requests every meeting and expands each into its upcoming dates.
	 *
	 * @return array[]|WP_Error Occurrences sorted by time, or an error.
	 */
	public static function fetch() {
		$meetings = array();
		$page     = 1;

		do {
			$url = add_query_arg(
				array(
					'per_page' => 100,
					'page'     => $page,
					'_fields'  => 'id,title,link,future_occurrences,meta.team,meta.time,meta.location,meta.link,meta.recurring,meta.occurrence',
				),
				self::ENDPOINT
			);

			$response = Http::get_json( $url );
			if ( is_wp_error( $response ) ) {
				return $response;
			}

			$meetings    = array_merge( $meetings, $response['data'] );
			$total_pages = min( max( 1, $response['total_pages'] ), self::MAX_PAGES );
			++$page;
		} while ( $page <= $total_pages );

		return self::expand( $meetings );
	}

	/**
	 * Turns meetings from the API into one entry per occurrence.
	 *
	 * @param array[] $meetings Meetings as returned by the REST API.
	 * @return array[] Occurrences sorted by time.
	 */
	public static function expand( array $meetings ) {
		$team_names  = self::team_names( $meetings );
		$occurrences = array();

		foreach ( $meetings as $meeting ) {
			$meta  = isset( $meeting['meta'] ) && is_array( $meeting['meta'] ) ? $meeting['meta'] : array();
			$dates = isset( $meeting['future_occurrences'] ) && is_array( $meeting['future_occurrences'] ) ? $meeting['future_occurrences'] : array();
			$time  = isset( $meta['time'] ) ? (string) $meta['time'] : '';

			if ( ! $dates || ! preg_match( '/^\d{1,2}:\d{2}$/', $time ) ) {
				continue;
			}

			$team_key = self::team_key( isset( $meta['team'] ) ? $meta['team'] : '' );

			foreach ( $dates as $date ) {
				if ( ! is_string( $date ) || ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', $date ) ) {
					continue;
				}

				$timestamp = strtotime( $date . ' ' . $time . ' UTC' );
				if ( false === $timestamp ) {
					continue;
				}

				$occurrences[] = array(
					'id'         => isset( $meeting['id'] ) ? (int) $meeting['id'] : 0,
					'title'      => isset( $meeting['title']['rendered'] ) ? html_entity_decode( (string) $meeting['title']['rendered'], ENT_QUOTES, 'UTF-8' ) : '',
					'team_key'   => $team_key,
					'team'       => isset( $team_names[ $team_key ] ) ? $team_names[ $team_key ] : '',
					'timestamp'  => $timestamp,
					'recurring'  => isset( $meta['recurring'] ) ? (string) $meta['recurring'] : '',
					'occurrence' => isset( $meta['occurrence'] ) ? array_map( 'intval', (array) $meta['occurrence'] ) : array(),
					'location'   => isset( $meta['location'] ) ? (string) $meta['location'] : '',
					'join_url'   => isset( $meta['link'] ) ? (string) $meta['link'] : '',
					'url'        => isset( $meeting['link'] ) ? (string) $meeting['link'] : '',
				);
			}
		}

		usort(
			$occurrences,
			static function ( $a, $b ) {
				return $a['timestamp'] <=> $b['timestamp'];
			}
		);

		return $occurrences;
	}

	/**
	 * Describes how often a meeting repeats.
	 *
	 * @param array $occurrence An occurrence from expand().
	 * @return string Translated description.
	 */
	public static function describe_recurrence( array $occurrence ) {
		switch ( $occurrence['recurring'] ) {
			case 'weekly':
				return __( 'Weekly', 'contributor-hub' );
			case 'biweekly':
				return __( 'Every two weeks', 'contributor-hub' );
			case 'monthly':
				return __( 'Monthly', 'contributor-hub' );
			case 'occurrence':
				$weeks = array();
				foreach ( $occurrence['occurrence'] as $week ) {
					$weeks[] = -1 === $week ? __( 'last', 'contributor-hub' ) : number_format_i18n( $week );
				}
				if ( ! $weeks ) {
					return __( 'Monthly', 'contributor-hub' );
				}
				return sprintf(
					/* translators: %s: Comma-separated weeks of the month, such as "1, 3". */
					_n( 'Monthly, week %s', 'Monthly, weeks %s', count( $weeks ), 'contributor-hub' ),
					implode( wp_get_list_item_separator(), $weeks )
				);
			default:
				return __( 'One time', 'contributor-hub' );
		}
	}

	/**
	 * Normalizes a team name for grouping, since the API mixes "Core" and "core".
	 *
	 * @param mixed $team Team name from the API.
	 * @return string Lowercase key; 'other' when empty.
	 */
	private static function team_key( $team ) {
		$key = strtolower( trim( (string) $team ) );
		return '' === $key ? 'other' : $key;
	}

	/**
	 * Picks one display name per team key, preferring a capitalized spelling.
	 *
	 * @param array[] $meetings Meetings as returned by the REST API.
	 * @return string[] Display names keyed by team key.
	 */
	private static function team_names( array $meetings ) {
		$names = array( 'other' => __( 'Other', 'contributor-hub' ) );

		foreach ( $meetings as $meeting ) {
			$team = isset( $meeting['meta']['team'] ) ? trim( (string) $meeting['meta']['team'] ) : '';
			if ( '' === $team ) {
				continue;
			}

			$key = self::team_key( $team );
			if ( ! isset( $names[ $key ] ) || ( $team !== $key && $names[ $key ] === $key ) ) {
				$names[ $key ] = $team;
			}
		}

		foreach ( $names as $key => $name ) {
			if ( $name === $key ) {
				$names[ $key ] = ucwords( $name );
			}
		}

		return $names;
	}
}
