<?php
/** Exact storage values and independently expected, rendered destination values. */
function gigpress_hardening_time_calendar() {
	global $wpdb, $gpo;
	require_once __DIR__ . '/hardening-feeds.php';
	require_once WP_PLUGIN_DIR . '/gigpress/admin/handlers.php';
	$settings = get_option('gigpress_settings'); $original = $gpo;
	$zone = get_option('timezone_string'); $offset = get_option('gmt_offset');
	$checks = array(); $examples = array();
	$fixture = gigpress_hardening_seed();
	$getShow = function () use ($wpdb, $fixture) {
		return $wpdb->get_row($wpdb->prepare('SELECT * FROM ' . GIGPRESS_SHOWS . ' s JOIN ' . GIGPRESS_ARTISTS . ' a ON s.show_artist_id=a.artist_id JOIN ' . GIGPRESS_VENUES . ' v ON s.show_venue_id=v.venue_id LEFT JOIN ' . GIGPRESS_TOURS . ' t ON s.show_tour_id=t.tour_id WHERE s.show_id=%d', $fixture['shows'][0]));
	};
	try {
		update_option('timezone_string', 'Europe/Vienna');
		$gpo = array_replace($gpo, array('time_format' => 'H:i:s', 'output_schema_json' => 'y', 'rss_limit' => 10000));
		update_option('gigpress_settings', array_replace($settings, $gpo));
		foreach (array('00:00:00', '00:00:01', '19:30:00', '19:30:01', '19:30:11', '19:30:51') as $time) {
			$wpdb->update(GIGPRESS_SHOWS, array('show_time' => $time), array('show_id' => $fixture['shows'][0]));
			$show = $getShow(); $untimed = $time === '00:00:01';
			$prepared = gigpress_prepare($show);
			$checks['public_time_' . $time] = $prepared['time'] === ($untimed ? '' : $time);
			$selection = gigpress_csv_export_selection(array('artist_id' => $fixture['artist'], 'tour_id' => -1, 'scope' => '-1'));
			$row = null; foreach ($selection['rows'] as $candidate) if ($candidate['Date'] === '2032-09-03') $row = $candidate;
			$checks['export_exact_time_' . $time] = is_array($row) && $row['Time'] === ($untimed ? '' : $time);
			if ($row) {
				$decoded = gigpress_csv_decode(gigpress_csv_export_encode(array($row)));
				$record = $decoded['records'][0]; $record['Artist'] = 'Roundtrip ' . $time;
				$result = gigpress_csv_import_records(array($record));
				$id = $result['records']['imported'][0]['show_id'] ?? 0;
				$checks['import_roundtrip_' . $time] = $id > 0 && $wpdb->get_var($wpdb->prepare('SELECT show_time FROM ' . GIGPRESS_SHOWS . ' WHERE show_id=%d', $id)) === $time;
			}
			$html = gigpress_shows(array('artist' => $fixture['artist'], 'scope' => 'all'));
			$xpath = gigpress_hardening_dom($html);
			$scripts = $xpath->query('//script[@type="application/ld+json"]'); $schema = array();
			foreach ($scripts as $script) foreach ((array) json_decode($script->textContent, true) as $event) if (($event['startDate'] ?? '') === $prepared['iso_date']) $schema = $event;
			$checks['rendered_schema_date_' . $time] = ($schema['startDate'] ?? null) === ($untimed ? '2032-09-03' : '2032-09-03T' . $time . '+02:00');
			$links = $xpath->query('//tr[@data-show-id="' . $fixture['shows'][0] . '"]//a[contains(@href,"calendar/event")]');
			parse_str((string) parse_url($links->length ? $links->item(0)->getAttribute('href') : '', PHP_URL_QUERY), $query);
			$utc = $untimed ? '20320903' : '20320903T' . str_replace(':', '', $time === '00:00:00' ? '22:00:00' : '17:30:' . substr($time, 6)) . 'Z';
			if ($time === '00:00:00') $utc = '20320902T220000Z';
			$checks['rendered_google_dates_' . $time] = ($query['dates'] ?? '') === ($untimed ? '20320903/20320904' : $utc . '/' . $utc);
			$http = gigpress_hardening_feed_http('gigpress-ical', array(), 'GET', '&show_id=' . $show->show_id);
			$checks['http_ical_time_' . $time] = $http['status'] === 200 && strpos($http['body'], $untimed ? 'DTSTART;VALUE=DATE:20320903' : 'DTSTART;VALUE=DATE-TIME:' . $utc) !== false;
			if ($untimed) $checks['http_ical_all_day_exclusive_end'] = strpos($http['body'], 'DTEND;VALUE=DATE:20320904') !== false;
			$examples[$time] = array('export' => $row['Time'] ?? null, 'display' => $prepared['time'], 'json_ld' => $schema['startDate'] ?? null, 'google_dates' => $query['dates'] ?? null);
		}
		$show = $getShow();
		foreach (array('2032-01-05' => '20320105T183001Z', '2032-07-05' => '20320705T173001Z') as $date => $expected) {
			$show->show_date = $show->show_expire = $date; $show->show_time = '19:30:01';
			$checks['event_date_dst_' . $date] = gigpress_prepare($show)['calendar_start'] === $expected;
		}
		update_option('timezone_string', 'Asia/Kathmandu');
		$checks['fractional_timezone_preserves_seconds'] = gigpress_prepare($show)['calendar_start'] === '20320705T134501Z';
		update_option('timezone_string', 'Europe/Vienna');
		$show->show_date = '2032-03-27'; $show->show_expire = '2032-03-29'; $show->show_time = '19:30:11';
		$prepared = gigpress_prepare($show);
		$checks['multi_day_crosses_dst_with_each_dates_offset'] = $prepared['calendar_start'] === '20320327T183011Z' && $prepared['calendar_end'] === '20320329T173011Z';
		$show->show_time = '00:00:01'; $prepared = gigpress_prepare($show);
		$checks['multi_day_untimed_boundaries'] = $prepared['calendar_start'] === '20320327' && $prepared['calendar_end'] === '20320330' && $prepared['iso_date'] === '2032-03-27' && $prepared['iso_end_date'] === '2032-03-29';
		require_once __DIR__ . '/timezones.php';
		$checks += gigpress_check_timezone_boundaries($show);
		require_once __DIR__ . '/public-days.php';
		$checks += gigpress_check_public_days();
		require_once __DIR__ . '/public-times.php';
		$checks += gigpress_check_public_times($show);
		require_once __DIR__ . '/public-calendar-times.php';
		$checks += gigpress_check_public_calendar_times();
		$rejected = false; try { gigpress_event_datetime('2032-03-28', '02:30:00'); } catch (InvalidArgumentException $error) { $rejected = true; }
		$checks['nonexistent_dst_time_is_not_silently_shifted'] = $rejected;
		$show->show_date = $show->show_expire = '2032-09-03'; $show->show_time = '19:30:01';
		$wpdb->update(GIGPRESS_SHOWS, array('show_time' => '19:30:01'), array('show_id' => $fixture['shows'][0]));
		$checks['old_edit_callers_preserve_unchanged_seconds'] = gigpress_show_received_time(array('gpaction' => 'update', 'show_id' => (string) $show->show_id, 'gp_hh' => '19', 'gp_min' => '30')) === '19:30:01';
		$_GET = array('gpaction' => 'edit', 'show_id' => $show->show_id); $_POST = array();
		ob_start(); gigpress_add(); $form = ob_get_clean();
		$xpath = gigpress_hardening_dom($form);
		$checks['edit_form_retains_seconds'] = $xpath->query('//input[@id="gp_sec" and @value="01"]')->length === 1 && $xpath->query('//select[@id="gp_hh"]/option[@selected and @value="19"]')->length === 1;
	} finally {
		update_option('timezone_string', $zone); update_option('gmt_offset', $offset);
		update_option('gigpress_settings', $settings); $gpo = $original; $_GET = $_POST = $_REQUEST = array();
	}
	return array('checks' => $checks, 'examples' => $examples);
}
