<?php
/**
 * Beginner-friendly issues and pull requests from the WordPress GitHub organization.
 *
 * @package ContributorHub
 */

namespace ContributorHub;

use WP_Error;

defined( 'ABSPATH' ) || exit;

/**
 * Searches github.com/WordPress for "good first issue" and "good first review" labels.
 *
 * One search across the organization finds every repository that uses these
 * labels, so new repositories show up without a code change.
 */
final class Starter_Tasks {

	/**
	 * Cache key.
	 */
	const CACHE_KEY = 'starter_tasks';

	/**
	 * GitHub issue search endpoint.
	 */
	const ENDPOINT = 'https://api.github.com/search/issues';

	/**
	 * Most pages of 100 results to request.
	 */
	const MAX_PAGES = 3;

	/**
	 * Returns cached tasks, refreshing them when stale.
	 *
	 * @return array Cache entry; see Cache::remember().
	 */
	public static function get() {
		/**
		 * Filters how long starter task data stays cached, in seconds.
		 *
		 * @param int $ttl Seconds. Default three hours.
		 */
		$ttl = (int) apply_filters( 'contributor_hub_starter_tasks_ttl', 3 * HOUR_IN_SECONDS );

		return Cache::remember( self::CACHE_KEY, $ttl, array( __CLASS__, 'fetch' ) );
	}

	/**
	 * Filters tasks for display.
	 *
	 * @param array[] $tasks        Tasks from get().
	 * @param string  $team         Only this team, or '' for every team.
	 * @param string  $kind         'issue', 'review', or '' for both.
	 * @param bool    $hide_claimed Whether to hide assigned or in-progress tasks.
	 * @return array[] Matching tasks.
	 */
	public static function filter( array $tasks, $team = '', $kind = '', $hide_claimed = true ) {
		return array_values(
			array_filter(
				$tasks,
				static function ( $task ) use ( $team, $kind, $hide_claimed ) {
					if ( '' !== $team && $team !== $task['team'] ) {
						return false;
					}
					if ( '' !== $kind && $kind !== $task['kind'] ) {
						return false;
					}
					return ! ( $hide_claimed && $task['claimed'] );
				}
			)
		);
	}

	/**
	 * Lists the teams that have tasks.
	 *
	 * @param array[] $tasks Tasks from get().
	 * @return string[] Team names, sorted.
	 */
	public static function teams( array $tasks ) {
		$teams = array_unique( wp_list_pluck( $tasks, 'team' ) );
		natcasesort( $teams );
		return array_values( $teams );
	}

	/**
	 * Runs the search and normalizes the results.
	 *
	 * @return array[]|WP_Error Tasks, most recently updated first, or an error.
	 */
	public static function fetch() {
		$headers = array(
			'Accept'               => 'application/vnd.github+json',
			'X-GitHub-Api-Version' => '2022-11-28',
		);

		if ( defined( 'CONTRIBUTOR_HUB_GITHUB_TOKEN' ) && CONTRIBUTOR_HUB_GITHUB_TOKEN ) {
			$headers['Authorization'] = 'Bearer ' . CONTRIBUTOR_HUB_GITHUB_TOKEN;
		}

		$items = array();

		for ( $page = 1; $page <= self::MAX_PAGES; $page++ ) {
			$url = add_query_arg(
				array(
					'q'        => rawurlencode( self::query() ),
					'sort'     => 'updated',
					'order'    => 'desc',
					'per_page' => 100,
					'page'     => $page,
				),
				self::ENDPOINT
			);

			$response = Http::get_json( $url, $headers );
			if ( is_wp_error( $response ) ) {
				return $response;
			}

			$page_items = isset( $response['data']['items'] ) && is_array( $response['data']['items'] ) ? $response['data']['items'] : array();
			$items      = array_merge( $items, $page_items );

			if ( count( $page_items ) < 100 ) {
				break;
			}
		}

		$tasks = array();
		foreach ( $items as $item ) {
			$task = self::normalize( $item );
			if ( $task ) {
				$tasks[] = $task;
			}
		}

		return $tasks;
	}

	/**
	 * Builds the GitHub search query.
	 *
	 * @return string Search query.
	 */
	private static function query() {
		$labels = array_map(
			static function ( $label ) {
				return '"' . str_replace( '"', '', $label ) . '"';
			},
			array_merge( self::issue_labels(), self::review_labels() )
		);

		return 'org:WordPress is:open archived:false label:' . implode( ',', $labels );
	}

	/**
	 * Labels that mark a good first issue. GitHub matches them case-insensitively.
	 *
	 * @return string[] Label names.
	 */
	private static function issue_labels() {
		/**
		 * Filters the labels that mark a beginner-friendly issue.
		 *
		 * @param string[] $labels Label names.
		 */
		return (array) apply_filters( 'contributor_hub_issue_labels', array( 'Good First Issue', '[Type] Good First Issue' ) );
	}

	/**
	 * Labels that mark a pull request suited to a first review.
	 *
	 * @return string[] Label names.
	 */
	private static function review_labels() {
		/**
		 * Filters the labels that mark a pull request suited to a first review.
		 *
		 * @param string[] $labels Label names.
		 */
		return (array) apply_filters( 'contributor_hub_review_labels', array( 'Good First Review' ) );
	}

	/**
	 * Converts a search result into a task.
	 *
	 * @param mixed $item Search result item.
	 * @return array|null Task, or null when the item is unusable.
	 */
	private static function normalize( $item ) {
		if ( ! is_array( $item ) || empty( $item['html_url'] ) || empty( $item['repository_url'] ) ) {
			return null;
		}

		$url = (string) $item['html_url'];
		if ( 0 !== strpos( $url, 'https://github.com/WordPress/' ) ) {
			return null;
		}

		$repo   = substr( (string) $item['repository_url'], strlen( 'https://api.github.com/repos/' ) );
		$labels = array();
		foreach ( isset( $item['labels'] ) ? (array) $item['labels'] : array() as $label ) {
			if ( isset( $label['name'] ) ) {
				$labels[] = (string) $label['name'];
			}
		}

		$assignees = array();
		foreach ( isset( $item['assignees'] ) ? (array) $item['assignees'] : array() as $assignee ) {
			if ( isset( $assignee['login'] ) ) {
				$assignees[] = (string) $assignee['login'];
			}
		}

		$lower_labels  = array_map( 'strtolower', $labels );
		$review_labels = array_map( 'strtolower', self::review_labels() );
		$in_progress   = false;
		foreach ( $lower_labels as $label ) {
			if ( false !== strpos( $label, 'in progress' ) ) {
				$in_progress = true;
				break;
			}
		}

		return array(
			'title'     => isset( $item['title'] ) ? (string) $item['title'] : '',
			'number'    => isset( $item['number'] ) ? (int) $item['number'] : 0,
			'url'       => $url,
			'repo'      => $repo,
			'team'      => self::team_for_repo( $repo ),
			'kind'      => array_intersect( $lower_labels, $review_labels ) ? 'review' : 'issue',
			'is_pr'     => ! empty( $item['pull_request'] ),
			'labels'    => $labels,
			'assignees' => $assignees,
			'claimed'   => $assignees || $in_progress,
			'comments'  => isset( $item['comments'] ) ? (int) $item['comments'] : 0,
			'updated'   => isset( $item['updated_at'] ) ? (int) strtotime( (string) $item['updated_at'] ) : 0,
		);
	}

	/**
	 * Maps a repository to the Make WordPress team that looks after it.
	 *
	 * @param string $repo Repository, such as WordPress/gutenberg.
	 * @return string Team name.
	 */
	private static function team_for_repo( $repo ) {
		$name = strtolower( substr( $repo, strlen( 'WordPress/' ) ) );

		$map = array(
			'gutenberg'                        => __( 'Core (Editor)', 'contributor-hub' ),
			'wordpress-develop'                => __( 'Core', 'contributor-hub' ),
			'ai'                               => __( 'Core AI', 'contributor-hub' ),
			'agent-skills'                     => __( 'Core AI', 'contributor-hub' ),
			'wordpress-playground'             => __( 'Playground', 'contributor-hub' ),
			'data-liberation'                  => __( 'Playground', 'contributor-hub' ),
			'documentation-issue-tracker'      => __( 'Docs', 'contributor-hub' ),
			'advanced-administration-handbook' => __( 'Docs', 'contributor-hub' ),
			'contributor-handbook'             => __( 'Docs', 'contributor-hub' ),
			'learn'                            => __( 'Training', 'contributor-hub' ),
			'openverse'                        => __( 'Openverse', 'contributor-hub' ),
			'community-themes'                 => __( 'Themes', 'contributor-hub' ),
			'default-theme-issue-tracker'      => __( 'Themes', 'contributor-hub' ),
			'create-block-theme'               => __( 'Themes', 'contributor-hub' ),
			'plugin-check'                     => __( 'Plugins', 'contributor-hub' ),
			'performance'                      => __( 'Performance', 'contributor-hub' ),
			'wordcamp.org'                     => __( 'Community', 'contributor-hub' ),
			'marketing'                        => __( 'Marketing', 'contributor-hub' ),
			'sustainability'                   => __( 'Sustainability', 'contributor-hub' ),
			'pattern-directory'                => __( 'Meta', 'contributor-hub' ),
			'health-check'                     => __( 'Support', 'contributor-hub' ),
			'design-experiments'               => __( 'Design', 'contributor-hub' ),
		);

		if ( isset( $map[ $name ] ) ) {
			$team = $map[ $name ];
		} elseif ( 0 === strpos( $name, 'wporg-' ) || 'wordpress.org' === $name ) {
			$team = __( 'Meta', 'contributor-hub' );
		} else {
			$team = __( 'Other', 'contributor-hub' );
		}

		/**
		 * Filters the team shown for a repository.
		 *
		 * @param string $team Team name.
		 * @param string $repo Repository, such as WordPress/gutenberg.
		 */
		return (string) apply_filters( 'contributor_hub_repo_team', $team, $repo );
	}
}
