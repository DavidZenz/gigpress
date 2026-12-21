$gp=jQuery.noConflict();

$gp(document).ready(function()
	{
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
			var updateExportSummary = function(count) {
				var values = [selectedLabel('gp-export-artist'), selectedLabel('gp-export-tour'), selectedLabel('gp-export-scope'), String(count)];
				exportSummary.textContent = String(exportPreview.template || '').replace(/%([1-4])\$[sd]/g, function(match, index) {
					return values[parseInt(index, 10) - 1];
				});
			};
			var syncExportDownload = function() {
				exportFields.forEach(function(name) {
					var selection = exportFilters.querySelector('[name="' + name + '"]');
					var input = exportDownload.querySelector('[name="' + name + '"]');
					if (selection && input) input.value = selection.value;
				});
			};
			var refreshExportPreview = function() {
				var revision = ++previewRevision;
				if (previewRequest) previewRequest.abort();
				syncExportDownload();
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
					if (response && response.success && response.data && Number.isInteger(Number(response.data.count)) && Number(response.data.count) >= 0) {
						updateExportSummary(Number(response.data.count));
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

		var allDatesUrl = document.getElementById('gigpress-ical-all-url');
		var allDatesCopyButton = document.getElementById('gigpress-ical-all-copy');
		var allDatesCopyStatus = document.getElementById('gigpress-ical-all-copy-status');
		var allDatesCopyMessages = (window.gigpressAdmin || {}).icalAllCopy || {};
		if (allDatesUrl && allDatesCopyButton && allDatesCopyStatus) {
			var selectAllDatesUrl = function() {
				allDatesUrl.focus();
				allDatesUrl.select();
			};
			var setAllDatesCopyStatus = function(message, fallback) {
				allDatesCopyStatus.textContent = typeof message === 'string' && message !== '' ? message : fallback;
			};
			var fallbackAllDatesCopy = function() {
				selectAllDatesUrl();
				var copied = false;
				try {
					copied = typeof document.execCommand === 'function' && document.execCommand('copy') === true;
				} catch (error) {}
				if (copied) {
					setAllDatesCopyStatus(allDatesCopyMessages.success, 'All-dates URL copied.');
				} else {
					selectAllDatesUrl();
					setAllDatesCopyStatus(allDatesCopyMessages.manual, 'Copy was not confirmed. The URL remains selected; copy it manually.');
				}
			};
			allDatesCopyButton.addEventListener('click', async function() {
				if (allDatesCopyButton.disabled) return;
				selectAllDatesUrl();
				var copied = false;
				allDatesCopyButton.disabled = true;
				try {
					var clipboard = window.navigator && window.navigator.clipboard;
					if (clipboard && typeof clipboard.writeText === 'function') {
						await clipboard.writeText(allDatesUrl.value);
						copied = true;
					}
				} catch (error) {
					// Permission denial and synchronous errors use the same fallback.
				} finally {
					allDatesCopyButton.disabled = false;
				}
				if (copied) {
					setAllDatesCopyStatus(allDatesCopyMessages.success, 'All-dates URL copied.');
				} else {
					fallbackAllDatesCopy();
				}
			});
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
		if ($gp('.gigpress-entry').length) {
			$gp('.gp-entity-search').each(function() {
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
