/**
 * Bradmax Player block editor UI.
 *
 * Written against the globals WordPress already provides (wp.element,
 * wp.components, wp.blockEditor), so the file ships as-is with no build step.
 * The block is dynamic: save() returns null and PHP renders the player, which
 * means the shortcode handler stays the single source of markup.
 */
(function (blocks, element, components, blockEditor, i18n) {
	'use strict';

	var el = element.createElement;
	var Fragment = element.Fragment;
	var __ = i18n.__;
	var registerBlockType = blocks.registerBlockType;
	var InspectorControls = blockEditor.InspectorControls;
	var useBlockProps = blockEditor.useBlockProps;
	var PanelBody = components.PanelBody;
	var TextControl = components.TextControl;
	var TextareaControl = components.TextareaControl;
	var ToggleControl = components.ToggleControl;
	var SelectControl = components.SelectControl;
	var Placeholder = components.Placeholder;

	var ASPECT_RATIOS = [
		{ label: '16:9 ' + __('(widescreen)', 'bradmax-player'), value: '16:9' },
		{ label: '4:3 ' + __('(classic TV)', 'bradmax-player'), value: '4:3' },
		{ label: '21:9 ' + __('(cinema)', 'bradmax-player'), value: '21:9' },
		{ label: '1:1 ' + __('(square)', 'bradmax-player'), value: '1:1' },
		{ label: '9:16 ' + __('(vertical video)', 'bradmax-player'), value: '9:16' },
		{ label: __('Custom ratio', 'bradmax-player'), value: 'custom' },
	];

	// Same rule as Bradmax_Player_Plugin::parse_aspect_ratio(): padding is the
	// height as a percentage of the width, and anything unusable is 16:9.
	function aspectRatioPadding(ratio) {
		var value = (ratio || '').trim();
		if (value === 'custom') {
			return 56.25;
		}
		var match = value.match(/^([0-9]+(?:\.[0-9]+)?)\s*[:\/x]\s*([0-9]+(?:\.[0-9]+)?)$/i);
		if (match) {
			var width = parseFloat(match[1]);
			var height = parseFloat(match[2]);
			if (width > 0 && height > 0) {
				var padding = (height / width) * 100;
				if (padding >= 10 && padding <= 300) {
					return Math.round(padding * 10000) / 10000;
				}
			}
		}
		if (/^[0-9]+(?:\.[0-9]+)?$/.test(value)) {
			var percent = parseFloat(value);
			if (percent >= 10 && percent <= 300) {
				return percent;
			}
		}
		return 56.25;
	}

	function previewStyle(poster, aspectRatio) {
		var style = {
			position: 'relative',
			width: '100%',
			paddingBottom: aspectRatioPadding(aspectRatio) + '%',
			background: '#111',
			borderRadius: '4px',
			overflow: 'hidden',
			color: '#fff',
		};
		if (poster) {
			style.backgroundImage = 'url("' + poster.replace(/"/g, '%22') + '")';
			style.backgroundSize = 'cover';
			style.backgroundPosition = 'center';
		}
		return style;
	}

	function Edit(props) {
		var attributes = props.attributes;
		var setAttributes = props.setAttributes;
		var blockProps = useBlockProps();

		var inspector = el(
			InspectorControls,
			null,
			el(
				PanelBody,
				{ title: __('Video', 'bradmax-player'), initialOpen: true },
				el(TextControl, {
					label: __('Stream URL', 'bradmax-player'),
					help: __('HLS, MPEG-DASH, Smooth Streaming or a progressive MP4/WebM file.', 'bradmax-player'),
					value: attributes.url || '',
					onChange: function (value) {
						setAttributes({ url: value });
					},
				}),
				el(TextControl, {
					label: __('Alternative source 2', 'bradmax-player'),
					value: attributes.url_2 || '',
					onChange: function (value) {
						setAttributes({ url_2: value });
					},
				}),
				el(TextControl, {
					label: __('Alternative source 3', 'bradmax-player'),
					value: attributes.url_3 || '',
					onChange: function (value) {
						setAttributes({ url_3: value });
					},
				}),
				el(TextControl, {
					label: __('Alternative source 4', 'bradmax-player'),
					value: attributes.url_4 || '',
					onChange: function (value) {
						setAttributes({ url_4: value });
					},
				}),
				el(TextControl, {
					label: __('Poster image URL', 'bradmax-player'),
					value: attributes.poster || '',
					onChange: function (value) {
						setAttributes({ poster: value });
					},
				}),
				el(TextControl, {
					label: __('Duration in seconds', 'bradmax-player'),
					help: __('Optional. Shown before playback starts.', 'bradmax-player'),
					value: attributes.duration || '',
					onChange: function (value) {
						setAttributes({ duration: value });
					},
				}),
				el(SelectControl, {
					label: __('Aspect ratio', 'bradmax-player'),
					help: __('Shape of the player box. Use a vertical ratio for phone video.', 'bradmax-player'),
					value: attributes.aspectRatio || '16:9',
					options: ASPECT_RATIOS,
					onChange: function (value) {
						setAttributes({ aspectRatio: value });
					},
				}),
				attributes.aspectRatio === 'custom'
					? el(TextControl, {
							label: __('Custom aspect ratio', 'bradmax-player'),
							help: __('Width:height, for example 2.39:1. A bare number is read as the height percentage of the width.', 'bradmax-player'),
							value: attributes.customAspectRatio || '',
							onChange: function (value) {
								setAttributes({ customAspectRatio: value });
							},
						})
					: null
			),
			el(
				PanelBody,
				{ title: __('Playback', 'bradmax-player'), initialOpen: false },
				el(ToggleControl, {
					label: __('Autoplay', 'bradmax-player'),
					help: __('Muted autoplay only; mobile browsers require a tap. Leave untouched to use the player default from the Bradmax panel.', 'bradmax-player'),
					checked: !!attributes.autoplay,
					onChange: function (value) {
						setAttributes({ autoplay: value });
					},
				}),
				el(ToggleControl, {
					label: __('Start muted', 'bradmax-player'),
					checked: !!attributes.mute,
					onChange: function (value) {
						setAttributes({ mute: value });
					},
				}),
				el(ToggleControl, {
					label: __('Picture-in-Picture button', 'bradmax-player'),
					checked: !!attributes.pip,
					onChange: function (value) {
						setAttributes({ pip: value });
					},
				}),
				el(TextControl, {
					label: __('Live stream end time', 'bradmax-player'),
					help: __('ISO 8601 date, empty otherwise.', 'bradmax-player'),
					value: attributes.live_end_date || '',
					onChange: function (value) {
						setAttributes({ live_end_date: value });
					},
				})
			),
			el(
				PanelBody,
				{ title: __('Analytics and privacy'), initialOpen: false },
				el(ToggleControl, {
					label: __('Disable Bradmax Analytics for this player', 'bradmax-player'),
					checked: !!attributes.ba_off,
					onChange: function (value) {
						setAttributes({ ba_off: value });
					},
				}),
				el(ToggleControl, {
					label: __('Require visitor consent before analytics', 'bradmax-player'),
					checked: !!attributes.ba_gdpr_req,
					onChange: function (value) {
						setAttributes({ ba_gdpr_req: value });
					},
				})
			)
		);

		var preview = attributes.url
			? el(
					'div',
					{ style: previewStyle(attributes.poster, attributes.aspectRatio) },
					el(
						'div',
						{
							style: {
								position: 'absolute',
								inset: '0',
								display: 'flex',
								alignItems: 'center',
								justifyContent: 'center',
								textAlign: 'center',
								padding: '1rem',
								background: attributes.poster ? 'rgba(0,0,0,0.35)' : 'transparent',
							},
						},
						el(
							'span',
							{ style: { fontSize: '12px', lineHeight: '1.5', wordBreak: 'break-all' } },
							__('Bradmax Player', 'bradmax-player') + ': ' + attributes.url
						)
					)
				)
			: el(Placeholder, {
					icon: 'video-alt3',
					label: __('Bradmax Player', 'bradmax-player'),
					instructions: __('Paste a stream URL in the block settings to embed the player.', 'bradmax-player'),
				});

		return el(Fragment, null, inspector, el('div', blockProps, preview));
	}

	registerBlockType('bradmax/video', {
		apiVersion: 2,
		title: __('Bradmax Player', 'bradmax-player'),
		description: __('Embed an HLS, MPEG-DASH, Smooth Streaming or MP4 video with the Bradmax player.', 'bradmax-player'),
		category: 'media',
		icon: 'video-alt3',
		keywords: [
			__('video', 'bradmax-player'),
			__('hls', 'bradmax-player'),
			__('m3u8', 'bradmax-player'),
			__('stream', 'bradmax-player'),
		],
		supports: { html: false },
		attributes: {
			url: { type: 'string', default: '' },
			url_2: { type: 'string', default: '' },
			url_3: { type: 'string', default: '' },
			url_4: { type: 'string', default: '' },
			poster: { type: 'string', default: '' },
			duration: { type: 'string', default: '' },
			media_id: { type: 'string', default: '' },
			subtitles: { type: 'string', default: '' },
			live_end_date: { type: 'string', default: '' },
			aspectRatio: { type: 'string', default: '16:9' },
			customAspectRatio: { type: 'string', default: '' },
			autoplay: { type: 'boolean' },
			mute: { type: 'boolean' },
			pip: { type: 'boolean' },
			ba_off: { type: 'boolean' },
			ba_gdpr_req: { type: 'boolean' },
		},
		edit: Edit,
		save: function () {
			return null;
		},
		transforms: {
			from: [
				{
					type: 'shortcode',
					tag: 'bradmax_video',
					attributes: {
						url: {
							type: 'string',
							shortcode: function (attributes) {
								return attributes.named.url;
							},
						},
						url_2: {
							type: 'string',
							shortcode: function (attributes) {
								return attributes.named.url_2;
							},
						},
						url_3: {
							type: 'string',
							shortcode: function (attributes) {
								return attributes.named.url_3;
							},
						},
						url_4: {
							type: 'string',
							shortcode: function (attributes) {
								return attributes.named.url_4;
							},
						},
						poster: {
							type: 'string',
							shortcode: function (attributes) {
								return attributes.named.poster;
							},
						},
						duration: {
							type: 'string',
							shortcode: function (attributes) {
								return attributes.named.duration;
							},
						},
						aspectRatio: {
							type: 'string',
							shortcode: function (attributes) {
								return attributes.named.aspect_ratio;
							},
						},
						media_id: {
							type: 'string',
							shortcode: function (attributes) {
								return attributes.named.media_id;
							},
						},
						autoplay: {
							type: 'boolean',
							shortcode: function (attributes) {
								return attributes.named.autoplay === 'true';
							},
						},
						mute: {
							type: 'boolean',
							shortcode: function (attributes) {
								return attributes.named.mute === 'true';
							},
						},
					},
				},
			],
		},
	});
})(window.wp.blocks, window.wp.element, window.wp.components, window.wp.blockEditor, window.wp.i18n);
