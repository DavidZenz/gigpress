<?php
require_once dirname(__DIR__) . '/lib/feed-response.php';
require_once dirname(__DIR__) . '/lib/calendar-selection.php';

/** Escape one RFC 5545 TEXT property value. */
function gigpress_ical_escape_text($value) {
	$value = wp_scrub_utf8((string) $value);
	$clean = preg_replace('/[^\x{9}\x{A}\x{D}\x{20}-\x{7E}\x{80}-\x{D7FF}\x{E000}-\x{FFFD}\x{10000}-\x{10FFFF}]/u', '', $value);
	$value = is_string($clean) ? $clean : '';
	$value = str_replace('\\', '\\\\', $value);
	$value = str_replace(array("\r\n", "\r", "\n"), '\\n', $value);
	return str_replace(array(';', ','), array('\\;', '\\,'), $value);
}

/** Fold a calendar content line at 75 octets without splitting UTF-8 characters. */
function gigpress_ical_fold_line($line) {
	$line = (string) $line;
	$characters = preg_split('//u', $line, -1, PREG_SPLIT_NO_EMPTY);
	if ($characters === false) $characters = str_split($line);
	$lines = array();
	$current = '';
	$limit = 75;
	$length = 0;
	foreach ($characters as $character) {
		$bytes = strlen($character);
		if ($length > 0 && $length + $bytes > $limit) {
			$lines[] = $current;
			$current = ' ';
			$length = 1;
			$limit = 75;
		}
		$current .= $character;
		$length += $bytes;
	}
	$lines[] = $current;
	return implode("\r\n", $lines) . "\r\n";
}

/** Serialize a typed calendar property with folding and CRLF termination. */
function gigpress_ical_property($name, $value, $type = 'text') {
	$name = (string) $name;
	$value = (string) $value;
	switch ($type) {
		case 'text':
			$value = gigpress_ical_escape_text($value);
			break;
		case 'uri':
			$value = esc_url_raw($value);
			if ($value === '' || preg_match('/[\r\n]/', $value)) return '';
			break;
		case 'date':
			if (!preg_match('/^\d{8}$/', $value)) return '';
			break;
		case 'date-time':
			if (!preg_match('/^\d{8}T\d{6}Z$/', $value)) return '';
			break;
		case 'integer':
			if (!preg_match('/\A[0-9]+\z/D', $value)) return '';
			break;
		default:
			return '';
	}
	return gigpress_ical_fold_line($name . ':' . $value);
}

/** Convert a site-local stored event date/time into a UTC calendar stamp. */
function gigpress_ical_utc_datetime($date, $time) {
	try { return gigpress_event_datetime((string) $date, (string) $time)->setTimezone(new DateTimeZone('UTC'))->format('Ymd\THis\Z'); }
	catch (InvalidArgumentException $error) { return ''; }
}

function gigpress_ical_date($date) {
	try { return gigpress_event_date((string) $date)->format('Ymd'); }
	catch (InvalidArgumentException $error) { return ''; }
}

function gigpress_ical_exclusive_date($date) {
	try { return gigpress_event_date((string) $date)->modify('+1 day')->format('Ymd'); }
	catch (InvalidArgumentException $error) { return ''; }
}

function gigpress_ical_upcoming_limit(): int {
	global $gpo;
	return !empty($gpo['rss_limit']) ? (int) $gpo['rss_limit'] : 100;
}

function gigpress_ical() {
	global $wpdb, $gpo;
	try {
	$further_where = '';
	if (isset($_GET['show_id'])) $further_where .= $wpdb->prepare(' AND s.show_id = %d', absint($_GET['show_id']));
	if (isset($_GET['artist'])) $further_where .= $wpdb->prepare(' AND s.show_artist_id = %d', absint($_GET['artist']));
	if (isset($_GET['tour'])) $further_where .= $wpdb->prepare(' AND s.show_tour_id = %d', absint($_GET['tour']));
	if (isset($_GET['venue'])) $further_where .= $wpdb->prepare(' AND s.show_venue_id = %d', absint($_GET['venue']));
	$limit = gigpress_ical_upcoming_limit();
	$shows = gigpress_feed_rows(
		$wpdb->prepare("SELECT * FROM " . GIGPRESS_ARTISTS . " AS a, " . GIGPRESS_VENUES . " as v, " . GIGPRESS_SHOWS . " AS s LEFT JOIN " . GIGPRESS_TOURS . " AS t ON s.show_tour_id = t.tour_id WHERE show_status != 'deleted' AND s.show_artist_id = a.artist_id AND s.show_venue_id = v.venue_id" . $further_where . " AND s.show_expire >= '" . GIGPRESS_NOW . "' ORDER BY s.show_date ASC, s.show_expire ASC, s.show_time ASC LIMIT %d", $limit)
	);
	$shows = is_array($shows) ? $shows : array();
	$total = count($shows);
	$title = (string) ($gpo['rss_title'] ?? '');
	$filename = sanitize_title(get_bloginfo('name')) . '-icalendar';
	if ($total) {
		$first = $shows[0];
		$firstData = gigpress_prepare($first, 'ical');
		$firstPlain = $firstData['plain'] ?? array();
		if (isset($_GET['artist'])) {
			$filename = sanitize_title($firstPlain['artist'] ?? '') . '-icalendar';
			$title = (string) ($firstPlain['artist'] ?? '');
		} elseif (isset($_GET['tour'])) {
			$filename = sanitize_title($firstPlain['tour'] ?? '') . '-icalendar';
			$title = (string) ($firstPlain['tour'] ?? '');
		} elseif (isset($_GET['venue'])) {
			$filename = sanitize_title($firstPlain['venue'] ?? '') . '-icalendar';
			$title = (string) ($firstPlain['venue'] ?? '');
		} elseif (isset($_GET['show_id'])) {
			$filename = sanitize_title($firstPlain['artist'] ?? '') . '-' . $first->show_date;
			$title = (string) ($firstPlain['artist'] ?? '') . ' - ' . mysql2date($gpo['date_format'], $first->show_date);
		}
	}

	return gigpress_ical_render($shows, $title, $filename);
	} catch (Throwable $error) { error_log('GigPress calendar unavailable: ' . $error->getMessage()); gigpress_feed_unavailable(); }
}

/** Select every non-deleted show for the separate public all-dates feed. */
function gigpress_ical_all() { gigpress_ical_all_selection(false); }

/** Only this route interprets filters. The original all-dates URLs remain site-wide. */
function gigpress_ical_filtered(): void {
	try {
		$filters = gigpress_ical_request_filters();
		if ($filters === null) {
			gigpress_feed_error(400, __('Choose valid artist, tour or venue IDs separated by commas.', 'gigpress'));
			return;
		}
		$label = gigpress_ical_filter_label($filters);
		if ($label === null) {
			gigpress_feed_error(404, __('The selected artist, tour or venue is unavailable.', 'gigpress'));
			return;
		}
		gigpress_ical_all_selection(false, $filters, $label);
	} catch (Throwable $error) {
		error_log('GigPress filtered calendar unavailable: ' . $error->getMessage());
		gigpress_feed_unavailable();
	}
}

function gigpress_ical_past_limit(): int {
	global $gpo;
	$rawCap = $gpo['ical_all_past_limit'] ?? '';
	if (is_int($rawCap)) return max(0, $rawCap);
	return is_string($rawCap) && preg_match('/\A[0-9]+\z/D', $rawCap) ? (int) $rawCap : 0;
}

function gigpress_ical_all_selection(bool $stable_ids, array $filters = array(), string $label = ''): void {
	$shows = gigpress_ical_all_rows(gigpress_ical_past_limit(), $filters);
	$filename = sanitize_title(get_bloginfo('name')) . '-icalendar-all';
	if ($filters) {
		$values = gigpress_ical_filter_values($filters);
		$filename .= max(array_map('count', $filters)) > 1 ? '-selection' : '-' . implode('-', array_keys($values)) . '-' . implode('-', $values);
	}
	gigpress_ical_render($shows, gigpress_ical_all_title($label), $filename, true, true, $stable_ids === true);
}

/** Separate, opt-in subscription feed. Existing URLs and footer links are retained. */
function gigpress_ical_stable() { gigpress_ical_all_selection(true); }

/** Build a stable all-dates event identifier from its immutable row ID and public host. */
function gigpress_ical_all_uid(object $show): string {
	$raw = get_option(gigpress_calendar_state_key((int) ($show->show_id ?? 0)), false);
	if ($raw !== false) return gigpress_calendar_decode_state($raw)['all_uid'];
	$host = strtolower((string) wp_parse_url(home_url('/'), PHP_URL_HOST));
	return 'show-' . (int) ($show->show_id ?? 0) . '@' . $host;
}

/** Use identical filters for history ranking and the final rows. Only IDs are variable. */
function gigpress_ical_filter_sql(string $alias, array $filters, array &$params): string {
	$sql = '';
	foreach (array('artist', 'tour', 'venue') as $key) {
		if (!isset($filters[$key])) continue;
		$slots = gigpress_ical_placeholders($filters[$key]);
		$sql .= " AND $alias.show_{$key}_id IN ($slots)";
		array_push($params, ...$filters[$key]);
	}
	return $sql;
}

/** Build one bounded, deterministic query page for the all-dates feed. */
function gigpress_ical_all_page_sql(int $cap, ?array $cursor = null, array $filters = array()): string {
	global $wpdb;
	$capJoin = '';
	$params = array();
	$membership = "s.show_status != 'deleted' AND s.show_artist_id = a.artist_id AND s.show_venue_id = v.venue_id";
	if ($cap > 0) {
		$pastFilter = gigpress_ical_filter_sql('past_s', $filters, $params);
		$capJoin = " LEFT JOIN (SELECT past_s.show_id AS selected_past_show_id FROM " . GIGPRESS_SHOWS . " AS past_s INNER JOIN " . GIGPRESS_ARTISTS . " AS past_a ON past_s.show_artist_id = past_a.artist_id INNER JOIN " . GIGPRESS_VENUES . " AS past_v ON past_s.show_venue_id = past_v.venue_id WHERE past_s.show_status != 'deleted'{$pastFilter} AND past_s.show_expire < %s ORDER BY past_s.show_expire DESC, past_s.show_date DESC, past_s.show_time DESC, past_s.show_id DESC LIMIT %d) AS capped_past ON capped_past.selected_past_show_id = s.show_id";
		$params[] = (string) GIGPRESS_NOW;
		$params[] = $cap;
		$membership .= ' AND (s.show_expire >= %s OR capped_past.selected_past_show_id IS NOT NULL)';
		$params[] = (string) GIGPRESS_NOW;
	}
	$membership .= gigpress_ical_filter_sql('s', $filters, $params);
	if (is_array($cursor) && count($cursor) === 4) {
		$membership .= ' AND (s.show_date, s.show_expire, s.show_time, s.show_id) > (%s, %s, %s, %d)';
		$params[] = (string) $cursor[0];
		$params[] = (string) $cursor[1];
		$params[] = (string) $cursor[2];
		$params[] = (int) $cursor[3];
	}
	$params[] = 100;
	$sql = "SELECT * FROM " . GIGPRESS_ARTISTS . " AS a, " . GIGPRESS_VENUES . " AS v, " . GIGPRESS_SHOWS . " AS s LEFT JOIN " . GIGPRESS_TOURS . " AS t ON s.show_tour_id = t.tour_id" . $capJoin . ' WHERE ' . $membership . ' ORDER BY s.show_date ASC, s.show_expire ASC, s.show_time ASC, s.show_id ASC LIMIT %d';
	return $wpdb->prepare($sql, $params);
}

/** Yield all-dates rows in fixed-size keyset pages without materializing full membership. */
function gigpress_ical_all_rows(int $cap, array $filters = array()): Generator {
	global $wpdb;
	$cursor = null;
	while (true) {
		$rows = gigpress_feed_rows(gigpress_ical_all_page_sql($cap, $cursor, $filters));
		if (!$rows) return;
		gigpress_calendar_prime_events($rows);
		try {
			foreach ($rows as $show) {
				$cursor = array((string) $show->show_date, (string) $show->show_expire, (string) $show->show_time, (int) $show->show_id);
				yield $show;
			}
		} finally { gigpress_calendar_release_events($rows); }
		if (count($rows) < 100) return;
	}
}

/** Render selected rows with the shared RFC 5545 serialization contract. */
function gigpress_ical_render(iterable $shows, string $calendar_title, string $filename, bool $always_emit_calendar_name = false, bool $all_dates_event_semantics = false, bool $stable_ids = false): void {
	gigpress_feed_response(function () use ($shows, $calendar_title, $always_emit_calendar_name, $all_dates_event_semantics, $stable_ids) {
		if (!gigpress_calendar_initialize()) throw new RuntimeException('GigPress calendar identity snapshot is unavailable.');
		gigpress_ical_body($shows, $calendar_title, $always_emit_calendar_name, $all_dates_event_semantics, $stable_ids);
	}, 'text/calendar; charset=UTF-8', $filename . '.ics', true);
}

function gigpress_ical_body(iterable $shows, string $calendar_title, bool $always_emit_calendar_name, bool $all_dates_event_semantics, bool $stable_ids = false): void {
	$total = is_countable($shows) ? count($shows) : null;
	$array_rows = is_array($shows) ? array_values($shows) : null;
	$position = 0;
	echo "BEGIN:VCALENDAR\r\n";
	echo gigpress_ical_property('VERSION', '2.0', 'text');
	echo gigpress_ical_property('PRODID', 'GIGPRESS 2.0 WORDPRESS PLUGIN', 'text');
	echo gigpress_ical_property('CALSCALE', 'GREGORIAN', 'text');
	echo gigpress_ical_property('X-WR-TIMEZONE', 'Etc/GMT', 'text');
	echo gigpress_ical_property('METHOD', 'PUBLISH', 'text');
	if ($always_emit_calendar_name || $total > 1) echo gigpress_ical_property('X-WR-CALNAME', $calendar_title, 'text');

	foreach ($shows as $show) {
		if ($array_rows !== null && $position++ % 100 === 0) gigpress_calendar_prime_events(array_slice($array_rows, $position - 1, 100));
		$payload = gigpress_calendar_payload($show);
		$revision = gigpress_calendar_revision($show, $payload);
		$start = $payload['start']; $end = $payload['end']; $dateProperty = $payload['untimed'];

		echo "BEGIN:VEVENT\r\n";
		echo gigpress_ical_property('SUMMARY', $payload['summary'], 'text');
		echo gigpress_ical_property('DESCRIPTION', $payload['description'], 'text');
		echo gigpress_ical_property('LOCATION', $payload['location'], 'text');
		$uid = $revision[$stable_ids ? 'stable_uid' : ($all_dates_event_semantics ? 'all_uid' : 'regular_uid')];
		echo gigpress_ical_property('UID', $uid, 'text');
		echo gigpress_ical_property('STATUS', $payload['status'], 'text');
		echo gigpress_ical_property('SEQUENCE', (string) $revision['sequence'], 'integer');
		echo gigpress_ical_property('LAST-MODIFIED', $revision['modified'], 'date-time');
		echo gigpress_ical_property('URL', $payload['url'], 'uri');
		if ($dateProperty) {
			echo gigpress_ical_property('DTSTART;VALUE=DATE', $start, 'date');
			if ($end !== '') echo gigpress_ical_property('DTEND;VALUE=DATE', $end, 'date');
		} else {
			echo gigpress_ical_property('DTSTART;VALUE=DATE-TIME', $start, 'date-time');
			if ($end !== '') echo gigpress_ical_property('DTEND;VALUE=DATE-TIME', $end, 'date-time');
		}
		echo gigpress_ical_property('DTSTAMP', $revision['modified'], 'date-time');
		if ($array_rows !== null) gigpress_calendar_release_events(array($show));
		echo "END:VEVENT\r\n";
	}
	echo "END:VCALENDAR\r\n";
}
