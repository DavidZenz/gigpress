/* Search the local names and let keyboard users remove a choice even when it is hidden by a search. */
(function () {
	'use strict';
	function enhanceGroup(group) {
		const search = group.querySelector('input[type="search"]');
		const options = Array.from(group.querySelectorAll('input[type="checkbox"]'));
		const selected = group.querySelector('.gp-listing-selected');
		const limit = Number(group.dataset.limit);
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
			const choices = options.filter(item => item.checked);
			if (limit) {
				for (const box of options) box.disabled = !box.checked && choices.length >= limit;
			}
			for (const box of choices) {
				const name = box.closest('label').textContent.trim();
				const remove = document.createElement('button');
				remove.type = 'button';
				remove.className = 'gp-listing-remove';
				remove.textContent = name + ' ×';
				remove.setAttribute('aria-label', selected.dataset.remove.replace('%s', () => name));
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

	document.querySelectorAll('#gp-listing-form .gp-listing-filter, #gp-shows-form .gp-listing-filter').forEach(enhanceGroup);
})();
