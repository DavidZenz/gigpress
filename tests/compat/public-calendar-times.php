<?php
/** Compare actual calendar routes, samples, limits and RSS on the same eligible IDs. */
function gigpress_check_public_feed_days(): array {
	$rows = gigpress_public_day_fixture();
	$rows['older'] = array('show_date' => (new DateTimeImmutable(GIGPRESS_NOW))->modify('-1 day')->format('Y-m-d'));
	return gigpress_public_zone_fixture($rows, static function ($ids, $artist) {
		global $gpo;
		$before = $gpo;
		$checks = array();
		try {
			$gpo['rss_limit'] = 1;
			$gpo['ical_all_past_limit'] = 1;
			update_option('gigpress_settings', $gpo);
			$selection = array('artist' => array($artist));
			$params = '&artist=' . $artist;
			$calendar = static function ($route, $query) {
				$response = gigpress_hardening_feed_http($route, array(), 'GET', $query);
				$parsed = gigpress_public_feeds_parse_ical($response['body']);
				if ($response['status'] !== 200 || !$parsed['valid_envelope']) return null;
				return gigpress_public_feeds_ical_ids($parsed);
			};
			$upcoming = gigpress_calendar_preview_data($selection + array('scope' => 'upcoming'));
			$all = gigpress_calendar_preview_data($selection + array('scope' => 'all'));
			$checks['feed_day_sample'] = !is_wp_error($upcoming) && $upcoming['total'] === 1
				&& str_ends_with($upcoming['sample'][0] ?? '', '#' . $ids['west']);
			$checks['feed_day_counts'] = !is_wp_error($all) && $all['past'] === 1 && $all['upcoming'] === 5 && $all['total'] === 6
				&& str_ends_with($all['sample'][0] ?? '', '#' . $ids['expired']);
			$checks['feed_day_filtered_cap'] = $calendar('gigpress-ical-filtered', $params) === array_slice(array_values($ids), 0, 6);
			$checks['feed_day_ical_limit'] = $calendar('gigpress-ical', $params) === array($ids['west']);
			$checks['feed_day_single'] = $calendar('gigpress-ical', '&show_id=' . $ids['expired']) === array()
				&& $calendar('gigpress-ical', '&show_id=' . $ids['ongoing']) === array($ids['ongoing']);
			$rss = gigpress_hardening_feed_http('gigpress', array(), 'GET', $params);
			[$document] = gigpress_public_feeds_parse_xml($rss['body']);
			$checks['feed_day_rss_limit'] = $rss['status'] === 200 && gigpress_public_feeds_ids($document) === array($ids['west']);
			$gpo['rss_limit'] = 20;
			$gpo['ical_all_past_limit'] = '';
			update_option('gigpress_settings', $gpo);
			$eligible = array_slice(array_values($ids), 1, 5);
			$rss = gigpress_hardening_feed_http('gigpress', array(), 'GET', $params);
			[$document] = gigpress_public_feeds_parse_xml($rss['body']);
			$checks['feed_day_order'] = $calendar('gigpress-ical', $params) === $eligible && gigpress_public_feeds_ids($document) === $eligible;
			$checks['feed_day_unlimited'] = $calendar('gigpress-ical-filtered', $params) === array_merge(array($ids['older']), array_slice(array_values($ids), 0, 6));
		} finally {
			$gpo = $before;
			update_option('gigpress_settings', $before);
		}
		return $checks;
	});
}

function gigpress_test_google_dates(DOMXPath $html, string $where = ''): string {
	$link = $html->query($where . '//a[contains(@href,"google.com/calendar/event")]')->item(0);
	if (!$link) return '';
	parse_str((string) wp_parse_url($link->getAttribute('href'), PHP_URL_QUERY), $query);
	return $query['dates'] ?? '';
}

/** Test the HTTP and rendered values independently of the event resolver. */
function gigpress_check_public_calendar_times(): array {
	require_once __DIR__ . '/public-feeds.php';
	$checks = gigpress_check_public_feed_days();
	// Repeat the July 2027 fixture in the next year with the same weekdays once it has expired.
	$year = 2027;
	while ("$year-03-12" <= GIGPRESS_NOW || gmdate('w', strtotime("$year-03-14 UTC")) !== '0') $year++;
	$rows = array(
		'span' => array('show_timezone' => 'America/New_York', 'show_date' => "$year-03-13", 'show_expire' => "$year-03-14",
			'show_multi' => 1, 'show_time' => '20:00:17'),
		'vienna' => array('show_timezone' => 'Europe/Vienna', 'show_date' => "$year-07-15"),
		'london' => array('show_timezone' => 'Europe/London', 'show_date' => "$year-07-15"),
		'newyork' => array('show_timezone' => 'America/New_York', 'show_date' => "$year-07-15"),
		'midnight' => array('show_timezone' => 'America/New_York', 'show_date' => "$year-07-16", 'show_time' => '00:00:00'),
		'cancel' => array('show_timezone' => 'UTC', 'show_date' => "$year-07-17", 'show_status' => 'cancelled'),
		'dates' => array('show_timezone' => '', 'show_date' => "$year-07-19", 'show_expire' => "$year-07-20",
			'show_multi' => 1, 'show_time' => '00:00:01'),
	);
	return $checks + gigpress_public_zone_fixture($rows, static function ($ids, $artist) use ($year) {
		$checks = array();
		$list = gigpress_hardening_dom(gigpress_shows(array('artist' => $artist)));
		$schema = json_decode($list->query('//script[@type="application/ld+json"]')->item(0)->textContent ?? '', true);
		$events = array_column($schema ?: array(), null, 'description');
		$rss = gigpress_hardening_feed_http('gigpress', array(), 'GET', '&artist=' . $artist);
		[$document, $errors] = gigpress_public_feeds_parse_xml($rss['body']);
		$checks['feed_clock_xml'] = $rss['status'] === 200 && !$errors && gigpress_public_feeds_ids($document) === array_values($ids);
		$items = array();
		if ($document) foreach ($document->getElementsByTagName('item') as $item) {
			$key = $item->getElementsByTagName('guid')->item(0)->textContent;
			$items[$key] = array($item->getElementsByTagName('pubDate')->item(0)->textContent,
				$item->getElementsByTagName('description')->item(0)->textContent);
		}
		$expected = array(
			'span' => array('0314T010017Z', '0315T000017Z', '-03-13T20:00:17-05:00', '-03-14T20:00:17-04:00', "Sat, 13 Mar $year 20:00:17 -0500"),
			'vienna' => array('0715T180000Z', '', '-07-15T20:00:00+02:00', '', "Thu, 15 Jul $year 20:00:00 +0200"),
			'london' => array('0715T190000Z', '', '-07-15T20:00:00+01:00', '', "Thu, 15 Jul $year 20:00:00 +0100"),
			'newyork' => array('0716T000000Z', '', '-07-15T20:00:00-04:00', '', "Thu, 15 Jul $year 20:00:00 -0400"),
			'midnight' => array('0716T040000Z', '', '-07-16T00:00:00-04:00', '', "Fri, 16 Jul $year 00:00:00 -0400"),
			'dates' => array('0719', '0721', '-07-19', '-07-20', "Mon, 19 Jul $year 00:00:00 +0200"),
		);
		foreach ($expected as $name => [$start, $end, $iso, $last, $pub]) {
			$id = $ids[$name];
			$event = $events['Show ' . $name] ?? array();
			[$stamp, $rich] = $items['#show-' . $id] ?? array('', '');
			$dates = $year . $start . '/' . $year . ($end ?: $start);
			$position = '//tr[@data-show-id="' . $id . '"]';
			$google = gigpress_test_google_dates($list, $position);
			$ics = $list->query($position . '//a[contains(@href,"feed=gigpress-ical")]')->item(0);
			$link = $ics ? $ics->getAttribute('href') : '';
			$response = gigpress_hardening_feed_http('gigpress-ical', array(), 'GET', '&show_id=' . $id);
			$parsed = gigpress_public_feeds_parse_ical($response['body']);
			$vevent = gigpress_public_feeds_ical_event_by_id($parsed, $id);
			$type = $name === 'dates' ? 'DATE' : 'DATE-TIME';
			$checks['feed_calendar_' . $name] = $google === $dates && gigpress_test_google_dates(gigpress_hardening_dom($rich)) === $dates
				&& $link === GIGPRESS_ICAL . '&show_id=' . $id && $response['status'] === 200 && $parsed['valid_envelope']
				&& count($parsed['events']) === 1 && ($vevent['DTSTART;VALUE=' . $type]['value'] ?? null) === $year . $start
				&& ($vevent['DTEND;VALUE=' . $type]['value'] ?? '') === ($end === '' ? '' : $year . $end);
			$checks['feed_schema_' . $name] = ($event['startDate'] ?? '') === $year . $iso
				&& ($event['endDate'] ?? '') === ($last === '' ? '' : $year . $last);
			$checks['feed_rss_' . $name] = $stamp === $pub;
		}
		$newYork = $items['#show-' . $ids['newyork']][1] ?? '';
		$dates = $items['#show-' . $ids['dates']][1] ?? '';
		$checks['feed_rss_clock_label'] = str_contains($newYork, '20:00:00 New York time (UTC−04:00)')
			&& !str_contains($dates, 'Time:') && !str_contains($dates, '00:00');
		$cancel = $items['#show-' . $ids['cancel']][1] ?? '';
		$checks['feed_rss_cancelled'] = str_contains($cancel, 'Cancelled') && str_contains($cancel, 'Download cancellation (iCalendar)')
			&& str_contains($cancel, 'show_id=' . $ids['cancel']) && !str_contains($cancel, 'google.com/calendar')
			&& !str_contains($cancel, 'tickets.example');
		$checks['feed_schema_cancelled'] = ($events['Show cancel']['eventStatus'] ?? null) === 'EventCancelled'
			&& !isset($events['Show cancel']['offers']) && !empty($events['Show newyork']['offers']['url']);
		return $checks;
	});
}
