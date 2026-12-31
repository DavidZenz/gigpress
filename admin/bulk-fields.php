<?php
require_once __DIR__ . '/tour-time.php';
require_once __DIR__ . '/bulk-sales.php';

/** Only these columns may appear in an edit. The label is also used in the comparison. */
function gigpress_bulk_fields(): array {
	return array(
		'show_status' => __('Status', 'gigpress'), 'show_tour_id' => __('Tour', 'gigpress'),
		'show_venue_id' => __('Venue', 'gigpress'), 'show_price' => __('Price', 'gigpress'),
		'show_tix_url' => __('Ticket URL', 'gigpress'), 'show_tix_phone' => __('Ticket phone', 'gigpress'),
		'show_timezone' => __('Show timezone', 'gigpress'),
	);
}

function gigpress_bulk_modes(string $field): array {
	$modes = array('keep' => __('Keep unchanged', 'gigpress'), 'set' => __('Set', 'gigpress'));
	if (!in_array($field, array('show_status', 'show_venue_id', 'show_timezone'), true)) $modes['clear'] = __('Clear', 'gigpress');
	return $modes;
}

function gigpress_bulk_patch($modes, $values): array|WP_Error {
	$fields = gigpress_bulk_fields();
	$invalid = new WP_Error('invalid', __('Check all field choices and try again.', 'gigpress'));
	if (!is_array($modes) || !is_array($values)) return $invalid;
	// A form opened before the upgrade had neither control and always kept the show clock.
	if (!array_key_exists('show_timezone', $modes) && !array_key_exists('show_timezone', $values)) {
		$modes['show_timezone'] = 'keep';
		$values['show_timezone'] = '';
	}
	if (array_diff_key($modes, $fields) || array_diff_key($values, $fields)
		|| array_diff_key($fields, $values)) return $invalid;
	$patch = array();
	foreach ($fields as $field => $label) {
		$mode = $modes[$field] ?? null;
		$value = $values[$field];
		if (!is_string($mode) || !isset(gigpress_bulk_modes($field)[$mode]) || !is_string($value)) return $invalid;
		if ($mode === 'keep') continue;
		if ($mode === 'clear') {
			$patch[$field] = $field === 'show_tour_id' ? '0' : '';
			continue;
		}
		if ($field === 'show_timezone') {
			if ($value === 'site') $value = '';
			elseif ($value === '' || ($value !== 'venue' && !gigpress_timezone_valid($value))) {
				return new WP_Error($field, __('Choose the venue default, WordPress site time or a named timezone.', 'gigpress'));
			}
		} elseif ($field === 'show_status') {
			if (!isset(gigpress_list_statuses()[$value])) return new WP_Error($field, __('Choose an available status.', 'gigpress'));
		} elseif ($field === 'show_venue_id' || $field === 'show_tour_id') {
			if (!gigpress_list_positive_id($value)) return new WP_Error($field, sprintf(__('Choose an existing entry for %s.', 'gigpress'), $label));
		} else {
			$value = trim($value);
			if ($field === 'show_tix_url') {
				if (!preg_match('~\Ahttps?://~i', $value) || !filter_var($value, FILTER_VALIDATE_URL)
					|| wp_parse_url($value, PHP_URL_USER) !== null || esc_url_raw($value, array('http', 'https')) !== $value) {
					return new WP_Error($field, __('Enter a complete HTTP or HTTPS ticket URL without credentials.', 'gigpress'));
				}
			} else {
				$value = sanitize_text_field($value);
			}
			if ($value === '' || mb_strlen($value) > 255) {
				return new WP_Error($field, sprintf(__('Enter 1 to 255 characters for %s. Choose Clear to remove it.', 'gigpress'), $label));
			}
		}
		$patch[$field] = $value;
	}
	return $patch ?: new WP_Error('empty', __('Choose Set or Clear for at least one field.', 'gigpress'));
}

/** Load only reviewed IDs and their source and target relationships. No filter can add new targets. */
function gigpress_bulk_records(string $table, string $column, array $ids, bool $lock): array {
	$ids = array_unique(array_filter(array_map('intval', $ids)));
	sort($ids, SORT_NUMERIC);
	$records = array();
	foreach (array_chunk($ids, 100) as $chunk) {
		$sql = "SELECT * FROM $table WHERE $column IN (" . implode(',', $chunk) . ") ORDER BY $column";
		foreach (gigpress_permanent_rows($sql . ($lock ? ' FOR UPDATE' : '')) as $row) {
			$records[(int) $row[$column]] = $row;
		}
	}
	return $records;
}

function gigpress_bulk_snapshot(array $ids, array $patch, bool $lock = false, array $originals = array()): array {
	$shows = gigpress_bulk_records(GIGPRESS_SHOWS, 'show_id', $ids, $lock);
	$artists = gigpress_bulk_records(GIGPRESS_ARTISTS, 'artist_id', array_column($shows, 'show_artist_id'), $lock);
	$venues = gigpress_bulk_records(GIGPRESS_VENUES, 'venue_id', array_merge(array_column($shows, 'show_venue_id'),
		array_column($originals, 'show_venue_id'), array($patch['show_venue_id'] ?? 0)), $lock);
	$tours = gigpress_bulk_records(GIGPRESS_TOURS, 'tour_id', array_merge(array_column($shows, 'show_tour_id'),
		array_column($originals, 'show_tour_id'), array($patch['show_tour_id'] ?? 0)), $lock);
	return compact('shows', 'artists', 'venues', 'tours');
}

/** In a 2.8 review an absent venue timezone meant site time, just like the new empty column. */
function gigpress_review_venue_snapshot(?array $venue): ?array {
	if (($venue['venue_timezone'] ?? null) === '') unset($venue['venue_timezone']);
	return gigpress_review_publication_snapshot($venue);
}

/** Include fields outside the patch, so even a later notes or date edit blocks an overwrite. */
function gigpress_bulk_fingerprint(array $show, array $data): string {
	$artist = $data['artists'][$show['show_artist_id']] ?? null;
	$venue = gigpress_review_venue_snapshot($data['venues'][$show['show_venue_id']] ?? null);
	$tour = $data['tours'][$show['show_tour_id']] ?? null;
	if (!$artist || !$venue || !isset(gigpress_list_statuses()[$show['show_status']])
		|| ($show['show_tour_id'] && ($tour['tour_status'] ?? '') !== 'active')) return '';
	// Keep pre-upgrade show reviews and Undo comparable until a named choice is saved.
	if (($show['show_timezone'] ?? null) === '') unset($show['show_timezone']);
	return hash('sha256', serialize(array(gigpress_review_publication_snapshot($show),
		gigpress_review_publication_snapshot($artist), $venue, gigpress_review_publication_snapshot($tour))));
}

function gigpress_bulk_destination(array $patch, array $data): string {
	$venue = gigpress_review_venue_snapshot($data['venues'][$patch['show_venue_id'] ?? 0] ?? null);
	$tour = $data['tours'][$patch['show_tour_id'] ?? 0] ?? null;
	if ((isset($patch['show_venue_id']) && !$venue) || (!empty($patch['show_tour_id']) && ($tour['tour_status'] ?? '') !== 'active')) return '';
	return hash('sha256', serialize(array($venue, gigpress_review_publication_snapshot($tour))));
}

function gigpress_bulk_value(string $field, ?string $value, array $data): string {
	if ($value === null || $value === '' || ($field === 'show_tour_id' && $value === '0')) return __('None', 'gigpress');
	if ($field === 'show_status') return gigpress_list_statuses()[$value];
	if ($field === 'show_venue_id') {
		$venue = $data['venues'][$value];
		return sprintf('%s, %s (#%d)', $venue['venue_name'], $venue['venue_city'], $value);
	}
	if ($field === 'show_tour_id') return sprintf('%s (#%d)', $data['tours'][$value]['tour_name'], $value);
	return $value;
}

/** A single action may resolve to a different named or site choice for every destination. */
function gigpress_bulk_clocks(array $show, array $patch, array $data): array {
	$venue = $data['venues'][$patch['show_venue_id'] ?? $show['show_venue_id']] ?? null;
	$source = $show['show_timezone'] ?? '';
	$timezone = gigpress_tour_zone($patch['show_timezone'] ?? $source, $venue);
	$clock = static fn($zone) => gigpress_tour_clock($show['show_date'], $show['show_expire'], $show['show_time'], $zone);
	$current = $clock($source);
	$target = $source === $timezone ? $current : $clock($timezone);
	$problem = $target['problem'] ?: $current['problem'];
	$signature = $problem ? '' : hash('sha256', $current['signature'] . $target['signature']);
	$values = array($current['description'], $target['description']);
	return compact('timezone', 'signature', 'values', 'problem');
}

/** Check the effective clocks as well as saved IDs. A site setting can change without a show edit. */
function gigpress_bulk_clocks_match(array $row, array $show, array $patch, array $data): bool {
	if (!gigpress_bulk_sale_matches($row, $show, $patch, $data)) return false;
	if (!isset($row['clock_signature'])) return !isset($patch['show_timezone']);
	$clocks = gigpress_bulk_clocks($show, $patch, $data);
	return $clocks['signature'] !== '' && $row['clock_signature'] === $clocks['signature']
		&& $row['timezone'] === $clocks['timezone'];
}

function gigpress_bulk_comparison(array $ids, array $patch, array $data): array {
	$rows = array();
	foreach ($ids as $id) {
		$show = $data['shows'][$id] ?? null;
		$before = $show ? gigpress_bulk_fingerprint($show, $data) : '';
		if (!$before) {
			$rows[$id] = array('label' => sprintf(__('Show #%d', 'gigpress'), $id), 'status' => 'conflict', 'reason' => 'missing');
			continue;
		}
		$label = sprintf('#%d · %s · %s %s · %s', $id, $data['artists'][$show['show_artist_id']]['artist_name'],
			$show['show_date'], $show['show_time'] === '00:00:01' ? '' : $show['show_time'], $data['venues'][$show['show_venue_id']]['venue_name']);
		$original = $values = $details = array();
		$resolved = $patch;
		unset($resolved['tickets']);
		if (isset($patch['tickets'])) {
			$proposal = gigpress_bulk_sale_proposal($show, $patch, $data);
			if (is_wp_error($proposal)) {
				$rows[$id] = compact('label', 'before') + array('status' => 'conflict', 'reason' => 'clock', 'problem' => $proposal->get_error_message());
				continue;
			}
			$resolved += $proposal;
		}
		if (isset($patch['show_venue_id']) || isset($patch['show_timezone'])) {
			$clocks = gigpress_bulk_clocks($show, $patch, $data);
			$resolved['show_timezone'] = $clocks['timezone'];
			$details = array('clock_signature' => $clocks['signature'], 'timezone' => $clocks['timezone']);
			if ($clocks['problem']) $details += array('status' => 'conflict', 'reason' => 'clock', 'problem' => $clocks['problem']);
		}
		if (isset($patch['tickets']) || isset($patch['show_tix_url']) || isset($patch['show_tix_phone'])) {
			$next = array_replace($show, $resolved);
			$details['sale_signature'] = gigpress_bulk_sale_signature($show, $next);
			if (isset($patch['tickets'])) {
				$details['sale_changes'] = $proposal;
				$warning = gigpress_sale_conflict(gigpress_sale_decode($next['show_sale_window']) ?? array(), $next, (int) ($show['show_announce_at'] ?? 0));
				if ($warning !== '') $details['sale_warning'] = $warning;
				foreach (array('show_tix_url', 'show_tix_phone') as $contact) {
					if (!isset($resolved[$contact])) $resolved[$contact] = $show[$contact];
				}
			}
		}
		foreach ($resolved as $field => $value) {
			$current = $show[$field];
			// Clearing an already empty field must not normalize a legacy NULL into an empty string.
			if ($current !== $value && !($current === null && ($value === '' || ($field === 'show_tour_id' && $value === '0')))) {
				$original[$field] = $current;
			}
			if ($field === 'show_sale_window') {
				$values[$field] = array(gigpress_bulk_sale_description($current, gigpress_event_timezone((object) $show)->getName()),
					gigpress_bulk_sale_description($value, gigpress_event_timezone((object) $next)->getName()));
			} else {
				$values[$field] = $field === 'show_timezone' ? $clocks['values']
					: array(gigpress_bulk_value($field, $current, $data), gigpress_bulk_value($field, $value, $data));
			}
		}
		$rows[$id] = compact('label', 'before', 'original', 'values') + $details + array('status' => $original ? 'pending' : 'unchanged');
	}
	return $rows;
}
