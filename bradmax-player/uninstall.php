<?php
/**
 * Removes everything the plugin stored when it is deleted from WordPress.
 */

if (!defined('WP_UNINSTALL_PLUGIN')) {
	exit;
}

delete_option('bradmax_player_settings');
delete_option('bradmax_player_access_token');
delete_option('bradmax_player_site_uuid');
delete_option('bradmax_player_pending_accounts');

$bradmax_player_timestamp = wp_next_scheduled('bradmax_player_heartbeat');
if ($bradmax_player_timestamp) {
	wp_unschedule_event($bradmax_player_timestamp, 'bradmax_player_heartbeat');
}

// The plugin only ever writes this one file into the uploads folder.
$bradmax_player_uploads = wp_upload_dir(null, false);
$bradmax_player_dir = trailingslashit($bradmax_player_uploads['basedir']) . 'bradmax-player';
$bradmax_player_file = trailingslashit($bradmax_player_dir) . 'bradmax_player.js';
if (file_exists($bradmax_player_file)) {
	wp_delete_file($bradmax_player_file);
}
if (is_dir($bradmax_player_dir)) {
	require_once ABSPATH . 'wp-admin/includes/file.php';
	global $wp_filesystem;
	if (!$wp_filesystem && !WP_Filesystem()) {
		return;
	}
	$wp_filesystem->rmdir($bradmax_player_dir);
}
