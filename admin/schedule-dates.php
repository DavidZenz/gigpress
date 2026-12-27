<?php
require_once __DIR__ . '/tour-time.php';

/** Expand calendar dates before looking up shows or creating any records. */
const GIGPRESS_SCHEDULE_LIMIT = 100;

function gigpress_schedule_date(string $value): bool {
	return gigpress_show_calendar_date($value) !== false && $value >= '1000-01-01';
}

function gigpress_schedule_clock(string $value): ?string {
	if ($value === '') return '00:00:01';
	if (!preg_match('/\A(?:[01]\d|2[0-3]):[0-5]\d(?::[0-5]\d)?\z/', $value) || gigpress_time_is_unspecified($value)) return null;
	return strlen($value) === 5 ? $value . ':00' : $value;
}

/** Scheduling uses the site clock until a row has an explicit zone. */
function gigpress_schedule_time_problem(string $date, string $time): string {
	return match (gigpress_clock_problem($date, $time, wp_timezone())) {
		'gap' => sprintf(__('This time does not exist on %s. Choose another time.', 'gigpress'), $date),
		'overlap' => sprintf(__('This time occurs twice on %s. Choose another time.', 'gigpress'), $date),
		default => '',
	};
}

function gigpress_schedule_lines(string $text, string $field, array &$errors): array {
	$dates = array();
	if (strlen($text) > 4096) {
		$errors[$field] = __('This list is too long. Use a shorter list of dates.', 'gigpress');
		return array();
	}
	foreach (preg_split('/\r\n|\r|\n/', $text) as $index => $line) {
		$value = trim($line);
		if ($value === '') continue;
		if (!gigpress_schedule_date($value)) {
			$errors[$field] = sprintf(__('Enter a valid date on line %d using YYYY-MM-DD.', 'gigpress'), $index + 1);
			return array();
		}
		$dates[] = $value;
	}
	return $dates;
}

function gigpress_schedule_expand(array $input, array &$errors): array {
	if (!in_array($input['mode'], array('individual', 'weekly'), true)) {
		$errors['mode'] = __('Choose individual dates or a weekly schedule.', 'gigpress');
		return array();
	}
	$weekly = $input['mode'] === 'weekly';
	if ($weekly) {
		foreach (array('from', 'through') as $field) {
			if (!gigpress_schedule_date($input[$field])) $errors[$field] = __('Enter a valid date in YYYY-MM-DD format.', 'gigpress');
		}
		$days = $input['weekdays'];
		if (!$days || array_diff($days, array('1', '2', '3', '4', '5', '6', '7')) || count($days) !== count(array_unique($days))) {
			$errors['weekdays'] = __('Choose at least one weekday.', 'gigpress');
		}
		if ($errors) return array();
		if ($input['through'] < $input['from']) {
			$errors['through'] = __('The last date must be on or after the first.', 'gigpress');
			return array();
		}
		$excluded = array_fill_keys(gigpress_schedule_lines($input['exclude'], 'exclude', $errors), true);
		foreach ($excluded as $date => $_) {
			if ($date < $input['from'] || $date > $input['through'] || !in_array(gigpress_event_date($date)->format('N'), $days, true)) {
				$errors['exclude'] = sprintf(__('%s is outside the chosen weekdays or range.', 'gigpress'), $date);
				return array();
			}
		}
		$dates = array();
		$last = gigpress_event_date($input['through']);
		// At least one selected day per week. Stop at the first excess row even for a millennia-long range.
		for ($day = gigpress_event_date($input['from']); $day <= $last; $day = $day->modify('+1 day')) {
			$date = $day->format('Y-m-d');
			if (!isset($excluded[$date]) && in_array($day->format('N'), $days, true)) $dates[] = $date;
			if (count($dates) > GIGPRESS_SCHEDULE_LIMIT) break;
		}
	} else {
		$dates = gigpress_schedule_lines($input['dates'], 'dates', $errors);
	}
	$field = $weekly ? 'through' : 'dates';
	if (!$errors && !$dates) $errors[$field] = __('No performances remain. Add a date or change the schedule.', 'gigpress');
	if (count($dates) > GIGPRESS_SCHEDULE_LIMIT) {
		$errors[$field] = sprintf(__('Review up to %d performances at once. Shorten this schedule.', 'gigpress'), GIGPRESS_SCHEDULE_LIMIT);
	}
	sort($dates, SORT_STRING);
	return $errors ? array() : $dates;
}

/** Keep the editor's validators, but never call the single-show creator or change its defaults. */
function gigpress_schedule_shared(array $input, array &$errors): array {
	foreach (array('show_artist_id', 'show_venue_id', 'show_tour_id', 'show_related') as $field) {
		if ($input[$field] === 'new') $errors[$field] = __('Choose an existing entry for this schedule.', 'gigpress');
	}
	if ($errors) return array();
	$errors = gigpress_show_details_errors($input);
	if ($input['show_tour_id'] !== '0' && !isset($errors['show_tour_id'])) {
		$tour = gigpress_bulk_records(GIGPRESS_TOURS, 'tour_id', array($input['show_tour_id']), false);
		if (($tour[$input['show_tour_id']]['tour_status'] ?? '') !== 'active') $errors['show_tour_id'] = __('Choose an active tour.', 'gigpress');
	}
	if ($input['show_related'] !== '0' && !isset($errors['show_related'])) {
		$post = get_post((int) $input['show_related']);
		if (!$post || $post->post_type !== 'post' || !in_array($post->post_status, array('publish', 'future', 'pending', 'draft', 'private'), true)) {
			$errors['show_related'] = __('Choose an available post you can edit.', 'gigpress');
		}
	}
	$shared = array_intersect_key($input, array_flip(array('show_artist_id', 'show_tour_id', 'show_related', 'show_status')));
	foreach (array('show_price', 'show_ages', 'show_tix_phone', 'show_tix_url', 'show_external_url') as $field) {
		$value = trim($input[$field]);
		if (in_array($field, array('show_tix_url', 'show_external_url'), true)) {
			if ($value !== '' && (!gigpress_csv_valid_optional_url($value) || wp_parse_url($value, PHP_URL_USER) !== null)) {
				$errors[$field] = __('Enter a complete HTTP or HTTPS address without credentials.', 'gigpress');
			}
		} else $value = sanitize_text_field($value);
		if (mb_strlen($value) > 255) $errors[$field] = __('Use at most 255 characters.', 'gigpress');
		$shared[$field] = $value;
	}
	$shared['show_notes'] = wp_kses_post(trim($input['show_notes']));
	if (strlen($shared['show_notes']) > 65535) $errors['show_notes'] = __('Shorten the show notes.', 'gigpress');
	return $shared;
}

/** Artist is common to the batch. The remaining CSV identity includes the exact local second. */
function gigpress_schedule_identity(string $venue, string $date, string $time): string {
	return $venue . '/' . $date . '/' . $time;
}

/** One bounded set of lookups for the review or its locked recheck. A failed read is never an empty set. */
function gigpress_schedule_snapshot(array $shared, array $rows, bool $lock = false): array {
	global $wpdb;
	$suffix = $lock ? ' FOR UPDATE' : '';
	$artists = gigpress_bulk_records(GIGPRESS_ARTISTS, 'artist_id', array($shared['show_artist_id']), $lock);
	$venues = gigpress_bulk_records(GIGPRESS_VENUES, 'venue_id', array_column($rows, 'venue'), $lock);
	$tours = gigpress_bulk_records(GIGPRESS_TOURS, 'tour_id', array($shared['show_tour_id']), $lock);
	$artist = $artists[$shared['show_artist_id']] ?? null;
	$tour = $tours[$shared['show_tour_id']] ?? null;
	$post = null;
	if ($shared['show_related']) {
		$posts = gigpress_permanent_rows($wpdb->prepare("SELECT ID, post_type, post_status, post_author, post_title FROM {$wpdb->posts} WHERE ID = %d",
			$shared['show_related']) . $suffix);
		$post = $posts[0] ?? null;
	}
	$available = $artist && (!$shared['show_tour_id'] || ($tour['tour_status'] ?? '') === 'active')
		&& (!$shared['show_related'] || ($post && $post['post_type'] === 'post' && current_user_can('edit_post', (int) $post['ID'])
			&& in_array($post['post_status'], array('publish', 'future', 'pending', 'draft', 'private'), true)));
	$signature = $available ? hash('sha256', serialize(array($artist, $tour, $post))) : '';
	$names = array('artist' => $artist['artist_name'] ?? '', 'tour' => $tour['tour_name'] ?? '', 'post' => $post['post_title'] ?? '');

	$matches = $tuples = array();
	$values = array($shared['show_artist_id']);
	foreach ($rows as $row) {
		$tuples[] = '(%d,%s,%s)';
		array_push($values, $row['venue'], $row['date'], $row['time']);
	}
	$sql = 'SELECT show_id, show_venue_id, show_date, show_time FROM ' . GIGPRESS_SHOWS
		. " WHERE show_artist_id = %d AND show_status != 'deleted' AND (show_venue_id, show_date, show_time) IN ("
		. implode(',', $tuples) . ') ORDER BY show_id' . $suffix;
	foreach (gigpress_permanent_rows($wpdb->prepare($sql, $values)) as $show) {
		$key = gigpress_schedule_identity($show['show_venue_id'], $show['show_date'], $show['show_time']);
		$matches[$key] ??= (int) $show['show_id'];
	}
	return compact('venues', 'signature', 'names', 'matches');
}

/** Bind the reviewed interpretation to this occurrence, including the site's actual fallback. */
function gigpress_schedule_resolve(array &$row, ?array $venue): void {
	$timezone = gigpress_tour_zone($row['choice'], $venue);
	$clock = gigpress_tour_clock($row['date'], $row['end'], $row['time'], $timezone);
	if (isset($row['clock_signature'])) {
		if (!$clock['signature'] || $row['clock_signature'] !== $clock['signature']) {
			$row['state'] = 'unavailable';
			$row['problem'] = __('The timezone or local time changed. Review this performance again.', 'gigpress');
		}
		return;
	}
	$row['timezone'] = $timezone;
	$row['clock_signature'] = $clock['signature'];
	$row['description'] = $clock['description'];
	if ($clock['problem']) {
		$row['state'] = 'invalid';
		$row['problem'] = $clock['problem'];
	}
}

/** Classify the full proposal. Rechecks may only reduce the reviewed set of ready dates. */
function gigpress_schedule_compare(array $rows, array $data, string $signature): array {
	$seen = array();
	foreach ($rows as &$row) {
		if ($row['state'] === 'existing') {
			// A match may have moved or been trashed. Never promote a previously skipped performance.
			$key = gigpress_schedule_identity($row['venue'], $row['date'], $row['time']);
			if (isset($data['matches'][$key])) $row['match'] = $data['matches'][$key];
			else {
				unset($row['match']);
				$row['problem'] = __('Skipped during review. The previous match is no longer available.', 'gigpress');
			}
		}
		if ($row['state'] !== 'ready') continue;
		$source = $data['venues'][$row['venue']] ?? null;
		// Earlier private reviews contain only site-time rows. Keep their original comparison stamp.
		if (isset($row['choice'])) gigpress_schedule_resolve($row, $source);
		if ($row['state'] !== 'ready') continue;
		$venue = gigpress_review_venue_snapshot($source);
		$stamp = $venue ? hash('sha256', serialize($venue)) : '';
		$key = gigpress_schedule_identity($row['venue'], $row['date'], $row['time']);
		if ($signature === '' || $signature !== $data['signature'] || !$stamp || (isset($row['stamp']) && $row['stamp'] !== $stamp)) {
			$row['state'] = 'unavailable';
			$row['problem'] = __('A shared choice or venue changed. Review it again.', 'gigpress');
		} elseif (isset($data['matches'][$key])) {
			$row['state'] = 'existing';
			$row['match'] = $data['matches'][$key];
			$row['problem'] = __('Matching show already exists.', 'gigpress');
		} elseif (isset($seen[$key])) {
			$row['state'] = 'duplicate';
			$row['problem'] = __('Repeated performance. Change its venue or time to add it.', 'gigpress');
		} else {
			$row['stamp'] = $stamp;
			$seen[$key] = true;
		}
	}
	unset($row);
	return $rows;
}

function gigpress_schedule_review(array $input, array &$errors, array $overrides = array()): array {
	$dates = gigpress_schedule_expand($input, $errors);
	$choice = $input['timezone'] ?? '';
	if ($choice !== 'venue' && !gigpress_timezone_valid($choice)) {
		$errors['timezone'] = __('Choose the venue default, WordPress site time or a named timezone.', 'gigpress');
	}
	$sharedTime = gigpress_schedule_clock($input['clock']);
	if ($sharedTime === null) $errors['clock'] = __('Enter a time as HH:MM or HH:MM:SS. Leave it empty for an unspecified time. 00:00:01 is reserved.', 'gigpress');
	if (!preg_match('/\A[1-9]\d{0,6}\z/', $input['length'])) $errors['length'] = __('Enter a positive number of days.', 'gigpress');
	if ($errors) return array();
	$shared = gigpress_schedule_shared($input, $errors);
	if ($errors) return array();
	$offset = (int) $input['length'] - 1;
	$rows = $counts = array();
	foreach ($dates as $date) {
		$end = gigpress_event_date($date)->modify("+$offset days")->format('Y-m-d');
		if (!gigpress_schedule_date($end)) {
			$errors['length'] = __('Choose a shorter length so every show ends by 9999-12-31.', 'gigpress');
			return array();
		}
		// Corrections stay with this occurrence after sorting, including two starts on one day.
		$counts[$date] = ($counts[$date] ?? 0) + 1;
		$key = $date . '/' . $counts[$date];
		$time = $overrides[$key]['time'] ?? $sharedTime;
		$venue = $overrides[$key]['venue'] ?? $input['show_venue_id'];
		$rows[] = compact('date', 'end', 'time', 'venue', 'key') + array(
			'choice' => $overrides[$key]['timezone'] ?? $choice, 'state' => 'ready', 'problem' => '');
	}
	usort($rows, static fn($a, $b) => array($a['date'], $a['time']) <=> array($b['date'], $b['time']));
	$overrides = array_intersect_key($overrides, array_flip(array_column($rows, 'key')));
	$data = gigpress_schedule_snapshot($shared, $rows);
	$signature = $data['signature'];
	$names = $data['names'];
	foreach ($rows as &$row) {
		$row['label'] = isset($data['venues'][$row['venue']]) ? gigpress_bulk_value('show_venue_id', $row['venue'], $data)
			: sprintf(__('Unavailable venue #%d', 'gigpress'), $row['venue']);
	}
	unset($row);
	$rows = gigpress_schedule_compare($rows, $data, $signature);
	return compact('input', 'shared', 'rows', 'overrides', 'signature', 'names') + array('timezone' => wp_timezone_string());
}
