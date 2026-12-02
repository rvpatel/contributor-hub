<?php
/**
 * Curated starting points for each Make WordPress team.
 *
 * @package ContributorHub
 */

namespace ContributorHub;

defined( 'ABSPATH' ) || exit;

/**
 * Static list of where to start with each team.
 *
 * Core Trac blocks automated requests, so Trac reports are linked here
 * instead of being fetched.
 */
final class Team_Links {

	/**
	 * Returns the team links.
	 *
	 * @return array[] {
	 *     Teams, in display order.
	 *
	 *     @type string $team     Team name.
	 *     @type string $skills   Skills the team uses.
	 *     @type string $start    Where to start.
	 *     @type string $start_url URL of the starting point.
	 *     @type string $handbook Team handbook URL.
	 * }
	 */
	public static function all() {
		$links = array(
			array(
				'team'      => __( 'Core', 'contributor-hub' ),
				'skills'    => __( 'PHP, JavaScript, testing', 'contributor-hub' ),
				'start'     => __( 'Good first bugs on Core Trac', 'contributor-hub' ),
				'start_url' => 'https://core.trac.wordpress.org/tickets/good-first-bugs',
				'handbook'  => 'https://make.wordpress.org/core/handbook/',
			),
			array(
				'team'      => __( 'Test', 'contributor-hub' ),
				'skills'    => __( 'Testing, writing clear bug reports', 'contributor-hub' ),
				'start'     => __( 'Open calls for testing', 'contributor-hub' ),
				'start_url' => 'https://make.wordpress.org/test/tag/call-for-testing/',
				'handbook'  => 'https://make.wordpress.org/test/handbook/',
			),
			array(
				'team'      => __( 'Polyglots', 'contributor-hub' ),
				'skills'    => __( 'Translation', 'contributor-hub' ),
				'start'     => __( 'Translate WordPress', 'contributor-hub' ),
				'start_url' => 'https://translate.wordpress.org/',
				'handbook'  => 'https://make.wordpress.org/polyglots/handbook/',
			),
			array(
				'team'      => __( 'Support', 'contributor-hub' ),
				'skills'    => __( 'Helping users, troubleshooting', 'contributor-hub' ),
				'start'     => __( 'Forum topics with no replies', 'contributor-hub' ),
				'start_url' => 'https://wordpress.org/support/view/no-replies/',
				'handbook'  => 'https://make.wordpress.org/support/handbook/',
			),
			array(
				'team'      => __( 'Documentation', 'contributor-hub' ),
				'skills'    => __( 'Writing, editing', 'contributor-hub' ),
				'start'     => __( 'Documentation handbook', 'contributor-hub' ),
				'start_url' => 'https://make.wordpress.org/docs/handbook/',
				'handbook'  => 'https://make.wordpress.org/docs/handbook/',
			),
			array(
				'team'      => __( 'Accessibility', 'contributor-hub' ),
				'skills'    => __( 'Accessibility testing and review', 'contributor-hub' ),
				'start'     => __( 'Accessibility handbook', 'contributor-hub' ),
				'start_url' => 'https://make.wordpress.org/accessibility/handbook/',
				'handbook'  => 'https://make.wordpress.org/accessibility/handbook/',
			),
			array(
				'team'      => __( 'Photos', 'contributor-hub' ),
				'skills'    => __( 'Photography', 'contributor-hub' ),
				'start'     => __( 'Submit a photo', 'contributor-hub' ),
				'start_url' => 'https://wordpress.org/photos/submit/',
				'handbook'  => 'https://make.wordpress.org/photos/handbook/',
			),
			array(
				'team'      => __( 'Training', 'contributor-hub' ),
				'skills'    => __( 'Teaching, writing, video', 'contributor-hub' ),
				'start'     => __( 'Training handbook', 'contributor-hub' ),
				'start_url' => 'https://make.wordpress.org/training/handbook/',
				'handbook'  => 'https://make.wordpress.org/training/handbook/',
			),
			array(
				'team'      => __( 'Design', 'contributor-hub' ),
				'skills'    => __( 'Visual and interaction design', 'contributor-hub' ),
				'start'     => __( 'Design handbook', 'contributor-hub' ),
				'start_url' => 'https://make.wordpress.org/design/handbook/',
				'handbook'  => 'https://make.wordpress.org/design/handbook/',
			),
			array(
				'team'      => __( 'Community', 'contributor-hub' ),
				'skills'    => __( 'Organizing meetups and WordCamps', 'contributor-hub' ),
				'start'     => __( 'Community handbook', 'contributor-hub' ),
				'start_url' => 'https://make.wordpress.org/community/handbook/',
				'handbook'  => 'https://make.wordpress.org/community/handbook/',
			),
			array(
				'team'      => __( 'Marketing', 'contributor-hub' ),
				'skills'    => __( 'Writing, social media, design', 'contributor-hub' ),
				'start'     => __( 'Marketing handbook', 'contributor-hub' ),
				'start_url' => 'https://make.wordpress.org/marketing/handbook/',
				'handbook'  => 'https://make.wordpress.org/marketing/handbook/',
			),
			array(
				'team'      => __( 'Themes', 'contributor-hub' ),
				'skills'    => __( 'Theme development and review', 'contributor-hub' ),
				'start'     => __( 'Themes handbook', 'contributor-hub' ),
				'start_url' => 'https://make.wordpress.org/themes/handbook/',
				'handbook'  => 'https://make.wordpress.org/themes/handbook/',
			),
			array(
				'team'      => __( 'Plugins', 'contributor-hub' ),
				'skills'    => __( 'Plugin review, security', 'contributor-hub' ),
				'start'     => __( 'Plugins handbook', 'contributor-hub' ),
				'start_url' => 'https://make.wordpress.org/plugins/handbook/',
				'handbook'  => 'https://make.wordpress.org/plugins/handbook/',
			),
			array(
				'team'      => __( 'Performance', 'contributor-hub' ),
				'skills'    => __( 'PHP, JavaScript, profiling', 'contributor-hub' ),
				'start'     => __( 'Performance handbook', 'contributor-hub' ),
				'start_url' => 'https://make.wordpress.org/performance/handbook/',
				'handbook'  => 'https://make.wordpress.org/performance/handbook/',
			),
			array(
				'team'      => __( 'Hosting', 'contributor-hub' ),
				'skills'    => __( 'Server administration', 'contributor-hub' ),
				'start'     => __( 'Hosting handbook', 'contributor-hub' ),
				'start_url' => 'https://make.wordpress.org/hosting/handbook/',
				'handbook'  => 'https://make.wordpress.org/hosting/handbook/',
			),
			array(
				'team'      => __( 'Meta', 'contributor-hub' ),
				'skills'    => __( 'PHP, JavaScript for WordPress.org itself', 'contributor-hub' ),
				'start'     => __( 'Meta handbook', 'contributor-hub' ),
				'start_url' => 'https://make.wordpress.org/meta/handbook/',
				'handbook'  => 'https://make.wordpress.org/meta/handbook/',
			),
			array(
				'team'      => __( 'Openverse', 'contributor-hub' ),
				'skills'    => __( 'Python, JavaScript', 'contributor-hub' ),
				'start'     => __( 'Openverse handbook', 'contributor-hub' ),
				'start_url' => 'https://make.wordpress.org/openverse/handbook/',
				'handbook'  => 'https://make.wordpress.org/openverse/handbook/',
			),
			array(
				'team'      => __( 'Mobile', 'contributor-hub' ),
				'skills'    => __( 'iOS, Android, React Native', 'contributor-hub' ),
				'start'     => __( 'Mobile handbook', 'contributor-hub' ),
				'start_url' => 'https://make.wordpress.org/mobile/handbook/',
				'handbook'  => 'https://make.wordpress.org/mobile/handbook/',
			),
		);

		/**
		 * Filters the team starting points.
		 *
		 * @param array[] $links Team links. See Team_Links::all().
		 */
		return (array) apply_filters( 'contributor_hub_team_links', $links );
	}

	/**
	 * General links for anyone getting started.
	 *
	 * @return string[] URLs keyed by translated link text.
	 */
	public static function getting_started() {
		return array(
			__( 'Join WordPress Slack', 'contributor-hub' )            => 'https://make.wordpress.org/chat/',
			__( 'FAQ for new contributors', 'contributor-hub' )        => 'https://make.wordpress.org/core/handbook/tutorials/faq-for-new-contributors/',
			__( 'Contributor Toolkit app', 'contributor-hub' )         => 'https://wordpress.github.io/contributor-toolkit/',
			__( 'Full meeting calendar', 'contributor-hub' )           => 'https://make.wordpress.org/meetings/',
			__( 'All Make WordPress teams', 'contributor-hub' )        => 'https://make.wordpress.org/',
		);
	}
}
