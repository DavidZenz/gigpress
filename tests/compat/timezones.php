<?php
/** Independent clock expectations exercised inside real WordPress. */
function gigpress_check_timezone_boundaries(object $sample): array {
	$checks = array();
	$show = clone $sample;
	$show->show_date = $show->show_expire = '2027-07-15';
	$show->show_time = '20:00:00';
	$show->venue_timezone = 'Pacific/Auckland'; // Never look up a moving venue default on read.
	foreach (array(
		'Europe/Vienna' => array('20270715T180000Z', '+02:00'),
		'Europe/London' => array('20270715T190000Z', '+01:00'),
		'America/New_York' => array('20270716T000000Z', '-04:00'),
		'Asia/Kathmandu' => array('20270715T141500Z', '+05:45'),
		'UTC' => array('20270715T200000Z', '+00:00'),
	) as $zone => [$utc, $offset]) {
		$show->show_timezone = $zone;
		$read = gigpress_prepare($show);
		$payload = gigpress_calendar_payload($show);
		$checks['clock_' . str_replace('/', '_', $zone)] = $read['calendar_start'] === $utc
			&& $read['calendar_end'] === $utc && $payload['start'] === $utc && $payload['end'] === ''
			&& $read['iso_date'] === '2027-07-15T20:00:00' . $offset
			&& $read['rss_date'] === 'Thu, 15 Jul 2027 20:00:00 ' . str_replace(':', '', $offset);
	}
	$show->show_timezone = 'Europe/Vienna';
	update_option('timezone_string', 'America/New_York');
	foreach (array(
		array('2027-03-27', '2027-03-29', '20:00:00', '20270327T190000Z', '20270329T180000Z'),
		array('2027-10-30', '2027-11-01', '20:00:00', '20271030T180000Z', '20271101T190000Z'),
		array('2027-03-27', '2027-03-29', '00:00:01', '20270327', '20270330'),
		array('2027-07-15', '2027-07-15', '00:00:00', '20270714T220000Z', ''),
		array('2027-07-15', '2027-07-15', '19:30:01', '20270715T173001Z', ''),
	) as [$date, $last, $time, $start, $end]) {
		$show->show_date = $date;
		$show->show_expire = $last;
		$show->show_time = $time;
		$dates = gigpress_event_dates($show);
		$checks['zoned_start_' . $start] = $dates['ical_start'] === $start && $dates['ical_end'] === $end
			&& ($dates['untimed'] === ($time === '00:00:01'));
	}
	$show->show_time = '20:00:00';
	update_option('timezone_string', '');
	$offset = get_option('gmt_offset');
	update_option('gmt_offset', 5.75);
	$checks['named_zone_independent_of_site'] = gigpress_event_dates($show)['ical_start'] === '20270715T180000Z';
	$show->show_timezone = '';
	$checks['empty_zone_uses_manual_site_offset'] = gigpress_event_dates($show)['ical_start'] === '20270715T141500Z';
	unset($show->show_timezone);
	$checks['missing_zone_uses_manual_site_offset'] = gigpress_event_dates($show)['ical_start'] === '20270715T141500Z';
	update_option('gmt_offset', $offset);
	update_option('timezone_string', 'Europe/Vienna');

	$checks['explicit_zone_contract'] = function_exists('gigpress_timezone_valid') && function_exists('gigpress_clock_problem');
	if (!$checks['explicit_zone_contract']) return $checks;
	foreach (array('UTC', 'Europe/Vienna', 'America/Argentina/Buenos_Aires') as $zone) {
		$checks['named_zone_allowed_' . str_replace('/', '_', $zone)] = gigpress_timezone_valid($zone);
	}
	$invalid = array('CST', '+02:00', 'europe/Vienna', 'UTC ', 'Unknown/City', "UTC\0", 'venue');
	$checks['unsupported_zone_rejected'] = !array_filter($invalid, 'gigpress_timezone_valid');
	$show->show_timezone = 'Unknown/City';
	try {
		gigpress_event_dates($show);
		$checks['invalid_stored_zone_does_not_use_site'] = false;
	} catch (InvalidArgumentException $expected) {
		$checks['invalid_stored_zone_does_not_use_site'] = true;
	}
	foreach (array(
		array('Europe/Vienna', '2027-03-28', '02:30:00', 'gap'),
		array('Europe/Vienna', '2027-10-31', '02:30:00', 'overlap'),
		array('Europe/Vienna', '2040-10-28', '02:30:00', 'overlap'),
		array('Europe/Vienna', '2027-03-28', '03:00:00', ''),
		array('Europe/Vienna', '2027-10-31', '00:00:01', ''),
		array('America/New_York', '2027-11-07', '01:30:00', 'overlap'),
		array('Australia/Lord_Howe', '2027-04-04', '01:45:00', 'overlap'),
		array('Australia/Lord_Howe', '2027-10-03', '02:15:00', 'gap'),
		array('Australia/Lord_Howe', '2027-10-03', '02:30:00', ''),
		array('Pacific/Apia', '2011-12-30', '20:00:00', 'gap'),
		array('+05:45', '2027-03-28', '02:30:00', ''),
	) as $index => [$zone, $date, $time, $expected]) {
		$checks['proposed_clock_' . $index] = gigpress_clock_problem($date, $time, new DateTimeZone($zone)) === $expected;
	}
	$checks['historical_overlap_readable'] = gigpress_event_datetime('2027-10-31', '02:30:00')->format('H:i:s') === '02:30:00';
	return $checks;
}

/** 2.8.0 reviews hashed the original columns in SQL order. Keep stale-write protection. */
function gigpress_check_timezone_reviews(): array {
	require_once WP_PLUGIN_DIR . '/gigpress/admin/schedule-dates.php';
	$id = 17;
	$data = array(
		'shows' => array($id => array('show_id' => $id, 'show_venue_id' => 3, 'show_artist_id' => 1,
			'show_tour_id' => 2, 'show_status' => 'active', 'show_timezone' => '')),
		'venues' => array(3 => array('venue_id' => 3, 'venue_timezone' => '')),
		'artists' => array(1 => array('artist_id' => 1)),
		'tours' => array(2 => array('tour_id' => 2, 'tour_status' => 'active')),
	);
	$show = $data['shows'][$id];
	$venueId = $show['show_venue_id'];
	$venue = $data['venues'][$venueId];
	$old = $show;
	unset($old['show_timezone'], $venue['venue_timezone']);
	$before = hash('sha256', serialize(array($old, $data['artists'][$show['show_artist_id']], $venue, $data['tours'][$show['show_tour_id']])));
	$checks = array('legacy_bulk_and_undo_still_match' => gigpress_bulk_fingerprint($show, $data) === $before);
	// The confirmation and retry also compare the destination, independently of the current show.
	$patch = array('show_venue_id' => 4, 'show_tour_id' => 2);
	$target = array('venue_id' => 4, 'venue_name' => 'Tour Hall');
	$destination = hash('sha256', serialize(array($target, $data['tours'][2])));
	$data['venues'][4] = $target + array('venue_timezone' => '');
	$checks['legacy_bulk_destination_still_matches'] = gigpress_bulk_destination($patch, $data) === $destination;
	$data['venues'][4]['venue_timezone'] = 'America/New_York';
	$checks['new_destination_zone_stales_review'] = gigpress_bulk_destination($patch, $data) !== $destination;
	$show['show_timezone'] = 'Europe/London';
	$checks['named_zone_invalidates_pending_edit'] = gigpress_bulk_fingerprint($show, $data) !== $before;
	$row = array('state' => 'ready', 'venue' => $venueId, 'date' => '2037-02-13', 'time' => '19:30:01',
		'stamp' => hash('sha256', serialize($venue)));
	$data['signature'] = 'unchanged';
	$checks['old_schedule_stamp_valid'] = gigpress_schedule_compare(array($row), $data, 'unchanged')[0]['state'] === 'ready';
	$data['venues'][$venueId]['venue_timezone'] = 'Europe/London';
	$checks['venue_default_change_stales_review'] = gigpress_schedule_compare(array($row), $data, 'unchanged')[0]['state'] === 'unavailable'
		&& gigpress_bulk_fingerprint($data['shows'][$id], $data) !== $before;
	return $checks;
}
