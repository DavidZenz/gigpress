<?php
require_once __DIR__ . '/public-days.php';

/** Read the same four public subscriptions through a series of published changes. */
function gigpress_check_zone_revisions(): array {
	$year = max(2027, (int) gmdate('Y') + 1);
	$date = "$year-07-14";
	$row = array('show_date' => $date, 'show_timezone' => 'Europe/London', 'show_time' => '20:00:17');
	return gigpress_public_zone_fixture(array('subscription' => $row), static function ($ids, $artist) use ($year, $date) {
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
			'repeat' => array(array(), '0714T190017Z', 6),
		);
		$checks = $uids = $previous = array();
		foreach ($steps as $step => [$values, $start, $sequence]) {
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
