=== Bradmax Player - HLS, M3U8 & MPEG-DASH Video Player ===
Contributors: bradmax
Tags: hls, m3u8, live streaming, mpeg-dash, video player
Requires at least: 5.6
Tested up to: 7.1
Requires PHP: 7.4
Stable tag: 1.2.1
License: GPLv3 or later
License URI: http://www.gnu.org/licenses/gpl-3.0.html
Author URI: https://bradmax.com/site/en/#contact
Author: bradmax
Version: 1.2.1

Embed video stream easily in WordPress using Bradmax Player. Use responsive HTML5 video player for playing HLS, MPEG-DASH, MSS streams.

== Screenshots ==

1. An HLS video in the Bradmax player, embedded with the shortcode or the block.
2. The "Bradmax Player" block in the block editor: stream URL, alternative sources, poster and playback options in the sidebar.
3. The block in the inserter, searchable as "bradmax", "hls", "m3u8" or "stream".
4. Plugin settings: the optional Bradmax account connection, the player defaults taken from the panel and the audience summary.

== Description ==

[Bradmax Player](https://bradmax.com/site/en/) is a plugin, which supports video streams playback on desktops and mobile devices. If you have access to video streaming in formats:
- HLS
- MPEG-DASH
- MS Smooth Streaming
or simple mp4, webM, ogg files, then you can watch them on your site with Bradmax Player. It is even supporting HLS or MS Smooth Streaming playback on platforms / devices, which
usually not support them. In such cases video is "transconded" on-fly in your browser during playback.

Player support also:

* poster image - Custom image from video, which is displayed on player before playback.
* subtitles - Embedded in HLS, MPEG-DASH, MS Smooth Streaming video stream or from external files in SRT, VTT file formats.
* basic video statistics with Bradmax Analytics - collected by default, with no tracking ID to configure; connected sites see the numbers in the plugin settings.
* video chapters & time markers - Extending progressbar with additional information about video chapters or time markers.

= Requirements =

* WordPress 5.6 or newer, PHP 7.4 or newer.
* A self-hosted WordPress site. No Bradmax account and no streaming account are needed to play a public stream URL.
* The plugin is free and commercial: the bundled player is free, and a Bradmax account is optional. Support is handled through the [Bradmax support page](https://bradmax.com/site/en/support?src=wordpress) and the WordPress support forum.

= Bradmax Player Features =

* Embed video streams into a post/page or anywhere on your WordPress site (supported streaming formats HLS, MPEG-DASH, MS Smooth Streaming).
* Embed video files (MP4, WebM, Ogg) into your page.
* Embed responsive videos for a better user experience while viewing from a mobile device.
* Embed videos with poster images.
* Automatically play a video when the page is rendered.
* Embed videos uploaded to your WordPress media library using direct links in the shortcode.
* No setup required, simply install and start embedding videos.
* Works in the block editor ("Bradmax Player" block in the Media category) and as the `[bradmax_video]` shortcode, including pages written with the older editor.
* Loads the player only on pages that actually contain a video, deferred to the footer, so the rest of the site keeps its speed.
* Lightweight and compatible with the latest version of WordPress
* Clean and sleek player with no watermark.
* Player customisation is available (change skin, colors, logo, etc.). It requires only sign-up on https://bradmax.com/site/en/signup . It's free and basic version of player is also free.
* Optional connection to a Bradmax account: the plugin downloads the player you generate in the Bradmax panel into your own uploads folder and keeps it up to date. Without a connection the bundled player is used. Only API v2 players are supported; their file is downloaded from the Bradmax CDN (bradm.ax).
* When connected, shows a basic audience summary for the last 30 days (views and users) with a link to the full analytics report.
* When connected, applies the player defaults from the Bradmax panel (autoplay, picture-in-picture button) to every embed that does not set that option itself, so a change in the panel reaches the site without editing pages.
* Embed video with subtitles (subtitles loaded from stream or from SRT, VTT files).
* Collect basic statistics about video playback with Bradmax Analytics.
* Playback of DRM protected video (only in paid version for custom player downloaded from bradmax.com).

= Bradmax Player Plugin Usage =

In order to embed a video create a new post/page and use the following shortcode:

`[bradmax_video url="https://bradmax.com/static/video/tos/big_buck_bunny.m3u8" duration="596" poster="https://bradmax.com/static/images/startsplash.jpg"]`

* "url" is the location of your streaming. You need to replace the sample URL with the actual URL of the video stream.
* "duration" contain length in seconds of video, so it can be displayed on player before staring playback.
* "poster" is location of poster image, which should be displayed on player. Replace sample URL with link of your image.

= Video playback statistics with Bradmax Analytics =

The player sends basic playback statistics to Bradmax Analytics by default. No setup and no tracking ID are required. The data is aggregate playback information (views, users, playback events), not visitor profiling.

When the plugin is connected to a Bradmax account, the settings page shows views and unique users for the last 30 days, and the Bradmax panel has the full report: geography, devices, top content and real-time numbers.

Privacy controls in the video shortcode:

* `ba_off="true"` - disables Bradmax Analytics for that player.
* `ba_gdpr_req="true"` - requires the viewer to agree before analytics events are sent.

The bundled player does not include Google Analytics tracking, so there is no tracking ID to configure. If you need Google Analytics, track the page that embeds the player with your site's own tag.

For grouping plays by content, set the optional `media_id` shortcode attribute (see below).

= Video Shortcode Options =

The following options are supported in the shortcode.

**Autoplay**

Causes the video file to automatically play when the page loads.
Note: Currenlty this option is working only on desktop devices with muted sound (see "Mute" shortcode). On mobile devices (phones, tablets, etc.) this option is not working.
It is platform limitation and clicking on video is required for starting playback.

`[bradmax_video url="http://example.com/hls_stream.m3u8" autoplay="true"]`

**Mute**

Causes the video starts with muted sound. This option is usefull for starting video automatically with "autoplay" option.

`[bradmax_video url="http://example.com/hls_stream.m3u8" autoplay="true" mute="true"]`

**Duration**

Defines length of video stream in seconds. Can contain fraction of second. It is required for displaying duration of video before staring playback.

`[bradmax_video url="http://example.com/hls_stream.m3u8" duration="100.1"]`

**Poster**

Defines image to show as placeholder before the video plays.

`[bradmax_video url="http://example.com/hls_stream.m3u8" poster="http://example.com/wp-content/uploads/poster.jpg"]`

**Pip**

Enables additional button in player skin for enabling/disabling Picture-in-Picture mode. When PIP mode is enabled then player is detached from browser and user can watch video over other screens.
Note: This feature requires player at last v2.12.0 version. If you are using older customized player (changed colors, skin, etc.), then you have to generate new one on bradmax.com page.
PIP button appears after starting playback. Before it is blocked by browser.

`[bradmax_video url="http://example.com/hls_stream.m3u8" pip="true"]`

**Chapters & Time markers**

Defines additional info for video chapters. Such information will be presented on progress bar. Format for video chapters is similar to Youtube chapters in description.
Each chapter entry should be in separated line or separated from other entries using semicolon (;). Entry begins with start time of chapter and folowed by label for chapter.
Chapters use "chapters" attribute name and time markers "time_markers".

`[bradmax_video url="https://bradmax.com/static/video/tos/440272.mpd" duration="100.1" chapters="
0:00 - Intro
0:23 - 1. Preparations
3:18 - 2. Simulation
7:18 - 3. Defense
8:48 - 4. Forgiveness
9:38 - Credits
"
time_markers="
 1:40 - Decoy
 3:20 - Simulation start 
 5:30 - They are comming ...
 8:08 - Rope slide
11:14 - Credits rope slide
"]`

Example for semicolons instead of new lines - all in one line. Sometimes wordpress can have problems with multiline in shortcodes. Using semicolons will solve it.

`[bradmax_video url="https://bradmax.com/static/video/tos/440272.mpd" duration="100.1" chapters="0:00 - Intro ; 0:23 - 1. Preparations ; 3:18 - 2. Simulation ;7:18 - 3. Defense ; 8:48 - 4. Forgiveness ; 9:38 - Credits"]`


**Class**

Defines CSS class, which should be added into player box on page (customizing view on WordPress page).

`[bradmax_video url="http://example.com/hls_stream.m3u8" class="my-custom-player-css-class"]`

**Style**

Defines CSS style string, which should be added into player for on page (customizing view on WordPress page).

`[bradmax_video url="http://example.com/hls_stream.m3u8" style="width:400px;height:200px;border:solid 1px gray"]`

**Aspect ratio**

Shape of the responsive player box. Default `16:9`; the player fills the width of
the page and the height follows the ratio. Use a vertical ratio for phone video.
Accepted: `width:height` (`16:9`, `4:3`, `21:9`, `1:1`, `9:16`, `2.39:1`), or a
bare number read as the height percentage of the width (`56.25` = 16:9). The
accepted range is 10% to 300%, anything outside it (or unreadable) falls back to
16:9. In the block editor the same setting is a dropdown in the block sidebar.

`[bradmax_video url="http://example.com/hls_stream.m3u8" aspect_ratio="4:3"]`

`[bradmax_video url="http://example.com/vertical.mp4" aspect_ratio="9:16"]`

**Subtitles**

Defines list of subtitles files (one file per language) for video. Subtitles files has to be in SRT or VTT format (file extension *.srt or *.vtt). Format for subtitles list subtitles="LANG_CODE=FILE_LINK LANG_CODE=FILE_LINK ...", where LANG_CODE is two letter language code (ISO 639-1 standard - https://en.wikipedia.org/wiki/List_of_ISO_639-1_codes) for defining subtitles language. FILE_LINK is link to file stored on some HTTP server, which player will be able to download during playback.

Working example (subtitles in Czech language):

`[bradmax_video url="https://bradmax.com/static/video/tos/tesla/tesla.m3u8" subtitles="cz=https://bradmax.com/static/video/tos/tesla/tesla_cz.srt"]`

Example with multiple languages for video:

`[bradmax_video url="http://example.com/hls_stream.m3u8" subtitles="en=https://example.com/subtitles_en.srt cz=https://example.com/subtitles_cz.srt sk=https://example.com/subtitles_sk.srt"]`

**media_id**

Optional identifier for the video. It is sent with Bradmax Analytics events, so plays can be grouped by content. It can be any short text, but keep it short.

Example:

`[bradmax_video url="http://example.com/hls_stream.m3u8" media_id="my example stream"]`

**Alternative stream formats (url_2, url_3, url_4)**

If you got video content (same title/media) in multiple formats eg. MPEG-DASH, HLS, MS Smooth Streaming you can provide them to player using shortcodes url_2, url_3, url_4 . Player automatically choses format with best support for device. You can put links in any order.

Example for video with many formats (MPEG-DASH and HLS):

`[bradmax_video url="https://bradmax.com/static/video/tos/440272.mpd" url_2="https://bradmax.com/static/video/tos/440272.m3u8"]`

**live_**

Player supports playback for live stream transmissions (HLS, MPEG-DASH, MS Smooth Streaming). For such transmissions are additonal parameters, which improve user experience.

* live_end_date: Date time as ISO 8601 string (https://en.wikipedia.org/wiki/ISO_8601). Examples: “2020-06-10T20:00:00Z” (2020-06-10 20:00:00 UTC time zone), “2020-06-12T18:00:00+08:00” (2020-06-12 18:00:00 GMT+8 time zone). If defined, then player is able to detect end of live stream transmission. Without it player will be assume end of transmission and end splash screen will be presented.
* live_thank_you_image_url: Link to custom end splash image, which should be shown after end of live stream transmission. If not defined then default start splash will be shown after end of transmission.
* live_waiting_for_transmission_image_url: Link to custom waiting for transmission image, which should be shown when player is waiting for live stream transmission start. Requires live_end_date parameter for correct work - player is aware if it is before or after transmission.
* live_low_latency_mode: Indicates if lowLatencyMode should be enabled. By default it is disabled. When live_low_latency_mode then latency optimization is used at the expense of quality (stream is in lower quality and can buffer more frequently, but with much lower latency). This mode is working only for HLS and MPEG-DASH streams. example configuration


Examples:

`[bradmax_video url="http://example.com/hls_live_stream.m3u8" live_waiting_for_transmission_image_url="https://bradmax.com/static/images/waiting_for_transmission.jpg" live_thank_you_image_url="https://bradmax.com/static/images/thankyou_endsplash.jpg" live_end_date="2020-06-14T14:00:00+08:00"]`

`[bradmax_video url="http://example.com/hls_live_stream.m3u8" live_low_latency_mode="true"]`

**drm_**

Player supports playback for DRM protected video - paid version of player downloaded from bradmax.com is required. Short codes for DRM configuration:

* drm_prov: Type of provider. Mark "default" for enabling support DRMs for selected content. Available values: ['default', 'ezdrm', 'keyos']
* drm_widevine_url: URL to Widevine DRM license server. It is required for decrypting Widevine protected videos.
* drm_widevine_cust_data: Custom data in base64 encoded format for Widevine.
* drm_playready_url: URL to MS PlayReady DRM license server. It is required for decrypting PlayReady protected videos.
* drm_playready_cust_data: Custom data in base64 encoded format for MS PlayReady.
* drm_fairplay_url: URL to FairPlay DRM license server. It is required for decrypting FairPlay protected videos.
* drm_fairplay_cust_data: Custom data in base64 encoded format for FairPlay.
* drm_fairplay_cert_url: URL to FairPlay certificate server.

Example:

`[bradmax_video url="https://example.com/drm_protected_stream.mpd" drm_prov="default" drm_widevine_url="https://drm.example.com/license"]`

== Installation ==

1. Go to the Add New plugins screen in your WordPress Dashboard
2. Click the upload tab
3. Browse for the plugin file (bradmax-player.zip) on your computer.
4. Click "Install Now" and then hit the activate button.

Or install directly from WordPress Plugin Directory.

== Frequently Asked Questions ==

= Can this plugin be used to embed video streams in WordPress? =

Yes.

= Is HLS supported by this player =

Yes, and what more HLS streams can be displayed even on desktop devices, which natively not support HLS streams.

= Are the videos embedded by this plugin playable on iOS devices? =

Yes.

= Can I embed responsive videos using this plugin? =

Yes.

= Does the plugin require a Bradmax account? =

No. Without an account the plugin plays videos with the bundled player. You only need an account if you want to use a player generated in the Bradmax panel (custom skin, features, analytics) without uploading the file manually.

= What does the plugin send to bradmax.com? =

Only when you connect an account: your e-mail and password once (exchanged for an access token that is stored locally), then requests for the list of your players and player files, and the download of the player file itself. No page content, visitor data or video URLs are sent. See the External services section below.

= Where is the downloaded player file stored? =

In your own WordPress uploads folder (`wp-content/uploads/bradmax-player/`). The site serves the player from your host, not from bradmax.com, so a Bradmax outage does not affect your players.

= Does the plugin slow the rest of my site down? =

No. The player file is registered on every page but enqueued only when a `[bradmax_video]` shortcode or the Bradmax Player block actually renders a video, and it is printed in the footer with `defer`. Pages without video no longer load it.

= Why does autoplay not start on a phone? =

Mobile browsers (iOS Safari, Chrome on Android) block autoplay with sound, and most block muted autoplay unless the browser decides otherwise. Use `autoplay="true" mute="true"` for desktop autoplay; on phones the viewer taps to start. This is a browser rule, not a player setting.

= Can I change the shape of the player? =

Yes. The player fills the page width and keeps the aspect ratio you choose. In the
block editor pick 16:9, 4:3, 21:9, 1:1, 9:16 or a custom ratio in the block
sidebar; with the shortcode use `aspect_ratio="4:3"`. Vertical video works the
same way with `aspect_ratio="9:16"`. If you set the `style` option yourself, your
CSS wins and the ratio box is skipped.

= Can I use the block editor instead of the shortcode? =

Yes. Add the "Bradmax Player" block (Media category), paste the stream URL in the block settings, and the block renders the same player as the shortcode. Pasting an existing `[bradmax_video]` shortcode into the editor offers to convert it into the block; existing shortcodes keep working either way.

= Do the player defaults in the Bradmax panel apply to my site? =

When the site is connected to a Bradmax account, the plugin copies the player defaults (autoplay, picture-in-picture button) and applies them to every embed that does not set that option itself. A shortcode or block attribute always wins over the panel value.


== External services ==

This plugin can optionally connect to the Bradmax API at https://bradmax.com/client/api/v1. The connection is off by default and is enabled only when an administrator enters Bradmax account credentials in Settings -> Bradmax Player.

When connected, the plugin sends:

* The Bradmax account e-mail and password, once, to `/auth/login` to obtain an access token. The password is not stored; the access token is stored in the WordPress options table.
* A random site identifier generated locally (not derived from your site or its visitors) as the `X-Bradmax-Site-Id` request header, so the site can be recognised between requests.
* Requests with the access token to `/accounts`, `/accounts/{id}/players` and `/accounts/{id}/players/{id}/web-builds` to list the account, its players and their generated player files.
* A download request for the generated `bradmax_player.js` file, which is saved in the WordPress uploads folder.
* A request to `/accounts/{id}/analytics/audience-history` to show the 30-day views and users summary in the plugin settings. Only aggregate counts are read; no visitor-level data is requested. The result is cached for one hour.

No site content, visitor data, video URLs or statistics are sent. Disconnecting removes the stored token and the downloaded file.

Bradmax terms of service: https://bradmax.com/site/en/terms
Bradmax privacy policy: https://bradmax.com/site/en/privacy


== Upgrade Notice ==
none

== Changelog ==

= 1.2.1 =

* Added a "Bradmax Player" block for the block editor, with a shortcode to block conversion for existing posts. Blocks and shortcodes render the same player.
* Added a configurable aspect ratio: 16:9 (default), 4:3, 21:9, 1:1, 9:16, a custom ratio or a bare percentage, as a dropdown in the block sidebar and as `aspect_ratio="4:3"` in the shortcode. Vertical video no longer needs custom CSS.
* The player file is now loaded only on pages that contain a video, in the footer with `defer`. Pages without video no longer download the 1.98 MB player, which is what made sites slower.
* Added remote player defaults: when connected, the autoplay and picture-in-picture settings from the Bradmax panel apply to every embed that does not set them itself. A shortcode or block attribute overrides them.
* Fixed the `url_4` shortcode attribute: alternative stream URLs in `url_2`, `url_3` and `url_4` are now all passed to the player (`url_3` was read twice and `url_4` was ignored).
* Fixed the uploaded custom player being reverted by every plugin update: the file is now stored in the uploads folder (`wp-content/uploads/bradmax-player/uploaded_player.js`) instead of inside the plugin directory, so a read-only plugin directory no longer blocks uploads. A player uploaded with an earlier version is copied out of the plugin directory automatically when it is still there; if the update removed it first, upload the file once more.
* Removed an invalid `@CHARSET` rule from the bundled stylesheet.
* Listing and documentation updates: clearer plugin title and tags, screenshots, requirements, a support link and answers to the recurring autoplay, mobile and block questions.

= 1.2.0 =

* Optional connection to a Bradmax account: connect in Settings, pick the account and player, and the plugin downloads the generated player file into your uploads folder. A daily check keeps it up to date.
* Supports API v2 players only. Their player file is downloaded from the Bradmax CDN at bradm.ax, not from the obsolete bradmax.com build paths.
* Shows a 30-day audience summary for the connected account: a daily views and users chart, the totals, and a link to the full Bradmax analytics report.
* The downloaded player is served from your own site, so playback does not depend on bradmax.com being reachable.
* Manual upload of `bradmax_player.js` still works and is used when no account is connected.
* Removed stored settings, the access token and the downloaded player file on uninstall.
* Removed the non-functional `ga_tracker_id` option and the Google Analytics documentation: the bundled player does not include Google Analytics tracking. Playback statistics come from Bradmax Analytics.
* Upgrading default player to v2.15.76 (bug fixes & improvements)
** DRMToday DRM provider support with access-token refresh.
** Apple FairPlay playback unblocked on DRMToday, and DRM license errors are now logged.
** HLS.js can be selected for Safari and mobile devices as the default playback engine.
** WebVTT subtitles load when their cues have no identifiers.
** Bradmax Analytics tracks the selected audio and subtitle language plus a stable user id; duplicate audLang/subLang tags fixed.
** Ad playback is more reliable with broken ad responses, differing ad metadata formats and outdated SCTE-35 tags.
** Minor icon and splash-screen button alignment fixes after the Google Fonts update.
* Tested with WordPress 7.1.

= 1.1.32 =

* Upgrading default player to v2.15.50 (bug fixes & improvements)
** Improved navigation.
** Improved support for accessibility when stream supports it.
** Added additional translations for default error messages.
** Improving reliability (if for non-critical player plug crushes it has no impact on further playback)
** Solving problem with incorrect Dolby-Digital audio track support by EdgeChromium 141.
** Fixing timing issues on Safari browser.
** Adding played debug info in player context view.

= 1.1.31 =

* Upgrading default player to v2.14.470 (bug fixes & improvements)
** Handling HTML entities in WEBVTT subtitles so video.track will not crush.
** Supporting HLS with CMAF transport to cast to Chromecast devices.
** Solving problems with progressbar for some live streams.
** Solving problems with DASH and not consistient DolbyDigital audio tracks for multiple languages.
** Prevent displaying wrong text tracks in Safari browser on some older iPad devices.
** Performance improvement for quicker video zapping - switching from one content to another (via JavaScript API).

= 1.1.30 =

* Upgrading default player to v2.14.417 (bug fixes)
** Solving problem with unintended player focus (scroll to player) on page load.

= 1.1.29 =

* Upgrading default player to v2.14.415 (bug fixes)
** Solving problem with sometimes showing keyboard on mobile devices after clicking player.
** Improving stability on Safari browser.
** Improving UI for live streams with variable DVR window (for example recording live event from begining).
** Further UI improvements for small screens.

= 1.1.28 =

* Wordpress plugin security issues fixes.
* Upgrading default player to v2.14.384 (general bug fixes and improvements)
** Improvement: UI improvement for mobile devices (additional seek buttons, multiple tap for seek forward/backward support).
** Bug fix: Solving UI problems for mobile devices with very small screens.

= 1.1.27 =

* Upgrading default player to v2.14.287 (general bug fixes and improvements)
** Improvement: Smaller size of player file.
** Improvement: Better sking behaviour on various devices.
** Bug fix: Solving UI problems for mobile devices.
** Bug fix: Playback stability improvement.

= 1.1.26 =

* Correcting Bradmax player JS detection for newest builds from https://bradmax.com/client/panel/ .

= 1.1.25 =

* Upgrading default player to v2.14.249 (general bug fixes)
** Bug fix: Solving problems with fullscreen on iPhone.
** Bug fix: Solving problems ads playback on iOS.
** Bug fix: Solving problem with glitches on video on some Android devices.
* Adding possibility to disable Bradmax Analytics via wordpress short code parameter.

= 1.1.24 =

* Upgrading default player to v2.14.246 (general bug fixes)
** Bug fix: Solving problems with missing buffering event for DASH when seeking live stream & DVR on pause.
** Bug fix: Solving problems with new format of video google ads url (lack of format extension) - incorrectly detected as not supported.
** Bug fix: Solving problems with displaying subtitles on iOS/MacOS&Safari with horisontal video on vertical screen.
** Bug fix: Returning seekable time in DVR info for MPEG-DASH instead of theoretical available time for seeking.
** Bug fix: Solving problem with pre-playback seeking for html5 and simple video files.
** Bug fix: Solving problem with incorrectly triggering error on DRM issue.
** Bug fix: Solving problems with incorrect error on network connection, when there should be load error.
** Bug fix: Solving problem with autoplaying next media, when playback allready successfully started on iOS devices.
** Bug fix: Solving problems with Safari and very short DVR window for HLS.
** Bug fix: Solving problem with sometimes playback freezing on video discontinuity on DASH on LG SmartTVs.
** Bug fix: Solving problems with Safari on iOS and resuming player after device sleep.
** Bug fix: Solving problems with running video in fullscreen on latest Safari for iOS 16.5.
** Bug fix: Solving problems with pre-playback-seeking for HLS on Chrome/FF browsers.
** Bug fix: Solving problems with flickering parts of video on some Android devices after seeking.

= 1.1.23 =

* Upgrading default player to v2.14.160 (general bug fixes)
** Bug fix: Solving problem with HLS playback on Android devices after Chrome browser changes.
** Bug fix: Solving problem with progress bar near end of video on HLS for short VOD.

= 1.1.22 =

* Upgrading default player to v2.14.133 (general bug fixes)
** Bug fix: Solving problem with MPEG-DASH initialization.
** Bug fix: Solving problem with unmuting video before staring playback.
** Bug fix: Solving problem with displaing long audio and subtitles list on small screens.
** Bug fix: Solving problem with missing loader during buffering MPEG-DASH on some devices.

= 1.1.21 =

* Upgrading default player to v2.14.95 (general bug fixes)
** Bug fix: Solving playback problems on iOS/iPad devices.
** Bug fix: Solving problem with playback on Safari browser after recent browser update.
** Bug fix: Improving MPEG-DASH playback stability for live streams (problem on some older devices).
** Bug fix: Solving problem with seeking to live edge on live streaming HLS.

= 1.1.20 =

* Upgrading default player to v2.14.40 (general bug fixes) and time markers / chapters support.

= 1.1.19 =

* Upgrading default player to v2.14.14 (general bug fixes).

= 1.1.18 =

* Solving problems with tracking media_id parameter.

= 1.1.17 =

* Upgrading default player to v2.12.3 (general fixes, live streams support improvements, Picture-In-Picture/PIP support).
* Picture-In-Picture support for short codes (requires at last player v2.12.0) with pip="true".
* Adding support for live stream short codes: live_low_latency_mode, live_end_date, live_thank_you_image_url, live_waiting_for_transmission_image_url. 
* Adding support for midroll_X_vast_url, midroll_X_vast_time_offset, vast short codes.

= 1.1.16 =

* Adding support for postroll_vast_url short code.
* Minor corrections for setting DRM params with short codes.

= 1.1.15 =

* Supporting additional video source URLs in short codes (url_2, url_3, url_4) - for providing alternative stream formats for same video material. Player will choose automatically best format for device.

= 1.1.14 =

* Adding DRM params support for player with enabled DRM support.

= 1.1.13 =

* Solving problems with escaped query params for URLs used in short code.

= 1.1.12 =

* Upgrading default player to v2.10.6 (General player fixes and stability improvements.).

= 1.1.11 =

* Upgrading default player to v2.10.0 (Update for better support MPEG-DASH an MS Smooth Streaming. General player fixes and stability improvements.).

= 1.1.10 =

* Solving problems with player load, when some JS loader library is used on page.

= 1.1.9 =

* Upgrading default player to v2.8.12 (General player fixes and stability improvements. Improved handling for network issues.).

= 1.1.8 =

* Upgrading default player to v2.7.14 (HLS decoder update, UI fixes for MS Edge, MS Explorer browsers and for small screens on mobile devices).

= 1.1.7 =

* Upgrading default player to v2.7.0 (HLS decoder update, better autoplay behaviour, when autoplay blocked by browser).

= 1.1.6 =

* Support to "mute" video with video short code. 
* Upgrading default player to v2.6.1 (new better HLS decoder; possibility to "mute" video by configuration).

= 1.1.5 =

* Solving conflict between default bradmax player and Youtube embed script (upgrading player to v2.5.12).

= 1.1.4 =

* Plugin readme.txt formatting correction.

= 1.1.3 =

* Upgrading default JavaScript player file from version 2.5.5 to 2.5.9 (bugfixes and better HLS and MPEG-DASH live streaming support).
* Implementing Google Analytics video statistics by video shortcode option.

= 1.1.2 =

* Correcting subtitles documentation in readme.txt file.

= 1.1.1 =

* Upgrading default JavaScript player file from version 2.4.11 to 2.5.5 (bugfixes and new features).
** SRT VTT subtitles files support for player.
** Better HLS live stream support.
** Solving problems with HLS playback on Android 6.0.

= 1.0.2 =

* Upgrading default JavaScript player file from version 2.4.2 to 2.4.11 (bugfixes and better support for HLS).

= 1.0.1 =

* First version of WordPress plugin.
