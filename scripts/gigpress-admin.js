$gp=jQuery.noConflict();

$gp(document).ready(function()
	{
		const shows = document.getElementById('gp-shows-form');
		if (shows) {
			const rows = Array.from(shows.querySelectorAll('input[name="show_id[]"]'));
			const headers = shows.querySelectorAll('.check-column input:not([name])');
			const counter = shows.querySelector('#gp-selected-count');
			const saved = Number(counter.dataset.count);
			const otherPages = saved - rows.filter(row => row.defaultChecked).length;
			function countChecked() {
				const here = rows.filter(row => row.checked).length;
				const total = here + otherPages;
				const text = counter.dataset.format.replace('%s', String(total));
				if (counter.textContent !== text) counter.textContent = text;
				for (const box of headers) {
					box.checked = here > 0 && here === rows.length;
					box.indeterminate = here > 0 && here < rows.length;
					box.disabled = !rows.length;
				}
				for (const button of shows.querySelectorAll('[name="gp_action"][value="review"], [name="gp_action"][value="preview-drafts"], [name="gp_action"][value="publish-drafts"], [name="gp_action"][value="trash"]')) {
					button.disabled = !total;
				}
				shows.querySelector('[name="gp_action"][value="clear"]').disabled = !saved && !total;
			}
			shows.addEventListener('change', event => {
				if (event.target.closest('.check-column')) countChecked();
			});
			shows.addEventListener('click', event => {
				// WordPress also changes other boxes on Shift-click and when clicking a column header.
				if (event.target.closest('.check-column')) window.setTimeout(countChecked, 0);
				const page = event.target.closest('[name="gp_action"][value="select-page"], [name="gp_action"][value="clear-page"]');
				if (!page) return;
				event.preventDefault();
				for (const row of rows) row.checked = page.value === 'select-page';
				countChecked();
			});
			window.addEventListener('pageshow', countChecked);
			countChecked();
		}
		var exportFilters = document.querySelector('.gp-import-export .gp-csv-export-filters');
		var exportDownload = document.querySelector('.gp-import-export .gp-csv-download');
		var exportSummary = document.getElementById('gp-export-summary');
		var exportPreview = (window.gigpressAdmin || {}).exportPreview || {};
		if (exportFilters && exportDownload && exportSummary && exportPreview.nonce && window.ajaxurl) {
			var exportFields = ['artist_id', 'tour_id', 'scope'];
			var previewRequest = null;
			var previewRevision = 0;
			var selectedLabel = function(id) {
				var select = document.getElementById(id);
				return select && select.selectedIndex >= 0 ? select.options[select.selectedIndex].text : '';
			};
			var updateExportSummary = function(count, excluded) {
				var values = [selectedLabel('gp-export-artist'), selectedLabel('gp-export-tour'), selectedLabel('gp-export-scope'), String(count)];
				exportSummary.textContent = String(exportPreview.template || '').replace(/%([1-4])\$[sd]/g, function(match, index) {
					return values[parseInt(index, 10) - 1];
				}) + (excluded ? ' ' + excluded : '');
			};
			var syncExportDownload = function() {
				exportFields.forEach(function(name) {
					var selection = exportFilters.querySelector('[name="' + name + '"]');
					var input = exportDownload.querySelector('[name="' + name + '"]');
					if (selection && input) input.value = selection.value;
				});
			};
			var updateLossWarning = function(data) {
				var warning = document.getElementById('gp-export-warning');
				var confirmLoss = exportDownload.querySelector('[name="confirm_loss"]');
				if (!warning || !confirmLoss) return;
				confirmLoss.checked = false;
				confirmLoss.value = data.lossToken || '';
				confirmLoss.disabled = !confirmLoss.value;
				confirmLoss.parentElement.hidden = confirmLoss.disabled;
				warning.textContent = data.warning || '';
			};
			var refreshExportPreview = function() {
				var revision = ++previewRevision;
				if (previewRequest) previewRequest.abort();
				syncExportDownload();
				updateLossWarning({});
				updateExportSummary(exportPreview.updating || '…');
				exportFilters.classList.add('gp-js-ready');
				previewRequest = $gp.ajax({
					url: window.ajaxurl,
					type: 'POST',
					dataType: 'json',
					data: {
						action: 'gigpress_export_preview',
						_ajax_nonce: exportPreview.nonce,
						artist_id: exportFilters.querySelector('[name="artist_id"]').value,
						tour_id: exportFilters.querySelector('[name="tour_id"]').value,
						scope: exportFilters.querySelector('[name="scope"]').value
					}
				}).done(function(response) {
					if (revision !== previewRevision) return;
					if (response && response.success && response.data && Number.isInteger(response.data.count) && response.data.count >= 0
						&& Number.isInteger(response.data.drafts) && response.data.drafts >= 0 && typeof response.data.excluded === 'string') {
						updateExportSummary(response.data.count, response.data.excluded);
						updateLossWarning(response.data);
					} else {
						updateExportSummary(exportPreview.error || '');
						exportFilters.classList.remove('gp-js-ready');
					}
				}).fail(function(xhr, status) {
					if (revision !== previewRevision || status === 'abort') return;
					updateExportSummary(exportPreview.error || '');
					exportFilters.classList.remove('gp-js-ready');
				});
			};
			exportFilters.classList.add('gp-js-ready');
			exportFields.forEach(function(name) {
				var control = exportFilters.querySelector('[name="' + name + '"]');
				if (control) control.addEventListener('change', refreshExportPreview);
			});
			exportDownload.addEventListener('submit', syncExportDownload);
		}

		var builder = document.getElementById('gp-calendar-builder');
		var calendarForm = document.getElementById('gp-calendar-form');
		var calendar = (window.gigpressAdmin || {}).calendarPreview;
		if (builder && calendarForm && calendar) {
			var url = document.getElementById('gigpress-ical-all-url');
			var shortcode = document.getElementById('gp-calendar-shortcode');
			var outputs = document.getElementById('gp-calendar-outputs');
			var update = document.getElementById('gp-calendar-update');
			var title = document.getElementById('gp-calendar-title');
			var summary = document.getElementById('gp-calendar-summary');
			var note = document.getElementById('gp-calendar-note');
			var sample = document.getElementById('gp-calendar-sample');
			var groups = builder.querySelectorAll('.gp-calendar-group');
			var filterChoices = function(group) {
				var term = group.querySelector('input[type="search"]').value.trim().toLocaleLowerCase();
				var selected = [];
				var matches = 0;
				group.querySelectorAll('label').forEach(function(label) {
					var checked = label.querySelector('input').checked;
					var name = label.querySelector('span').textContent;
					var match = name.toLocaleLowerCase().includes(term);
					label.hidden = !checked && !match;
					if (match) matches++;
					if (checked) selected.push(name);
				});
				group.querySelector('.gp-calendar-empty').hidden = matches > 0;
				var list = group.querySelector('.gp-calendar-selected');
				list.textContent = selected.length ? selected.join(', ') : list.dataset.all;
			};
			groups.forEach(function(group) {
				var input = group.querySelector('input[type="search"]');
				input.hidden = false;
				input.addEventListener('input', function() { filterChoices(group); });
			});
			var revision = 0;
			var request = null;

			var enableCopy = function(field, buttonId, statusId, message) {
				var button = document.getElementById(buttonId);
				var status = document.getElementById(statusId);
				button.hidden = false;
				status.textContent = '';
				button.addEventListener('click', async function() {
					if (button.disabled || !field.value) return;
					var started = revision;
					var copied = false;
					status.textContent = '';
					button.disabled = true;
					try {
						var clipboard = window.navigator.clipboard;
						if (clipboard && typeof clipboard.writeText === 'function') {
							await clipboard.writeText(field.value);
							copied = true;
						}
					} catch (error) {
						// Try a user-selectable fallback if clipboard permission was denied.
					}
					if (revision !== started) return;
					button.disabled = false;
					if (!copied) {
						field.focus();
						field.select();
						try {
							copied = typeof document.execCommand === 'function' && document.execCommand('copy') === true;
						} catch (error) {}
					}
					status.textContent = copied ? message : calendar.manual;
				});
			};
			enableCopy(url, 'gigpress-ical-all-copy', 'gigpress-ical-all-copy-status', calendar.urlCopied);
			enableCopy(shortcode, 'gp-calendar-shortcode-copy', 'gp-calendar-shortcode-copy-status', calendar.shortcodeCopied);

			if (window.ajaxurl && calendar.nonce) {
				var showError = function(message) {
					summary.textContent = message || calendar.error;
					update.hidden = false;
				};
				var setPresetSelection = function(selection) {
					builder.querySelectorAll('[data-filter]').forEach(function(input) {
						input.value = selection ? selection[input.dataset.filter] || '' : '';
					});
					builder.querySelectorAll('.gp-calendar-presets button[value="save"], .gp-calendar-presets button[value="update"]').forEach(function(button) {
						button.disabled = !selection;
					});
				};
				var refreshCalendar = function() {
					setPresetSelection(null);
					var current = ++revision;
					if (request) request.abort();
					title.textContent = note.textContent = '';
					summary.textContent = calendar.updating;
					sample.hidden = true;
					sample.querySelector('ul').textContent = '';
					outputs.hidden = true;
					url.value = shortcode.value = '';
					outputs.querySelectorAll('button').forEach(function(button) { button.disabled = true; });
					outputs.querySelectorAll('[role="status"]').forEach(function(status) { status.textContent = ''; });
					var data = $gp(calendarForm).serializeArray();
					data.push({name: 'action', value: 'gigpress_calendar_preview'}, {name: '_ajax_nonce', value: calendar.nonce});
					request = $gp.ajax({url: window.ajaxurl, type: 'POST', dataType: 'json', data: data, timeout: 15000})
						.done(function(response) {
							if (revision !== current) return;
							var result = response && response.success && response.data;
							if (!result || !result.url || !result.selection || !result.summary || !Number.isInteger(result.total) || !Array.isArray(result.sample)) {
								showError();
								return;
							}
							setPresetSelection(result.selection);
							title.textContent = result.title;
							summary.textContent = result.summary;
							note.textContent = result.note;
							result.sample.forEach(function(line) {
								var item = document.createElement('li');
								item.textContent = line;
								sample.querySelector('ul').appendChild(item);
							});
							sample.hidden = !result.sample.length;
							url.value = result.url;
							shortcode.value = result.shortcode;
							shortcode.closest('.gp-calendar-output').hidden = !result.shortcode;
							outputs.querySelectorAll('button').forEach(function(button) { button.disabled = false; });
							outputs.hidden = false;
							update.hidden = true;
						})
						.fail(function(xhr, state) {
							if (revision !== current || state === 'abort') return;
							var response = xhr.responseJSON;
							showError(response && response.data && response.data.message);
						});
				};
				update.hidden = !outputs.hidden;
				builder.addEventListener('change', function(event) {
					var group = event.target.closest('.gp-calendar-group');
					if (group && event.target.type === 'checkbox') {
						filterChoices(group);
						refreshCalendar();
					} else if (event.target.type === 'radio') refreshCalendar();
				});
				calendarForm.addEventListener('submit', function(event) {
					event.preventDefault();
					refreshCalendar();
				});
				document.getElementById('gp-calendar-reset').addEventListener('click', function(event) {
					event.preventDefault();
					builder.querySelectorAll('.gp-calendar-group input[type="checkbox"]').forEach(function(box) { box.checked = false; });
					builder.querySelectorAll('input[type="search"]').forEach(function(input) {
						input.value = '';
						input.dispatchEvent(new Event('input'));
					});
					refreshCalendar();
				});
			}
		}

		// The server renders every correction field for requests without JavaScript.
		$gp('tr.gigpress-inactive, tbody.gigpress-inactive').hide();
		var revealEndDate = function() {
			$gp('#expire').toggle($gp('#show_multi').prop('checked') || $gp('#expire [aria-invalid="true"]').length > 0);
		};
		$gp('#show_multi').on('change', revealEndDate);
		revealEndDate();
		var enableMinutes = function() {
			var minutes = $gp('.gigpress-entry #gp_min');
			minutes.prop('disabled', $gp('.gigpress-entry #gp_hh').val() === 'na' && minutes.attr('aria-invalid') !== 'true');
			var seconds = $gp('.gigpress-entry #gp_sec');
			seconds.prop('disabled', $gp('.gigpress-entry #gp_hh').val() === 'na' && seconds.attr('aria-invalid') !== 'true');
		};
		$gp('.gigpress-entry #gp_hh').on('change', enableMinutes);
		enableMinutes();
		$gp('select.can-add-new').each(function() {
			var control = $gp(this);
			var section = $gp(document.getElementById(this.id + '_new'));
			var reveal = function() {
				section.toggle(control.val() === 'new' || section.find('[aria-invalid="true"]').length > 0);
			};
			control.on('change', reveal);
			reveal();
		});
		const editor = document.getElementById('show_form');
		const preview = document.getElementById('gp-time-preview');
		if (editor && preview && window.ajaxurl) {
			// Share the server's clock calculation. Never send the rest of the draft.
			const fields = new Set(['_wpnonce', 'gpaction', 'show_id', 'show_date', 'show_date_picker', 'replace_show_date',
				'show_multi', 'show_end_date', 'show_end_date_picker', 'replace_show_end_date', 'gp_hh', 'gp_min', 'gp_sec',
				'show_timezone', 'show_venue_id', 'venue_timezone', 'show_related', 'show_related_date',
				'gp_sale_zone', 'gp_sale_start', 'gp_sale_end', 'gp_sale_start_at', 'gp_sale_end_at', 'gp_sale_copy',
				'gp_sale_pre', 'gp_sale_until', 'gp_sale_pre_at', 'gp_sale_until_at', 'gp_presale_url']);
			const token = editor.elements.gp_time_confirm;
			const salePreview = editor.querySelector('.gp-sale-preview');
			let timer, pending, revision = 0;
			function refreshClock(event) {
				if (fields.has(event.target.name) || ['show_tix_url', 'show_status', 'show_tix_phone'].includes(event.target.name)) {
					editor.querySelector('.gp-ticket-timeline')?.remove();
				}
				if (!fields.has(event.target.name)) return;
				const current = ++revision;
				window.clearTimeout(timer);
				if (pending) pending.abort();
				token.value = '';
				if (salePreview) salePreview.textContent = '';
				preview.textContent = preview.dataset.retry;
				timer = window.setTimeout(function() {
					const inputs = Array.from(editor.elements).filter(input => fields.has(input.name));
					const data = $gp(inputs).serializeArray();
					data.push({name: 'action', value: 'gigpress_preview_time'});
					pending = $gp.post(window.ajaxurl, data, function(response) {
						if (current !== revision || !response || !response.success) return;
						preview.textContent = response.data.text;
						if (salePreview) salePreview.textContent = response.data.sale_text || '';
						token.value = response.data.token;
					}, 'json');
				}, 250);
			}
			editor.addEventListener('input', refreshClock);
			editor.addEventListener('change', refreshClock);
		}
		$gp('.gigpress-entry .gp-entity-search').each(function() {
			var wrapper = this;
			var select = document.getElementById(wrapper.dataset.select);
			if (!select || select.options.length <= 8) return;
			var choices = Array.from(select.options);
			var input = wrapper.querySelector('input');
			var status = wrapper.querySelector('[role="status"]');
			wrapper.hidden = false;
			input.addEventListener('input', function() {
				var query = input.value.trim().toLocaleLowerCase();
				var value = select.value;
				var matches = 0;
				var visible = choices.filter(function(option) {
					var matching = option.value && option.value !== 'new' && option.text.toLocaleLowerCase().includes(query);
					if (matching) matches++;
					return !option.value || option.value === 'new' || option.value === value || matching;
				});
				$gp(select).empty().append(visible).val(value);
				status.textContent = ((window.gigpressAdmin || {}).entityMatches || '%d matching entries.').replace('%d', matches);
			});
		});
		if ($gp('.gigpress-entry').length) {
			$gp('#gigpress-errors a[href^="#"]').on('click', function(event) {
				var target = document.getElementById(this.hash.slice(1));
				if (target) {
					event.preventDefault();
					$gp(target).closest('details').prop('open', true);
					$gp(target).closest('#expire, tbody.gigpress-addition').show();
					target.focus();
				}
			});
			// These notices exist only after a save attempt, never on an ordinary load.
			var feedback = document.getElementById('gigpress-errors') || document.querySelector('#message.notice-success');
			if (feedback) feedback.focus();
		}
		var selection = document.querySelector('.gp-csv-selection');
		if (selection) {
			var total = selection.querySelector('.gp-csv-total');
			if (total) {
				var checked = 'input[name="selected[]"]:checked';
				var otherPages = Number(total.textContent) - selection.querySelectorAll(checked).length;
				selection.addEventListener('change', function () {
					total.textContent = String(otherPages + selection.querySelectorAll(checked).length);
				});
			}
		}

		var importFeedback = document.getElementById('gp-import-review') || document.getElementById('gp-import-result');
		if (importFeedback) importFeedback.focus();
		var deleteFeedback = document.getElementById('gp-permanent-review') || document.getElementById('gp-permanent-result');
		if (deleteFeedback) deleteFeedback.focus();
		
		// Return a helper with preserved width of cells
		var fixHelper = function(e, ui) {
			ui.children().each(function() {
				$gp(this).width($gp(this).width());
			});
			return ui;
		};
				
		// Dragging and native keyboard buttons share the existing authorized AJAX writer.
		var artistBody = $gp('.gigpress-artist-sort');
		var artistConfig = window.gigpressAdmin || {};
		var artistFeedback = $gp('#artist-sort-update');
		var artistBusy = false;
		var previousArtists = [];
		var updateArtistButtons = function() {
			var rows = artistBody.children('tr');
			rows.each(function(index) {
				$gp(this).find('button[value="up"]').prop('disabled', artistBusy || index === 0);
				$gp(this).find('button[value="down"]').prop('disabled', artistBusy || index === rows.length - 1);
			});
		};
		var focusArtist = function(row, direction) {
			if (!row || !row.length) return;
			var button = row.find('button[value="' + direction + '"]');
			if (button.length && !button.prop('disabled')) button.trigger('focus');
			else row.trigger('focus');
		};
		var persistArtists = function(previous, row, direction) {
			artistBusy = true;
			updateArtistButtons();
			artistBody.sortable('disable');
			artistFeedback.text(artistConfig.reorderPending).show();
			var failed = function(message) {
				artistBody.append(previous);
				artistFeedback.text(message || artistConfig.reorderError).show();
			};
			$gp.ajax({url: ajaxurl, type: 'POST', dataType: 'json', data: artistBody.sortable('serialize') + '&action=gigpress_reorder_artists&_ajax_nonce=' + encodeURIComponent(artistConfig.reorderNonce || '')})
				.done(function(response) {
					if (!response || !response.success) { failed(response && response.data && response.data.message); return; }
					var position = row ? artistBody.children('tr').index(row) + 1 : 0;
					var text = response.data && response.data.message || '';
					if (row && artistConfig.reorderPosition) text += ' ' + artistConfig.reorderPosition.replace('%1$s', row.attr('data-artist-name')).replace('%2$d', position).replace('%3$d', artistBody.children('tr').length);
					artistFeedback.text(text).show();
				})
				.fail(function(xhr) { failed(xhr.responseJSON && xhr.responseJSON.data && xhr.responseJSON.data.message); })
				.always(function() {
					artistBusy = false;
					artistBody.sortable('enable');
					updateArtistButtons();
					if (direction) focusArtist(row, direction);
				});
		};
		$gp('img.gp-sort-handle').show();
		artistBody.sortable({handle: '.gp-sort-handle', axis: 'y', helper: fixHelper,
			start: function() { previousArtists = artistBody.children('tr').get(); },
			update: function(event, ui) { persistArtists(previousArtists, ui.item); }
		});
		artistBody.on('click', '.gp-artist-move button', function(event) {
			if (artistBusy || this.disabled) return;
			event.preventDefault();
			var row = $gp(this).closest('tr');
			var direction = this.value;
			var previous = artistBody.children('tr').get();
			var neighbour = direction === 'up' ? row.prev('tr') : row.next('tr');
			if (!neighbour.length) return;
			if (direction === 'up') row.insertBefore(neighbour); else row.insertAfter(neighbour);
			persistArtists(previous, row, direction);
		});
		updateArtistButtons();
		var movedArtistNotice = document.querySelector('[data-artist-focus]');
		if (movedArtistNotice && movedArtistNotice.dataset.artistFocus !== '0') focusArtist($gp(document.getElementById('artist_' + movedArtistNotice.dataset.artistFocus)), movedArtistNotice.dataset.orderDirection);
					
	}
);
