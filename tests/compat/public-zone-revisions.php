<?php
require_once __DIR__ . '/public-days.php';

/** Read the same four public subscriptions through a series of published changes. */
function gigpress_check_zone_revisions(int $otherVenue): array {
	$year = max(2027, (int) gmdate('Y') + 1);
	$date = "$year-07-14";
	$row = array('show_date' => $date, 'show_timezone' => 'Europe/London', 'show_time' => '20:00:17');
	return gigpress_public_zone_fixture(array('subscription' => $row), static function ($ids, $artist, $venue) use ($year, $date, $otherVenue) {
		global $wpdb;
		$id = $ids['subscription'];
		$routes = array('gigpress-ical' => '', 'gigpress-ical-all' => '',
			'gigpress-ical-filtered' => '&artist=' . $artist, 'gigpress-ical-stable' => '');
		$steps = array(
			'initial' => array(array(), '0714T190017Z', 0),
			'equivalent' => array(array('show_timezone' => 'Europe/Dublin'), '0714T190017Z', 0),
			'zone' => array(array('show_timezone' => 'America/New_York'), '0715T000017Z', 1),
			'move' => array(array('show_date' => "$year-07-15", 'show_expire' => "$year-07-15"), '0716T000017Z', 2),
			'cancel' => array(array('show_status' => 'cancelled'), '0716T000017Z', 3),
			'restore' => array(array('show_status' => 'active'), '0716T000017Z', 4),
			'undo_move' => array(array('show_date' => $date, 'show_expire' => $date), '0715T000017Z', 5),
			'undo_zone' => array(array('show_timezone' => 'Europe/London'), '0714T190017Z', 6),
			'venue_default' => array(array(), '0714T190017Z', 6),
			'venue_only' => array(array('show_venue_id' => $otherVenue), '0714T190017Z', 7),
			'undo_venue' => array(array('show_venue_id' => $venue), '0714T190017Z', 8),
			'repeat' => array(array(), '0714T190017Z', 8),
		);
		$checks = $uids = $previous = array();
		foreach ($steps as $step => [$values, $start, $sequence]) {
			if ($step === 'venue_default' && $wpdb->update(GIGPRESS_VENUES, array('venue_timezone' => 'UTC'), array('venue_id' => $venue)) !== 1) {
				throw new RuntimeException('Calendar venue fixture failed.');
			}
			if ($values && $wpdb->update(GIGPRESS_SHOWS, $values, array('show_id' => $id)) !== 1) {
				throw new RuntimeException('Calendar edit fixture failed.');
			}
			$ok = true;
			$modified = null;
			foreach ($routes as $route => $query) {
				$response = gigpress_hardening_feed_http($route, array(), 'GET', $query);
				$parsed = gigpress_public_feeds_parse_ical($response['body']);
				$matches = array_values(array_filter($parsed['events'], static fn($event) =>
					str_contains($event['DESCRIPTION']['decoded'] ?? '', 'Show subscription')));
				$event = $matches[0] ?? array();
				$uid = $event['UID']['decoded'] ?? '';
				$uids[$route] ??= $uid;
				$modified ??= $event['LAST-MODIFIED']['value'] ?? '';
				$tag = $response['headers']['etag'] ?? '';
				$ok = $ok && $response['status'] === 200 && $parsed['valid_envelope'] && count($matches) === 1
					&& $uid !== '' && $uid === $uids[$route] && $tag !== ''
					&& str_contains($event['SUMMARY']['decoded'] ?? '', $step === 'venue_only' ? 'Hardening Hall' : 'Clock Hall')
					&& ($event['DTSTART;VALUE=DATE-TIME']['value'] ?? '') === $year . $start
					&& ($event['STATUS']['value'] ?? '') === ($step === 'cancel' ? 'CANCELLED' : 'CONFIRMED')
					&& ($event['SEQUENCE']['value'] ?? '') === (string) $sequence
					&& $modified !== '' && ($event['LAST-MODIFIED']['value'] ?? '') === $modified
					&& ($event['DTSTAMP']['value'] ?? '') === $modified;
				if (isset($previous[$route])) {
					[$last, $validator, $body] = $previous[$route];
					$same = $last === $sequence;
					$ok = $ok && ($validator === $tag) === $same && ($body === $response['body']) === $same;
				}
				$previous[$route] = array($sequence, $tag, $response['body']);
			}
			$checks['revision_' . $step] = $ok;
		}
		$checks['revision_route_identities'] = count(array_unique($uids)) === 3
			&& $uids['gigpress-ical-filtered'] === $uids['gigpress-ical-all']
			&& str_starts_with($uids['gigpress-ical-all'], 'show-' . $id . '@')
			&& str_ends_with($uids['gigpress-ical-stable'], '@gigpress.invalid')
			&& str_contains($uids['gigpress-ical'], '-' . $id . '-');
		return $checks;
	});
}

/** Exercise both 100-row cursor boundaries inside one tie, with two eligible historical rows. */
function gigpress_check_zone_pages(int $otherArtist): array {
	$day = gigpress_public_day_fixture();
	$old = array('show_date' => GIGPRESS_NOW, 'show_timezone' => 'Pacific/Kiritimati');
	$rows = array('omit' => $old, 'first' => $old, 'second' => $old,
		'outside' => array('show_artist_id' => $otherArtist) + $old,
		'deleted' => array('show_status' => 'deleted') + $old, 'west' => $day['west'], 'ongoing' => $day['ongoing']);
	$future = (new DateTimeImmutable(GIGPRESS_NOW))->modify('+15 days')->format('Y-m-d');
	$zones = array('Europe/London', 'America/New_York', '', 'UTC', 'Europe/Vienna');
	for ($i = 0; $i < 205; $i++) {
		$rows['tie' . $i] = array('show_date' => $future, 'show_timezone' => $zones[$i % 5],
			'show_status' => $i % 13 === 0 ? 'cancelled' : 'active');
		if ($i === 95) $rows['neighbor'] = array('show_artist_id' => $otherArtist, 'show_date' => $future);
	}
	return gigpress_public_zone_fixture($rows, static function ($ids, $artist, $venue) {
		$expected = array_values(array_diff_key($ids, array_flip(array('omit', 'outside', 'deleted', 'neighbor'))));
		$filters = array('artist' => array($artist), 'venue' => array($venue));
		$actual = array();
		foreach (gigpress_ical_all_rows(2, $filters) as $row) $actual[] = (int) $row->show_id;
		$checks['revision_tied_pages'] = count($expected) === 209 && $actual === $expected;
		$checks['revision_page_boundaries'] = array_slice($actual, 99, 2) === array($ids['tie95'], $ids['tie96'])
			&& array_slice($actual, 199, 2) === array($ids['tie195'], $ids['tie196']);
		$settings = get_option('gigpress_settings');
		try {
			update_option('gigpress_settings', array_replace($settings, array('ical_all_past_limit' => '2')));
			$query = '&artist=' . $artist . '&venue=' . $venue;
			$response = gigpress_hardening_feed_http('gigpress-ical-filtered', array(), 'GET', $query);
			$parsed = gigpress_public_feeds_parse_ical($response['body']);
			$checks['revision_tied_http'] = $response['status'] === 200 && $parsed['valid_envelope']
				&& count($parsed['events']) === 209 && gigpress_public_feeds_ical_ids($parsed) === $expected;
			$checks['revision_tied_cancellations'] = count(array_filter($parsed['events'],
				static fn($event) => ($event['STATUS']['value'] ?? '') === 'CANCELLED')) === 16;
		} finally { update_option('gigpress_settings', $settings); }
		return $checks;
	});
}
