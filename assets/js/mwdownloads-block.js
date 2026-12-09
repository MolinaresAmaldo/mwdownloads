(function (wp) {
	'use strict';

	if (!wp || !wp.blocks || !wp.element || !wp.blockEditor || !wp.components) {
		return;
	}

	var registerBlockType = wp.blocks.registerBlockType;
	var el = wp.element.createElement;
	var Fragment = wp.element.Fragment;
	var InspectorControls = wp.blockEditor.InspectorControls;
	var useBlockProps = wp.blockEditor.useBlockProps;
	var PanelBody = wp.components.PanelBody;
	var TextControl = wp.components.TextControl;
	var RangeControl = wp.components.RangeControl;
	var ToggleControl = wp.components.ToggleControl;
	var ServerSideRender = wp.serverSideRender;
	var labels = window.mwdBlock || {};

	registerBlockType('mwdownloads/search', {
		title: labels.title || 'MWDownloads Search',
		description: labels.description || 'Display a modern AJAX search box for certificates and downloadable files.',
		icon: 'download',
		category: 'widgets',
		keywords: ['download', 'certificate', 'search', 'mwdownloads'],
		supports: {
			html: false,
			align: ['wide', 'full']
		},
		edit: function (props) {
			var attrs = props.attributes;
			var setAttributes = props.setAttributes;
			var blockProps = useBlockProps();

			return el(
				Fragment,
				null,
				el(
					InspectorControls,
					null,
					el(
						PanelBody,
						{ title: labels.settingsTitle || 'Search Settings', initialOpen: true },
						el(TextControl, {
							label: labels.headingLabel || 'Heading',
							value: attrs.title || '',
							placeholder: labels.headingPlaceholder || 'Search Downloads',
							onChange: function (val) {
								setAttributes({ title: val });
							}
						}),
						el(TextControl, {
							label: labels.subtitleLabel || 'Subtitle',
							value: attrs.subtitle || '',
							placeholder: labels.subtitlePlaceholder || 'Enter a name, ID number, or keyword...',
							onChange: function (val) {
								setAttributes({ subtitle: val });
							}
						}),
						el(TextControl, {
							label: labels.placeholderLabel || 'Input Placeholder',
							value: attrs.placeholder || '',
							placeholder: labels.placeholderExample || 'Search by name, ID or title...',
							onChange: function (val) {
								setAttributes({ placeholder: val });
							}
						}),
						el(TextControl, {
							label: labels.buttonLabel || 'Button Label',
							value: attrs.buttonText || '',
							placeholder: labels.buttonPlaceholder || 'Search',
							onChange: function (val) {
								setAttributes({ buttonText: val });
							}
						}),
						el(RangeControl, {
							label: labels.perPageLabel || 'Results per page',
							value: attrs.perPage || 10,
							min: 1,
							max: 50,
							onChange: function (val) {
								setAttributes({ perPage: val });
							}
						}),
						el(ToggleControl, {
							label: labels.showCategoriesLabel || 'Show category filter',
							checked: attrs.showCategories !== false,
							onChange: function (val) {
								setAttributes({ showCategories: val });
							}
						}),
						el(ToggleControl, {
							label: labels.showInitialLabel || 'Show files before searching',
							help: labels.showInitialHelp || 'Keep off to protect personal certificates until a visitor searches.',
							checked: Boolean(attrs.showInitial),
							onChange: function (val) {
								setAttributes({ showInitial: val });
							}
						}),
						el(TextControl, {
							label: labels.categoryLabel || 'Limit to Category (slug or ID)',
							value: attrs.category || '',
							onChange: function (val) {
								setAttributes({ category: val });
							}
						})
					)
				),
				el(
					'div',
					blockProps,
					ServerSideRender
						? el(ServerSideRender, {
							block: 'mwdownloads/search',
							attributes: attrs
						})
						: el('p', null, labels.fallbackText || 'MWDownloads Search Block')
				)
			);
		},
		save: function () {
			return null;
		}
	});

	registerBlockType('mwdownloads/verify', {
		title: labels.verifyTitle || 'MWDownloads Verify Certificate',
		description: labels.verifyDescription || 'Allow visitors to verify the authenticity of a certificate by its unique code.',
		icon: 'yes-alt',
		category: 'widgets',
		keywords: ['verify', 'certificate', 'code', 'mwdownloads'],
		supports: {
			html: false,
			align: ['wide', 'full']
		},
		edit: function (props) {
			var attrs = props.attributes;
			var setAttributes = props.setAttributes;
			var blockProps = useBlockProps();

			return el(
				Fragment,
				null,
				el(
					InspectorControls,
					null,
					el(
						PanelBody,
						{ title: labels.settingsTitle || 'Search Settings', initialOpen: true },
						el(TextControl, {
							label: labels.headingLabel || 'Heading',
							value: attrs.title || '',
							placeholder: labels.verifyHeadingDef || 'Verify Certificate',
							onChange: function (val) {
								setAttributes({ title: val });
							}
						}),
						el(TextControl, {
							label: labels.subtitleLabel || 'Subtitle',
							value: attrs.subtitle || '',
							placeholder: labels.verifySubtitleDef || 'Enter the verification code printed on the certificate.',
							onChange: function (val) {
								setAttributes({ subtitle: val });
							}
						}),
						el(TextControl, {
							label: labels.placeholderLabel || 'Input Placeholder',
							value: attrs.placeholder || '',
							placeholder: labels.verifyPlaceholder || 'e.g. MWD-2026-A1B2C3',
							onChange: function (val) {
								setAttributes({ placeholder: val });
							}
						}),
						el(TextControl, {
							label: labels.buttonLabel || 'Button Label',
							value: attrs.buttonText || '',
							placeholder: labels.verifyButtonDef || 'Verify',
							onChange: function (val) {
								setAttributes({ buttonText: val });
							}
						})
					)
				),
				el(
					'div',
					blockProps,
					ServerSideRender
						? el(ServerSideRender, {
							block: 'mwdownloads/verify',
							attributes: attrs
						})
						: el('p', null, labels.verifyFallbackText || 'MWDownloads Verification Block')
				)
			);
		},
		save: function () {
			return null;
		}
	});
})(window.wp);
