<?php
/*
 Plugin Name: Bradmax Player - HLS, M3U8 & MPEG-DASH Video Player
 Version: 1.2.1
 Plugin URI: https://bradmax.com/site/en/#contact
 Author: bradmax
 Author URI: https://bradmax.com/site/en/#contact
 Description: Easily embed streaming video using Bradmax player
 Requires at least: 5.6
 Requires PHP: 7.4
 License: GPLv3 or later
 License URI: http://www.gnu.org/licenses/gpl-3.0.html
 Text Domain: bradmax-player
 */

if (!defined('ABSPATH')) {
	exit;
}

require_once ABSPATH . 'wp-admin/includes/class-wp-filesystem-base.php';
require_once ABSPATH . 'wp-admin/includes/class-wp-filesystem-direct.php';
require_once ABSPATH . 'wp-admin/includes/file.php';

if (!class_exists('Bradmax_Player_Plugin')) {

	class Bradmax_Player_Plugin {

		const PLUGIN_VERSION = '1.2.1';
		const BRADMAX_PLAYER_VERSION = '2.15.76';

		const ASPECT_RATIO_DEFAULT = '16:9';

		const UPLOADED_PLAYER_FILE_NAME = '/uploaded_player.js';
		// Location used by plugin versions before 1.2.1. The plugin directory is
		// deleted on every update, so this file is migrated to the uploads folder.
		const LEGACY_CUSTOMIZED_PLAYER_FILE_PATH = '/assets/js/bradmax_player.js';

		const DEFAULT_CSS_STYLES_FILE_PATH = '/assets/css/style.css';
		const DEFAULT_PLAYER_FILE_PATH = '/assets/js/default_player.js';

		// Optional connection to a Bradmax account (WP-1).
		const API_BASE_URL = 'https://bradmax.com/client/api/v1';
		const OPTION_SETTINGS = 'bradmax_player_settings';
		const OPTION_TOKEN = 'bradmax_player_access_token';
		const OPTION_SITE_UUID = 'bradmax_player_site_uuid';
		const OPTION_PENDING_ACCOUNTS = 'bradmax_player_pending_accounts';
		const HEARTBEAT_HOOK = 'bradmax_player_heartbeat';
		const HEARTBEAT_INTERVAL = 86400;
		const PULLED_PLAYER_DIR = '/bradmax-player';
		const PULLED_PLAYER_FILE_NAME = '/bradmax_player.js';

		const CUSTOM_PLAYER_TIP_SCREEN_01 = '/assets/img/screen_01_signup.jpg';
		const CUSTOM_PLAYER_TIP_SCREEN_02 = '/assets/img/screen_02_signin.jpg';
		const CUSTOM_PLAYER_TIP_SCREEN_03 = '/assets/img/screen_03_add_player.jpg';
		const CUSTOM_PLAYER_TIP_SCREEN_04 = '/assets/img/screen_04_configure_player.jpg';
		const CUSTOM_PLAYER_TIP_SCREEN_05 = '/assets/img/screen_05_generate_player.jpg';
		const CUSTOM_PLAYER_TIP_SCREEN_06 = '/assets/img/screen_06_download_file.jpg';

		static $legacy_customized_player_file_path_cache;

		static public function init() {
			if (is_admin()) {
				add_filter('plugin_action_links', array('Bradmax_Player_Plugin', 'plugin_action_links'), 10, 2);
				add_action('admin_init', array('Bradmax_Player_Plugin', 'maybe_schedule_heartbeat'));
				add_action('admin_init', array('Bradmax_Player_Plugin', 'maybe_migrate_customized_player'));
				add_action('admin_post_bradmax_player_connect', array('Bradmax_Player_Plugin', 'admin_connect'));
				add_action('admin_post_bradmax_player_select_account', array('Bradmax_Player_Plugin', 'admin_select_account'));
				add_action('admin_post_bradmax_player_select_player', array('Bradmax_Player_Plugin', 'admin_select_player'));
				add_action('admin_post_bradmax_player_sync', array('Bradmax_Player_Plugin', 'admin_sync'));
				add_action('admin_post_bradmax_player_disconnect', array('Bradmax_Player_Plugin', 'admin_disconnect'));
				add_action('admin_post_bradmax_player_refresh_stats', array('Bradmax_Player_Plugin', 'admin_refresh_stats'));
			}
			add_action('wp_enqueue_scripts', array('Bradmax_Player_Plugin', 'bradmax_player_register_assets'));
			add_action('admin_menu', array('Bradmax_Player_Plugin', 'add_options_menu'));
			add_action(self::HEARTBEAT_HOOK, array('Bradmax_Player_Plugin', 'heartbeat'));

			add_shortcode('bradmax_video', array('Bradmax_Player_Plugin', 'bradmax_video_embed_handler'));
			add_action('init', array('Bradmax_Player_Plugin', 'register_block'));
			// Allows shortcode execution in the widget, excerpt and content.
			add_filter('widget_text', 'do_shortcode');
			add_filter('the_excerpt', 'do_shortcode', 12);
			add_filter('the_content', 'do_shortcode', 12);
		}

		static public function plugin_action_links($links, $file) {
			if ($file == plugin_basename(dirname(__FILE__) . '/bradmax-player.php')) {
				$links[] = '<a href="options-general.php?page=bradmax-player-settings">'.__('Settings', 'bradmax-player').'</a>';
			}
			return $links;
		}

		// Assets are registered on every front-end page but enqueued only when a
		// shortcode or block actually renders a player (WP-2). The player is
		// 1.98 MB, so printing it on pages without video was the single largest
		// performance cost of the plugin.
		static public function bradmax_player_register_assets() {
			if (is_admin()) {
				return;
			}

			$plugin_url = plugins_url('', __FILE__);
			wp_register_style('bradmax-player', $plugin_url . self::DEFAULT_CSS_STYLES_FILE_PATH, array(), self::PLUGIN_VERSION);

			if (file_exists(self::get_pulled_player_file_path())) {
				// Player pulled from the connected Bradmax account.
				$file_stat = stat(self::get_pulled_player_file_path());
				$src = self::get_pulled_player_file_url();
				$version = $file_stat['mtime'];
			} elseif(file_exists(self::get_customized_player_file_path())) {
				// Player uploaded by hand (or migrated from a version before 1.2.1).
				$file_stat = stat(self::get_customized_player_file_path());
				$src = self::get_customized_player_file_url();
				$version = $file_stat['mtime'];
			} elseif(file_exists(self::get_legacy_customized_player_file_path())) {
				// Custom player uploaded by a plugin version before 1.2.1, not migrated yet.
				$file_stat = stat(self::get_legacy_customized_player_file_path());
				$src = $plugin_url . self::LEGACY_CUSTOMIZED_PLAYER_FILE_PATH;
				$version = $file_stat['mtime'];
			} else {
				// Use default player - already embeded in wordpress plugin.
				$src = $plugin_url . self::DEFAULT_PLAYER_FILE_PATH;
				$version = self::BRADMAX_PLAYER_VERSION;
			}

			// Footer + defer: the inline bootstrap in the shortcode output waits
			// for the window load event when the player is not there yet.
			wp_register_script('bradmax-player', $src, array(), $version, array(
				'in_footer' => true,
				'strategy' => 'defer',
			));
		}

		static public function enqueue_player_assets() {
			if (is_admin()) {
				return;
			}
			if (!wp_script_is('bradmax-player', 'registered')) {
				self::bradmax_player_register_assets();
			}
			wp_enqueue_style('bradmax-player');
			wp_enqueue_script('bradmax-player');
		}

		static public function add_options_menu() {
			if (is_admin()) {
				add_options_page(
					__('Bradmax Player Settings', 'bradmax-player'),
					__('Bradmax Player', 'bradmax-player'),
					'manage_options',
					'bradmax-player-settings',
					array('Bradmax_Player_Plugin', 'options_page')
				);
			}
		}

		static private function upload_customized_player_js($file_field) {
			global $wp_filesystem;
			check_admin_referer( 'bradmax_player_file' );
			WP_Filesystem();
			if(empty($_FILES[$file_field])) {
				return array('error' => 'File cannot be uploaded into server (no expected field).');
			}
			$file_rec = wp_handle_upload($_FILES[$file_field],
				array(
					'test_form' => false,
					'test_type' => false,
					'test_size' => true,
				)
			);
			if(isset($file_rec['error'])) {
				return $file_rec;
			}

			// Check file extension.
			if(!isset($file_rec['file']) || !preg_match('/\.js$/i', sanitize_file_name($file_rec['file']))) {
				$wp_filesystem->delete($file_rec['file']);
			return array('error' => 'Invalid file name. It should be JavaScript file. Search for bradmax_player.js file.');
			}

			// Check if file contain test pattern.
			$content = $wp_filesystem->get_contents($file_rec['file']);
			$wp_filesystem->delete($file_rec['file']);
			if(strpos($content, 'bradmax_player_v') === false && strpos($content, 'bradmax.player.') === false) {
				return array('error' => 'File does not contain Bradmax player.');
			}

			// Move file into prepared place.
			$target_path = self::get_customized_player_file_path();
			$target_dir = dirname($target_path);
			if(!is_dir($target_dir) && !wp_mkdir_p($target_dir)) {
				return array('error' => 'Unexpected error occured after file upload. File cannot be copied into uploads directory.');
			}
			if(!$wp_filesystem->put_contents($target_path, $content)) {
				return array('error' => 'Unexpected error occured after file upload. File cannot be copied into uploads directory.');
			}
			unset($content);

			return array('success' => true);
		}

		static private function get_customized_player_info() {
			global $wp_filesystem;
			WP_Filesystem();
			$result = array();

			// Get date of upload.
			$finfo = stat(self::get_active_customized_player_file_path());
			$result['modification_ts'] = $finfo['mtime'];

			// Read player file.
			$content = $wp_filesystem->get_contents(self::get_active_customized_player_file_path());

			// Get player version.
			$result['version'] = 'Unknown';
			if(preg_match('/bradmax_player_v([0-9\.]+)/', $content, $m)) {
				$result['version'] = $m[1];
			}
			if(preg_match('/getPluginVersion\(\){return "v([0-9\.]+)"}/', $content, $m)) {
				$result['version'] = $m[1];
			}

			// Get player skin
			$result['skin'] = 'Unknown';
			if(preg_match('/"skin":"([^"]+)"/', $content, $m)) {
				$result['skin'] = $m[1];
			}
			if(preg_match('/theme\/([^\/]+)\/layout.html"/', $content, $m)) {
				$result['skin'] = $m[1];
			}

			return $result;
		}

		static public function get_customized_player_file_path() {
			$uploads = wp_upload_dir(null, false);
			return trailingslashit($uploads['basedir']) . ltrim(self::PULLED_PLAYER_DIR, '/') . self::UPLOADED_PLAYER_FILE_NAME;
		}

		static public function get_customized_player_file_url() {
			$uploads = wp_upload_dir(null, false);
			return trailingslashit($uploads['baseurl']) . ltrim(self::PULLED_PLAYER_DIR, '/') . self::UPLOADED_PLAYER_FILE_NAME;
		}

		static public function get_legacy_customized_player_file_path() {
			if(self::$legacy_customized_player_file_path_cache == null) {
				self::$legacy_customized_player_file_path_cache = dirname(__FILE__).self::LEGACY_CUSTOMIZED_PLAYER_FILE_PATH;
			}
			return self::$legacy_customized_player_file_path_cache;
		}

		static private function get_active_customized_player_file_path() {
			$path = self::get_customized_player_file_path();
			if (is_file($path)) {
				return $path;
			}
			$legacy_path = self::get_legacy_customized_player_file_path();
			if (is_file($legacy_path)) {
				return $legacy_path;
			}
			return $path;
		}

		// Versions before 1.2.1 stored the uploaded player inside the plugin
		// directory, which WordPress deletes on every plugin update. Move it once
		// into the uploads folder so updates stop reverting the customisation.
		static public function maybe_migrate_customized_player() {
			$legacy_path = self::get_legacy_customized_player_file_path();
			$target_path = self::get_customized_player_file_path();
			if (!is_file($legacy_path) || is_file($target_path)) {
				return;
			}
			$dir = dirname($target_path);
			if (!is_dir($dir) && !wp_mkdir_p($dir)) {
				return;
			}
			// Plain copy, not WP_Filesystem: the plugin directory may be read-only
			// and the credentials dialog must never appear on a page load.
			if (!@copy($legacy_path, $target_path)) {
				return;
			}
			wp_delete_file($legacy_path);
		}

		// ------------------------------------------------------------------
		// Optional connection to a Bradmax account (WP-1).
		// Everything below is opt-in: without a connection the plugin uses
		// the bundled player exactly as before.
		// ------------------------------------------------------------------

		static public function get_pulled_player_file_path() {
			$uploads = wp_upload_dir(null, false);
			return trailingslashit($uploads['basedir']) . ltrim(self::PULLED_PLAYER_DIR, '/') . self::PULLED_PLAYER_FILE_NAME;
		}

		static public function get_pulled_player_file_url() {
			$uploads = wp_upload_dir(null, false);
			return trailingslashit($uploads['baseurl']) . ltrim(self::PULLED_PLAYER_DIR, '/') . self::PULLED_PLAYER_FILE_NAME;
		}

		static public function get_settings() {
			$defaults = array(
				'account_id' => 0,
				'account_name' => '',
				'player_id' => 0,
				'player_name' => '',
				'web_build_id' => 0,
				'web_build_version' => '',
				'web_build_created_at' => 0,
				'connected_at' => 0,
				'checked_at' => 0,
				'last_seen' => 0,
				'players' => array(),
				'remote_defaults' => array(),
				'remote_defaults_at' => 0,
				'last_error' => '',
			);
			$settings = get_option(self::OPTION_SETTINGS, array());
			if (!is_array($settings)) {
				$settings = array();
			}
			return array_merge($defaults, $settings);
		}

		static private function update_settings($values) {
			$settings = array_merge(self::get_settings(), $values);
			update_option(self::OPTION_SETTINGS, $settings, false);
			return $settings;
		}

		static public function get_token() {
			return (string) get_option(self::OPTION_TOKEN, '');
		}

		static public function get_site_uuid() {
			$uuid = (string) get_option(self::OPTION_SITE_UUID, '');
			if ('' === $uuid) {
				$uuid = wp_generate_uuid4();
				update_option(self::OPTION_SITE_UUID, $uuid, false);
			}
			return $uuid;
		}

		// ------------------------------------------------------------------
		// Remote player defaults (WP-6).
		//
		// The plugin keeps a cached copy of the player-wide defaults set in the
		// Bradmax panel, so a site owner can change autoplay or the PiP button
		// once in the panel instead of editing every page. Shortcode attributes
		// always win: a page that says autoplay="false" keeps autoplay off.
		// ------------------------------------------------------------------

		static public function get_remote_defaults() {
			$settings = self::get_settings();
			$defaults = $settings['remote_defaults'];
			if (!is_array($defaults)) {
				return array();
			}
			return $defaults;
		}

		static private function refresh_remote_defaults($account_id, $player_id, $token) {
			if (!$account_id || !$player_id || '' === $token) {
				return false;
			}
			$result = self::api_request(
				'/accounts/' . (int) $account_id . '/players/' . (int) $player_id . '/remote-config',
				array('method' => 'GET'),
				$token
			);
			if (!$result['ok']) {
				// Keep the previous copy: a failed refresh must not change playback.
				return false;
			}
			$defaults = array();
			if (isset($result['data']['defaults']) && is_array($result['data']['defaults'])) {
				foreach (array('autoplay', 'pip') as $bool_key) {
					if (isset($result['data']['defaults'][$bool_key])) {
						$defaults[$bool_key] = (bool) $result['data']['defaults'][$bool_key];
					}
				}
				if (isset($result['data']['defaults']['skin']) && is_string($result['data']['defaults']['skin'])) {
					$defaults['skin'] = $result['data']['defaults']['skin'];
				}
			}
			self::update_settings(array(
				'remote_defaults' => $defaults,
				'remote_defaults_at' => time(),
			));
			return true;
		}

		static public function apply_remote_defaults($params, $atts) {
			$defaults = self::get_remote_defaults();
			if (empty($defaults)) {
				return $params;
			}

			$provided = array();
			if (is_array($atts)) {
				foreach (array_keys($atts) as $key) {
					$provided[strtolower((string) $key)] = true;
				}
			}

			if (isset($defaults['autoplay']) && !isset($provided['autoplay'])) {
				$params['autoplay'] = $defaults['autoplay'] ? 'true' : 'false';
			}
			if (isset($defaults['pip']) && !isset($provided['pip'])) {
				$params['pip'] = $defaults['pip'] ? 'true' : 'false';
			}
			return $params;
		}

		static public function is_connected() {
			return ('' !== self::get_token());
		}

		static public function api_base_url() {
			return untrailingslashit(apply_filters('bradmax_player_api_base_url', self::API_BASE_URL));
		}

		static private function api_request($path, $args = array(), $token = '') {
			$headers = array(
				'Accept' => 'application/json',
				'User-Agent' => 'Bradmax-Player-WordPress/' . self::PLUGIN_VERSION,
				'X-Bradmax-Site-Id' => self::get_site_uuid(),
			);
			if ($token) {
				$headers['AccessToken'] = $token;
			}
			$request_args = array(
				'timeout' => 20,
				'redirection' => 0,
				'headers' => $headers,
				'method' => isset($args['method']) ? $args['method'] : 'GET',
			);
			if (isset($args['body'])) {
				$request_args['body'] = wp_json_encode($args['body']);
				$request_args['headers']['Content-Type'] = 'application/json';
			}

			$response = wp_remote_request(self::api_base_url() . $path, $request_args);
			if (is_wp_error($response)) {
				return array('ok' => false, 'code' => 0, 'data' => null, 'error' => $response->get_error_message());
			}

			$code = (int) wp_remote_retrieve_response_code($response);
			$data = json_decode(wp_remote_retrieve_body($response), true);
			if ($code < 200 || $code >= 300) {
				/* translators: %d: HTTP status code returned by the Bradmax API. */
				$error = sprintf(__('Bradmax API returned HTTP %d.', 'bradmax-player'), $code);
				if (is_array($data) && !empty($data['detail'])) {
					$error = is_string($data['detail']) ? $data['detail'] : $error;
				}
				if (is_array($data) && !empty($data['access_token_expired'])) {
					$error = __('Your Bradmax session expired. Connect the plugin again.', 'bradmax-player');
					self::clear_connection_data(false);
				}
				return array('ok' => false, 'code' => $code, 'data' => $data, 'error' => $error);
			}
			if (!is_array($data)) {
				return array('ok' => false, 'code' => $code, 'data' => null, 'error' => __('Unexpected response from the Bradmax API.', 'bradmax-player'));
			}
			return array('ok' => true, 'code' => $code, 'data' => $data, 'error' => '');
		}

		static public function connect($email, $password) {
			$email = sanitize_email($email);
			if ('' === $email || '' === $password) {
				return new WP_Error('bradmax_missing_credentials', __('Enter your Bradmax e-mail and password.', 'bradmax-player'));
			}

			$login = self::api_request('/auth/login', array(
				'method' => 'POST',
				'body' => array('email' => $email, 'password' => $password),
			));
			if (!$login['ok'] || empty($login['data']['access_token'])) {
				$message = __('Bradmax rejected the login. Check the e-mail and password.', 'bradmax-player');
				if (!empty($login['error'])) {
					/* translators: %s: error message returned by the Bradmax API. */
					$message .= ' ' . sprintf(__('(%s)', 'bradmax-player'), $login['error']);
				}
				return new WP_Error('bradmax_login_failed', $message);
			}
			update_option(self::OPTION_TOKEN, sanitize_text_field($login['data']['access_token']), false);

			$accounts = self::api_request('/accounts', array('method' => 'GET'), self::get_token());
			if (!$accounts['ok']) {
				self::clear_connection_data(false);
				return new WP_Error('bradmax_accounts_failed', $accounts['error']);
			}

			$records = isset($accounts['data']['results']) ? $accounts['data']['results'] : array();
			if (empty($records)) {
				self::clear_connection_data(false);
				return new WP_Error('bradmax_no_accounts', __('This Bradmax login has no account yet. Create one at bradmax.com and try again.', 'bradmax-player'));
			}

			// Keep the records so select_account() can resolve the account name.
			update_option(self::OPTION_PENDING_ACCOUNTS, $records, false);
			if (count($records) > 1) {
				return array('needs_account_selection' => true);
			}

			self::select_account(isset($records[0]['id']) ? $records[0]['id'] : 0);
			return true;
		}

		static public function select_account($account_id) {
			$account_id = absint($account_id);
			if (!$account_id) {
				return new WP_Error('bradmax_invalid_account', __('Choose a Bradmax account.', 'bradmax-player'));
			}

			$account_name = '';
			$pending = get_option(self::OPTION_PENDING_ACCOUNTS, array());
			foreach ((array) $pending as $record) {
				if (isset($record['id']) && (int) $record['id'] === $account_id) {
					$account_name = isset($record['name']) ? $record['name'] : '';
				}
			}
			delete_option(self::OPTION_PENDING_ACCOUNTS);

			self::update_settings(array(
				'account_id' => $account_id,
				'account_name' => $account_name,
				'player_id' => 0,
				'player_name' => '',
				'players' => array(),
				'web_build_id' => 0,
				'web_build_version' => '',
				'web_build_created_at' => 0,
				'connected_at' => time(),
				'last_error' => '',
			));

			$result = self::sync_build();
			if (is_wp_error($result)) {
				self::update_settings(array('last_error' => $result->get_error_message()));
			}
			return true;
		}

		static public function clear_connection_data($remove_player_file = true) {
			delete_option(self::OPTION_TOKEN);
			delete_option(self::OPTION_PENDING_ACCOUNTS);
			delete_option(self::OPTION_SETTINGS);
			if ($remove_player_file) {
				self::delete_pulled_player_file();
			}
			$timestamp = wp_next_scheduled(self::HEARTBEAT_HOOK);
			if ($timestamp) {
				wp_unschedule_event($timestamp, self::HEARTBEAT_HOOK);
			}
		}

		static private function delete_pulled_player_file() {
			global $wp_filesystem;
			$path = self::get_pulled_player_file_path();
			if (!is_file($path)) {
				return;
			}
			if (!$wp_filesystem) {
				WP_Filesystem();
			}
			if ($wp_filesystem) {
				$wp_filesystem->delete($path);
			} else {
				wp_delete_file($path);
			}
		}

		static public function sync_build() {
			$token = self::get_token();
			$settings = self::get_settings();
			if ('' === $token || empty($settings['account_id'])) {
				return new WP_Error('bradmax_not_connected', __('Connect the plugin to a Bradmax account first.', 'bradmax-player'));
			}

			$account_id = (int) $settings['account_id'];
			$players = self::api_request('/accounts/' . $account_id . '/players', array('method' => 'GET'), $token);
			if (!$players['ok']) {
				self::update_settings(array('last_error' => $players['error']));
				return new WP_Error('bradmax_players_failed', $players['error']);
			}

			// Only API v2 players have a build on the bradm.ax CDN. Old v1 players
			// keep their files on obsolete bradmax.com paths.
			$player_records = array();
			foreach ((isset($players['data']['results']) ? $players['data']['results'] : array()) as $record) {
				if (isset($record['api_version']) && '2' === (string) $record['api_version']) {
					$player_records[] = $record;
				}
			}
			if (empty($player_records)) {
				$message = __('The Bradmax account has no API v2 player. Create a new player in the Bradmax panel and generate its files.', 'bradmax-player');
				self::update_settings(array('checked_at' => time(), 'players' => array(), 'last_error' => $message));
				return new WP_Error('bradmax_no_players', $message);
			}

			// Newest edited player first, so the default choice is the one the
			// account owner is actually working on, not the oldest legacy player.
			usort($player_records, array('Bradmax_Player_Plugin', 'sort_players_newest_updated_first'));

			$player = null;
			if (!empty($settings['player_id'])) {
				foreach ($player_records as $record) {
					if ((int) $record['id'] === (int) $settings['player_id']) {
						$player = $record;
						break;
					}
				}
			}
			if (!$player) {
				$player = $player_records[0];
			}
			$player_id = (int) $player['id'];

			$players_cache = array();
			foreach ($player_records as $record) {
				$players_cache[] = array(
					'id' => (int) $record['id'],
					'name' => isset($record['name']) ? $record['name'] : '',
					'updated_at' => isset($record['updated_at']) ? (int) $record['updated_at'] : 0,
				);
			}

			$settings = self::update_settings(array(
				'player_id' => $player_id,
				'player_name' => isset($player['name']) ? $player['name'] : '',
				'players' => $players_cache,
				'last_seen' => time(),
			));

			$details = self::api_request('/accounts/' . $account_id . '/players/' . $player_id, array('method' => 'GET'), $token);
			if (!$details['ok']) {
				self::update_settings(array('checked_at' => time(), 'last_error' => $details['error']));
				return new WP_Error('bradmax_player_details_failed', $details['error']);
			}

			// Refresh the panel-defined embed defaults on every sync, so a change
			// in the panel reaches the site even when the player file is unchanged.
			self::refresh_remote_defaults($account_id, $player_id, $token);

			$latest = isset($details['data']['latest_webbuild']) ? $details['data']['latest_webbuild'] : null;
			if (!is_array($latest) || empty($latest['player_js_url'])) {
				$message = __('This player has no generated player file yet. Generate it in the Bradmax panel ("yes, generate files").', 'bradmax-player');
				self::update_settings(array('checked_at' => time(), 'last_error' => $message));
				return new WP_Error('bradmax_no_builds', $message);
			}

			$build_id = isset($latest['id']) ? (int) $latest['id'] : 0;
			if ($build_id && (int) $settings['web_build_id'] === $build_id && is_file(self::get_pulled_player_file_path())) {
				self::update_settings(array('checked_at' => time(), 'last_error' => ''));
				return $build_id;
			}

			$player_js = self::download_player_file($latest['player_js_url']);
			if (is_wp_error($player_js)) {
				self::update_settings(array('checked_at' => time(), 'last_error' => $player_js->get_error_message()));
				return $player_js;
			}

			$saved = self::write_pulled_player($player_js);
			if (is_wp_error($saved)) {
				self::update_settings(array('checked_at' => time(), 'last_error' => $saved->get_error_message()));
				return $saved;
			}

			self::update_settings(array(
				'web_build_id' => $build_id,
				'web_build_version' => '',
				'web_build_created_at' => isset($latest['created_at']) ? (int) $latest['created_at'] : 0,
				'checked_at' => time(),
				'last_error' => '',
			));
			return $build_id;
		}

		static public function sort_players_newest_updated_first($a, $b) {
			$a_ts = isset($a['updated_at']) ? (int) $a['updated_at'] : 0;
			$b_ts = isset($b['updated_at']) ? (int) $b['updated_at'] : 0;
			if ($a_ts === $b_ts) {
				$a_ts = isset($a['created_at']) ? (int) $a['created_at'] : 0;
				$b_ts = isset($b['created_at']) ? (int) $b['created_at'] : 0;
			}
			return $b_ts - $a_ts;
		}

		static private function download_player_file($url) {
			$response = wp_remote_get($url, array(
				'timeout' => 30,
				'redirection' => 3,
				'user-agent' => 'Bradmax-Player-WordPress/' . self::PLUGIN_VERSION,
			));
			if (is_wp_error($response)) {
				return new WP_Error('bradmax_download_failed', $response->get_error_message());
			}

			$code = (int) wp_remote_retrieve_response_code($response);
			if ($code < 200 || $code >= 300) {
				if ($code >= 500) {
					/* translators: %d: HTTP status code returned by the player CDN. */
					$message = sprintf(__('The Bradmax player CDN could not serve the player file (HTTP %d). Generate the player files again in the Bradmax panel, or contact Bradmax support.', 'bradmax-player'), $code);
				} else {
					/* translators: %d: HTTP status code returned by the player CDN. */
					$message = sprintf(__('Player file download failed with HTTP %d.', 'bradmax-player'), $code);
				}
				return new WP_Error('bradmax_download_failed', $message);
			}

			$content = wp_remote_retrieve_body($response);
			if (!self::looks_like_bradmax_player($content)) {
				return new WP_Error('bradmax_download_failed', __('The downloaded file is not a Bradmax player.', 'bradmax-player'));
			}
			return $content;
		}

		static private function looks_like_bradmax_player($content) {
			if (!is_string($content) || strlen($content) < 10000) {
				return false;
			}
			return (strpos($content, 'bradmax_player_v') !== false || strpos($content, 'bradmax.player.') !== false);
		}

		static private function write_pulled_player($content) {
			global $wp_filesystem;
			$path = self::get_pulled_player_file_path();
			$dir = dirname($path);
			if (!is_dir($dir) && !wp_mkdir_p($dir)) {
				return new WP_Error('bradmax_uploads_dir', __('Cannot create the player directory in the uploads folder.', 'bradmax-player'));
			}
			if (!$wp_filesystem) {
				WP_Filesystem();
			}
			if (!$wp_filesystem) {
				return new WP_Error('bradmax_filesystem', __('WordPress cannot write files on this host (filesystem access is not available).', 'bradmax-player'));
			}

			$tmp_path = $path . '.tmp';
			if (!$wp_filesystem->put_contents($tmp_path, $content, FS_CHMOD_FILE)) {
				return new WP_Error('bradmax_write_failed', __('Cannot save the player file in the uploads folder.', 'bradmax-player'));
			}
			if (!$wp_filesystem->move($tmp_path, $path, true)) {
				$wp_filesystem->delete($tmp_path);
				return new WP_Error('bradmax_write_failed', __('Cannot replace the player file in the uploads folder.', 'bradmax-player'));
			}
			return true;
		}

		static public function maybe_schedule_heartbeat() {
			if (!self::is_connected()) {
				return;
			}
			if (!wp_next_scheduled(self::HEARTBEAT_HOOK)) {
				wp_schedule_event(time() + self::HEARTBEAT_INTERVAL, 'daily', self::HEARTBEAT_HOOK);
			}
		}

		static public function heartbeat() {
			if (!self::is_connected()) {
				return;
			}
			$result = self::sync_build();
			if (is_wp_error($result)) {
				self::update_settings(array('checked_at' => time(), 'last_error' => $result->get_error_message()));
			}
		}

		static private function stats_cache_key() {
			$settings = self::get_settings();
			return 'bradmax_player_stats_' . self::PLUGIN_VERSION . '_' . (int) $settings['account_id'];
		}

		static public function get_audience_stats($force = false) {
			if (!self::is_connected()) {
				return new WP_Error('bradmax_not_connected', __('Connect the plugin to a Bradmax account first.', 'bradmax-player'));
			}

			$cache_key = self::stats_cache_key();
			if (!$force) {
				$cached = get_transient($cache_key);
				if (is_array($cached)) {
					if (isset($cached['error'])) {
						return new WP_Error('bradmax_stats_failed', $cached['error']);
					}
					// A cache entry from before the chart existed has no series; refetch it.
					if (isset($cached['series'])) {
						return $cached;
					}
				}
			}

			$settings = self::get_settings();
			$end = time();
			$start = $end - 29 * DAY_IN_SECONDS;
			$query = http_build_query(array('tsrange[]' => $start . ',' . $end));
			$result = self::api_request(
				'/accounts/' . (int) $settings['account_id'] . '/analytics/audience-history?' . $query,
				array('method' => 'GET'),
				self::get_token()
			);
			if (!$result['ok']) {
				// Keep failures cached briefly so a broken stats subsystem does not
				// slow down every settings page load.
				set_transient($cache_key, array('error' => $result['error']), 5 * MINUTE_IN_SECONDS);
				return new WP_Error('bradmax_stats_failed', $result['error']);
			}

			$rows = is_array($result['data']) ? $result['data'] : array();
			$row = isset($rows[0]) && is_array($rows[0]) ? $rows[0] : array();

			// Daily series for the chart: one bucket per day, minus the bucket that
			// has not started yet (the stats service rounds the period up).
			$series = array();
			$series_query = http_build_query(array('tsperiod[]' => $start . ',' . $end . ',86400'));
			$series_result = self::api_request(
				'/accounts/' . (int) $settings['account_id'] . '/analytics/audience-history?' . $series_query,
				array('method' => 'GET'),
				self::get_token()
			);
			if ($series_result['ok'] && is_array($series_result['data'])) {
				$now = time();
				foreach ($series_result['data'] as $bucket) {
					$bucket_from = isset($bucket['from']) ? (int) $bucket['from'] : 0;
					if (!$bucket_from || $bucket_from > $now) {
						continue;
					}
					$series[] = array(
						'from' => $bucket_from,
						'views' => isset($bucket['views']) ? (int) $bucket['views'] : 0,
						'users' => isset($bucket['users']) ? (int) $bucket['users'] : 0,
					);
				}
			}

			$stats = array(
				'views' => isset($row['views']) ? (int) $row['views'] : 0,
				'users' => isset($row['users']) ? (int) $row['users'] : 0,
				'from' => isset($row['from']) ? (int) $row['from'] : 0,
				'to' => isset($row['to']) ? (int) $row['to'] : 0,
				'series' => $series,
				'fetched_at' => time(),
			);
			set_transient($cache_key, $stats, HOUR_IN_SECONDS);
			return $stats;
		}

		static public function admin_refresh_stats() {
			self::require_admin_capability();
			check_admin_referer('bradmax_player_refresh_stats');
			delete_transient(self::stats_cache_key());
			$stats = self::get_audience_stats(true);
			if (is_wp_error($stats)) {
				self::redirect_with_notice('error', $stats->get_error_message());
			}
			self::redirect_with_notice('success', __('Audience statistics refreshed.', 'bradmax-player'));
		}

		static public function on_activate() {
			self::get_site_uuid();
		}

		static public function on_deactivate() {
			$timestamp = wp_next_scheduled(self::HEARTBEAT_HOOK);
			if ($timestamp) {
				wp_unschedule_event($timestamp, self::HEARTBEAT_HOOK);
			}
		}

		static private function redirect_with_notice($type, $message) {
			set_transient('bradmax_player_notice_' . get_current_user_id(), array('type' => $type, 'message' => $message), 60);
			wp_safe_redirect(admin_url('options-general.php?page=bradmax-player-settings'));
			exit;
		}

		static private function redirect_after_connect() {
			$settings = self::get_settings();
			if (!empty($settings['last_error'])) {
				self::redirect_with_notice('info', sprintf(
					/* translators: %s: error message returned by the Bradmax API. */
					__('Connected to Bradmax, but the player file could not be downloaded yet: %s', 'bradmax-player'),
					$settings['last_error']
				));
			}
			self::redirect_with_notice('success', __('Connected to Bradmax. Player file downloaded.', 'bradmax-player'));
		}

		static private function pull_admin_notice() {
			$key = 'bradmax_player_notice_' . get_current_user_id();
			$notice = get_transient($key);
			if ($notice) {
				delete_transient($key);
			}
			return is_array($notice) ? $notice : null;
		}

		static private function require_admin_capability() {
			if (!current_user_can('manage_options')) {
				wp_die(esc_html__('You are not allowed to manage these settings.', 'bradmax-player'));
			}
		}

		static public function admin_connect() {
			self::require_admin_capability();
			check_admin_referer('bradmax_player_connect');
			$result = self::connect(
				isset($_POST['bradmax_email']) ? sanitize_email(wp_unslash($_POST['bradmax_email'])) : '',
				// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- the password must reach the Bradmax API unchanged.
				isset($_POST['bradmax_password']) ? wp_unslash($_POST['bradmax_password']) : ''
			);
			if (is_wp_error($result)) {
				self::redirect_with_notice('error', $result->get_error_message());
			}
			if (is_array($result) && !empty($result['needs_account_selection'])) {
				self::redirect_with_notice('info', __('This login has more than one Bradmax account. Choose the one to connect.', 'bradmax-player'));
			}
			self::redirect_after_connect();
		}

		static public function admin_select_account() {
			self::require_admin_capability();
			check_admin_referer('bradmax_player_select_account');
			$result = self::select_account(isset($_POST['bradmax_account_id']) ? absint(wp_unslash($_POST['bradmax_account_id'])) : 0);
			if (is_wp_error($result)) {
				self::redirect_with_notice('error', $result->get_error_message());
			}
			self::redirect_after_connect();
		}

		static public function admin_select_player() {
			self::require_admin_capability();
			check_admin_referer('bradmax_player_select_player');
			$player_id = isset($_POST['bradmax_player_id']) ? absint(wp_unslash($_POST['bradmax_player_id'])) : 0;

			$settings = self::get_settings();
			$player_name = '';
			$known_player = false;
			foreach ((array) $settings['players'] as $player_record) {
				if ((int) $player_record['id'] === $player_id) {
					$known_player = true;
					$player_name = isset($player_record['name']) ? $player_record['name'] : '';
					break;
				}
			}
			if (!$known_player) {
				self::redirect_with_notice('error', __('Choose a player from the list.', 'bradmax-player'));
			}

			self::update_settings(array(
				'player_id' => $player_id,
				'player_name' => $player_name,
				'web_build_id' => 0,
				'web_build_version' => '',
				'web_build_created_at' => 0,
				'last_error' => '',
			));

			$result = self::sync_build();
			if (is_wp_error($result)) {
				self::redirect_with_notice('error', $result->get_error_message());
			}
			self::redirect_with_notice('success', __('Player file downloaded for the selected player.', 'bradmax-player'));
		}

		static public function admin_sync() {
			self::require_admin_capability();
			check_admin_referer('bradmax_player_sync');
			$before_sync = self::get_settings();
			$result = self::sync_build();
			if (is_wp_error($result)) {
				self::redirect_with_notice('error', $result->get_error_message());
			}
			$after_sync = self::get_settings();
			if ((int) $before_sync['web_build_id'] !== (int) $after_sync['web_build_id']) {
				self::redirect_with_notice('success', __('New player file downloaded from Bradmax.', 'bradmax-player'));
			}
			self::redirect_with_notice('success', __('Checked Bradmax. The player file is up to date.', 'bradmax-player'));
		}

		static public function admin_disconnect() {
			self::require_admin_capability();
			check_admin_referer('bradmax_player_disconnect');
			self::clear_connection_data(true);
			self::redirect_with_notice('success', __('Disconnected from Bradmax. The bundled player is used again.', 'bradmax-player'));
		}

		static private function show_help_tip() {
			$plugin_url = plugins_url('', __FILE__);
			include dirname(__FILE__).'/views/show-help-tip.php';
		}

		static public function options_page() {
			if (!current_user_can('manage_options')) {
				wp_die(esc_html__('You are not allowed to manage these settings.', 'bradmax-player'));
			}

			$upload_info = array();
			if(isset($_FILES['bradmax_player_file'])) {
				// Upload provided customized player.
				$upload_info = self::upload_customized_player_js('bradmax_player_file');
			}

			if(isset($_REQUEST['remove_player'])) {
				check_admin_referer( 'remove_player' );
				// Remove customized player, including a copy left by a version before 1.2.1.
				wp_delete_file(self::get_customized_player_file_path());
				wp_delete_file(self::get_legacy_customized_player_file_path());
			}

			$custom_player_exists = is_file(self::get_active_customized_player_file_path());
			$bradmax_pulled_player_exists = is_file(self::get_pulled_player_file_path());
			$bradmax_settings = self::get_settings();
			$bradmax_connected = self::is_connected();
			$bradmax_notice = self::pull_admin_notice();
			$bradmax_pending_accounts = get_option(self::OPTION_PENDING_ACCOUNTS, array());
			$bradmax_stats = $bradmax_connected ? self::get_audience_stats() : null;
			include dirname(__FILE__).'/views/options-page.php';
		}

		/**
		 * Turn an aspect ratio into the padding percentage of the responsive box.
		 *
		 * Accepts "16:9" (width:height), "16/9", or a bare number treated as the
		 * padding percentage itself (56.25 for 16:9). Anything unusable falls back
		 * to 16:9, so a typo in a shortcode cannot collapse the player to zero
		 * height on a live page.
		 */
		static public function parse_aspect_ratio($value) {
			$raw = is_string($value) ? trim($value) : '';

			if (preg_match('/^([0-9]+(?:\.[0-9]+)?)\s*[:\/x]\s*([0-9]+(?:\.[0-9]+)?)$/i', $raw, $matches)) {
				$width = (float) $matches[1];
				$height = (float) $matches[2];
				if ($width > 0 && $height > 0) {
					$padding = $height / $width * 100;
					if ($padding >= 10 && $padding <= 300) {
						return array(
							'value' => $matches[1] . ':' . $matches[2],
							'padding' => round($padding, 4),
							'css' => $matches[1] . ' / ' . $matches[2],
						);
					}
				}
			} elseif (preg_match('/^[0-9]+(?:\.[0-9]+)?$/', $raw)) {
				$padding = (float) $raw;
				if ($padding >= 10 && $padding <= 300) {
					return array(
						'value' => $raw . '%',
						'padding' => round($padding, 4),
						'css' => '100 / ' . $raw,
					);
				}
			}

			return array(
				'value' => self::ASPECT_RATIO_DEFAULT,
				'padding' => 56.25,
				'css' => '16 / 9',
			);
		}

		static private function bradmax_video_build_player_wrapper($player_wrapper_id, $params) {
			$player_wrapper_id = esc_attr($player_wrapper_id);

			// Both techniques from the embed guide live in the
			// .bradmax-player-box rule: the CSS aspect-ratio property where the
			// browser supports it, percentage padding otherwise. The two custom
			// properties carry the ratio this embed asked for.
			$aspect_ratio = self::parse_aspect_ratio(isset($params['aspect_ratio']) ? $params['aspect_ratio'] : '');
			$box_style = 'width: 100%;position: relative;'
				. '--bradmax-ratio: ' . esc_attr($aspect_ratio['css']) . ';'
				. '--bradmax-ratio-padding: ' . esc_attr($aspect_ratio['padding']) . '%;';

			$box_classes = 'bradmax-player-box';
			if (!empty($params['class'])) {
				$box_classes .= ' ' . $params['class'];
			}

			$player_wrapper_str = "".
"				<div class=\"" . esc_attr($box_classes) . "\" style=\"$box_style\">\n".
"					<div id=\"$player_wrapper_id\" style=\"position: absolute;top: 0; bottom: 0; left: 0; right: 0;\"></div>\n".
"				</div>\n";

			// If style is defined use just simple single wrapper for player and inline styles.
			if(!empty($params['style'])) {
				$player_wrapper_style_str = esc_attr($params['style']);
				$inline_class_str = !empty($params['class']) ? 'class="' . esc_attr($params['class']) . '"' : '';
				$player_wrapper_str = "".
"					<div id=\"$player_wrapper_id\" style=\"$player_wrapper_style_str\" $inline_class_str></div>\n";
			}

			return $player_wrapper_str;
		}

		static private function bradmax_build_drm_config($params) {
			$drm_config = array(
				'provider' => $params['drm_prov'],
			);
			if(!empty($params['drm_widevine_url'])) {
				if(!isset($drm_config['widevine'])) {
					$drm_config['widevine'] = array();
				}
				$drm_config['widevine']['laUrl'] = html_entity_decode($params['drm_widevine_url']);
			}
			if(!empty($params['drm_widevine_cust_data'])) {
				if(!isset($drm_config['widevine'])) {
					$drm_config['widevine'] = array();
				}
				$drm_config['widevine']['customData'] = $params['drm_widevine_cust_data'];
			}
			if(!empty($params['drm_playready_url'])) {
				if(!isset($drm_config['widevine'])) {
					$drm_config['playready'] = array();
				}
				$drm_config['playready']['laUrl'] = html_entity_decode($params['drm_playready_url']);
			}
			if(!empty($params['drm_playready_cust_data'])) {
				if(!isset($drm_config['playready'])) {
					$drm_config['playready'] = array();
				}
				$drm_config['playready']['customData'] = $params['drm_playready_cust_data'];
			}
			if(!empty($params['drm_fairplay_url'])) {
				if(!isset($drm_config['fairplay'])) {
					$drm_config['fairplay'] = array();
				}
				$drm_config['fairplay']['laUrl'] = html_entity_decode($params['drm_fairplay_url']);
			}
			if(!empty($params['drm_fairplay_cust_data'])) {
				if(!isset($drm_config['fairplay'])) {
					$drm_config['fairplay'] = array();
				}
				$drm_config['fairplay']['customData'] = $params['drm_fairplay_cust_data'];
			}
			if(!empty($params['drm_fairplay_cert_url'])) {
				if(!isset($drm_config['fairplay'])) {
					$drm_config['fairplay'] = array();
				}
				$drm_config['fairplay']['certUrl'] = html_entity_decode($params['drm_fairplay_cert_url']);
			}
			return $drm_config;
		}

		static private function bradmax_build_time_markers_and_chapters_config($params) {
			$result = array();
			$duration = 10000;
			if(!empty($params['duration'])) {
				$duration = floatval($params['duration']);
			}
			if(!empty($params['chapters'])) {
				$segments = array();
				$parts = preg_split('/[\n\r;]+/', wp_strip_all_tags($params['chapters']));
				foreach($parts as $line) {
					$m = null;
					if(!preg_match('/(([0-9]+:)?([0-9]+:)?[0-9]+) *-? *(.*)/', $line, $m)) {
						continue;
					}
					$segments[] = array(
						't' => self::parse_time($m[1]),
						'label' => trim($m[4])
					);
				}
				if(!empty($segments)) {
					for($pos = 0; $pos < count($segments); $pos++) {
						$nextTime = isset($segments[$pos + 1]) ? $segments[$pos + 1]['t'] : $duration;
						$segments[$pos]['duration'] = $nextTime - $segments[$pos]['t'];
						unset($segments[$pos]['t']);
					}
					$result['segments'] = $segments;
				}
			}
			if(!empty($params['time_markers'])) {
				$markers = array();
				$parts = preg_split('/[\n\r;]+/', wp_strip_all_tags($params['time_markers']));
				foreach($parts as $line) {
					$m = null;
					if(!preg_match('/(([0-9]+:)?([0-9]+:)?[0-9]+) *-? *(.*)/', $line, $m)) {
						continue;
					}
					$markers[] = array(
						'time' => self::parse_time($m[1]),
						'label' => trim($m[4])
					);
				}
				if(!empty($markers)) {
					$result['markers'] = $markers;
				}
			}
			return $result;
		}

		static private function parse_time($time_str) {
			$result = 0;
			$parts = explode(':', $time_str);
			foreach($parts as $p) {
				$result *= 60;
				$result += floatval($p);
			}
			return $result;
		}

		// ------------------------------------------------------------------
		// Gutenberg block (WP-3).
		//
		// Dynamic block: it renders through bradmax_video_embed_handler(), so the
		// shortcode stays the only place that builds player markup. Attributes
		// left untouched by the editor are not passed on, which keeps the
		// panel-defined defaults from WP-6 in force for those settings.
		// ------------------------------------------------------------------

		static public function register_block() {
			if (!function_exists('register_block_type')) {
				return;
			}

			wp_register_script(
				'bradmax-player-block',
				plugins_url('/blocks/video/editor.js', __FILE__),
				array('wp-blocks', 'wp-element', 'wp-components', 'wp-block-editor', 'wp-i18n'),
				self::PLUGIN_VERSION,
				true
			);

			register_block_type('bradmax/video', array(
				'api_version' => 2,
				'title' => __('Bradmax Player', 'bradmax-player'),
				'description' => __('Embed an HLS, MPEG-DASH, Smooth Streaming or MP4 video with the Bradmax player.', 'bradmax-player'),
				'category' => 'media',
				'icon' => 'video-alt3',
				'keywords' => array(
					__('video', 'bradmax-player'),
					__('hls', 'bradmax-player'),
					__('m3u8', 'bradmax-player'),
					__('stream', 'bradmax-player'),
				),
				'supports' => array('html' => false),
				'attributes' => array(
					'url' => array('type' => 'string', 'default' => ''),
					'url_2' => array('type' => 'string', 'default' => ''),
					'url_3' => array('type' => 'string', 'default' => ''),
					'url_4' => array('type' => 'string', 'default' => ''),
					'poster' => array('type' => 'string', 'default' => ''),
					'duration' => array('type' => 'string', 'default' => ''),
					'media_id' => array('type' => 'string', 'default' => ''),
					'subtitles' => array('type' => 'string', 'default' => ''),
					'live_end_date' => array('type' => 'string', 'default' => ''),
					'aspectRatio' => array('type' => 'string', 'default' => '16:9'),
					'customAspectRatio' => array('type' => 'string', 'default' => ''),
					'autoplay' => array('type' => 'boolean'),
					'mute' => array('type' => 'boolean'),
					'pip' => array('type' => 'boolean'),
					'ba_off' => array('type' => 'boolean'),
					'ba_gdpr_req' => array('type' => 'boolean'),
				),
				'editor_script' => 'bradmax-player-block',
				'render_callback' => array('Bradmax_Player_Plugin', 'render_block'),
			));
		}

		static public function render_block($attributes, $content = '', $block = null) {
			$atts = array();
			foreach ((array) $attributes as $key => $value) {
				if (is_bool($value)) {
					$atts[$key] = $value ? 'true' : 'false';
				} elseif (is_scalar($value) && '' !== trim((string) $value)) {
					$atts[$key] = (string) $value;
				}
			}

			// The block stores camelCase attributes; the renderer speaks shortcode.
			if (isset($atts['aspectRatio'])) {
				$atts['aspect_ratio'] = ('custom' === $atts['aspectRatio'] && !empty($atts['customAspectRatio']))
					? $atts['customAspectRatio']
					: $atts['aspectRatio'];
			}
			unset($atts['aspectRatio'], $atts['customAspectRatio']);

			if (empty($atts['url'])) {
				if (is_admin() || (defined('REST_REQUEST') && REST_REQUEST)) {
					return '<p>' . esc_html__('Bradmax Player: add a stream URL in the block settings.', 'bradmax-player') . '</p>';
				}
				return '';
			}

			return self::bradmax_video_embed_handler($atts);
		}

		static public function bradmax_video_embed_handler($atts) {
			$params = shortcode_atts(array(
				'url' => '',
				'url_2' => '',
				'url_3' => '',
				'url_4' => '',
				'aspect_ratio' => self::ASPECT_RATIO_DEFAULT,
				'duration' => '',
				'autoplay' => 'false',
				'mute' => 'false',
				'poster' => '',
				'pip' => 'false',
				'live_low_latency_mode' => 'false',
				'live_end_date' => '',
				'live_thank_you_image_url' => '',
				'live_waiting_for_transmission_image_url' => '',
				'class' => '',
				'style' => '',
				'subtitles' => '',
				'preroll_vast_url' => '',
				'postroll_vast_url' => '',
				'vmap' => '',
				'midroll_1_vast_url' => '',
				'midroll_1_vast_time_offset' => '',
				'midroll_2_vast_url' => '',
				'midroll_2_vast_time_offset' => '',
				'midroll_3_vast_url' => '',
				'midroll_3_vast_time_offset' => '',
				'media_id' => '',
				'drm_prov' => '',
				'drm_widevine_url' => '',
				'drm_widevine_cust_data' => '',
				'drm_playready_url' => '',
				'drm_playready_cust_data' => '',
				'drm_fairplay_url' => '',
				'drm_fairplay_cust_data' => '',
				'drm_fairplay_cert_url' => '',
				'chapters' => '',
				'time_markers' => '',
				'ba_off' => '',
				'ba_gdpr_req' => '',
			), $atts);

			// Player config.
			if(empty($params['url'])){
				return 'Error: You need to specify the src of the video file';
			}

			// Assets are printed only when a player is actually rendered (WP-2).
			self::enqueue_player_assets();

			// Defaults set in the Bradmax panel apply where the shortcode is silent (WP-6).
			$params = self::apply_remote_defaults($params, $atts);
			$player_config = array(
				'dataProvider' => array(
					'source' => array(
						array('url' => html_entity_decode($params['url']))
					)
				)
			);
			// Optional parameters - additonal sources for the same video material.
			foreach(['url_2', 'url_3', 'url_4'] as $url_param) {
				if(!empty($params[$url_param])) {
					$player_config['dataProvider']['source'][]
						= array('url' => html_entity_decode($params[$url_param]));
				}
			}
			if(!empty($params['duration'])) {
				$player_config['dataProvider']['duration'] = floatval($params['duration']);
			}
			if(!empty($params['autoplay']) && (strtolower($params['autoplay']) == 'true')) {
				$player_config['autoplay'] = true;
			}
			if(!empty($params['mute']) && (strtolower($params['mute']) == 'true')) {
				$player_config['mute'] = true;
			}
			if(!empty($params['poster'])) {
				$player_config['dataProvider']['splashImages'] = array(
					array('url' => html_entity_decode($params['poster']))
				);
			}
			if(!empty($params['pip']) && (strtolower($params['pip']) == 'true')) {
				$player_config['pictureInPictureButtonVisible'] = true;
			}
			if(!empty($params['live_end_date'])) {
				if(!isset($player_config['dataProvider']['liveStream'])) {
					$player_config['dataProvider']['liveStream'] = [];
				}
				$player_config['dataProvider']['liveStream']['endDate'] = $params['live_end_date'];
			}
			if(!empty($params['live_low_latency_mode']) && (strtolower($params['live_low_latency_mode']) == 'true')) {
				if(!isset($player_config['dataProvider']['liveStream'])) {
					$player_config['dataProvider']['liveStream'] = [];
				}
				$player_config['dataProvider']['liveStream']['lowLatencyMode'] = true;
			}
			if(!empty($params['live_thank_you_image_url'])) {
				if(!isset($player_config['dataProvider']['liveStream'])) {
					$player_config['dataProvider']['liveStream'] = [];
				}
				$player_config['dataProvider']['liveStream']['thankYouImageUrl'] = html_entity_decode($params['live_thank_you_image_url']);
			}
			if(!empty($params['live_waiting_for_transmission_image_url'])) {
				if(!isset($player_config['dataProvider']['liveStream'])) {
					$player_config['dataProvider']['liveStream'] = [];
				}
				$player_config['dataProvider']['liveStream']['waitingForTransmissionImageUrl'] = html_entity_decode($params['live_waiting_for_transmission_image_url']);
			}
			if(!empty($params['subtitles'])) {
				$player_config['dataProvider']['subtitlesSets'] = array();
				$entires = preg_split('/[ \t\n\r]+/', $params['subtitles']) ;
				foreach($entires as $entry) {
					$parts = explode("=", $entry, 2);
					if(count($parts) != 2) {
						continue;
					}
					$lang_code = trim($parts[0]);
					$lang_file_url = trim($parts[1]);
					$player_config['dataProvider']['subtitlesSets'][] = array(
						'languageCode' => $lang_code,
						'url' => html_entity_decode($lang_file_url)
					);
				}

				// Choose first language from list as default one.
				if(count($player_config['dataProvider']['subtitlesSets']) > 0) {
					$player_config['subtitles'] = $player_config['dataProvider']['subtitlesSets'][0]['languageCode'];
				}
			}
			if(!empty($params['media_id'])) {
				$player_config['dataProvider']['id'] = $params['media_id'];
			}
			if(!empty($params['ba_gdpr_req'])) {
				$player_config['bradmaxAnalytics'] = array();
				$player_config['bradmaxAnalytics']['gdprAgreeRequired'] = $params['ba_gdpr_req'];
			}
			if(!empty($params['ba_off'])) {
				$player_config['bradmaxAnalytics'] = array();
				$player_config['bradmaxAnalytics']['clientToken'] = null;
			}
			if(!empty($params['preroll_vast_url'])) {
				$player_config['advertisement'] = array(
					'breaks' => array(
						array('timeOffset' => 'start', 'vast' => html_entity_decode($params['preroll_vast_url']))
					)
				);
			}
			if(!empty($params['postroll_vast_url'])) {
				if(!isset($player_config['advertisement']['breaks'])) {
					$player_config['advertisement'] = array(
						'breaks' => array()
					);
				}
				$player_config['advertisement']['breaks'][]
					= array('timeOffset' => 'end', 'vast' => html_entity_decode($params['postroll_vast_url']));
			}
			if(!empty($params['vmap'])) {
				if(!isset($player_config['advertisement'])) {
					$player_config['advertisement'] = [];
				}
				$player_config['advertisement']['vmap'] = html_entity_decode($params['vmap']);
			}
			$midrols_idsx = [1,2,3];
			foreach($midrols_idsx as $midrol_idx) {
				if(!empty($params['midroll_'.$midrol_idx.'_vast_url']) && !empty($params['midroll_'.$midrol_idx.'_vast_time_offset'])) {
					if(!isset($player_config['advertisement'])) {
						$player_config['advertisement'] = [];
					}
					if(!isset($player_config['advertisement']['breaks'])) {
						$player_config['advertisement']['breaks'] = [];
					}
					$player_config['advertisement']['breaks'][] =
						array('vast' => html_entity_decode($params['midroll_'.$midrol_idx.'_vast_url']), 'timeOffset' => $params['midroll_'.$midrol_idx.'_vast_time_offset']);
				}
			}
			if(!empty($params['drm_prov'])) {
				foreach(array_keys($player_config['dataProvider']['source']) as $source_key) {
					$player_config['dataProvider']['source'][$source_key]['drm'] = self::bradmax_build_drm_config($params);
				}
			}
			if(!empty($params['chapters']) || !empty($params['time_markers'])) {
				$player_config['dataProvider']['progress'] = self::bradmax_build_time_markers_and_chapters_config($params);
			}
			$player_uniqid = uniqid();
			$player_callback_name = 'bradmaxPlayerInit_'. $player_uniqid;
			$player_config_str = wp_json_encode($player_config);
			$player_config_var_name = 'bradmaxPlayerConfig_'. $player_uniqid;

			// Player wrapper.
			$player_wrapper_id = "bradmax-player-" . $player_uniqid;
			$player_wrapper_str = self::bradmax_video_build_player_wrapper($player_wrapper_id, $params);

			$output = "" . 
"	$player_wrapper_str \n".
"	<script type=\"text/javascript\">\n".
"		function $player_callback_name() {\n".
"			var $player_config_var_name = $player_config_str;\n".
"			var element = document.getElementById(\"$player_wrapper_id\");\n".
"			var player = window.bradmax.player.create(element, $player_config_var_name);\n".
"			// Back compability.\n".
"			if(!window.player) {\n".
"				window.player = player;\n".
"			}\n".
"		}\n".
"		if(window.bradmax && window.bradmax.player) {\n".
"			$player_callback_name();\n".
"		} else {\n".
"			window.addEventListener('load', $player_callback_name);\n".
"		}\n".
"	</script>\n";
			return $output;
		}
	}

	Bradmax_Player_Plugin::init();
}

register_activation_hook(__FILE__, array('Bradmax_Player_Plugin', 'on_activate'));
register_deactivation_hook(__FILE__, array('Bradmax_Player_Plugin', 'on_deactivate'));

