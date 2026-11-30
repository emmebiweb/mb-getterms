<?php
/**
 * Pulizia alla disinstallazione.
 *
 * @package mb-getterms
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

delete_option( 'mb_gt_settings' );
delete_site_transient( 'mb_gt_github_release' );
delete_option( 'mb_gt_auto_sync' );
delete_transient( 'mb_gt_missing_policies' );
wp_clear_scheduled_hook( 'mb_gt_daily_sync' );
