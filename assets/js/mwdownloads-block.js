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
	var __ = wp.i18n.__;

	registerBlockType('mwdownloads/search', {
		title: __('MWDownloads Search', 'mwdownloads'),
		description: __('Display a modern AJAX search box for certificates and downloadable files.', 'mwdownloads'),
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
						{ title: __('Search Settings', 'mwdownloads'), initialOpen: true },
						el(TextControl, {
							label: __('Heading', 'mwdownloads'),
							value: attrs.title || '',
							placeholder: __('Search Downloads', 'mwdownloads'),
							onChange: function (val) {
								setAttributes({ title: val });
							}
						}),
						el(TextControl, {
							label: __('Subtitle', 'mwdownloads'),
							value: attrs.subtitle || '',
							placeholder: __('Enter a name, ID number, or keyword...', 'mwdownloads'),
							onChange: function (val) {
								setAttributes({ subtitle: val });
							}
						}),
						el(TextControl, {
							label: __('Input Placeholder', 'mwdownloads'),
							value: attrs.placeholder || '',
							placeholder: __('Search by name, ID or title...', 'mwdownloads'),
							onChange: function (val) {
								setAttributes({ placeholder: val });
							}
						}),
						el(TextControl, {
							label: __('Button Label', 'mwdownloads'),
							value: attrs.buttonText || '',
							placeholder: __('Search', 'mwdownloads'),
							onChange: function (val) {
								setAttributes({ buttonText: val });
							}
						}),
						el(RangeControl, {
							label: __('Results per page', 'mwdownloads'),
							value: attrs.perPage || 10,
							min: 1,
							max: 50,
							onChange: function (val) {
								setAttributes({ perPage: val });
							}
						}),
						el(ToggleControl, {
							label: __('Show category filter', 'mwdownloads'),
							checked: attrs.showCategories !== false,
							onChange: function (val) {
								setAttributes({ showCategories: val });
							}
						}),
						el(ToggleControl, {
							label: __('Show files before searching', 'mwdownloads'),
							help: __('Keep off to protect personal certificates until a visitor searches.', 'mwdownloads'),
							checked: Boolean(attrs.showInitial),
							onChange: function (val) {
								setAttributes({ showInitial: val });
							}
						}),
						el(TextControl, {
							label: __('Limit to Category (slug or ID)', 'mwdownloads'),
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
						: el('p', null, __('MWDownloads Search Block', 'mwdownloads'))
				)
			);
		},
		save: function () {
			return null;
		}
	});
})(window.wp);
