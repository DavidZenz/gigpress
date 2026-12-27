<?php
/* Custom files keep positional columns until the user has reviewed the mapping. */
const GIGPRESS_CSV_SOURCE_COLUMNS = 100;
const GIGPRESS_CSV_SEPARATORS = array('comma' => ',', 'semicolon' => ';', 'tab' => "\t");
const GIGPRESS_CSV_DATE_FORMATS = array('YYYY-MM-DD' => 'Y-m-d', 'DD.MM.YYYY' => 'd.m.Y', 'DD/MM/YYYY' => 'd/m/Y', 'MM/DD/YYYY' => 'm/d/Y');

function gigpress_csv_source(string $text, string $delimiter): array {
	if (!isset(GIGPRESS_CSV_SEPARATORS[$delimiter])) return array('error' => __('Choose comma, semicolon or tab.', 'gigpress'));
	$table = gigpress_csv_read_table($text, GIGPRESS_CSV_SEPARATORS[$delimiter], GIGPRESS_CSV_SOURCE_COLUMNS, GIGPRESS_CSV_MAX_ROWS);
	if ($table['error']) return $table;
	$width = count($table['headers']);
	if ($width > GIGPRESS_CSV_SOURCE_COLUMNS) return array('error' => __('The custom CSV header exceeds 100 columns. Remove unused columns and upload it again.', 'gigpress'));
	if ($width < 2) return array('error' => __('Only one column was found. Check the separator and the header row.', 'gigpress'));
	return $table;
}

function gigpress_csv_detect_separator(string $text): string {
	// Compare actual records, so separators inside quoted notes do not count.
	$score = array();
	foreach (GIGPRESS_CSV_SEPARATORS as $name => $char) {
		$table = gigpress_csv_source($text, $name);
		if ($table['error']) continue;
		$width = count($table['headers']);
		$matching = 0;
		foreach (array_slice($table['rows'], 0, 5) as $row) {
			if (count($row) === $width) $matching++;
		}
		$score[$name] = array($matching, $width);
		unset($table);
	}
	if (!$score) {
		// Still report the original parse error for the likeliest separator.
		$header = strtok($text, "\r\n");
		foreach (GIGPRESS_CSV_SEPARATORS as $name => $char) $score[$name] = substr_count((string) $header, $char);
	}
	$best = array_keys($score, max($score), true);
	return count($best) === 1 ? $best[0] : '';
}

function gigpress_csv_suggest_mapping(array $headers): array {
	$known = array('band' => 'Artist', 'artist name' => 'Artist', 'location' => 'Venue', 'venue name' => 'Venue',
		'town' => 'City', 'show date' => 'Date', 'start date' => 'Date', 'show time' => 'Time', 'start time' => 'Time',
		'country code' => 'Country', 'zip' => 'Postal code', 'zip code' => 'Postal code', 'tour name' => 'Tour');
	foreach (gigpress_csv_columns(true) as $field) $known[strtolower($field)] = $field;
	$map = array();
	foreach ($headers as $label) {
		$key = strtolower(trim(preg_replace('/[\s_-]+/', ' ', $label)));
		$map[] = $known[$key] ?? '-';
	}
	// A repeated destination needs an explicit choice, even for two different aliases.
	$counts = array_count_values($map);
	foreach ($map as $index => $field) {
		if ($field !== '-' && $counts[$field] > 1) $map[$index] = '';
	}
	return $map;
}

function gigpress_csv_mapping_errors(array $headers, array $map, string $format): array {
	$errors = array();
	$fields = gigpress_csv_columns(true);
	$assigned = array();
	if (count($map) !== count($headers)) $errors[] = __('Review every source column, including the ones to ignore.', 'gigpress');
	foreach ($headers as $i => $label) {
		$field = $map[$i] ?? '';
		if ($field === '-') continue;
		if (!in_array($field, $fields, true)) {
			$errors[] = sprintf(__('Column %d needs a destination or an explicit Ignore choice.', 'gigpress'), $i + 1);
		} elseif (isset($assigned[$field])) {
			$errors[] = sprintf(__('Both columns %1$d and %2$d map to %3$s. Choose just one.', 'gigpress'), $assigned[$field], $i + 1, $field);
		} else {
			$assigned[$field] = $i + 1;
		}
	}
	foreach (array('Date', 'Artist', 'Venue', 'City', 'Country') as $field) {
		if (!isset($assigned[$field])) $errors[] = sprintf(__('Map a column to %s.', 'gigpress'), $field);
	}
	if (!isset(GIGPRESS_CSV_DATE_FORMATS[$format])) $errors[] = __('Choose the date format used throughout this file.', 'gigpress');
	return $errors;
}

/* Return null on a format mismatch. Never roll an invalid date into another month. */
function gigpress_csv_normalize_date(string $value, string $format): ?string {
	$pattern = GIGPRESS_CSV_DATE_FORMATS[$format];
	$date = DateTimeImmutable::createFromFormat('!' . $pattern, $value, new DateTimeZone('UTC'));
	if (!$date || $date->format($pattern) !== $value || $date->format('Y') === '0000') return null;
	return $date->format('Y-m-d');
}

function gigpress_csv_map_record(array $cells, array $map, string $format, int $row): array {
	if (count($cells) !== count($map)) {
		return gigpress_csv_detail('rejected', $row, '', 'CSV record',
			__('This record has a different number of cells than the header.', 'gigpress'),
			sprintf(__('Correct the source row to contain %d values.', 'gigpress'), count($map)));
	}
	$values = array_fill_keys(gigpress_csv_columns(), '');
	foreach ($map as $i => $field) {
		if ($field !== '-') $values[$field] = $cells[$i];
	}
	foreach (array('Date', 'End date') as $field) {
		if ($field === 'End date' && $values[$field] === '') continue;
		$date = gigpress_csv_normalize_date($values[$field], $format);
		if ($date === null) {
			return gigpress_csv_detail('rejected', $row, gigpress_csv_identity($values), $field,
				sprintf(__('Expected a real calendar date in %s format.', 'gigpress'), $format),
				__('Check the source date or go back and change the date format.', 'gigpress'));
		}
		$values[$field] = $date;
	}
	if (preg_match('/\A[0-9]{2}:[0-9]{2}\z/', $values['Time'])) $values['Time'] .= ':00';
	return $values;
}

function gigpress_csv_ambiguous_date(string $value): bool {
	return preg_match('/\A(0[1-9]|1[0-2])\/(0[1-9]|1[0-2])\/[0-9]{4}\z/', $value, $parts) && $parts[1] !== $parts[2];
}
