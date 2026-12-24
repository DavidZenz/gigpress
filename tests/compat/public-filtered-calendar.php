<?php
/** Independent expectations for single and multi-value selections. Run inside ical-all-contract. */
function gigpress_public_filtered_calendar_checks(array $seed, callable $parseHtml): array {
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
		$insert(GIGPRESS_TOURS, 'tour_id', array('tour_id' => 21005, 'tour_name' => 'Return', 'tour_status' => 'active'));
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
			31006 => array(-7, -7, array('show_tour_id' => 21005)),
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
		$multi = '&artist=21001,1891,21001&tour=21003&venue=21002,1891';
		$matched = array(31001, 31002, 31003, 31004, 31005, 31008, 31009, 31010);
		$combined = $read($multi);
		$checks['filtered_multi_exact_once'] = $combined['status'] === 200 && $combined['valid_envelope']
			&& $combined['ids'] === $matched && count($combined['events']) === count($matched);
		$checks['filtered_multi_tour_includes_both'] = $read($artist . '&tour=21005%2C21003' . $venue)['ids']
			=== array(31001, 31002, 31003, 31006, 31008, 31009, 31010);
		$none = $read('&artist=1891,21001&tour=21004');
		$checks['filtered_multi_empty_is_named'] = $none['status'] === 200 && $none['valid_envelope']
			&& $none['ids'] === array() && str_contains($none['title'], 'Empty');
		$checks['filtered_selection_does_not_change_show_or_settings'] = $before === gigpress_public_feeds_snapshot();
		$checks['filtered_title_combines_current_names'] = $read($venue . $artist)['title'] === get_bloginfo('name') . ' — Alice at Jazz Club — All dates';
		$empty = $read('&tour=21004');
		$checks['filtered_valid_empty_calendar_is_named'] = $empty['status'] === 200 && $empty['valid_envelope']
			&& !$empty['events'] && $empty['title'] === get_bloginfo('name') . ' — Empty — All dates';
		$single = $read($artist . '&venue=1891');
		$checks['filtered_single_event_calendar_is_named'] = $single['ids'] === array(31005)
			&& $single['title'] === get_bloginfo('name') . ' — Alice at ' . $seed['venue']['venue_name'] . ' — All dates';
		$stable = 'http://127.0.0.1/?feed=gigpress-ical-stable';
		$uuid = gigpress_public_feeds_http(array($stable, $stable . $all));
		$checks['filtered_selectors_leave_uuid_feed_site_wide'] = $uuid[0]['status'] === 200 && $uuid[1]['status'] === 200
			&& str_contains($uuid[0]['body'], '@gigpress.invalid') && $uuid[0]['body'] === $uuid[1]['body'];
		$wpdb->update(GIGPRESS_TOURS, array('tour_status' => 'deleted'), array('tour_id' => 21004));
		foreach (array(
			'missing_filter' => array('', 400), 'unknown_filter' => array('&artst=21001', 400),
			'blank' => array($artist . '&venue=', 400), 'zero' => array('&artist=0', 400),
			'negative' => array('&venue=-21002', 400), 'deleted_member' => array('&tour=21003,21004', 404),
			'bad_member' => array('&artist=21001,0', 400), 'empty_member' => array('&venue=21002,,1891', 400),
			'missing_member' => array('&venue=21002,99999999', 404),
			'too_many' => array('&artist=' . str_repeat('21001,', 25) . '21001', 400),
			'array' => array('&artist%5B%5D=21001', 400), 'duplicate' => array($artist . '&artist=1891', 400),
			'overflow' => array('&venue=9999999999999999999999999', 400),
			'unknown_entity' => array($artist . '&venue=99999999', 404), 'deleted_tour' => array('&tour=21004', 404),
		) as $key => [$query, $status]) {
			$error = $read($query);
			$checks['filtered_rejects_' . $key] = $error['status'] === $status && !$error['valid_envelope']
				&& !$error['events'] && !isset($error['headers']['etag']) && str_contains($error['headers']['cache-control'] ?? '', 'no-store');
		}
		update_option('gigpress_settings', array_replace($options, array('ical_all_past_limit' => 2)));
		$checks['filtered_multi_history_ongoing_future'] = $read($multi)['ids'] === array(31004, 31005, 31008, 31009, 31010);
		$checks['filtered_history_limit_is_per_intersection'] = $read($all)['ids'] === array(31002, 31003, 31008, 31009, 31010);
		$checks['filtered_history_limit_is_per_artist'] = $read($artist)['ids'] === array(31005, 31006, 31008, 31009, 31010);
		$checks += gigpress_public_filtered_revisions($read, $artist, $tour, $venue);
		$checks += gigpress_public_filtered_links($read, $parseHtml, $options);

		// Cap inside a tied group. More than one page must survive the cap.
		for ($id = 31101; $id <= 31210; $id++) {
			$insert(GIGPRESS_SHOWS, 'show_id', array_replace($show, array('show_id' => $id,
				'show_date' => $date(-20), 'show_expire' => $date(-20))));
		}
		$original = array(31001, 31002, 31003, 31008, 31009, 31010);
		update_option('gigpress_settings', array_replace($options, array('ical_all_past_limit' => 105)));
		$checks['filtered_multi_cap_spans_tied_pages'] = $read($multi)['ids'] === array_merge(range(31111, 31210), $matched);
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

function gigpress_public_filtered_links(callable $read, callable $parseHtml, array $options): array {
	global $wpdb;
	$checks = array();
	$shortcode = '[gigpress_ical_all venue="21002" artist="21001" tour="21003"]';
	$expected = home_url('/?feed=gigpress-ical-filtered&artist=21001&tour=21003&venue=21002');
	$link = $parseHtml(do_shortcode($shortcode))->query('//a')->item(0);
	$checks['filtered_shortcode_orders_ids_and_names'] = $link && $link->getAttribute('href') === $expected
		&& $link->getAttribute('type') === 'text/calendar' && $link->textContent === 'Past and upcoming shows — Alice — Encore at Jazz Club';
	$checks['filtered_shortcode_target_downloads_selection'] = false;
	if ($link) {
		$query = wp_parse_url($link->getAttribute('href'), PHP_URL_QUERY);
		$response = gigpress_public_feeds_http(array('http://127.0.0.1/?' . $query))[0];
		$checks['filtered_shortcode_target_downloads_selection'] = $response['status'] === 200
			&& gigpress_public_feeds_ical_ids(gigpress_public_feeds_parse_ical($response['body'])) === array(31002, 31003, 31008, 31009, 31010);
	}
	$custom = $parseHtml(do_shortcode('[gigpress_ical_all artist="21001" text="Alice & friends <b>dates</b>"]'));
	$anchor = $custom->query('//a')->item(0);
	$checks['filtered_shortcode_custom_text_is_escaped'] = $anchor && $anchor->textContent === 'Alice & friends <b>dates</b>'
		&& !$custom->query('//b')->length && $anchor->getAttribute('href') === home_url('/?feed=gigpress-ical-filtered&artist=21001');
	$multi = $parseHtml(do_shortcode('[gigpress_ical_all venue="21002,1891" artist="21001,1891,21001" tour="21003"]'))->query('//a')->item(0);
	$checks['filtered_multi_shortcode_canonical'] = $multi && $multi->getAttribute('href') === home_url('/?feed=gigpress-ical-filtered&artist=1891,21001&tour=21003&venue=1891,21002');
	$checks['filtered_shortcode_invalid_or_unavailable_selection_has_no_link'] =
		do_shortcode('[gigpress_ical_all artist="21001" venue=""]') === ''
		&& do_shortcode('[gigpress_ical_all artist="21001,1891,"]') === ''
		&& do_shortcode('[gigpress_ical_all artst="21001"]') === ''
		&& do_shortcode('[gigpress_ical_all tour="21004"]') === ''
		&& do_shortcode('[gigpress_ical_all venue="9999999" text="Missing"]') === '';

	$name = 'Alice & Co. <Live> 東京';
	$wpdb->update(GIGPRESS_ARTISTS, array('artist_name' => $name), array('artist_id' => 21001));
	$renamed = $parseHtml(do_shortcode($shortcode))->query('//a')->item(0);
	$checks['filtered_rename_keeps_url_and_escapes_name'] = $renamed && $renamed->getAttribute('href') === $expected
		&& str_contains($renamed->textContent, $name) && $read('&artist=21001')['title'] === get_bloginfo('name') . ' — ' . $name . ' — All dates';
	update_option('gigpress_settings', array_replace($options, array('ical_all_title' => 'Concert dates')));
	$checks['filtered_custom_title_keeps_selection'] = $read('&artist=21001')['title'] === 'Concert dates — ' . $name;
	$wpdb->update(GIGPRESS_ARTISTS, array('artist_name' => 'Alice'), array('artist_id' => 21001));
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
		&& $event($tour) === $baseline && $event($venue) === $baseline && $event($all) === $baseline
		&& $event('&artist=1891,21001' . $tour . $venue) === $baseline;
	$where = array('show_id' => 31009);
	$wpdb->update(GIGPRESS_SHOWS, array('show_time' => '20:45:00'), $where);
	$edited = $event($all);
	$checks['filtered_reschedule_keeps_uid_and_advances_revision'] = ($edited['UID']['decoded'] ?? '') === $uid
		&& (int) $edited['SEQUENCE']['value'] > (int) $baseline['SEQUENCE']['value'];
	foreach (array('cancelled' => 'CANCELLED', 'active' => 'CONFIRMED', 'soldout' => 'CONFIRMED') as $status => $expected) {
		$wpdb->update(GIGPRESS_SHOWS, array('show_status' => $status), $where);
		$current = $event($all);
		$checks['filtered_status_' . $status] = ($current['UID']['decoded'] ?? '') === $uid
			&& ($current['STATUS']['value'] ?? '') === $expected && $current['LOCATION'] === $edited['LOCATION']
			&& $event('&artist=1891,21001' . $tour . $venue) === $current;
	}
	$wpdb->update(GIGPRESS_SHOWS, array('show_venue_id' => 1891), $where);
	$checks['filtered_venue_transfer_changes_membership_only'] = $event($all) === null
		&& ($event($artist . '&venue=1891')['UID']['decoded'] ?? '') === $uid;
	$wpdb->update(GIGPRESS_SHOWS, array('show_venue_id' => 21002, 'show_status' => 'active'), $where);
	return $checks;
}
