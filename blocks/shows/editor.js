(function (wp) {
	'use strict';
	const { createElement: el, Fragment } = wp.element;
	const { InspectorControls, useBlockProps } = wp.blockEditor;
	const { PanelBody, SelectControl } = wp.components;
	const { __ } = wp.i18n;

	function Edit({ attributes, setAttributes }) {
		const listing = attributes.listing || {};
		const options = [
			{ value: 'upcoming', label: __('Upcoming', 'gigpress') },
			{ value: 'past', label: __('Past', 'gigpress') },
			{ value: 'today', label: __('Today', 'gigpress') },
			{ value: 'all', label: __('All dates', 'gigpress') }
		];
		const scope = listing.scope || 'upcoming';
		return el(Fragment, null,
			el(InspectorControls, null, el(PanelBody, { title: __('Display', 'gigpress') },
				el(SelectControl, {
					label: __('Scope', 'gigpress'), value: scope, options,
					onChange: value => setAttributes({ listing: { ...listing, scope: value } }),
					__next40pxDefaultSize: true, __nextHasNoMarginBottom: true
				}))),
			el('div', useBlockProps(), __('GigPress Shows', 'gigpress'), ' · ',
				options.find(option => option.value === scope)?.label));
	}

	wp.blocks.registerBlockType('gigpress/shows', { edit: Edit, save: () => null });
})(window.wp);
