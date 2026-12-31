jQuery(document).ready(function($) {
	$("a.gigpress-links-toggle").click(function() {
		const target = $(this).attr("href").replace(document.location.href,'');
		$(target).fadeToggle("fast");
		$(this).toggleClass("gigpress-link-active");
		$(this).attr('aria-expanded', $(this).hasClass('gigpress-link-active') ? 'true' : 'false');
		return false;
	});
	$("select.gigpress_menu").change(function()
	{
		// Native date forms use their explicit submit button, including without JavaScript.
		if ($(this).closest('form.gigpress-date-filter').length) return;
		try {
			const destination = new URL($(this).val(), document.baseURI);
			if (destination.protocol === 'http:' || destination.protocol === 'https:') window.location = destination.href;
		} catch (error) { /* Leave an invalid legacy destination unchanged. */ }
	});
});

/* Enhance the public fragment only. The browser never calculates ticket eligibility. */
jQuery(function () {
	const selector = '.gigpress-sale[data-sale-id]';
	const sales = Array.from(document.querySelectorAll(selector));
	if (!sales.length) return;

	function localTime(sale, expanded) {
		const next = Number(sale.dataset.next);
		if (!next || !window.Intl) return;
		const button = document.createElement('button');
		button.type = 'button';
		button.className = 'gigpress-local-time';
		button.textContent = sale.dataset.local;
		const clock = document.createElement('time');
		const date = new Date(next * 1000);
		clock.dateTime = date.toISOString();
		clock.textContent = date.toLocaleString(undefined, {
			year: 'numeric', month: 'short', day: 'numeric', hour: 'numeric', minute: '2-digit', timeZoneName: 'short'
		});
		function toggle(show) {
			button.setAttribute('aria-expanded', String(show));
			clock.hidden = !show;
		}
		toggle(expanded);
		button.addEventListener('click', () => toggle(clock.hidden));
		sale.append(' ', button, ' ', clock);
	}

	// Copy only text and the validated ticket anchor, never arbitrary page markup.
	function update(sale, fresh, expanded) {
		const content = document.createDocumentFragment();
		for (const part of fresh.childNodes) {
			if (part.nodeType === Node.TEXT_NODE) content.append(part.textContent);
			else if (part.nodeName === 'A' && part.classList.contains('gigpress-tickets-link')) {
				const url = new URL(part.getAttribute('href'), location.href);
				if (!['https:', 'http:'].includes(url.protocol)) return;
				const link = document.createElement('a');
				link.className = 'gigpress-tickets-link';
				link.href = url.href;
				if (part.target === '_blank') link.target = '_blank';
				link.textContent = part.textContent;
				content.append(link);
			}
		}
		const focused = sale.contains(document.activeElement);
		sale.replaceChildren(content);
		for (const key of ['now', 'refresh', 'next']) sale.dataset[key] = fresh.dataset[key];
		localTime(sale, expanded);
		if (focused) (sale.querySelector('a,button') || sale).focus({preventScroll: true});
	}

	function events(root) {
		return Array.from(root.querySelectorAll('script[type="application/ld+json"]')).filter(script =>
			script.previousSibling?.nodeType === Node.COMMENT_NODE && script.previousSibling.data === 'gigpress-events');
	}

	const deadlines = new Map();
	let timer;
	function schedule(sale) {
		const {now, refresh} = sale.dataset;
		if (Number(refresh) > Number(now)) deadlines.set(sale, Date.now() + (refresh - now) * 1000);
	}
	function arm() {
		clearTimeout(timer);
		if (!deadlines.size) return;
		const delay = Math.min(...deadlines.values()) - Date.now();
		timer = setTimeout(refreshPage, Math.max(0, Math.min(delay, 2147483647)));
	}
	async function refreshPage() {
		const due = Array.from(deadlines.keys()).filter(sale => deadlines.get(sale) <= Date.now());
		if (!due.length) return arm();
		const expanded = new Set();
		// Expired links disappear even when offline or served a stale cached page.
		for (const sale of due) {
			deadlines.delete(sale);
			if (sale.querySelector('[aria-expanded="true"]')) expanded.add(sale);
			const focused = sale.contains(document.activeElement);
			const retry = document.createElement('a');
			retry.href = location.href;
			retry.textContent = sale.dataset.retry;
			sale.replaceChildren(retry);
			if (focused) retry.focus({preventScroll: true});
		}
		const schema = events(document);
		for (const script of schema) script.textContent = '[]';
		const controller = new AbortController();
		const timeout = setTimeout(() => controller.abort(), 15000);
		try {
			const response = await fetch(location.href, {cache: 'no-store', redirect: 'error', signal: controller.signal});
			if (!response.ok) return;
			const template = document.createElement('template');
			template.innerHTML = await response.text();
			const fresh = new Map(Array.from(template.content.querySelectorAll(selector), item => [item.dataset.saleId, item]));
			let complete = true;
			for (const sale of due) {
				const replacement = fresh.get(sale.dataset.saleId);
				if (!replacement || !(Number(replacement.dataset.now) >= Number(sale.dataset.refresh))) {
					complete = false;
					continue;
				}
				update(sale, replacement, expanded.has(sale));
				schedule(sale);
			}
			const revised = events(template.content);
			if (complete && revised.length === schema.length) {
				schema.forEach((script, i) => { script.textContent = revised[i].textContent; });
			}
		} catch { /* Keep the ordinary refresh link when the network is unavailable. */ }
		finally {
			clearTimeout(timeout);
			arm();
		}
	}
	for (const sale of sales) {
		localTime(sale, false);
		schedule(sale);
	}
	arm();
	window.addEventListener('pageshow', event => { if (event.persisted) arm(); });
});
