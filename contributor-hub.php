<?php
/**
 * Plugin Name:       Contributor Hub
 * Description:       Upcoming Make WordPress team meetings and beginner-friendly tasks from across the WordPress project, in one place.
 * Version:           0.1.0
 * Requires at least: 6.5
 * Requires PHP:      7.4
 * Author:            ravipatel
 * Author URI:        https://profiles.wordpress.org/ravipatel/
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       contributor-hub
 *
 * @package ContributorHub
 */

namespace ContributorHub;

defined( 'ABSPATH' ) || exit;

const VERSION     = '0.1.0';
const PLUGIN_FILE = __FILE__;

require_once __DIR__ . '/includes/class-http.php';
require_once __DIR__ . '/includes/class-cache.php';
require_once __DIR__ . '/includes/class-meetings.php';
require_once __DIR__ . '/includes/class-starter-tasks.php';
require_once __DIR__ . '/includes/class-team-links.php';
require_once __DIR__ . '/includes/class-admin-page.php';
require_once __DIR__ . '/includes/class-dashboard-widget.php';

/**
 * Hooks the plugin into WordPress.
 */
function bootstrap() {
	( new Admin_Page() )->register();
	( new Dashboard_Widget() )->register();
}
add_action( 'plugins_loaded', __NAMESPACE__ . '\\bootstrap' );
