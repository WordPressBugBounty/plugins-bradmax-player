<?php
if (!defined('ABSPATH')) {
	exit;
}

// Check if file inclided in context of Bradmax_Player_Plugin class.
if (!isset($custom_player_exists, $bradmax_settings, $bradmax_connected, $bradmax_pending_accounts, $bradmax_pulled_player_exists)) {
	exit;
}
if (!isset($bradmax_notice)) {
	$bradmax_notice = null;
}
if (!isset($bradmax_stats)) {
	$bradmax_stats = null;
}

$bradmax_settings_url = admin_url('options-general.php?page=bradmax-player-settings');
$bradmax_signup_url = 'https://bradmax.com/site/en/signup?src=wordpress';
$bradmax_audience_url = 'https://bradmax.com/client/panel/admin/analytics/audience';
$bradmax_notice_class = 'success';
if (is_array($bradmax_notice) && isset($bradmax_notice['type']) && 'error' === $bradmax_notice['type']) {
	$bradmax_notice_class = 'error';
} elseif (is_array($bradmax_notice) && isset($bradmax_notice['type']) && 'info' === $bradmax_notice['type']) {
	$bradmax_notice_class = 'info';
}

// Chart geometry, prepared here so the markup below stays readable.
$bradmax_series = (is_array($bradmax_stats) && isset($bradmax_stats['series']) && is_array($bradmax_stats['series'])) ? $bradmax_stats['series'] : array();
$bradmax_series_count = count($bradmax_series);
$bradmax_chart_width = 600;
$bradmax_chart_top = 8;
$bradmax_chart_bottom = 104;
$bradmax_chart_height = 132;
$bradmax_plot_height = $bradmax_chart_bottom - $bradmax_chart_top;
$bradmax_scale_max = 1;
foreach ($bradmax_series as $bradmax_point) {
	$bradmax_scale_max = max($bradmax_scale_max, $bradmax_point['views'], $bradmax_point['users']);
}
$bradmax_step = $bradmax_series_count > 1 ? $bradmax_chart_width / ($bradmax_series_count - 1) : 0;
$bradmax_view_points = array();
$bradmax_user_points = array();
foreach ($bradmax_series as $bradmax_index => $bradmax_point) {
	$bradmax_x = round($bradmax_index * $bradmax_step, 1);
	$bradmax_view_points[] = $bradmax_x . ',' . round($bradmax_chart_bottom - ($bradmax_point['views'] / $bradmax_scale_max) * $bradmax_plot_height, 1);
	$bradmax_user_points[] = $bradmax_x . ',' . round($bradmax_chart_bottom - ($bradmax_point['users'] / $bradmax_scale_max) * $bradmax_plot_height, 1);
}
$bradmax_view_points_str = implode(' ', $bradmax_view_points);
$bradmax_user_points_str = implode(' ', $bradmax_user_points);
$bradmax_area_points = $bradmax_series_count
	? '0,' . $bradmax_chart_bottom . ' ' . $bradmax_view_points_str . ' ' . $bradmax_chart_width . ',' . $bradmax_chart_bottom
	: '';
$bradmax_first_date = $bradmax_series_count ? wp_date('j M', $bradmax_series[0]['from']) : '';
$bradmax_last_date = $bradmax_series_count ? wp_date('j M', $bradmax_series[$bradmax_series_count - 1]['from']) : '';
$bradmax_stats_from = (is_array($bradmax_stats) && !empty($bradmax_stats['from'])) ? wp_date('Y-m-d', $bradmax_stats['from']) : '?';
$bradmax_stats_to = (is_array($bradmax_stats) && !empty($bradmax_stats['to'])) ? wp_date('Y-m-d', $bradmax_stats['to']) : '?';
?>
<div class="wrap bradmax-admin">

	<style>
		/* Hallmark · scope: admin panel · tone: utilitarian · system: WordPress admin
		 * hierarchy: status → chart → actions. No new palette or typeface: tokens map to WP admin. */
		.bradmax-admin {
			--ba-accent: var(--wp-admin-theme-color, #2271b1);
			--ba-accent-dark: var(--wp-admin-theme-color-darker-10, #135e96);
			--ba-ink: #1d2327;
			--ba-muted: #646970;
			--ba-rule: #dcdcde;
			--ba-surface: #fff;
			--ba-ok: #00a32a;
			--ba-radius: 4px;
			box-sizing: border-box;
			max-width: 900px;
		}
		.bradmax-admin *, .bradmax-admin *::before, .bradmax-admin *::after { box-sizing: inherit; }
		.bradmax-admin .bradmax-title {
			margin: 0 0 2px;
			padding: 0;
			color: var(--ba-ink);
			font-size: 23px;
			font-weight: 400;
			line-height: 1.3;
		}
		.bradmax-admin .bradmax-meta {
			margin: 0 0 16px;
			color: var(--ba-muted);
			font-size: 12px;
		}
		.bradmax-admin .bradmax-panel {
			background: var(--ba-surface);
			border: 1px solid var(--ba-rule);
			border-radius: var(--ba-radius);
			padding: 16px 18px 14px;
			margin: 0 0 16px;
		}
		.bradmax-admin .bradmax-panel-head {
			display: flex;
			align-items: baseline;
			flex-wrap: wrap;
			gap: 4px 10px;
			margin: 0 0 4px;
		}
		.bradmax-admin .bradmax-panel-title {
			margin: 0;
			color: var(--ba-ink);
			font-size: 14px;
			font-weight: 600;
			line-height: 1.4;
		}
		.bradmax-admin .bradmax-panel-sub {
			color: var(--ba-muted);
			font-size: 12px;
		}
		.bradmax-admin .bradmax-panel-head .bradmax-panel-link {
			margin-left: auto;
			font-size: 13px;
			text-decoration: none;
		}
		.bradmax-admin .bradmax-panel-note {
			margin: 0 0 14px;
			color: var(--ba-muted);
			font-size: 13px;
			line-height: 1.5;
		}
		.bradmax-admin .bradmax-status {
			display: inline-flex;
			align-items: center;
			gap: 6px;
			color: var(--ba-muted);
			font-size: 12px;
		}
		.bradmax-admin .bradmax-status::before {
			content: "";
			width: 8px;
			height: 8px;
			border-radius: 50%;
			background: var(--ba-ok);
		}
		.bradmax-admin .bradmax-status--off::before { background: #dba617; }
		.bradmax-admin .bradmax-rows {
			display: grid;
			grid-template-columns: 150px minmax(0, 1fr);
			gap: 10px 16px;
			align-items: center;
		}
		.bradmax-admin .bradmax-row-label {
			color: var(--ba-muted);
			font-size: 13px;
		}
		.bradmax-admin .bradmax-row-value {
			color: var(--ba-ink);
			font-size: 13px;
			min-width: 0;
		}
		.bradmax-admin .bradmax-inline-form {
			display: flex;
			align-items: center;
			flex-wrap: wrap;
			gap: 8px;
		}
		.bradmax-admin .bradmax-inline-form select { max-width: 100%; }
		.bradmax-admin .bradmax-actions {
			display: flex;
			align-items: center;
			flex-wrap: wrap;
			gap: 14px;
			margin: 16px 0 0;
			padding: 14px 0 0;
			border-top: 1px solid var(--ba-rule);
		}
		.bradmax-admin .button-link-delete {
			padding: 0;
			background: none;
			border: 0;
			cursor: pointer;
		}
		.bradmax-admin .bradmax-help {
			margin: 6px 0 0;
			color: var(--ba-muted);
			font-size: 12px;
			line-height: 1.5;
		}
		.bradmax-admin .bradmax-audience { margin: 2px 0 0; }
		.bradmax-admin .bradmax-legend {
			display: flex;
			gap: 16px;
			margin: 0 0 8px;
			color: var(--ba-muted);
			font-size: 12px;
			line-height: 1;
		}
		.bradmax-admin .bradmax-legend-item {
			display: inline-flex;
			align-items: center;
			gap: 6px;
		}
		.bradmax-admin .bradmax-swatch {
			display: inline-block;
			width: 10px;
			height: 10px;
			border-radius: 2px;
			background: var(--ba-accent);
			opacity: 0.14;
		}
		.bradmax-admin .bradmax-swatch--users {
			height: 2px;
			border-radius: 1px;
			background: var(--ba-accent-dark);
			opacity: 1;
		}
		.bradmax-admin .bradmax-chart {
			display: block;
			width: 100%;
			height: auto;
			overflow: visible;
		}
		.bradmax-admin .bradmax-chart-grid line {
			stroke: var(--ba-rule);
			stroke-width: 1;
			vector-effect: non-scaling-stroke;
		}
		.bradmax-admin .bradmax-chart-area {
			fill: var(--ba-accent);
			fill-opacity: 0.14;
			stroke: none;
		}
		.bradmax-admin .bradmax-chart-line {
			fill: none;
			stroke: var(--ba-accent-dark);
			stroke-width: 2;
			stroke-linejoin: round;
			stroke-linecap: round;
			vector-effect: non-scaling-stroke;
		}
		.bradmax-admin .bradmax-chart-hotspots rect { fill: transparent; }
		.bradmax-admin .bradmax-chart-hotspots rect:hover {
			fill: var(--ba-accent);
			fill-opacity: 0.06;
		}
		.bradmax-admin .bradmax-chart-axis {
			fill: var(--ba-muted);
			font-family: inherit;
			font-size: 11px;
		}
		.bradmax-admin .bradmax-totals {
			display: flex;
			flex-wrap: wrap;
			align-items: baseline;
			gap: 18px 32px;
			margin: 12px 0 0;
		}
		.bradmax-admin .bradmax-stat {
			display: flex;
			flex-direction: column;
			gap: 2px;
		}
		.bradmax-admin .bradmax-stat-value {
			color: var(--ba-ink);
			font-size: 28px;
			font-weight: 600;
			line-height: 1.1;
			font-variant-numeric: tabular-nums;
		}
		.bradmax-admin .bradmax-stat-label {
			color: var(--ba-muted);
			font-size: 12px;
		}
		.bradmax-admin .bradmax-period {
			margin-left: auto;
			color: var(--ba-muted);
			font-size: 12px;
		}
		.bradmax-admin .bradmax-panel-foot {
			display: flex;
			align-items: center;
			flex-wrap: wrap;
			gap: 12px;
			margin: 16px 0 0;
			padding: 12px 0 0;
			border-top: 1px solid var(--ba-rule);
		}
		.bradmax-admin .bradmax-panel-foot .bradmax-panel-note {
			margin: 0;
			flex: 1 1 320px;
		}
		.bradmax-admin .bradmax-disclosure summary {
			cursor: pointer;
			color: var(--ba-ink);
			font-size: 14px;
			font-weight: 600;
		}
		.bradmax-admin .bradmax-disclosure-body { margin: 14px 0 0; }
		.bradmax-admin .bradmax-disclosure-body h4 {
			margin: 0 0 8px;
			font-size: 13px;
			font-weight: 600;
		}
		@media screen and (max-width: 782px) {
			.bradmax-admin .bradmax-panel { padding: 14px 12px; }
			.bradmax-admin .bradmax-rows { grid-template-columns: minmax(0, 1fr); gap: 4px; }
			.bradmax-admin .bradmax-row-label { margin-top: 8px; }
			.bradmax-admin .bradmax-stat-value { font-size: 24px; }
			.bradmax-admin .bradmax-period { flex-basis: 100%; margin-left: 0; }
			.bradmax-admin .bradmax-panel-head .bradmax-panel-link { margin-left: 0; }
		}
	</style>

	<h1 class="bradmax-title"><?php esc_html_e('Bradmax Player', 'bradmax-player'); ?></h1>
	<p class="bradmax-meta">
		<?php
		/* translators: 1: plugin version, 2: bundled player version. */
		echo esc_html(sprintf(__('Plugin %1$s · bundled player %2$s', 'bradmax-player'), self::PLUGIN_VERSION, self::BRADMAX_PLAYER_VERSION));
		?>
	</p>

	<?php if(is_array($bradmax_notice) && !empty($bradmax_notice['message'])): ?>
	<div class="notice notice-<?php echo esc_attr($bradmax_notice_class); ?> is-dismissible">
		<p><?php echo esc_html($bradmax_notice['message']); ?></p>
	</div>
	<?php endif; ?>

	<?php if(!empty($bradmax_settings['last_error'])): ?>
	<div class="notice notice-warning">
		<p><?php
		// translators: %s: error message from the last Bradmax request.
		echo esc_html(sprintf(__('Last Bradmax problem: %s', 'bradmax-player'), $bradmax_settings['last_error']));
		?></p>
	</div>
	<?php endif; ?>

	<?php if(!empty($bradmax_pending_accounts)): ?>
	<section class="bradmax-panel">
		<div class="bradmax-panel-head">
			<h2 class="bradmax-panel-title"><?php esc_html_e('Choose a Bradmax account', 'bradmax-player'); ?></h2>
		</div>
		<p class="bradmax-panel-note"><?php esc_html_e('This login has more than one account. Pick the one this site should use.', 'bradmax-player'); ?></p>
		<form action="<?php echo esc_url(admin_url('admin-post.php')); ?>" method="post">
			<?php wp_nonce_field('bradmax_player_select_account'); ?>
			<input type="hidden" name="action" value="bradmax_player_select_account">
			<div class="bradmax-rows">
				<span class="bradmax-row-label"><label for="bradmax_account_id"><?php esc_html_e('Account', 'bradmax-player'); ?></label></span>
				<div class="bradmax-row-value">
					<div class="bradmax-inline-form">
						<select name="bradmax_account_id" id="bradmax_account_id">
							<?php foreach((array) $bradmax_pending_accounts as $bradmax_account): ?>
							<option value="<?php echo esc_attr($bradmax_account['id']); ?>"><?php echo esc_html($bradmax_account['name']); ?></option>
							<?php endforeach; ?>
						</select>
						<?php submit_button(__('Use this account', 'bradmax-player'), 'primary', 'bradmax_select_account', false); ?>
					</div>
				</div>
			</div>
		</form>
	</section>

	<?php elseif($bradmax_connected): ?>
	<section class="bradmax-panel">
		<div class="bradmax-panel-head">
			<h2 class="bradmax-panel-title"><?php esc_html_e('Account', 'bradmax-player'); ?></h2>
			<span class="bradmax-status"><?php esc_html_e('Connected', 'bradmax-player'); ?></span>
		</div>
		<p class="bradmax-panel-note">
			<?php if($bradmax_pulled_player_exists): ?>
				<?php
				echo esc_html(sprintf(
					/* translators: 1: player name, 2: build date. */
					__('Using the player file generated for %1$s, built %2$s.', 'bradmax-player'),
					$bradmax_settings['player_name'] ? $bradmax_settings['player_name'] : __('the selected player', 'bradmax-player'),
					!empty($bradmax_settings['web_build_created_at']) ? wp_date('Y-m-d H:i', $bradmax_settings['web_build_created_at']) : __('at an unknown date', 'bradmax-player')
				));
				?>
			<?php else: ?>
				<?php esc_html_e('Using the bundled player: no generated file could be downloaded yet.', 'bradmax-player'); ?>
			<?php endif; ?>
		</p>
		<div class="bradmax-rows">
			<span class="bradmax-row-label"><?php esc_html_e('Account', 'bradmax-player'); ?></span>
			<span class="bradmax-row-value"><?php echo esc_html($bradmax_settings['account_name'] ? $bradmax_settings['account_name'] : '#' . $bradmax_settings['account_id']); ?></span>

			<span class="bradmax-row-label"><label for="bradmax_player_id"><?php esc_html_e('Player', 'bradmax-player'); ?></label></span>
			<div class="bradmax-row-value">
				<?php if(!empty($bradmax_settings['players'])): ?>
				<form action="<?php echo esc_url(admin_url('admin-post.php')); ?>" method="post" class="bradmax-inline-form">
					<?php wp_nonce_field('bradmax_player_select_player'); ?>
					<input type="hidden" name="action" value="bradmax_player_select_player">
					<select name="bradmax_player_id" id="bradmax_player_id">
						<?php foreach((array) $bradmax_settings['players'] as $bradmax_player_choice): ?>
						<option value="<?php echo esc_attr($bradmax_player_choice['id']); ?>" <?php selected((int) $bradmax_player_choice['id'], (int) $bradmax_settings['player_id']); ?>>
							<?php echo esc_html($bradmax_player_choice['name'] ? $bradmax_player_choice['name'] : '#' . $bradmax_player_choice['id']); ?>
							<?php if(!empty($bradmax_player_choice['updated_at'])): ?>
								&#8212; <?php echo esc_html(wp_date('Y-m-d H:i', $bradmax_player_choice['updated_at'])); ?>
							<?php endif; ?>
						</option>
						<?php endforeach; ?>
					</select>
					<?php submit_button(__('Use', 'bradmax-player'), 'secondary', 'bradmax_select_player', false); ?>
				</form>
				<p class="bradmax-help"><?php esc_html_e('Only API v2 players are listed, newest first. Changing the player downloads its latest file.', 'bradmax-player'); ?></p>
				<?php else: ?>
				<?php echo esc_html($bradmax_settings['player_name'] ? $bradmax_settings['player_name'] : '#' . $bradmax_settings['player_id']); ?>
				<?php endif; ?>
			</div>

			<span class="bradmax-row-label"><?php esc_html_e('Last checked', 'bradmax-player'); ?></span>
			<span class="bradmax-row-value"><?php echo esc_html($bradmax_settings['checked_at'] ? wp_date('Y-m-d H:i', $bradmax_settings['checked_at']) : __('never', 'bradmax-player')); ?></span>

			<span class="bradmax-row-label"><?php esc_html_e('Player defaults', 'bradmax-player'); ?></span>
			<div class="bradmax-row-value">
				<?php
				$bradmax_remote_defaults = isset($bradmax_settings['remote_defaults']) && is_array($bradmax_settings['remote_defaults']) ? $bradmax_settings['remote_defaults'] : array();
				$bradmax_defaults_text = array();
				if (isset($bradmax_remote_defaults['autoplay'])) {
					$bradmax_defaults_text[] = $bradmax_remote_defaults['autoplay'] ? __('autoplay on', 'bradmax-player') : __('autoplay off', 'bradmax-player');
				}
				if (isset($bradmax_remote_defaults['pip'])) {
					$bradmax_defaults_text[] = $bradmax_remote_defaults['pip'] ? __('picture-in-picture button on', 'bradmax-player') : __('picture-in-picture button off', 'bradmax-player');
				}
				if (isset($bradmax_remote_defaults['skin'])) {
					/* translators: %s: player skin name set in the Bradmax panel. */
					$bradmax_defaults_text[] = sprintf(__('skin %s', 'bradmax-player'), $bradmax_remote_defaults['skin']);
				}
				?>
				<?php if (!empty($bradmax_defaults_text)): ?>
					<?php echo esc_html(implode(', ', $bradmax_defaults_text)); ?>
					<p class="bradmax-help"><?php esc_html_e('Set in the Bradmax panel. A shortcode or block attribute overrides them.', 'bradmax-player'); ?></p>
				<?php else: ?>
					<?php esc_html_e('Not set in the panel yet.', 'bradmax-player'); ?>
				<?php endif; ?>
			</div>
		</div>

		<div class="bradmax-actions">
			<form action="<?php echo esc_url(admin_url('admin-post.php')); ?>" method="post">
				<?php wp_nonce_field('bradmax_player_sync'); ?>
				<input type="hidden" name="action" value="bradmax_player_sync">
				<?php submit_button(__('Check for a new player file', 'bradmax-player'), 'secondary', 'bradmax_sync', false); ?>
			</form>
			<form action="<?php echo esc_url(admin_url('admin-post.php')); ?>" method="post"
				onsubmit="return confirm('<?php echo esc_js(__('Disconnect this site from Bradmax and use the bundled player?', 'bradmax-player')); ?>')">
				<?php wp_nonce_field('bradmax_player_disconnect'); ?>
				<input type="hidden" name="action" value="bradmax_player_disconnect">
				<?php submit_button(__('Disconnect', 'bradmax-player'), 'button-link-delete', 'bradmax_disconnect', false); ?>
			</form>
		</div>
	</section>

	<section class="bradmax-panel">
		<div class="bradmax-panel-head">
			<h2 class="bradmax-panel-title"><?php esc_html_e('Audience', 'bradmax-player'); ?></h2>
			<span class="bradmax-panel-sub"><?php esc_html_e('last 30 days', 'bradmax-player'); ?></span>
			<a class="bradmax-panel-link" href="<?php echo esc_url($bradmax_audience_url); ?>" target="_blank" rel="noopener noreferrer">
				<?php esc_html_e('Open full report', 'bradmax-player'); ?>
				<span class="screen-reader-text"><?php esc_html_e('(opens in a new tab)', 'bradmax-player'); ?></span>
			</a>
		</div>

		<?php if(is_array($bradmax_stats)): ?>
		<figure class="bradmax-audience">
			<?php if($bradmax_series_count): ?>
			<div class="bradmax-legend" aria-hidden="true">
				<span class="bradmax-legend-item"><span class="bradmax-swatch"></span><?php esc_html_e('Views', 'bradmax-player'); ?></span>
				<span class="bradmax-legend-item"><span class="bradmax-swatch bradmax-swatch--users"></span><?php esc_html_e('Users', 'bradmax-player'); ?></span>
			</div>
			<?php endif; ?>
			<svg class="bradmax-chart" viewBox="0 0 <?php echo esc_attr($bradmax_chart_width); ?> <?php echo esc_attr($bradmax_chart_height); ?>" role="img"
				aria-label="<?php
					/* translators: 1: start date, 2: end date, 3: total views, 4: total users. */
					echo esc_attr(sprintf(__('Daily views and users, %1$s to %2$s. Total %3$s views and %4$s users.', 'bradmax-player'), $bradmax_stats_from, $bradmax_stats_to, number_format_i18n($bradmax_stats['views']), number_format_i18n($bradmax_stats['users'])));
				?>">
				<title><?php
					/* translators: 1: total views, 2: total users. */
					echo esc_html(sprintf(__('Daily views and users. Total %1$s views and %2$s users.', 'bradmax-player'), number_format_i18n($bradmax_stats['views']), number_format_i18n($bradmax_stats['users'])));
				?></title>
				<g class="bradmax-chart-grid" aria-hidden="true">
					<line x1="0" y1="<?php echo esc_attr(round($bradmax_chart_bottom - $bradmax_plot_height * 0.25, 1)); ?>" x2="<?php echo esc_attr($bradmax_chart_width); ?>" y2="<?php echo esc_attr(round($bradmax_chart_bottom - $bradmax_plot_height * 0.25, 1)); ?>"></line>
					<line x1="0" y1="<?php echo esc_attr(round($bradmax_chart_bottom - $bradmax_plot_height * 0.5, 1)); ?>" x2="<?php echo esc_attr($bradmax_chart_width); ?>" y2="<?php echo esc_attr(round($bradmax_chart_bottom - $bradmax_plot_height * 0.5, 1)); ?>"></line>
					<line x1="0" y1="<?php echo esc_attr(round($bradmax_chart_bottom - $bradmax_plot_height * 0.75, 1)); ?>" x2="<?php echo esc_attr($bradmax_chart_width); ?>" y2="<?php echo esc_attr(round($bradmax_chart_bottom - $bradmax_plot_height * 0.75, 1)); ?>"></line>
				</g>
				<?php if($bradmax_series_count): ?>
				<polygon class="bradmax-chart-area" points="<?php echo esc_attr($bradmax_area_points); ?>"></polygon>
				<polyline class="bradmax-chart-line" points="<?php echo esc_attr($bradmax_user_points_str); ?>"></polyline>
				<g class="bradmax-chart-hotspots">
					<?php foreach($bradmax_series as $bradmax_index => $bradmax_point): ?>
					<rect x="<?php echo esc_attr(round($bradmax_index * $bradmax_step - $bradmax_step / 2, 1)); ?>" y="0" width="<?php echo esc_attr(round($bradmax_step, 1)); ?>" height="<?php echo esc_attr($bradmax_chart_bottom); ?>">
						<title><?php
							/* translators: 1: day, 2: views, 3: users. */
							echo esc_html(sprintf(__('%1$s: %2$s views, %3$s users', 'bradmax-player'), wp_date('j M', $bradmax_point['from']), number_format_i18n($bradmax_point['views']), number_format_i18n($bradmax_point['users'])));
						?></title>
					</rect>
					<?php endforeach; ?>
				</g>
				<text class="bradmax-chart-axis" x="0" y="126" text-anchor="start"><?php echo esc_html($bradmax_first_date); ?></text>
				<text class="bradmax-chart-axis" x="<?php echo esc_attr($bradmax_chart_width); ?>" y="126" text-anchor="end"><?php echo esc_html($bradmax_last_date); ?></text>
				<?php endif; ?>
			</svg>
			<figcaption class="bradmax-totals">
				<div class="bradmax-stat">
					<span class="bradmax-stat-value"><?php echo esc_html(number_format_i18n($bradmax_stats['views'])); ?></span>
					<span class="bradmax-stat-label"><?php esc_html_e('Views', 'bradmax-player'); ?></span>
				</div>
				<div class="bradmax-stat">
					<span class="bradmax-stat-value"><?php echo esc_html(number_format_i18n($bradmax_stats['users'])); ?></span>
					<span class="bradmax-stat-label"><?php esc_html_e('Users', 'bradmax-player'); ?></span>
				</div>
				<span class="bradmax-period">
					<?php
					/* translators: 1: start date, 2: end date. */
					echo esc_html(sprintf(__('%1$s to %2$s', 'bradmax-player'), $bradmax_stats_from, $bradmax_stats_to));
					?>
				</span>
			</figcaption>
		</figure>
		<div class="bradmax-panel-foot">
			<p class="bradmax-panel-note"><?php esc_html_e('Views and unique users from Bradmax Analytics. Geography, devices, top content and real-time numbers are in the full report.', 'bradmax-player'); ?></p>
			<form action="<?php echo esc_url(admin_url('admin-post.php')); ?>" method="post">
				<?php wp_nonce_field('bradmax_player_refresh_stats'); ?>
				<input type="hidden" name="action" value="bradmax_player_refresh_stats">
				<?php submit_button(__('Refresh', 'bradmax-player'), 'secondary', 'bradmax_refresh_stats', false); ?>
			</form>
		</div>
		<?php elseif(is_wp_error($bradmax_stats)): ?>
		<p class="bradmax-panel-note">
			<?php
			/* translators: %s: error message returned by the Bradmax API. */
			echo esc_html(sprintf(__('Statistics are not available right now: %s', 'bradmax-player'), $bradmax_stats->get_error_message()));
			?>
		</p>
		<?php endif; ?>
	</section>

	<?php else: ?>
	<section class="bradmax-panel">
		<div class="bradmax-panel-head">
			<h2 class="bradmax-panel-title"><?php esc_html_e('Account', 'bradmax-player'); ?></h2>
			<span class="bradmax-status bradmax-status--off"><?php esc_html_e('Not connected', 'bradmax-player'); ?></span>
		</div>
		<p class="bradmax-panel-note">
			<?php if($bradmax_pulled_player_exists): ?>
				<?php esc_html_e('Using the last downloaded player file. Reconnect to keep it up to date.', 'bradmax-player'); ?>
			<?php elseif($custom_player_exists): ?>
				<?php esc_html_e('Using the manually uploaded player file. Connecting is optional.', 'bradmax-player'); ?>
			<?php else: ?>
				<?php esc_html_e('Using the bundled player. Connecting is optional and downloads the player you generate in the Bradmax panel.', 'bradmax-player'); ?>
			<?php endif; ?>
		</p>
		<form action="<?php echo esc_url(admin_url('admin-post.php')); ?>" method="post">
			<?php wp_nonce_field('bradmax_player_connect'); ?>
			<input type="hidden" name="action" value="bradmax_player_connect">
			<div class="bradmax-rows">
				<span class="bradmax-row-label"><label for="bradmax_email"><?php esc_html_e('Bradmax e-mail', 'bradmax-player'); ?></label></span>
				<div class="bradmax-row-value">
					<input type="email" name="bradmax_email" id="bradmax_email" class="regular-text" autocomplete="username" required>
				</div>
				<span class="bradmax-row-label"><label for="bradmax_password"><?php esc_html_e('Password', 'bradmax-player'); ?></label></span>
				<div class="bradmax-row-value">
					<input type="password" name="bradmax_password" id="bradmax_password" class="regular-text" autocomplete="current-password" required>
					<p class="bradmax-help"><?php esc_html_e('Used once to create an access token, never stored.', 'bradmax-player'); ?></p>
				</div>
			</div>
			<div class="bradmax-actions">
				<?php submit_button(__('Connect', 'bradmax-player'), 'primary', 'bradmax_connect', false); ?>
				<span class="bradmax-help">
					<?php
					printf(
						/* translators: %s: Bradmax signup URL. */
						esc_html__('No account yet? Create a free one at %s.', 'bradmax-player'),
						'<a href="' . esc_url($bradmax_signup_url) . '" target="_blank" rel="noopener noreferrer">bradmax.com</a>'
					);
					?>
				</span>
			</div>
		</form>
	</section>
	<?php endif; ?>

	<section class="bradmax-panel">
		<details class="bradmax-disclosure">
			<summary><?php esc_html_e('Manual player file (advanced)', 'bradmax-player'); ?></summary>
			<div class="bradmax-disclosure-body">
				<p class="bradmax-panel-note"><?php esc_html_e('Use this only when the site is not connected to a Bradmax account, or when you already have a bradmax_player.js file.', 'bradmax-player'); ?></p>

				<?php if(empty($upload_info) && !$custom_player_exists && !$bradmax_pulled_player_exists): ?>
				<?php self::show_help_tip(); ?>
				<?php endif; ?>

				<?php if($custom_player_exists): ?>
				<?php $bradmax_player_custom_player_info = self::get_customized_player_info(); ?>
				<?php $bradmax_player_modif_time = new \DateTime(); $bradmax_player_modif_time->setTimestamp($bradmax_player_custom_player_info['modification_ts']); ?>
				<h4><?php esc_html_e('Uploaded player file', 'bradmax-player'); ?></h4>
				<div class="bradmax-rows">
					<span class="bradmax-row-label"><?php esc_html_e('Version', 'bradmax-player'); ?></span>
					<span class="bradmax-row-value"><?php echo esc_html($bradmax_player_custom_player_info['version']); ?></span>
					<span class="bradmax-row-label"><?php esc_html_e('Skin', 'bradmax-player'); ?></span>
					<span class="bradmax-row-value"><?php echo esc_html($bradmax_player_custom_player_info['skin']); ?></span>
					<span class="bradmax-row-label"><?php esc_html_e('Uploaded', 'bradmax-player'); ?></span>
					<span class="bradmax-row-value"><?php echo esc_html($bradmax_player_modif_time->format('Y-m-d H:i:s')); ?></span>
				</div>
				<form action="options-general.php?page=bradmax-player-settings" method="post" style="margin: 14px 0 18px;"
					onsubmit="return confirm('Do you really want to remove current player file and use default one ? This cannot be undone.')">
					<?php wp_nonce_field( 'remove_player' ); ?>
					<?php submit_button( 'Remove uploaded player and use the bundled one', 'button-link-delete', 'remove_player', false ); ?>
				</form>
				<?php endif; ?>

				<h4><?php esc_html_e('Upload bradmax_player.js', 'bradmax-player'); ?></h4>
				<form action="options-general.php?page=bradmax-player-settings" method="post" enctype="multipart/form-data">
					<?php wp_nonce_field( 'bradmax_player_file' ); ?>
					<div class="bradmax-inline-form">
						<input type="file" name="bradmax_player_file" id="bradmax_player_file">
						<?php submit_button( 'Upload', 'secondary', 'upload', false ); ?>
					</div>
				</form>
			</div>
		</details>
	</section>
</div>
