<?php
/** Independent expectations for all seven selections. Run inside ical-all-contract. */
function gigpress_public_filtered_calendar_checks(array $seed): array {
	global $wpdb;
	$settings = get_option('gigpress_settings');
	$checks = array();
	$created = array();
	$insert = function ($table, $key, $data) use ($wpdb, &$created) {
		if (!$wpdb->insert($table, $data)) throw new RuntimeException('Failed to seed calendar selection.');
		$created[$table][$key][] = $data[$key];
	};
	$base = 'http://127.0.0.1/?feed=gigpress-ical-filtered';
	$read = function ($query) use ($base) {
		$response = gigpress_public_feeds_http(array($base . $query))[0];
		$parsed = gigpress_public_feeds_parse_ical($response['body']);
		return $response + $parsed + array('ids' => gigpress_public_feeds_ical_ids($parsed),
			'title' => $parsed['properties']['X-WR-CALNAME'][0]['decoded'] ?? null);
	};
	$artist = '&artist=21001';
	$venue = '&venue=21002';
	$tour = '&tour=21003';
	$all = $artist . $tour . $venue;
	$options = array_replace($settings, array('ical_all_past_limit' => '', 'ical_all_title' => '', 'rss_limit' => 1));
	try {
		$insert(GIGPRESS_ARTISTS, 'artist_id', array_replace($seed['artist'], array('artist_id' => 21001, 'artist_name' => 'Alice')));
		$insert(GIGPRESS_VENUES, 'venue_id', array_replace($seed['venue'], array('venue_id' => 21002, 'venue_name' => 'Jazz Club')));
		$insert(GIGPRESS_TOURS, 'tour_id', array('tour_id' => 21003, 'tour_name' => 'Encore', 'tour_status' => 'active'));
		$insert(GIGPRESS_TOURS, 'tour_id', array('tour_id' => 21004, 'tour_name' => 'Empty', 'tour_status' => 'active'));
		$date = fn($days) => date('Y-m-d', strtotime(GIGPRESS_NOW . ' ' . $days . ' days'));
		$show = array_replace($seed['shows'][0], array('show_artist_id' => 21001, 'show_venue_id' => 21002,
			'show_tour_id' => 21003, 'show_related' => 0));
		// Each newer competitor differs in exactly one dimension.
		foreach (array(
			31001 => array(-12, -12, array()),
			31002 => array(-11, -11, array('show_status' => 'soldout')),
			31003 => array(-10, -10, array('show_status' => 'cancelled')),
			31004 => array(-9, -9, array('show_artist_id' => 1891)),
			31005 => array(-8, -8, array('show_venue_id' => 1891)),
			31006 => array(-7, -7, array('show_tour_id' => 0)),
			31007 => array(-6, -6, array('show_status' => 'deleted')),
			31008 => array(-3, 0, array('show_multi' => 1)),
			31009 => array(2, 2, array()),
			31010 => array(3, 3, array()),
		) as $id => [$start, $end, $extra]) {
			$insert(GIGPRESS_SHOWS, 'show_id', array_replace($show, array('show_id' => $id,
				'show_date' => $date($start), 'show_expire' => $date($end)), $extra));
		}
		update_option('gigpress_settings', $options);
		$before = gigpress_public_feeds_snapshot();
		foreach (array(
			'artist' => array($artist, array(31005, 31006)),
			'tour' => array($tour, array(31004, 31005)),
			'venue' => array($venue, array(31004, 31006)),
			'artist_tour' => array($artist . $tour, array(31005)),
			'artist_venue' => array($venue . $artist, array(31006)),
			'tour_venue' => array($tour . $venue, array(31004)),
			'all_three' => array($all, array()),
		) as $key => [$query, $others]) {
			$result = $read($query);
			$expected = array_merge(array(31001, 31002, 31003), $others, array(31008, 31009, 31010));
			$checks['filtered_exact_' . $key] = $result['status'] === 200 && $result['valid_envelope']
				&& str_starts_with($result['content_type'], 'text/calendar') && $result['ids'] === $expected
				&& count($result['events']) === count($expected);
		}
		$checks['filtered_selection_does_not_change_show_or_settings'] = $before === gigpress_public_feeds_snapshot();
		$checks['filtered_title_combines_current_names'] = $read($venue . $artist)['title'] === get_bloginfo('name') . ' — Alice at Jazz Club — All dates';
		$empty = $read('&tour=21004');
		$checks['filtered_valid_empty_calendar_is_named'] = $empty['status'] === 200 && $empty['valid_envelope']
			&& !$empty['events'] && $empty['title'] === get_bloginfo('name') . ' — Empty — All dates';
		$wpdb->update(GIGPRESS_TOURS, array('tour_status' => 'deleted'), array('tour_id' => 21004));
		foreach (array(
			'missing_filter' => array('', 400), 'unknown_filter' => array('&artst=21001', 400),
			'blank' => array($artist . '&venue=', 400), 'zero' => array('&artist=0', 400),
			'negative' => array('&venue=-21002', 400), 'list' => array('&tour=21003,21004', 400),
			'array' => array('&artist%5B%5D=21001', 400), 'duplicate' => array($artist . '&artist=1891', 400),
			'overflow' => array('&venue=9999999999999999999999999', 400),
			'unknown_entity' => array($artist . '&venue=99999999', 404), 'deleted_tour' => array('&tour=21004', 404),
		) as $key => [$query, $status]) {
			$error = $read($query);
			$checks['filtered_rejects_' . $key] = $error['status'] === $status && !$error['valid_envelope']
				&& !$error['events'] && !isset($error['headers']['etag']) && str_contains($error['headers']['cache-control'] ?? '', 'no-store');
		}
		update_option('gigpress_settings', array_replace($options, array('ical_all_past_limit' => 2)));
		$checks['filtered_history_limit_is_per_intersection'] = $read($all)['ids'] === array(31002, 31003, 31008, 31009, 31010);
		$checks['filtered_history_limit_is_per_artist'] = $read($artist)['ids'] === array(31005, 31006, 31008, 31009, 31010);
		$checks += gigpress_public_filtered_revisions($read, $artist, $tour, $venue);

		// Cap inside a tied group. More than one page must survive the cap.
		for ($id = 31101; $id <= 31210; $id++) {
			$insert(GIGPRESS_SHOWS, 'show_id', array_replace($show, array('show_id' => $id,
				'show_date' => $date(-20), 'show_expire' => $date(-20))));
		}
		$original = array(31001, 31002, 31003, 31008, 31009, 31010);
		update_option('gigpress_settings', array_replace($options, array('ical_all_past_limit' => 105)));
		$checks['filtered_cap_spans_pages_with_tied_dates'] = $read($all)['ids'] === array_merge(range(31109, 31210), $original);
		update_option('gigpress_settings', array_replace($options, array('ical_all_past_limit' => 0)));
		$checks['filtered_zero_cap_pages_all_matches_once'] = $read($all)['ids'] === array_merge(range(31101, 31210), $original);
	} finally {
		update_option('gigpress_settings', $settings);
		foreach (array_reverse($created, true) as $table => $keys) {
			foreach ($keys as $key => $ids) {
				$wpdb->query("DELETE FROM $table WHERE $key IN (" . implode(',', array_map('intval', $ids)) . ')');
			}
		}
	}
	return $checks;
}

function gigpress_public_filtered_revisions(callable $read, string $artist, string $tour, string $venue): array {
	global $wpdb;
	$checks = array();
	$all = $artist . $tour . $venue;
	$event = fn($query) => gigpress_public_feeds_ical_event_by_id($read($query), 31009);
	$site = gigpress_public_feeds_http(array('http://127.0.0.1/?feed=gigpress-ical-all'))[0];
	$baseline = gigpress_public_feeds_ical_event_by_id(gigpress_public_feeds_parse_ical($site['body']), 31009);
	$uid = $baseline['UID']['decoded'] ?? '';
	$checks['filtered_overlapping_calendars_share_complete_event'] = $uid !== '' && $event($artist) === $baseline
		&& $event($tour) === $baseline && $event($venue) === $baseline && $event($all) === $baseline;
	$where = array('show_id' => 31009);
	$wpdb->update(GIGPRESS_SHOWS, array('show_time' => '20:45:00'), $where);
	$edited = $event($all);
	$checks['filtered_reschedule_keeps_uid_and_advances_revision'] = ($edited['UID']['decoded'] ?? '') === $uid
		&& (int) $edited['SEQUENCE']['value'] > (int) $baseline['SEQUENCE']['value'];
	foreach (array('cancelled' => 'CANCELLED', 'active' => 'CONFIRMED', 'soldout' => 'CONFIRMED') as $status => $expected) {
		$wpdb->update(GIGPRESS_SHOWS, array('show_status' => $status), $where);
		$current = $event($all);
		$checks['filtered_status_' . $status] = ($current['UID']['decoded'] ?? '') === $uid
			&& ($current['STATUS']['value'] ?? '') === $expected && $current['LOCATION'] === $edited['LOCATION'];
	}
	$wpdb->update(GIGPRESS_SHOWS, array('show_venue_id' => 1891), $where);
	$checks['filtered_venue_transfer_changes_membership_only'] = $event($all) === null
		&& ($event($artist . '&venue=1891')['UID']['decoded'] ?? '') === $uid;
	$wpdb->update(GIGPRESS_SHOWS, array('show_venue_id' => 21002, 'show_status' => 'active'), $where);
	return $checks;
}
