/* Enhance the native form. Search only changes visibility, never the listing. */
(function () {
	'use strict';
	const form = document.getElementById('gp-listing-form');
	const labels = window.gigpressListing;
	if (!form || !labels || !window.fetch || !window.AbortController || !window.ajaxurl) return;
	const byId = name => document.getElementById('gp-listing-' + name);
	const summary = byId('summary');
	const note = byId('note');
	const sample = byId('sample');
	const output = byId('output');
	const code = byId('shortcode');
	const copy = byId('copy');
	const status = byId('copied');
	const retry = byId('retry');
	const reviewed = byId('reviewed');
	const saveButtons = document.querySelectorAll('.gp-listing-presets button[value="save"], .gp-listing-presets button[value="update"]');
	let revision = 0;
	let pending;
	let timer;

	function enhanceGroup(group) {
		const search = group.querySelector('input[type="search"]');
		const options = Array.from(group.querySelectorAll('input[type="checkbox"]'));
		const selected = group.querySelector('.gp-listing-selected');
		const none = group.querySelector('.gp-listing-none');
		const fold = text => text.normalize('NFD').replace(/[\u0300-\u036f]/g, '').toLocaleLowerCase();
		function filter() {
			const term = fold(search.value.trim());
			let matches = 0;
			for (const box of options) {
				const label = box.closest('label');
				label.hidden = !fold(label.textContent).includes(term);
				if (!label.hidden) matches++;
			}
			none.hidden = matches !== 0;
		}
		function showChoices() {
			selected.replaceChildren();
			for (const box of options.filter(item => item.checked)) {
				const name = box.closest('label').textContent.trim();
				const remove = document.createElement('button');
				remove.type = 'button';
				remove.className = 'gp-listing-remove';
				remove.textContent = name + ' ×';
				remove.setAttribute('aria-label', labels.remove.replace('%s', () => name));
				remove.addEventListener('click', () => {
					const index = Array.from(selected.children).indexOf(remove);
					box.checked = false;
					box.dispatchEvent(new Event('change', { bubbles: true }));
					(selected.children[index] || selected.lastElementChild || search).focus();
				});
				selected.append(remove);
			}
			if (!selected.children.length) selected.textContent = selected.dataset.all;
		}
		search.addEventListener('input', filter);
		group.addEventListener('change', event => {
			if (event.target.type === 'checkbox') showChoices();
		});
		filter();
		showChoices();
	}

	function showOptions() {
		const grouped = byId('group_artists').value === 'yes';
		byId('per-artist').hidden = !grouped;
		byId('total').hidden = grouped;
		form.querySelector('[data-option="artist_order"]').hidden = !grouped;
		const enabled = form.querySelector('.gp-listing-choices :checked');
		const date = form.querySelector('.gp-listing-choices [value="date"]').checked;
		byId('key').hidden = !enabled;
		const menu = byId('show_menu');
		const off = menu.querySelector('[value="off"]');
		off.hidden = date;
		if (date && menu.value === 'off') {
			menu.value = 'monthly';
			menu.dataset.defaulted = 'yes';
		} else if (!date && menu.dataset.defaulted) {
			menu.value = 'off';
			delete menu.dataset.defaulted;
		}
		form.querySelector('[data-option="show_menu"]').hidden = !!enabled && !date;
		for (const name of ['menu_sort', 'show_menu_count', 'menu_title']) {
			form.querySelector('[data-option="' + name + '"]').hidden = enabled ? !date : menu.value === 'off';
		}
	}

	function showSample(rows) {
		const list = document.createDocumentFragment();
		for (const row of rows) {
			const item = document.createElement('li');
			item.dataset.showId = row.id;
			for (const key of ['artist', 'status', 'date', 'venue']) {
				if (key === 'status' && !row.status) continue;
				const part = document.createElement(key === 'artist' ? 'strong' : 'span');
				if (key === 'status') part.className = 'gp-listing-badge';
				part.textContent = row[key];
				item.append(part);
			}
			list.append(item);
		}
		sample.replaceChildren(list);
	}

	function fail(message) {
		note.textContent = message || labels.failed;
		retry.hidden = false;
	}

	function allowSave(token) {
		reviewed.value = token;
		saveButtons.forEach(button => { button.disabled = !token; });
	}

	async function request(current) {
		const controller = new AbortController();
		pending = controller;
		const timeout = setTimeout(() => controller.abort(), 15000);
		try {
			const body = new URLSearchParams(new FormData(form));
			body.set('action', 'gigpress_listing_preview');
			const response = await fetch(window.ajaxurl, { method: 'POST', body, signal: controller.signal });
			const result = await response.json();
			if (revision !== current) return;
			const data = result && result.data;
			if (!response.ok || result.success !== true || !data || !Array.isArray(data.sample)
				|| !data.summary || !data.shortcode || !data.reviewed) {
				fail(data && data.message);
				return;
			}
			showSample(data.sample);
			summary.textContent = data.summary;
			note.textContent = data.note;
			code.value = data.shortcode;
			output.hidden = false;
			copy.disabled = false;
			allowSave(data.reviewed);
		} catch (error) {
			if (revision === current) fail();
		} finally {
			clearTimeout(timeout);
			if (revision === current) pending = null;
		}
	}

	// Invalidate synchronously, including manual copy, even while typing or awaiting a reply.
	function refresh(delay) {
		const current = ++revision;
		clearTimeout(timer);
		if (pending) pending.abort();
		output.hidden = true;
		copy.disabled = true;
		allowSave('');
		code.value = status.textContent = summary.textContent = '';
		sample.replaceChildren();
		note.textContent = labels.updating;
		retry.hidden = true;
		showOptions();
		timer = setTimeout(() => request(current), delay);
	}

	copy.addEventListener('click', async () => {
		if (copy.disabled || !code.value || output.hidden) return;
		const current = revision;
		copy.disabled = true;
		status.textContent = '';
		try {
			await navigator.clipboard.writeText(code.value);
			if (revision === current) status.textContent = labels.copied;
		} catch (error) {
			if (revision !== current) return;
			code.focus();
			code.select();
			status.textContent = labels.manual;
		} finally {
			if (revision === current) copy.disabled = false;
		}
	});

	form.querySelectorAll('.gp-listing-filter').forEach(enhanceGroup);
	form.addEventListener('input', event => {
		if (event.target.type === 'text') refresh(200);
	});
	form.addEventListener('change', event => {
		if (event.target.matches('select, input[type="checkbox"]')) refresh(0);
	});
	form.addEventListener('submit', event => {
		if (event.submitter && event.submitter.name === 'gp_listing_preset_action') return;
		event.preventDefault();
		refresh(0);
	});
	window.addEventListener('pageshow', event => {
		if (event.persisted) refresh(0);
	});
	form.querySelector('.gp-listing-find').hidden = true;
	form.querySelector('.gp-listing-native').hidden = true;
	copy.hidden = false;
	showOptions();
}());
