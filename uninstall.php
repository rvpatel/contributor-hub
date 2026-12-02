<?php
/**
 * Removes the plugin's cached data.
 *
 * @package ContributorHub
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

delete_option( 'contributor_hub_cache_meetings' );
delete_option( 'contributor_hub_cache_starter_tasks' );
