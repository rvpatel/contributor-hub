<?php
/**
 * Dashboard widget listing the next meetings.
 *
 * @package ContributorHub
 */

namespace ContributorHub;

defined( 'ABSPATH' ) || exit;

/**
 * Shows the next few meetings on the Dashboard.
 *
 * It reads only cached data, so the Dashboard never waits on a remote request.
 */
final class Dashboard_Widget {

	/**
	 * How many meetings to show.
	 */
	const LIMIT = 5;

	/**
	 * Adds the hooks.
	 */
	public function register() {
		add_action( 'wp_dashboard_setup', array( $this, 'add' ) );
	}

	/**
	 * Registers the widget.
	 */
	public function add() {
		wp_add_dashboard_widget(
			'contributor_hub_meetings',
			__( 'Next contributor meetings', 'contributor-hub' ),
			array( $this, 'render' )
		);
	}

	/**
	 * Renders the widget.
	 */
	public function render() {
		$meetings = array_slice( Meetings::upcoming( Cache::peek( Meetings::CACHE_KEY ), '', 7 ), 0, self::LIMIT );
		$hub_url  = Admin_Page::url();

		if ( ! $meetings ) {
			printf(
				'<p><a href="%1$s">%2$s</a></p>',
				esc_url( $hub_url ),
				esc_html__( 'Open Contributor Hub to load the meeting calendar.', 'contributor-hub' )
			);
			return;
		}
		?>
		<ul class="contributor-hub-widget">
			<?php foreach ( $meetings as $meeting ) : ?>
				<li>
					<?php Admin_Page::print_time( $meeting['timestamp'] ); ?>
					<br />
					<?php if ( $meeting['url'] ) : ?>
						<a href="<?php echo esc_url( $meeting['url'] ); ?>"><?php echo esc_html( $meeting['title'] ); ?></a>
					<?php else : ?>
						<?php echo esc_html( $meeting['title'] ); ?>
					<?php endif; ?>
					<span class="contributor-hub-meta"><?php echo esc_html( $meeting['team'] ); ?></span>
				</li>
			<?php endforeach; ?>
		</ul>
		<p><a href="<?php echo esc_url( $hub_url ); ?>"><?php esc_html_e( 'See all meetings', 'contributor-hub' ); ?></a></p>
		<?php
	}
}
