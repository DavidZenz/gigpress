<?php
/* Shared CSV schema, strict import pipeline, persistence, and outcomes. */

const GIGPRESS_CSV_MAX_BYTES = 2 * 1024 * 1024;
const GIGPRESS_CSV_MAX_ROWS = 5000;

require_once __DIR__ . '/tour-time.php';
require_once __DIR__ . '/csv-mapping.php';
require_once __DIR__ . '/csv-custom.php';

function gigpress_csv_row_limit_error(): array {
	return array('error' => __('CSV import accepts up to 5,000 rows.', 'gigpress'),
		'next_step' => __('Split the CSV into smaller files and try again.', 'gigpress'));
}

function gigpress_csv_columns(bool $with_zones = false): array {
	$columns = array('Date', 'Time', 'End date', 'Artist', 'Artist URL', 'Venue', 'Address', 'City', 'State', 'Postal code', 'Country', 'Venue phone', 'Venue URL', 'Admittance', 'Price', 'Ticket URL', 'Ticket phone', 'External URL', 'Notes', 'Tour', 'Status', 'Related ID', 'Related URL');
	if ($with_zones) $columns[] = 'Show timezone';
	return $columns;
}

function gigpress_csv_reference() {
	$fields = array(
		'Date' => array(__('Required date in YYYY-MM-DD format.', 'gigpress'), '2026-10-03'),
		'Time' => array(__('Leave blank for no time, or use 24-hour HH:MM:SS. Use 00:00:00 for actual midnight.', 'gigpress'), '19:30:00'),
		'End date' => array(__('Leave blank for a single-day show, or use YYYY-MM-DD on or after Date.', 'gigpress'), '2026-10-04'),
		'Artist' => array(__('Required text.', 'gigpress'), 'The Example Band'),
		'Artist URL' => array(__('Optional URL.', 'gigpress'), 'https://example.test/artist'),
		'Venue' => array(__('Required text.', 'gigpress'), 'The Test Hall'),
		'Address' => array(__('Optional text.', 'gigpress'), '1 Example Street'),
		'City' => array(__('Required text.', 'gigpress'), 'Vienna'),
		'State' => array(__('Optional text.', 'gigpress'), 'Vienna'),
		'Postal code' => array(__('Optional text; preserve leading zeroes.', 'gigpress'), '01010'),
		'Country' => array(__('Required supported two-letter country code.', 'gigpress'), 'AT'),
		'Venue phone' => array(__('Optional text; preserve a leading plus sign.', 'gigpress'), '+43 1 555 0100'),
		'Venue URL' => array(__('Optional URL.', 'gigpress'), 'https://example.test/venue'),
		'Admittance' => array(__('Optional text.', 'gigpress'), 'All ages'),
		'Price' => array(__('Optional text.', 'gigpress'), '€24'),
		'Ticket URL' => array(__('Optional URL.', 'gigpress'), 'https://tickets.example.test/show'),
		'Ticket phone' => array(__('Optional text; preserve a leading plus sign.', 'gigpress'), '+43 1 555 0123'),
		'External URL' => array(__('Optional URL.', 'gigpress'), 'https://example.test/event'),
		'Notes' => array(__('Optional text; CSV quoting preserves commas, quotes, and line breaks.', 'gigpress'), '"Doors open, 19:00"'),
		'Tour' => array(__('Optional text.', 'gigpress'), 'Autumn Tour'),
		'Status' => array(__('Blank defaults to Active; otherwise use Active, Sold Out, or Cancelled.', 'gigpress'), 'active / soldout / cancelled'),
		'Related ID' => array(__('Optional positive WordPress post ID; used only when related-post import is checked.', 'gigpress'), '123'),
		'Related URL' => array(__('Optional exported reference URL; import associations use Related ID.', 'gigpress'), 'https://example.test/post/123'),
	);
	$reference = array();
	foreach (gigpress_csv_columns() as $column) {
		if (isset($fields[$column])) $reference[] = array('column' => $column, 'format' => $fields[$column][0], 'example' => $fields[$column][1]);
	}
	return $reference;
}

function gigpress_csv_statuses() { return array('active', 'soldout', 'cancelled'); }

function gigpress_csv_scalar($row, $column) {
	if (!array_key_exists($column, $row) || !is_scalar($row[$column])) return null;
	return (string) $row[$column];
}

function gigpress_csv_valid_optional_url(string $value): bool {
	if ($value === '') return true;
	if (preg_match('/[\x00-\x20\x7f\\\\]/', $value)) return false;
	$parts = wp_parse_url($value);
	if (!is_array($parts) || empty($parts['host']) || empty($parts['scheme'])) return false;
	if (!in_array(strtolower($parts['scheme']), array('http', 'https'), true)) return false;
	return esc_url_raw($value, array('http', 'https')) === $value;
}

function gigpress_csv_identity(array $values) {
	return implode(' — ', array_filter(array($values['Artist'] ?? '', $values['Date'] ?? '', $values['Venue'] ?? ''), function ($part) { return $part !== ''; }));
}

function gigpress_csv_field_limits(): array {
	return array(
		'Artist' => 255, 'Artist URL' => 255, 'Venue' => 255, 'Address' => 255, 'City' => 255,
		'State' => 255, 'Postal code' => 32, 'Country' => 2, 'Venue phone' => 255, 'Venue URL' => 255,
		'Admittance' => 255, 'Price' => 255, 'Ticket URL' => 255, 'Ticket phone' => 255,
		'External URL' => 255, 'Tour' => 255, 'Status' => 32,
	);
}

function gigpress_csv_exceeds_character_limit(string $value, int $limit): bool {
	if (function_exists('mb_strlen')) return mb_strlen($value, 'UTF-8') > $limit;
	return preg_match('/\A.{0,' . $limit . '}\z/us', $value) !== 1;
}

function gigpress_csv_detail($group, $row, $identity, $field, $reason, $next_step) {
	return array('group' => $group, 'row' => (int) $row, 'identity' => (string) $identity, 'field' => (string) $field,
		'reason' => (string) $reason, 'next_step' => (string) $next_step);
}

function gigpress_csv_validate_headers(array $headers) {
	if (isset($headers[0]) && is_string($headers[0])) $headers[0] = preg_replace('/\A\xEF\xBB\xBF/', '', $headers[0]);
	$valid = array_values($headers) === gigpress_csv_columns() || array_values($headers) === gigpress_csv_columns(true);
	return array('valid' => $valid, 'headers' => array_values($headers),
		'error' => $valid ? null : __('Keep the 23 GigPress headers in order. Only Show timezone may follow as column 24.', 'gigpress'),
		'next_step' => $valid ? null : __('Export a fresh GigPress CSV template and keep its headers unchanged.', 'gigpress'));
}

/* RFC 4180 style parsing with exact cell preservation, including quoted newlines. */
function gigpress_csv_read_table(string $contents, string $separator, int $width, ?int $max_rows): array {
	if ($contents === '') return array('error' => __('The CSV file is empty.', 'gigpress'), 'next_step' => __('Choose a nonempty UTF-8 CSV file.', 'gigpress'));
	if (strncmp($contents, "\xFF\xFE", 2) === 0 || strncmp($contents, "\xFE\xFF", 2) === 0 || strpos($contents, "\0") !== false || preg_match('//u', $contents) !== 1) {
		return array('error' => __('The CSV must use valid UTF-8 text.', 'gigpress'), 'next_step' => __('Re-export the file as UTF-8 CSV. Do not convert or normalize its values.', 'gigpress'));
	}
	$bom = "\xEF\xBB\xBF";
	$firstBom = strncmp($contents, $bom, 3) === 0 ? 3 : 0;
	if (strpos(substr($contents, $firstBom), $bom) !== false) return array('error' => __('A UTF-8 byte order mark is only allowed at the start of the header.', 'gigpress'), 'next_step' => __('Remove any later byte order marks and try again.', 'gigpress'));
	if ($firstBom) $contents = substr($contents, 3);
	// Keep at most one extra cell so over-wide records are still reported as invalid.
	$cellLimit = $width + 1;
	$rows = array(); $row = array(); $field = ''; $quoted = false; $closed = false; $length = strlen($contents);
	for ($i = 0; $i < $length; $i++) {
		// Completed rows include the header. Stop before collecting another show row.
		if ($max_rows !== null && count($rows) > $max_rows) return gigpress_csv_row_limit_error();
		$ch = $contents[$i];
		if ($quoted) {
			if ($ch === '"') {
				if ($i + 1 < $length && $contents[$i + 1] === '"') { $field .= '"'; $i++; }
				else { $quoted = false; $closed = true; }
			} else $field .= $ch;
			continue;
		}
		if ($closed && $ch !== $separator && $ch !== "\r" && $ch !== "\n") return array('error' => __('The CSV has malformed quoted fields.', 'gigpress'), 'next_step' => __('Correct the quoting and export the file as UTF-8 CSV.', 'gigpress'));
		if ($ch === '"' && $field === '' && !$closed) { $quoted = true; continue; }
		if ($ch === '"') return array('error' => __('The CSV has malformed quoted fields.', 'gigpress'), 'next_step' => __('Correct the quoting and export the file as UTF-8 CSV.', 'gigpress'));
		if ($ch === $separator) {
			if (count($row) < $cellLimit) $row[] = $field;
			$field = ''; $closed = false; continue;
		}
		if ($ch === "\r" || $ch === "\n") {
			if (count($row) < $cellLimit) $row[] = $field;
			$rows[] = $row; $row = array(); $field = ''; $closed = false;
			if ($ch === "\r" && $i + 1 < $length && $contents[$i + 1] === "\n") $i++;
			continue;
		}
		$field .= $ch;
	}
	if ($quoted) return array('error' => __('The CSV contains an unfinished quoted field.', 'gigpress'), 'next_step' => __('Close the quoted field and try again.', 'gigpress'));
	if ($field !== '' || $row || ($length > 0 && substr($contents, -1) !== "\n" && substr($contents, -1) !== "\r")) {
		if (count($row) < $cellLimit) $row[] = $field;
		$rows[] = $row;
	}
	if (!$rows || count($rows) < 2) return array('error' => __('The CSV must contain a header and at least one show.', 'gigpress'), 'next_step' => __('Add a show row beneath the header and try again.', 'gigpress'));
	$headers = array_shift($rows);
	return array('headers' => $headers, 'rows' => $rows, 'error' => null);
}

function gigpress_csv_decode(string $contents, ?int $max_rows = null) {
	$table = gigpress_csv_read_table($contents, ',', count(gigpress_csv_columns(true)), $max_rows);
	if ($table['error']) return $table;
	$headers = $table['headers'];
	$rows = $table['rows'];
	$headerResult = gigpress_csv_validate_headers($headers);
	if (!$headerResult['valid']) return array('error' => $headerResult['error'], 'next_step' => $headerResult['next_step']);
	$records = array();
	foreach ($rows as $index => $cells) {
		if (count($cells) !== count($headers)) {
			$partial = array();
			foreach ($headers as $cellIndex => $header) if (array_key_exists($cellIndex, $cells)) $partial[$header] = $cells[$cellIndex];
			$records[] = gigpress_csv_detail('rejected', $index + 2, gigpress_csv_identity($partial), 'CSV record', __('This record has a different number of cells than the header.', 'gigpress'), sprintf(__('Add or remove cells so this row has exactly %d values.', 'gigpress'), count($headers)));
			continue;
		}
		$records[] = array_combine($headers, $cells);
	}
	return array('headers' => $headers, 'records' => $records, 'error' => null);
}

function gigpress_csv_read_upload(string $path): array {
	if ($path === '' || !is_file($path) || !is_readable($path)) return array('error' => __('The uploaded file could not be read.', 'gigpress'), 'next_step' => __('Choose a readable CSV file and try again.'));
	$contents = file_get_contents($path, false, null, 0, GIGPRESS_CSV_MAX_BYTES + 1);
	if (!is_string($contents)) return array('error' => __('The uploaded file could not be read.', 'gigpress'), 'next_step' => __('Choose a readable CSV file and try again.'));
	if (strlen($contents) > GIGPRESS_CSV_MAX_BYTES) return array('error' => __('CSV import accepts files up to 2 MB.', 'gigpress'),
		'next_step' => __('Split the CSV into smaller files and try again.', 'gigpress'));
	return array('text' => $contents);
}

function gigpress_csv_parse_upload(string $path) {
	$file = gigpress_csv_read_upload($path);
	return isset($file['error']) ? $file : gigpress_csv_decode($file['text'], GIGPRESS_CSV_MAX_ROWS);
}

function gigpress_csv_validate_record(array $row, int $csv_row, bool $include_related) {
	$values = array();
	foreach (gigpress_csv_columns(array_key_exists('Show timezone', $row)) as $column) {
		$value = gigpress_csv_scalar($row, $column);
		if ($value === null) return gigpress_csv_detail('rejected', $csv_row, gigpress_csv_identity($values), $column,
			__('This value must be text.', 'gigpress'), __('Keep one text value in every CSV column.', 'gigpress'));
		if (preg_match('//u', $value) !== 1) return gigpress_csv_detail('rejected', $csv_row, gigpress_csv_identity($values), $column,
			__('This value is not valid UTF-8 text.', 'gigpress'), __('Save the CSV as UTF-8 without changing its values.', 'gigpress'));
		$values[$column] = $value;
	}
	$identity = gigpress_csv_identity($values);
	foreach (gigpress_csv_field_limits() as $column => $limit) {
		if (gigpress_csv_exceeds_character_limit($values[$column], $limit)) return gigpress_csv_detail('rejected', $csv_row, $identity, $column,
			sprintf(__('This value is longer than the %d-character storage limit.', 'gigpress'), $limit),
			sprintf(__('Shorten %1$s to %2$d characters or fewer and try again.', 'gigpress'), $column, $limit));
	}
	foreach (array('Artist URL', 'Venue URL', 'Ticket URL', 'External URL') as $column) {
		if ($values[$column] !== '' && !gigpress_csv_valid_optional_url($values[$column])) return gigpress_csv_detail('rejected', $csv_row, $identity, $column,
			__('Enter a valid absolute HTTP or HTTPS URL, or leave this field blank.', 'gigpress'),
			sprintf(__('Correct %s to a valid absolute HTTP or HTTPS URL, or clear the field.', 'gigpress'), $column));
	}
	global $gp_countries;
	if (!is_array($gp_countries) || !array_key_exists($values['Country'], $gp_countries)) return gigpress_csv_detail('rejected', $csv_row, $identity, 'Country',
		__('Use a supported two-letter country code.', 'gigpress'), __('Enter a country code such as AT instead of a country name.', 'gigpress'));
	if (strlen($values['Notes']) > 65535) return gigpress_csv_detail('rejected', $csv_row, $identity, 'Notes',
		__('This value is longer than the database text-field limit.', 'gigpress'), __('Shorten Notes to 65,535 UTF-8 bytes or fewer and try again.', 'gigpress'));
	$dateOk = preg_match('/\A([0-9]{4})-([0-9]{2})-([0-9]{2})\z/', $values['Date'], $date) && checkdate((int) $date[2], (int) $date[3], (int) $date[1]);
	if (!$dateOk) return gigpress_csv_detail('rejected', $csv_row, $identity, 'Date', __('Use a valid YYYY-MM-DD date.', 'gigpress'), __('Correct Date to a real calendar date in YYYY-MM-DD format.', 'gigpress'));
	$time = $values['Time'] === '' ? '00:00:01' : $values['Time'];
	if (!preg_match('/\A(?:[01][0-9]|2[0-3]):[0-5][0-9]:[0-5][0-9]\z/', $time)) return gigpress_csv_detail('rejected', $csv_row, $identity, 'Time', __('Use HH:MM:SS or leave Time blank.', 'gigpress'), __('Enter a 24-hour time with seconds, or leave Time blank.', 'gigpress'));
	$end = $values['End date'] === '' ? $values['Date'] : $values['End date'];
	$endOk = preg_match('/\A([0-9]{4})-([0-9]{2})-([0-9]{2})\z/', $end, $endDate) && checkdate((int) $endDate[2], (int) $endDate[3], (int) $endDate[1]) && $end >= $values['Date'];
	if (!$endOk) return gigpress_csv_detail('rejected', $csv_row, $identity, 'End date', __('Use a valid date on or after Date.', 'gigpress'), __('Correct End date or leave it blank for a single-day show.', 'gigpress'));
	$choice = $values['Show timezone'] ?? 'site';
	if ($choice === '' || ($choice !== 'site' && !gigpress_timezone_valid($choice))) {
		return gigpress_csv_detail('rejected', $csv_row, $identity, 'Show timezone', __('Invalid show timezone.', 'gigpress'),
			__('Enter a named timezone such as America/New_York or the exact word site for WordPress site time.', 'gigpress'));
	}
	$timezone = $choice === 'site' ? '' : $choice;
	$clock = gigpress_tour_clock($values['Date'], $end, $time, $timezone);
	if ($clock['problem']) return gigpress_csv_detail('rejected', $csv_row, $identity, $clock['reason'] === 'range' ? 'Date' : 'Time',
		$clock['problem'], __('Check both local dates and the show timezone, or leave Time blank.', 'gigpress'));
	foreach (array('Artist', 'Venue', 'City', 'Country') as $required) if ($values[$required] === '') return gigpress_csv_detail('rejected', $csv_row, $identity, $required, __('This field is required.', 'gigpress'), __('Fill in this required show identity field.', 'gigpress'));
	$status = $values['Status'] === '' ? 'active' : strtolower($values['Status']);
	if (!in_array($status, gigpress_csv_statuses(), true)) {
		$reason = $status === '0' ? __('This legacy status needs manual correction to Active, Sold Out, or Cancelled before import.', 'gigpress') : __('Use Active, Sold Out, or Cancelled.', 'gigpress');
		return gigpress_csv_detail('rejected', $csv_row, $identity, 'Status', $reason, __('Correct Status to Active, Sold Out, or Cancelled.', 'gigpress'));
	}
	$related = 0;
	if ($include_related && $values['Related ID'] !== '') {
		if (!ctype_digit($values['Related ID']) || (int) $values['Related ID'] < 1) return gigpress_csv_detail('rejected', $csv_row, $identity, 'Related ID', __('Related ID must identify a post you can edit.', 'gigpress'), __('Clear Related ID or enter an editable WordPress post ID.', 'gigpress'));
		$postId = (int) $values['Related ID'];
		if (!current_user_can('edit_post', $postId) || !get_post($postId)) return gigpress_csv_detail('rejected', $csv_row, $identity, 'Related ID', __('Related ID must identify a post you can edit.', 'gigpress'), __('Choose a WordPress post your account can edit, or clear Related ID.', 'gigpress'));
		$related = $postId;
	}
	return array('group' => 'prepared', 'row' => $csv_row, 'identity' => $identity, 'values' => $values, 'date' => $values['Date'], 'time' => $time,
		'timezone' => $timezone, 'clock_signature' => $clock['signature'], 'description' => $clock['description'],
		'end_date' => $end, 'multi' => $values['End date'] === '' ? 0 : 1, 'status' => $status, 'related' => $related);
}

/* Keep the Plan 05-01 preparation contract available to migration tracers. */
function gigpress_csv_prepare_record(array $row, int $csv_row, bool $include_related) {
	return gigpress_csv_validate_record($row, $csv_row, $include_related);
}

function gigpress_csv_query_value($sql, $field) {
	global $wpdb;
	$wpdb->last_error = '';
	$value = $wpdb->get_var($sql);
	if ($wpdb->last_error !== '') return array('ok' => false, 'value' => null);
	return array('ok' => true, 'value' => $value);
}

function gigpress_csv_verified_insert($table, array $values, array $formats, $id_column, array $expected, $failure_reason, $row, $identity) {
	global $wpdb;
	$wpdb->last_error = '';
	$result = $wpdb->insert($table, $values, $formats);
	if ($result !== 1 || (int) $wpdb->insert_id < 1 || $wpdb->last_error !== '') return array('ok' => false, 'detail' => gigpress_csv_detail('failed', $row, $identity, '', $failure_reason, __('Correct the cause and retry this import; completed related records will be reused.', 'gigpress')));
	$id = (int) $wpdb->insert_id;
	$wpdb->last_error = '';
	$stored = $wpdb->get_row($wpdb->prepare("SELECT * FROM {$table} WHERE {$id_column} = %d", $id), ARRAY_A);
	if ($wpdb->last_error !== '' || !is_array($stored)) return array('ok' => false, 'detail' => gigpress_csv_detail('failed', $row, $identity, '', __('A saved record could not be verified.', 'gigpress'), __('Retry the import; already saved records will be checked and reused.', 'gigpress')));
	foreach ($expected as $key => $value) if (!array_key_exists($key, $stored) || (string) $stored[$key] !== (string) $value) return array('ok' => false, 'detail' => gigpress_csv_detail('failed', $row, $identity, '', __('A saved record did not match the imported values.', 'gigpress'), __('Retry the import after checking the database; existing records will not be overwritten.', 'gigpress')));
	return array('ok' => true, 'id' => $id);
}

/** The import mode is a review decision. It never comes from a column or a saved mapping. */
function gigpress_csv_can_import($publication): bool {
	return is_string($publication) && gigpress_can_change_show(array('show_publication' => $publication));
}

function gigpress_csv_mode_error(): array {
	return gigpress_csv_import_result(array(), array(
		'reason' => __('The import choice changed or is unavailable for your account. No shows were imported.', 'gigpress'),
		'next_step' => __('Upload the file again to review it as drafts. Only publishers can choose immediate publication.', 'gigpress'),
	));
}

function gigpress_csv_persist_record(array $prepared, bool $preview = false, string $publication = 'draft') {
	if ($preview) return gigpress_csv_write_record($prepared, true);
	return gigpress_with_data_lock(function () use ($prepared, $publication) { return gigpress_csv_write_record($prepared, false, $publication); }, function () use ($prepared) {
		return gigpress_csv_detail('failed', $prepared['row'] ?? 0, $prepared['identity'] ?? '', '', __('Another GigPress data change is in progress.', 'gigpress'), __('Retry this import; completed records will be checked and reused.', 'gigpress'));
	});
}

/** Same local slot, different saved meaning. Leave both the show and venue alone. */
function gigpress_csv_zone_conflict(array $prepared, string $existing, ?int $earlier = null): array {
	return gigpress_csv_detail('conflict', $prepared['row'], $prepared['identity'], 'Show timezone',
		$earlier === null ? __('A saved show has this local time with a different timezone.', 'gigpress')
			: sprintf(__('Row %d has this local time with a different timezone.', 'gigpress'), $earlier),
		__('Check the timezone or change the performance details and preview the file again.', 'gigpress'))
		+ array('differences' => array('Show timezone' => array($existing === '' ? 'site' : $existing,
			$prepared['timezone'] === '' ? 'site' : $prepared['timezone'])))
		+ ($earlier === null ? array() : array('earlier_row' => $earlier));
}

function gigpress_csv_clock_changed(array $prepared): array {
	return gigpress_csv_detail('conflict', $prepared['row'], $prepared['identity'], 'Show timezone',
		__('The timezone or local clock changed after review.', 'gigpress'),
		__('Check the local time and preview the row again.', 'gigpress'));
}

function gigpress_csv_write_record(array $prepared, bool $preview = false, string $publication = 'draft') {
	global $wpdb;
	if (($prepared['group'] ?? '') !== 'prepared' || !isset($prepared['values'])) return gigpress_csv_detail('failed', $prepared['row'] ?? 0, $prepared['identity'] ?? '', '', __('The row could not be prepared.', 'gigpress'), __('Correct the row and retry the import.', 'gigpress'));
	$v = $prepared['values']; $row = (int) $prepared['row']; $identity = (string) ($prepared['identity'] ?? gigpress_csv_identity($v));
	if (!$preview) {
		$denied = static fn() => gigpress_csv_detail('failed', $row, $identity, '',
			__('You no longer have permission for this import.', 'gigpress'), __('Check your access and review the file again.', 'gigpress'));
		if (!gigpress_csv_can_import($publication)) return $denied();
		$clock = gigpress_tour_clock($prepared['date'], $prepared['end_date'], $prepared['time'], $prepared['timezone']);
		if (!$clock['signature'] || $clock['signature'] !== $prepared['clock_signature']) return gigpress_csv_clock_changed($prepared);
	}
	$artistQ = gigpress_csv_query_value($wpdb->prepare('SELECT artist_id FROM ' . GIGPRESS_ARTISTS . ' WHERE artist_name = %s LIMIT 1', $v['Artist']), 'artist_id');
	$venueQ = gigpress_csv_query_value($wpdb->prepare('SELECT venue_id FROM ' . GIGPRESS_VENUES . ' WHERE venue_name = %s AND venue_city = %s AND venue_country = %s LIMIT 1', $v['Venue'], $v['City'], $v['Country']), 'venue_id');
	if (!$artistQ['ok'] || !$venueQ['ok']) return gigpress_csv_detail('failed', $row, $identity, '', __('A related record could not be checked.', 'gigpress'), __('Retry the import; no matching show was changed.', 'gigpress'));
	$artistId = (int) $artistQ['value']; $venueId = (int) $venueQ['value']; $tourId = 0;
	// Check venue identity before any writes, including creation of artists and tours.
	if ($venueId) {
		$wpdb->last_error = '';
		$stored = $wpdb->get_row($wpdb->prepare('SELECT * FROM ' . GIGPRESS_VENUES . ' WHERE venue_id = %d', $venueId), ARRAY_A);
		if ($wpdb->last_error !== '' || !is_array($stored)) return gigpress_csv_detail('failed', $row, $identity, 'Venue', __('The existing venue could not be checked.', 'gigpress'), __('Retry after the database issue is resolved.', 'gigpress'));
		$conflicts = array();
		foreach (array('venue_address' => 'Address', 'venue_state' => 'State', 'venue_postal_code' => 'Postal code', 'venue_phone' => 'Venue phone', 'venue_url' => 'Venue URL') as $column => $label) {
			if ((string) ($stored[$column] ?? '') !== $v[$label]) $conflicts[$label] = array((string) ($stored[$column] ?? ''), $v[$label]);
		}
		if ($conflicts) return gigpress_csv_detail('conflict', $row, $identity, implode(', ', array_keys($conflicts)),
			__('Existing venue details differ. No records were changed for this row.', 'gigpress'),
			__('Reconcile the CSV with the existing venue, or use a distinct venue name before retrying.', 'gigpress')) + array('differences' => $conflicts);
	}
	if ($v['Tour'] !== '') {
		$tourQ = gigpress_csv_query_value($wpdb->prepare("SELECT tour_id FROM " . GIGPRESS_TOURS . " WHERE tour_name = %s AND tour_status = 'active' LIMIT 1", $v['Tour']), 'tour_id');
		if (!$tourQ['ok']) return gigpress_csv_detail('failed', $row, $identity, '', __('The tour could not be checked.', 'gigpress'), __('Retry the import; completed related records will be reused.', 'gigpress'));
		$tourId = (int) $tourQ['value'];
	}
	if ($artistId && $venueId) {
		// Prefer a conflicting choice if older data contains more than one occupant of the slot.
		$duplicate = $wpdb->get_row($wpdb->prepare("SELECT show_id, show_timezone FROM " . GIGPRESS_SHOWS
			. " WHERE show_artist_id = %d AND show_date = %s AND show_time = %s AND show_venue_id = %d AND show_status != 'deleted'"
			. " ORDER BY (show_timezone <> %s) DESC, show_id LIMIT 1", $artistId, $prepared['date'], $prepared['time'], $venueId, $prepared['timezone']), ARRAY_A);
		if ($wpdb->last_error !== '') return gigpress_csv_detail('failed', $row, $identity, '', __('The matching show could not be checked.', 'gigpress'), __('Retry the import after the database issue is resolved.', 'gigpress'));
		if ($duplicate) {
			$detail = $duplicate['show_timezone'] !== $prepared['timezone']
				? gigpress_csv_zone_conflict($prepared, $duplicate['show_timezone'])
				: gigpress_csv_detail('duplicate', $row, $identity, 'Artist, Date, Time, Venue', __('A matching show already exists and was left unchanged.', 'gigpress'), __('Review the existing show or change its date, time, artist, or venue before retrying.', 'gigpress'));
			return $detail + array('show_id' => (int) $duplicate['show_id']);
		}
	}
	if ($preview) return gigpress_csv_detail('ready', $row, $identity, '', __('Ready to import. Missing related records will be created.', 'gigpress'), __('Confirm the reviewed rows to import them.', 'gigpress'));
	if (!$artistId) {
		$alpha = preg_replace('/^the /i', '', strtolower($v['Artist']));
		// If a later insert fails, even a public import must not expose unbooked names.
		$artist = array('artist_name' => $v['Artist'], 'artist_alpha' => $alpha, 'artist_url' => $v['Artist URL'], 'artist_staged' => 1);
		$created = gigpress_csv_verified_insert(GIGPRESS_ARTISTS, $artist, array('%s', '%s', '%s', '%d'), 'artist_id', $artist, __('Artist could not be saved.', 'gigpress'), $row, $identity);
		if (!$created['ok']) return $created['detail']; $artistId = $created['id'];
	}
	if ($v['Tour'] !== '' && !$tourId) {
		$tour = array('tour_name' => $v['Tour'], 'tour_status' => 'active', 'tour_staged' => 1);
		$created = gigpress_csv_verified_insert(GIGPRESS_TOURS, $tour, array('%s', '%s', '%d'), 'tour_id', $tour, __('Tour could not be saved.', 'gigpress'), $row, $identity);
		if (!$created['ok']) return $created['detail']; $tourId = $created['id'];
	}
	if (!$venueId) {
		$venue = array('venue_name' => $v['Venue'], 'venue_address' => $v['Address'], 'venue_city' => $v['City'], 'venue_state' => $v['State'], 'venue_postal_code' => $v['Postal code'], 'venue_country' => $v['Country'], 'venue_phone' => $v['Venue phone'], 'venue_url' => $v['Venue URL']);
		$venue['venue_staged'] = 1;
		$created = gigpress_csv_verified_insert(GIGPRESS_VENUES, $venue, array_fill(0, count($venue), '%s'), 'venue_id', $venue, __('Venue could not be saved.', 'gigpress'), $row, $identity);
		if (!$created['ok']) return $created['detail']; $venueId = $created['id'];
	}
	$show = array('show_timezone' => $prepared['timezone'], 'show_date' => $prepared['date'], 'show_time' => $prepared['time'], 'show_multi' => $prepared['multi'], 'show_expire' => $prepared['end_date'],
		'show_artist_id' => $artistId, 'show_venue_id' => $venueId, 'show_tour_id' => $tourId, 'show_ages' => $v['Admittance'], 'show_price' => $v['Price'],
		'show_tix_url' => $v['Ticket URL'], 'show_tix_phone' => $v['Ticket phone'], 'show_external_url' => $v['External URL'], 'show_notes' => $v['Notes'],
		'show_publication' => $publication, 'show_status' => $prepared['status'], 'show_related' => (string) $prepared['related']);
	$formats = array(); foreach ($show as $field => $value) $formats[] = in_array($field, array('show_multi', 'show_artist_id', 'show_venue_id', 'show_tour_id', 'show_related'), true) ? '%d' : '%s';
	if (!gigpress_csv_can_import($publication)) return $denied();
	$created = gigpress_csv_verified_insert(GIGPRESS_SHOWS, $show, $formats, 'show_id', $show, __('Show could not be saved.', 'gigpress'), $row, $identity);
	if (!$created['ok']) return $created['detail'];
	return array_merge(gigpress_csv_detail('imported', $row, $identity, '', __('Show imported and verified.', 'gigpress'), __('Review the imported show in GigPress.', 'gigpress')),
		array('show_id' => $created['id'], 'artist_id' => $artistId, 'venue_id' => $venueId, 'tour_id' => $tourId));
}

function gigpress_csv_import_records(array $records, bool $include_related = false, string $publication = 'draft') {
	$validated = array();
	foreach ($records as $index => $record) {
		$number = $index + 2;
		if (isset($record['group']) && $record['group'] === 'rejected') { $validated[] = $record; continue; }
		$validated[] = gigpress_csv_validate_record((array) $record, $number, $include_related);
	}
	$outcomes = array();
	foreach ($validated as $record) $outcomes[] = ($record['group'] ?? '') === 'prepared' ? gigpress_csv_persist_record($record, false, $publication) : $record;
	return array('publication' => $publication) + gigpress_csv_import_result($outcomes);
}

function gigpress_csv_import_result(array $records, ?array $file_error = null) {
	$groups = array('imported' => array(), 'duplicate' => array(), 'conflict' => array(), 'rejected' => array(), 'failed' => array(), 'skipped' => array());
	foreach ($records as $record) {
		$group = is_array($record) ? ($record['group'] ?? '') : '';
		if (!isset($groups[$group])) $group = 'failed';
		$groups[$group][] = $record;
	}
	return array('counts' => array_map('count', $groups),
		'total' => count($records), 'records' => $groups, 'file_error' => $file_error);
}

function gigpress_csv_validate_upload(array $file, array $request) {
	if (($request['method'] ?? '') !== 'POST' || ($request['action'] ?? '') !== 'import') return array('valid' => false, 'reason' => __('The import request was not valid.', 'gigpress'), 'next_step' => __('Reload the import page and submit the form again.', 'gigpress'));
	if (count($_FILES) !== 1 || !array_key_exists('gp_import', $_FILES) || !is_array($file)) return array('valid' => false, 'reason' => __('Choose one CSV file to import.', 'gigpress'), 'next_step' => __('Select a single .csv file and try again.', 'gigpress'));
	foreach (array('name', 'tmp_name', 'error', 'size') as $key) if (!isset($file[$key]) || !is_scalar($file[$key])) return array('valid' => false, 'reason' => __('The uploaded file details are incomplete.', 'gigpress'), 'next_step' => __('Choose the CSV file again and retry.', 'gigpress'));
	$name = (string) $file['name']; $path = (string) $file['tmp_name']; $error = (int) $file['error'];
	$owned = $path !== '' && is_uploaded_file($path);
	$limit = min((int) wp_max_upload_size(), GIGPRESS_CSV_MAX_BYTES);
	if ($error !== UPLOAD_ERR_OK) return array('valid' => false, 'owned' => $owned, 'path' => $owned ? $path : '',
		'reason' => sprintf(__('The file upload did not complete. The current upload limit is %s.', 'gigpress'), size_format($limit)),
		'next_step' => sprintf(__('Choose the CSV file again with a size no larger than %s.', 'gigpress'), size_format($limit)), 'limit' => $limit);
	if (!$owned) return array('valid' => false, 'reason' => __('The file was not received through an authenticated upload.', 'gigpress'), 'next_step' => __('Submit the file through the GigPress import form.', 'gigpress'));
	if (!preg_match('/\.csv\z/i', $name)) return array('valid' => false, 'owned' => true, 'path' => $path, 'reason' => __('Choose a file with a .csv extension.', 'gigpress'), 'next_step' => __('Export the file as comma-delimited UTF-8 CSV and try again.', 'gigpress'));
	$actual = filesize($path); $reported = (int) $file['size'];
	if ($limit < 1 || $actual === false || $reported < 1 || $actual < 1 || $actual > $limit || $reported > $limit) return array('valid' => false, 'owned' => true, 'path' => $path,
		'reason' => $actual === 0 ? __('The CSV file is empty.', 'gigpress') : sprintf(__('The file exceeds the current upload limit of %s.', 'gigpress'), size_format($limit)),
		'next_step' => sprintf(__('Choose a nonempty CSV file no larger than %s.', 'gigpress'), size_format($limit)), 'limit' => $limit);
	if (!is_readable($path)) return array('valid' => false, 'owned' => true, 'path' => $path, 'reason' => __('The uploaded file could not be read.', 'gigpress'), 'next_step' => __('Choose a readable CSV file and retry.'));
	return array('valid' => true, 'owned' => true, 'path' => $path, 'name' => $name, 'limit' => $limit);
}

function gigpress_csv_import_request() {
	if (!gigpress_csv_user_can_manage() || ($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST' || !isset($_POST['gpaction']) || !is_string($_POST['gpaction']) || !in_array(wp_unslash($_POST['gpaction']), array('import', 'import-preview'), true)) {
		echo '<div class="error"><p>' . esc_html(__('You are not authorized to import shows.', 'gigpress')) . '</p></div>';
		return false;
	}
	$nonce = isset($_POST['_wpnonce']) && is_scalar($_POST['_wpnonce']) ? (string) wp_unslash($_POST['_wpnonce']) : '';
	if (!$nonce || !wp_verify_nonce($nonce, 'gigpress-action')) { echo '<div class="error"><p>' . esc_html(__('The import request expired. Reload the page and try again.', 'gigpress')) . '</p></div>'; return false; }
	$publication = $_POST['import_publication'] ?? 'draft';
	if (!gigpress_require_database_ready()) return false;
	$file = $_FILES['gp_import'] ?? array();
	$preview = wp_unslash($_POST['gpaction']) === 'import-preview';
	if ($preview) gigpress_csv_discard_preview(get_current_user_id());
	$upload = gigpress_csv_validate_upload((array) $file, array('method' => $_SERVER['REQUEST_METHOD'] ?? '', 'action' => 'import'));
	$result = null; $cleanupFailed = false;
	try {
		if (!$upload['valid']) $result = gigpress_csv_import_result(array(), array('reason' => $upload['reason'], 'next_step' => $upload['next_step'], 'name' => isset($file['name']) && is_scalar($file['name']) ? (string) $file['name'] : ''));
		// Legacy direct uploads have no confirmation screen and may only create drafts.
		elseif (!gigpress_csv_can_import($publication) || (!$preview && $publication !== 'draft')) $result = gigpress_csv_mode_error();
		elseif ($preview && ($_POST['custom_csv'] ?? '') === '1') {
			$source = gigpress_csv_read_upload($upload['path']);
			$result = isset($source['error'])
				? gigpress_csv_import_result(array(), array('reason' => $source['error'], 'next_step' => $source['next_step']))
				: gigpress_csv_start_mapping($source['text'], ($_POST['include_related'] ?? '') === 'y', $publication);
		} else {
			$parsed = gigpress_csv_parse_upload($upload['path']);
			if (!empty($parsed['error'])) $result = gigpress_csv_import_result(array(), array('reason' => $parsed['error'], 'next_step' => $parsed['next_step'] ?? '', 'name' => $upload['name']));
			else {
				$includeRelated = isset($_POST['include_related']) && is_scalar($_POST['include_related']) && wp_unslash((string) $_POST['include_related']) === 'y';
				$result = $preview ? gigpress_csv_create_preview($parsed['records'], $includeRelated, $publication) : gigpress_csv_import_records($parsed['records'], $includeRelated);
			}
		}
	} finally {
		if (!empty($upload['owned']) && !empty($upload['path']) && is_file($upload['path']) && !@unlink($upload['path'])) $cleanupFailed = true;
	}
	if ($cleanupFailed) { $result['file_error'] = array('reason' => __('The temporary upload could not be removed after processing.', 'gigpress'), 'next_step' => __('Ask the site administrator to remove the temporary upload safely.', 'gigpress')); }
	if ($preview) return $result;
	$labels = array('imported' => __('imported', 'gigpress'), 'duplicate' => __('duplicates', 'gigpress'), 'conflict' => __('conflicts', 'gigpress'), 'rejected' => __('rejected', 'gigpress'), 'failed' => __('failed', 'gigpress'), 'skipped' => __('skipped', 'gigpress'));
	echo '<section class="gigpress-csv-results"><h4>' . esc_html(__('Import results', 'gigpress')) . '</h4><ul>';
	foreach ($result['counts'] as $group => $count) echo '<li>' . esc_html((string) $count . ' ' . $labels[$group]) . '</li>';
	echo '</ul>';
	if ($result['file_error']) {
		$name = isset($result['file_error']['name']) ? ' ' . sprintf(__('File: %s.', 'gigpress'), $result['file_error']['name']) : '';
		echo '<p class="error">' . esc_html(($result['file_error']['reason'] ?? __('The file could not be imported.', 'gigpress')) . $name) . '</p>';
		if (!empty($result['file_error']['next_step'])) echo '<p>' . esc_html($result['file_error']['next_step']) . '</p>';
	}
	foreach ($result['records'] as $items) foreach ($items as $item) {
		$detail = sprintf(__('Row %1$d: %2$s', 'gigpress'), (int) ($item['row'] ?? 0), (string) ($item['identity'] ?? ''));
		if (!empty($item['field'])) $detail .= ' — ' . (string) $item['field'];
		if (!empty($item['reason'])) $detail .= ' — ' . (string) $item['reason'];
		echo '<p>' . esc_html($detail) . '</p>';
		if (!empty($item['next_step'])) echo '<p>' . esc_html((string) $item['next_step']) . '</p>';
	}
	echo '</section>';
	return $result;
}
