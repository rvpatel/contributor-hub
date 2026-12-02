<?php
/**
 * The Contributor Hub admin screen.
 *
 * @package ContributorHub
 */

namespace ContributorHub;

use DateTimeZone;

defined( 'ABSPATH' ) || exit;

/**
 * Registers and renders the admin screen.
 */
final class Admin_Page {

	/**
	 * Menu slug.
	 */
	const SLUG = 'contributor-hub';

	/**
	 * Form action for refreshing the cached data.
	 */
	const REFRESH_ACTION = 'contributor_hub_refresh';

	/**
	 * Hook suffix returned by add_menu_page().
	 *
	 * @var string
	 */
	private $hook_suffix = '';

	/**
	 * Adds the hooks.
	 */
	public function register() {
		add_action( 'admin_menu', array( $this, 'add_menu' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue' ) );
		add_action( 'admin_post_' . self::REFRESH_ACTION, array( $this, 'handle_refresh' ) );
	}

	/**
	 * Adds the top-level menu item.
	 */
	public function add_menu() {
		$this->hook_suffix = (string) add_menu_page(
			__( 'Contributor Hub', 'contributor-hub' ),
			__( 'Contributor Hub', 'contributor-hub' ),
			'read',
			self::SLUG,
			array( $this, 'render' ),
			'dashicons-groups',
			3
		);
	}

	/**
	 * Loads the styles and the local time script on this screen and the dashboard.
	 *
	 * @param string $hook_suffix Current admin screen.
	 */
	public function enqueue( $hook_suffix ) {
		if ( $hook_suffix !== $this->hook_suffix && 'index.php' !== $hook_suffix ) {
			return;
		}

		wp_enqueue_style( 'contributor-hub', plugins_url( 'assets/admin.css', PLUGIN_FILE ), array(), VERSION );
		wp_enqueue_script(
			'contributor-hub-local-time',
			plugins_url( 'assets/local-time.js', PLUGIN_FILE ),
			array(),
			VERSION,
			array(
				'in_footer' => true,
				'strategy'  => 'defer',
			)
		);
	}

	/**
	 * Capability needed to refresh the cached data.
	 *
	 * @return string Capability.
	 */
	public static function refresh_capability() {
		/**
		 * Filters the capability needed to refresh Contributor Hub data.
		 *
		 * @param string $capability Capability. Default 'manage_options'.
		 */
		return (string) apply_filters( 'contributor_hub_refresh_capability', 'manage_options' );
	}

	/**
	 * Clears the cache and returns to the screen.
	 */
	public function handle_refresh() {
		if ( ! current_user_can( self::refresh_capability() ) ) {
			wp_die( esc_html__( 'Sorry, you are not allowed to refresh this data.', 'contributor-hub' ), 403 );
		}

		check_admin_referer( self::REFRESH_ACTION );

		Cache::forget( array( Meetings::CACHE_KEY, Starter_Tasks::CACHE_KEY ) );

		$tab = isset( $_POST['tab'] ) ? sanitize_key( wp_unslash( $_POST['tab'] ) ) : '';

		wp_safe_redirect( self::url( array( 'tab' => $tab ) ) );
		exit;
	}

	/**
	 * Builds a URL to this screen.
	 *
	 * @param array $args Query arguments.
	 * @return string URL.
	 */
	public static function url( array $args = array() ) {
		$args = array_filter( $args, 'strlen' );
		return add_query_arg( array_merge( array( 'page' => self::SLUG ), $args ), admin_url( 'admin.php' ) );
	}

	/**
	 * Prints a time element that the script shows in the viewer's time zone.
	 *
	 * @param int $timestamp Unix time.
	 */
	public static function print_time( $timestamp ) {
		$utc = new DateTimeZone( 'UTC' );

		printf(
			'<time datetime="%1$s" data-contributor-hub-time>%2$s</time>',
			esc_attr( gmdate( 'c', $timestamp ) ),
			esc_html(
				sprintf(
					/* translators: %s: Date and time. */
					__( '%s UTC', 'contributor-hub' ),
					wp_date( get_option( 'date_format' ) . ' H:i', $timestamp, $utc )
				)
			)
		);
	}

	/**
	 * Renders the screen.
	 */
	public function render() {
		$tabs = array(
			'meetings' => __( 'Meetings', 'contributor-hub' ),
			'tasks'    => __( 'Starter tasks', 'contributor-hub' ),
			'teams'    => __( 'Teams', 'contributor-hub' ),
		);

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only view switch.
		$tab = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : 'meetings';
		if ( ! isset( $tabs[ $tab ] ) ) {
			$tab = 'meetings';
		}
		?>
		<div class="wrap contributor-hub">
			<h1><?php esc_html_e( 'Contributor Hub', 'contributor-hub' ); ?></h1>
			<p class="contributor-hub-intro">
				<?php esc_html_e( 'Find a Make WordPress meeting to join or a beginner-friendly task to pick up, across every contributor team.', 'contributor-hub' ); ?>
			</p>

			<nav class="nav-tab-wrapper" aria-label="<?php esc_attr_e( 'Contributor Hub sections', 'contributor-hub' ); ?>">
				<?php foreach ( $tabs as $slug => $label ) : ?>
					<a
						href="<?php echo esc_url( self::url( array( 'tab' => $slug ) ) ); ?>"
						class="nav-tab<?php echo $slug === $tab ? ' nav-tab-active' : ''; ?>"
						<?php echo $slug === $tab ? 'aria-current="page"' : ''; ?>
					><?php echo esc_html( $label ); ?></a>
				<?php endforeach; ?>
			</nav>

			<?php
			if ( 'tasks' === $tab ) {
				$this->render_tasks();
			} elseif ( 'teams' === $tab ) {
				$this->render_teams();
			} else {
				$this->render_meetings();
			}
			?>
		</div>
		<?php
	}

	/**
	 * Renders the meetings tab.
	 */
	private function render_meetings() {
		$entry = Meetings::get();
		$teams = Meetings::teams( $entry['data'] );

		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- Read-only filters.
		$team = isset( $_GET['team'] ) ? sanitize_text_field( wp_unslash( $_GET['team'] ) ) : '';
		$days = isset( $_GET['days'] ) ? absint( $_GET['days'] ) : 14;
		// phpcs:enable

		$day_options = array(
			1  => __( 'Next 24 hours', 'contributor-hub' ),
			7  => __( 'Next 7 days', 'contributor-hub' ),
			14 => __( 'Next 14 days', 'contributor-hub' ),
			30 => __( 'Next 30 days', 'contributor-hub' ),
			60 => __( 'Next 60 days', 'contributor-hub' ),
		);

		if ( ! isset( $teams[ $team ] ) ) {
			$team = '';
		}
		if ( ! isset( $day_options[ $days ] ) ) {
			$days = 14;
		}

		$meetings = Meetings::upcoming( $entry['data'], $team, $days );

		$this->render_status( $entry, 'meetings', 'https://make.wordpress.org/meetings/', __( 'make.wordpress.org meeting calendar', 'contributor-hub' ) );
		?>
		<form method="get" class="contributor-hub-filters">
			<input type="hidden" name="page" value="<?php echo esc_attr( self::SLUG ); ?>" />
			<input type="hidden" name="tab" value="meetings" />

			<label for="contributor-hub-team"><?php esc_html_e( 'Team', 'contributor-hub' ); ?></label>
			<select id="contributor-hub-team" name="team">
				<option value=""><?php esc_html_e( 'All teams', 'contributor-hub' ); ?></option>
				<?php foreach ( $teams as $key => $name ) : ?>
					<option value="<?php echo esc_attr( $key ); ?>" <?php selected( $team, $key ); ?>><?php echo esc_html( $name ); ?></option>
				<?php endforeach; ?>
			</select>

			<label for="contributor-hub-days"><?php esc_html_e( 'When', 'contributor-hub' ); ?></label>
			<select id="contributor-hub-days" name="days">
				<?php foreach ( $day_options as $value => $label ) : ?>
					<option value="<?php echo esc_attr( (string) $value ); ?>" <?php selected( $days, $value ); ?>><?php echo esc_html( $label ); ?></option>
				<?php endforeach; ?>
			</select>

			<?php submit_button( __( 'Filter', 'contributor-hub' ), 'secondary', '', false ); ?>
		</form>

		<?php if ( ! $meetings ) : ?>
			<p><?php esc_html_e( 'No meetings found for these filters.', 'contributor-hub' ); ?></p>
		<?php else : ?>
			<table class="widefat striped contributor-hub-table">
				<thead>
					<tr>
						<th scope="col"><?php esc_html_e( 'When (your time)', 'contributor-hub' ); ?></th>
						<th scope="col"><?php esc_html_e( 'Meeting', 'contributor-hub' ); ?></th>
						<th scope="col"><?php esc_html_e( 'Team', 'contributor-hub' ); ?></th>
						<th scope="col"><?php esc_html_e( 'Repeats', 'contributor-hub' ); ?></th>
						<th scope="col"><?php esc_html_e( 'Where', 'contributor-hub' ); ?></th>
					</tr>
				</thead>
				<tbody>
					<?php foreach ( $meetings as $meeting ) : ?>
						<tr>
							<td><?php self::print_time( $meeting['timestamp'] ); ?></td>
							<td>
								<?php if ( $meeting['url'] ) : ?>
									<a href="<?php echo esc_url( $meeting['url'] ); ?>"><?php echo esc_html( $meeting['title'] ); ?></a>
								<?php else : ?>
									<?php echo esc_html( $meeting['title'] ); ?>
								<?php endif; ?>
							</td>
							<td><?php echo esc_html( $meeting['team'] ); ?></td>
							<td><?php echo esc_html( Meetings::describe_recurrence( $meeting ) ); ?></td>
							<td>
								<?php echo esc_html( $meeting['location'] ); ?>
								<?php if ( wp_http_validate_url( $meeting['join_url'] ) ) : ?>
									<?php echo $meeting['location'] ? '<br />' : ''; ?>
									<a href="<?php echo esc_url( $meeting['join_url'] ); ?>"><?php esc_html_e( 'Join', 'contributor-hub' ); ?></a>
								<?php endif; ?>
							</td>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>
			<p class="description">
				<?php esc_html_e( 'A cancelled meeting can still appear here. Check the meeting page or the team blog before joining.', 'contributor-hub' ); ?>
			</p>
		<?php endif; ?>
		<?php
	}

	/**
	 * Renders the starter tasks tab.
	 */
	private function render_tasks() {
		$entry = Starter_Tasks::get();
		$teams = Starter_Tasks::teams( $entry['data'] );

		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- Read-only filters.
		$team         = isset( $_GET['team'] ) ? sanitize_text_field( wp_unslash( $_GET['team'] ) ) : '';
		$kind         = isset( $_GET['kind'] ) ? sanitize_key( wp_unslash( $_GET['kind'] ) ) : '';
		$show_claimed = ! empty( $_GET['show_claimed'] );
		// phpcs:enable

		$kinds = array(
			''       => __( 'Issues and reviews', 'contributor-hub' ),
			'issue'  => __( 'Issues to work on', 'contributor-hub' ),
			'review' => __( 'Pull requests to review', 'contributor-hub' ),
		);

		if ( ! in_array( $team, $teams, true ) ) {
			$team = '';
		}
		if ( ! isset( $kinds[ $kind ] ) ) {
			$kind = '';
		}

		$tasks = Starter_Tasks::filter( $entry['data'], $team, $kind, ! $show_claimed );

		$this->render_status( $entry, 'tasks', 'https://github.com/WordPress', __( 'the WordPress organization on GitHub', 'contributor-hub' ) );
		?>
		<p>
			<?php esc_html_e( 'Issues and pull requests labelled as good first contributions in WordPress repositories on GitHub. For Core PHP work, also see the Teams tab for Core Trac.', 'contributor-hub' ); ?>
		</p>

		<form method="get" class="contributor-hub-filters">
			<input type="hidden" name="page" value="<?php echo esc_attr( self::SLUG ); ?>" />
			<input type="hidden" name="tab" value="tasks" />

			<label for="contributor-hub-task-team"><?php esc_html_e( 'Team', 'contributor-hub' ); ?></label>
			<select id="contributor-hub-task-team" name="team">
				<option value=""><?php esc_html_e( 'All teams', 'contributor-hub' ); ?></option>
				<?php foreach ( $teams as $name ) : ?>
					<option value="<?php echo esc_attr( $name ); ?>" <?php selected( $team, $name ); ?>><?php echo esc_html( $name ); ?></option>
				<?php endforeach; ?>
			</select>

			<label for="contributor-hub-kind"><?php esc_html_e( 'Type', 'contributor-hub' ); ?></label>
			<select id="contributor-hub-kind" name="kind">
				<?php foreach ( $kinds as $value => $label ) : ?>
					<option value="<?php echo esc_attr( $value ); ?>" <?php selected( $kind, $value ); ?>><?php echo esc_html( $label ); ?></option>
				<?php endforeach; ?>
			</select>

			<label>
				<input type="checkbox" name="show_claimed" value="1" <?php checked( $show_claimed ); ?> />
				<?php esc_html_e( 'Include tasks someone is already working on', 'contributor-hub' ); ?>
			</label>

			<?php submit_button( __( 'Filter', 'contributor-hub' ), 'secondary', '', false ); ?>
		</form>

		<p class="contributor-hub-count">
			<?php
			printf(
				/* translators: 1: Number of tasks shown. 2: Total number of tasks. */
				esc_html__( 'Showing %1$s of %2$s tasks.', 'contributor-hub' ),
				esc_html( number_format_i18n( count( $tasks ) ) ),
				esc_html( number_format_i18n( count( $entry['data'] ) ) )
			);
			?>
		</p>

		<?php if ( ! $tasks ) : ?>
			<p><?php esc_html_e( 'No tasks found for these filters.', 'contributor-hub' ); ?></p>
		<?php else : ?>
			<table class="widefat striped contributor-hub-table">
				<thead>
					<tr>
						<th scope="col"><?php esc_html_e( 'Task', 'contributor-hub' ); ?></th>
						<th scope="col"><?php esc_html_e( 'Team', 'contributor-hub' ); ?></th>
						<th scope="col"><?php esc_html_e( 'Type', 'contributor-hub' ); ?></th>
						<th scope="col"><?php esc_html_e( 'Comments', 'contributor-hub' ); ?></th>
						<th scope="col"><?php esc_html_e( 'Last updated', 'contributor-hub' ); ?></th>
					</tr>
				</thead>
				<tbody>
					<?php foreach ( $tasks as $task ) : ?>
						<tr>
							<td>
								<a href="<?php echo esc_url( $task['url'] ); ?>"><?php echo esc_html( $task['title'] ); ?></a>
								<br />
								<span class="contributor-hub-meta">
									<?php echo esc_html( $task['repo'] . '#' . $task['number'] ); ?>
									<?php if ( $task['claimed'] ) : ?>
										&middot;
										<?php
										echo esc_html(
											$task['assignees']
												/* translators: %s: Comma-separated GitHub usernames. */
												? sprintf( __( 'Assigned to %s', 'contributor-hub' ), implode( wp_get_list_item_separator(), $task['assignees'] ) )
												: __( 'In progress', 'contributor-hub' )
										);
										?>
									<?php endif; ?>
								</span>
							</td>
							<td><?php echo esc_html( $task['team'] ); ?></td>
							<td>
								<?php
								if ( 'review' === $task['kind'] ) {
									esc_html_e( 'Review', 'contributor-hub' );
								} elseif ( $task['is_pr'] ) {
									esc_html_e( 'Pull request', 'contributor-hub' );
								} else {
									esc_html_e( 'Issue', 'contributor-hub' );
								}
								?>
							</td>
							<td><?php echo esc_html( number_format_i18n( $task['comments'] ) ); ?></td>
							<td>
								<?php
								echo esc_html(
									sprintf(
										/* translators: %s: Human-readable time difference, such as "3 days". */
										__( '%s ago', 'contributor-hub' ),
										human_time_diff( $task['updated'] )
									)
								);
								?>
							</td>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>
		<?php endif; ?>
		<?php
	}

	/**
	 * Renders the teams tab.
	 */
	private function render_teams() {
		?>
		<h2><?php esc_html_e( 'Getting started', 'contributor-hub' ); ?></h2>
		<ul class="contributor-hub-links">
			<?php foreach ( Team_Links::getting_started() as $label => $url ) : ?>
				<li><a href="<?php echo esc_url( $url ); ?>"><?php echo esc_html( $label ); ?></a></li>
			<?php endforeach; ?>
		</ul>

		<h2><?php esc_html_e( 'Where each team starts', 'contributor-hub' ); ?></h2>
		<table class="widefat striped contributor-hub-table">
			<thead>
				<tr>
					<th scope="col"><?php esc_html_e( 'Team', 'contributor-hub' ); ?></th>
					<th scope="col"><?php esc_html_e( 'Skills', 'contributor-hub' ); ?></th>
					<th scope="col"><?php esc_html_e( 'Start here', 'contributor-hub' ); ?></th>
					<th scope="col"><?php esc_html_e( 'Handbook', 'contributor-hub' ); ?></th>
				</tr>
			</thead>
			<tbody>
				<?php foreach ( Team_Links::all() as $link ) : ?>
					<tr>
						<th scope="row"><?php echo esc_html( $link['team'] ); ?></th>
						<td><?php echo esc_html( $link['skills'] ); ?></td>
						<td><a href="<?php echo esc_url( $link['start_url'] ); ?>"><?php echo esc_html( $link['start'] ); ?></a></td>
						<td><a href="<?php echo esc_url( $link['handbook'] ); ?>"><?php esc_html_e( 'Handbook', 'contributor-hub' ); ?></a></td>
					</tr>
				<?php endforeach; ?>
			</tbody>
		</table>
		<?php
	}

	/**
	 * Prints when the data was fetched, any error, and the refresh button.
	 *
	 * @param array  $entry       Cache entry.
	 * @param string $tab         Current tab.
	 * @param string $source_url  URL of the data source.
	 * @param string $source_name Name of the data source.
	 */
	private function render_status( array $entry, $tab, $source_url, $source_name ) {
		if ( $entry['error'] ) {
			wp_admin_notice(
				$entry['time']
					? sprintf(
						/* translators: %s: Error message. */
						__( 'Could not update this list, so it may be out of date. %s', 'contributor-hub' ),
						$entry['error']
					)
					: sprintf(
						/* translators: %s: Error message. */
						__( 'Could not load this list. %s', 'contributor-hub' ),
						$entry['error']
					),
				array(
					'type'               => 'warning',
					'additional_classes' => array( 'inline' ),
				)
			);
		}
		?>
		<div class="contributor-hub-status">
			<p>
				<?php
				if ( $entry['time'] ) {
					printf(
						/* translators: 1: Link to the data source. 2: Human-readable time difference, such as "5 mins". */
						wp_kses( __( 'From %1$s, updated %2$s ago.', 'contributor-hub' ), array( 'a' => array( 'href' => array() ) ) ),
						'<a href="' . esc_url( $source_url ) . '">' . esc_html( $source_name ) . '</a>',
						esc_html( human_time_diff( $entry['time'] ) )
					);
				}
				?>
			</p>
			<?php if ( current_user_can( self::refresh_capability() ) ) : ?>
				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
					<input type="hidden" name="action" value="<?php echo esc_attr( self::REFRESH_ACTION ); ?>" />
					<input type="hidden" name="tab" value="<?php echo esc_attr( $tab ); ?>" />
					<?php wp_nonce_field( self::REFRESH_ACTION ); ?>
					<?php submit_button( __( 'Refresh now', 'contributor-hub' ), 'secondary small', '', false ); ?>
				</form>
			<?php endif; ?>
		</div>
		<?php
	}
}
