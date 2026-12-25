(function (wp, config) {
	'use strict';
	const { createElement: el, Fragment, useEffect, useRef, useState } = wp.element;
	const { InspectorControls, useBlockProps } = wp.blockEditor;
	const { Button, ComboboxControl, Icon, PanelBody, SelectControl, Spinner, TextControl, ToggleControl } = wp.components;
	const { __, _n, sprintf } = wp.i18n;
	const sizing = { __next40pxDefaultSize: true, __nextHasNoMarginBottom: true };
	const groups = {
		artist: __('Search artists', 'gigpress'),
		tour: __('Search tours', 'gigpress'),
		venue: __('Search venues', 'gigpress')
	};

	const visitorFields = {
		artist: __('Artist', 'gigpress'),
		tour: __('Tour', 'gigpress'),
		venue: __('Venue', 'gigpress'),
		date: __('Date', 'gigpress')
	};
	// Keep the stored key when a block moves or reopens. Only a new copy needs a new key.
	const filterOwners = new Map();
	const filterId = clientId => 'shows-' + clientId.replace(/-/g, '').slice(0, 12);

	// Match each result to the complete request, including retries. Never display old preview rows.
	function useListingRequest(postId, operation, data) {
		const [attempt, setAttempt] = useState(0);
		const [result, setResult] = useState(null);
		const path = '/gigpress/v1/posts/' + postId + '/shows/' + operation;
		const body = JSON.stringify(data);
		const key = path + ':' + attempt + ':' + body;
		useEffect(() => {
			if (!postId) return;
			const controller = new AbortController();
			const { signal } = controller;
			const timer = setTimeout(async () => {
				try {
					const value = await wp.apiFetch({ path, method: 'POST', data: JSON.parse(body), signal });
					if (!signal.aborted) setResult({ key, value });
				} catch (error) {
					if (!signal.aborted) setResult({ key, error: error || {} });
				}
			}, 250);
			return () => {
				clearTimeout(timer);
				controller.abort();
			};
		}, [postId, key, path, body]);
		const current = result?.key === key ? result : null;
		return {
			value: current?.value, error: current?.error, loading: !current && !!postId,
			retry: () => setAttempt(n => n + 1)
		};
	}

	function NamePicker({ postId, group, listing, update }) {
		const [search, setSearch] = useState('');
		const picker = useRef(null);
		const ids = (Array.isArray(listing[group]) ? listing[group] : String(listing[group] ?? '').split(','))
			.map(String).filter(Boolean);
		const { loading, error, value, retry } = useListingRequest(postId, group, { search, selected: ids });
		const [labels, setLabels] = useState({});
		useEffect(() => {
			if (value) setLabels(Object.fromEntries(value.selected.map(item => [item.value, item.label])));
		}, [value]);
		const full = ids.length >= config.maxItems;
		const options = (value?.options || []).filter(item => !ids.includes(item.value));
		function add(id) {
			if (!id || full || ids.includes(id)) return;
			const option = options.find(item => item.value === id);
			if (!option) return;
			setLabels(previous => ({ ...previous, [id]: option.label }));
			update(group, [...ids, id]);
			setSearch('');
			if (ids.length + 1 === config.maxItems) {
				// The input is about to be disabled. Keep keyboard focus on the new selection.
				requestAnimationFrame(() => picker.current?.querySelector('li:last-child .gp-shows-remove')?.focus());
			}
		}
		function remove(id) {
			const next = ids.filter(value => value !== id);
			update(group, next.length ? next : undefined);
			// Removing a chip also removes the focused button. Restore focus in this group.
			requestAnimationFrame(() => picker.current?.querySelector('input')?.focus());
		}
		return el('div', { className: 'gp-shows-picker', ref: picker },
			// ComboboxControl does not forward disabled to its input on either supported line.
			el('fieldset', { disabled: full || !postId, className: 'gp-shows-search' },
				el(ComboboxControl, {
					...sizing, label: groups[group], options: full ? [] : options, value: null, allowReset: false,
					onFilterValueChange: setSearch, onChange: add, isLoading: loading
				})),
			full && el('p', { className: 'gp-shows-help', role: 'status' },
				__('Remove a selection to add another.', 'gigpress')),
			value?.more && !full && el('p', { className: 'gp-shows-help' },
				__('Type more of the name to narrow the results.', 'gigpress')),
			error && el('div', { role: 'alert' }, __('Could not load names.', 'gigpress'), ' ',
				el(Button, { variant: 'link', onClick: retry }, __('Retry search', 'gigpress'))),
			ids.length > 0 && el('ul', { className: 'gp-shows-selected' }, ids.map(id => {
				const label = labels[id] || (loading || error ? '#' + id : sprintf(__('Unavailable (#%s)', 'gigpress'), id));
				return el('li', { key: id }, el(Button, {
					className: 'gp-shows-remove', 'aria-label': sprintf(__('Remove %s', 'gigpress'), label),
					onClick: () => remove(id)
				}, label, el(Icon, { icon: 'no-alt' })));
			})));
	}

	function Sidebar({ postId, listing, update }) {
		const settings = { ...config.defaults, ...listing };
		const grouped = settings.group_artists === 'yes';
		const fields = String(settings.visitor_filters || '').split(',').filter(Boolean);
		const hasDate = fields.includes('date');
		if (hasDate && settings.show_menu === 'off') settings.show_menu = 'monthly';
		function toggleFilter(key, checked) {
			const chosen = Object.keys(visitorFields).filter(field => field === key ? checked : fields.includes(field));
			update('visitor_filters', chosen.join(','));
		}
		const panel = (title, open, ...children) => el(PanelBody, {
			title, initialOpen: open, className: 'gp-shows-panel'
		}, el('div', { className: 'gp-shows-controls' }, ...children));
		const select = (name, label) => el(SelectControl, {
			...sizing, label, value: settings[name], onChange: value => update(name, value),
			options: Object.entries(config.choices[name])
				.filter(([value]) => name !== 'show_menu' || !hasDate || value !== 'off')
				.map(([value, label]) => ({ value, label }))
		});
		return el(InspectorControls, null,
			panel(__('Choose shows', 'gigpress'), true,
				el('p', { className: 'gp-shows-help' },
					sprintf(__('Choose up to %d names per group. Leave a group empty to include all.', 'gigpress'), config.maxItems)),
				Object.keys(groups).map(group => el(NamePicker, { key: group, group, postId, listing, update }))),
			panel(__('Display', 'gigpress'), false,
				select('scope', __('Scope', 'gigpress')),
				select('sort', __('Date order', 'gigpress')),
				select('group_artists', __('Grouping', 'gigpress')),
				grouped && select('artist_order', __('Artist order', 'gigpress')),
				el(TextControl, {
					...sizing, label: grouped ? __('Shows per artist', 'gigpress') : __('Total show limit', 'gigpress'),
					value: String(settings.limit), type: 'number', min: 1, step: 1,
					help: __('Leave blank to show all matching dates.', 'gigpress'), onChange: value => update('limit', value)
				})),
			panel(__('Visitor filters', 'gigpress'), false,
				el('p', { className: 'gp-shows-help' },
					__('Visitors can narrow this listing. When enabled, only the filters you check appear. Date uses the menu settings below and defaults to monthly.', 'gigpress')),
				Object.entries(visitorFields).map(([field, label]) => el(ToggleControl, {
					key: field, label, checked: fields.includes(field), __nextHasNoMarginBottom: true,
					onChange: checked => toggleFilter(field, checked)
				}))),
			(!fields.length || hasDate) && panel(__('Date menu', 'gigpress'), false,
				select('show_menu', __('Show date menu', 'gigpress')),
				settings.show_menu !== 'off' && el(Fragment, null,
					el(TextControl, {
						...sizing, label: __('Menu label', 'gigpress'), value: settings.menu_title, maxLength: 100,
						onChange: value => update('menu_title', value)
					}),
					select('menu_sort', __('Menu order', 'gigpress')),
					el(ToggleControl, {
						label: __('Show counts', 'gigpress'), checked: settings.show_menu_count === 'yes',
						__nextHasNoMarginBottom: true, onChange: checked => update('show_menu_count', checked ? 'yes' : 'no')
					}))));
	}

	function Preview({ postId, listing }) {
		const { loading, error, value, retry } = useListingRequest(postId, 'preview', { listing });
		if (!postId) return el('div', { className: 'gp-shows-feedback' },
			__('Open a post or page to preview shows.', 'gigpress'));
		if (loading) return el('div', { className: 'gp-shows-feedback', role: 'status' },
			el(Spinner), __('Loading shows…', 'gigpress'));
		if (error || !value) {
			const message = ['unavailable', 'invalid_limit', 'invalid_title', 'invalid_listing', 'invalid_selection', 'invalid_filter_id'].includes(error?.code)
				? error.message : __('Could not load the preview. Check your connection or reload the editor.', 'gigpress');
			return el('div', { className: 'gp-shows-feedback', role: 'alert' },
				message, el(Button, { variant: 'secondary', onClick: retry }, __('Retry preview', 'gigpress')));
		}
		const { total, displayed, sample } = value;
		const counts = sprintf(_n('%d matching show', '%d matching shows', total, 'gigpress'), total)
			+ ' · ' + sprintf(__('%d displayed', 'gigpress'), displayed);
		return el(Fragment, null,
			el('div', { className: 'gp-shows-feedback gp-shows-meta', role: 'status' }, counts),
			!displayed && el('div', { className: 'gp-shows-feedback' },
				__('No shows match yet. Change your choices or keep this schedule for future shows.', 'gigpress')),
			displayed > 0 && el('ul', { className: 'gp-shows-rows' }, sample.map(row =>
				el('li', { className: 'gp-shows-row', key: row.id, 'data-show-id': row.id },
					el('span', null, row.date),
					el('div', null, el('strong', null, row.artist), el('div', { className: 'gp-shows-meta' }, row.venue)),
					row.status && el('span', { className: 'gp-shows-status' }, row.status)))),
			displayed > sample.length && el('div', { className: 'gp-shows-meta' },
				sprintf(__('First %d shows in listing order', 'gigpress'), sample.length)));
	}

	function Edit({ attributes, setAttributes, clientId }) {
		const postId = wp.data.useSelect(select => select('core/editor')?.getCurrentPostId(), []);
		const listing = attributes.listing || {};
		function update(name, value) {
			const next = { ...listing, [name]: value };
			if (value === undefined || value === config.defaults[name]) delete next[name];
			if (name === 'visitor_filters') {
				if (value) next.filter_id ||= filterId(clientId);
				else delete next.filter_id;
			}
			setAttributes({ listing: Object.keys(next).length ? next : undefined });
		}
		useEffect(() => {
			if (!listing.visitor_filters) return;
			const id = listing.filter_id;
			const owner = filterOwners.get(id);
			if (!id || (owner && owner !== clientId)) {
				update('filter_id', filterId(clientId));
				return;
			}
			filterOwners.set(id, clientId);
			return () => {
				if (filterOwners.get(id) === clientId) filterOwners.delete(id);
			};
		}, [clientId, listing.filter_id, listing.visitor_filters]);
		return el(Fragment, null,
			el(Sidebar, { listing, postId, update }),
			el('div', useBlockProps({ className: 'gp-shows-preview' }),
				el('div', { className: 'gp-shows-heading' },
					el('span', { className: 'gp-shows-title' }, __('GigPress Shows', 'gigpress')),
					el('span', { className: 'gp-shows-meta' }, config.choices.scope[listing.scope || config.defaults.scope])),
				el(Preview, { postId, listing })));
	}

	wp.blocks.registerBlockType('gigpress/shows', { edit: Edit, save: () => null });
})(window.wp, window.gigpressShows);
