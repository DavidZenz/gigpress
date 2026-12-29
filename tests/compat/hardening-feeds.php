<?php
function gigpress_hardening_feed_http($feed, $headers = array(), $method = 'GET', $extra = '') {
	$handle = curl_init('http://127.0.0.1/?feed=' . $feed . $extra); $received = array();
	curl_setopt_array($handle, array(CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 30, CURLOPT_CUSTOMREQUEST => $method,
		CURLOPT_NOBODY => $method === 'HEAD', CURLOPT_HTTPHEADER => array_merge(array('Host: ' . wp_parse_url(home_url('/'), PHP_URL_HOST)), $headers),
		CURLOPT_HEADERFUNCTION => function ($curl, $line) use (&$received) {
			if (strpos($line, ':') !== false) { list($key, $value) = explode(':', $line, 2); $received[strtolower(trim($key))] = trim($value); }
			return strlen($line);
		}));
	$body = curl_exec($handle); $status = curl_getinfo($handle, CURLINFO_RESPONSE_CODE); unset($handle);
	return array('body' => $body, 'status' => $status, 'headers' => $received);
}

function gigpress_hardening_feeds() {
	global $wpdb, $gpo;
	require_once __DIR__ . '/public-feeds.php';
	foreach (array(GIGPRESS_SHOWS, GIGPRESS_ARTISTS, GIGPRESS_VENUES, GIGPRESS_TOURS) as $table) $wpdb->query('DELETE FROM ' . $table);
	$fixture = gigpress_hardening_seed();
	for ($i = 0; $i < 205; $i++) $wpdb->insert(GIGPRESS_SHOWS, array('show_publication' => 'published', 'show_artist_id' => $fixture['artist'], 'show_venue_id' => $fixture['venue'], 'show_date' => '2032-11-05', 'show_expire' => '2032-11-05', 'show_time' => '00:00:01', 'show_notes' => 'Atomic feed ' . $i, 'show_status' => 'active'));
	$settings = get_option('gigpress_settings'); $original = $gpo;
	$gpo = array_replace($settings, array('ical_all_past_limit' => '', 'rss_limit' => 10000)); update_option('gigpress_settings', $gpo);
	$directory = WP_CONTENT_DIR . '/mu-plugins'; wp_mkdir_p($directory);
	$path = $directory . '/gigpress-hardening-feed-fault.php'; $token = wp_generate_password(32, false, false);
	$source = '<?php if (($_GET["compat_feed_fault"] ?? $_SERVER["HTTP_X_COMPAT_FEED_FAULT"] ?? "") === ' . var_export($token, true) . ') {
		add_filter("query", function ($sql) {
			$lookup = isset($_SERVER["HTTP_X_COMPAT_FAIL_LOOKUP"]) && str_starts_with($sql, "SELECT artist_name AS name FROM ");
			$page = str_starts_with($sql, "SELECT * FROM ") && str_contains($sql, " AS s LEFT JOIN ")
				&& (str_contains($sql, "(s.show_date, s.show_expire, s.show_time, s.show_id) >") || ($_GET["compat_first_page"] ?? "") === "1");
			return $lookup || $page ? "SELECT * FROM gigpress_intentionally_missing_feed_table" : $sql;
		});
	}';
	file_put_contents($path, $source);
	$checks = array();
	try {
		$first = gigpress_hardening_feed_http('gigpress-ical-all'); $etag = $first['headers']['etag'] ?? '';
		$checks['complete_calendar_has_all_209_events'] = $first['status'] === 200 && substr_count($first['body'], 'BEGIN:VEVENT') === 209 && substr($first['body'], -15) === "END:VCALENDAR\r\n";
		$checks['calendar_validator_present'] = strpos($etag, 'W/"') === 0;
		$repeat = gigpress_hardening_feed_http('gigpress-ical-all', array('If-None-Match: "other", ' . substr($etag, 2)));
		$checks['weak_conditional_request_304_without_body'] = $repeat['status'] === 304 && $repeat['body'] === '';
		$head = gigpress_hardening_feed_http('gigpress-ical-all', array(), 'HEAD');
		$checks['head_complete_metadata_without_body'] = $head['status'] === 200 && $head['body'] === '' && ($head['headers']['etag'] ?? '') === $etag;
		$selection = '&artist=' . $fixture['artist'];
		$filtered = gigpress_hardening_feed_http('gigpress-ical-filtered', array(), 'GET', $selection);
		$tag = $filtered['headers']['etag'] ?? '';
		$filteredHead = gigpress_hardening_feed_http('gigpress-ical-filtered', array(), 'HEAD', $selection);
		$checks['filtered_head_matches_get'] = $filtered['status'] === 200 && $tag !== '' && $tag !== $etag
			&& $filteredHead['status'] === 200 && $filteredHead['body'] === '' && ($filteredHead['headers']['etag'] ?? '') === $tag;
		$conditional = gigpress_hardening_feed_http('gigpress-ical-filtered', array('If-None-Match: ' . $tag), 'GET', $selection);
		$checks['filtered_conditional_read'] = $conditional['status'] === 304 && $conditional['body'] === '';
		$badHead = gigpress_hardening_feed_http('gigpress-ical-filtered', array('If-None-Match: ' . $tag), 'HEAD', '&artist=0');
		$checks['filtered_invalid_head_has_no_calendar'] = $badHead['status'] === 400 && $badHead['body'] === '' && !isset($badHead['headers']['etag']);
		foreach (array('lookup', 'second_page') as $stage) {
			$headers = array('X-Compat-Feed-Fault: ' . $token, 'If-None-Match: ' . $tag);
			if ($stage === 'lookup') $headers[] = 'X-Compat-Fail-Lookup: 1';
			$failure = gigpress_hardening_feed_http('gigpress-ical-filtered', $headers, 'GET', $selection);
			$checks['filtered_' . $stage . '_failure_is_atomic'] = $failure['status'] === 503 && !str_contains($failure['body'], 'BEGIN:VCALENDAR')
				&& str_contains($failure['headers']['cache-control'] ?? '', 'no-store') && !isset($failure['headers']['etag']);
		}
		$permalinks = get_option('permalink_structure');
		try {
			update_option('permalink_structure', '/%postname%/');
			$pretty = gigpress_hardening_feed_http('gigpress-ical-filtered', array(), 'GET', $selection);
			$checks['filtered_query_url_also_works_with_pretty_permalinks'] = $pretty['status'] === 200 && $pretty['body'] === $filtered['body'];
		} finally { update_option('permalink_structure', $permalinks); }
		$dated = gigpress_hardening_feed_http('gigpress-ical-all', array('If-Modified-Since: Wed, 01 Jan 2042 00:00:00 GMT'));
		$checks['wordpress_post_date_cannot_short_circuit_plugin_feed'] = $dated['status'] === 200 && substr_count($dated['body'], 'BEGIN:VEVENT') === 209 && !isset($dated['headers']['last-modified']);
		foreach (array('show', 'venue', 'settings') as $kind) {
			if ($kind === 'show') $wpdb->update(GIGPRESS_SHOWS, array('show_notes' => 'Changed content'), array('show_id' => $fixture['shows'][0]));
			elseif ($kind === 'venue') $wpdb->update(GIGPRESS_VENUES, array('venue_name' => 'Changed Venue'), array('venue_id' => $fixture['venue']));
			else update_option('gigpress_settings', array_replace($gpo, array('ical_all_title' => 'Changed title')));
			$changed = gigpress_hardening_feed_http('gigpress-ical-all', array('If-None-Match: ' . $etag));
			$checks[$kind . '_change_invalidates_validator'] = $changed['status'] === 200 && ($changed['headers']['etag'] ?? '') !== $etag && substr_count($changed['body'], 'BEGIN:VEVENT') === 209;
			$etag = $changed['headers']['etag'] ?? '';
		}
		$failed = gigpress_hardening_feed_http('gigpress-ical-all', array('If-None-Match: ' . $etag), 'GET', '&compat_feed_fault=' . $token);
		$checks['second_page_failure_is_503_without_partial_calendar'] = $failed['status'] === 503 && strpos($failed['body'], 'BEGIN:VCALENDAR') === false && strpos($failed['body'], 'try again later') !== false;
		$checks['failure_not_cacheable_and_has_no_validator'] = strpos($failed['headers']['cache-control'] ?? '', 'no-store') !== false && !isset($failed['headers']['etag']);
		foreach (array('gigpress-ical', 'gigpress') as $feed) {
			$failed = gigpress_hardening_feed_http($feed, array(), 'GET', '&compat_feed_fault=' . $token . '&compat_first_page=1');
			$checks[$feed . '_query_failure_is_atomic_503'] = $failed['status'] === 503 && strpos($failed['body'], 'BEGIN:VCALENDAR') === false && strpos($failed['body'], '<rss') === false;
		}
		$concurrent = gigpress_public_feeds_http(array_fill(0, 4, 'http://127.0.0.1/?feed=gigpress-ical-all'));
		$checks['concurrent_requests_have_complete_independent_calendars'] = count($concurrent) === 4;
		foreach ($concurrent as $response) $checks['concurrent_requests_have_complete_independent_calendars'] = $checks['concurrent_requests_have_complete_independent_calendars'] && $response['status'] === 200 && substr_count($response['body'], 'BEGIN:VEVENT') === 209;
		$rss = gigpress_hardening_feed_http('gigpress');
		$rssRepeat = gigpress_hardening_feed_http('gigpress', array('If-None-Match: ' . ($rss['headers']['etag'] ?? '')));
		$checks['rss_has_conditional_response'] = $rss['status'] === 200 && $rssRepeat['status'] === 304 && $rssRepeat['body'] === '';
		foreach (array('5.5' => '+0530', '5.75' => '+0545', '-3.5' => '-0330', '0' => '+0000') as $offset => $expected) $checks['fractional_offset_' . $offset] = gigpress_get_O_offset($offset) === $expected;
		$oldZone = get_option('timezone_string'); $oldOffset = get_option('gmt_offset');
		update_option('timezone_string', 'Europe/Vienna');
		foreach (array('2032-01-05' => '+0100', '2032-07-05' => '+0200') as $date => $expected) {
			$show = $wpdb->get_row($wpdb->prepare('SELECT * FROM ' . GIGPRESS_SHOWS . ' s JOIN ' . GIGPRESS_ARTISTS . ' a ON s.show_artist_id=a.artist_id JOIN ' . GIGPRESS_VENUES . ' v ON s.show_venue_id=v.venue_id LEFT JOIN ' . GIGPRESS_TOURS . ' t ON s.show_tour_id=t.tour_id WHERE s.show_id=%d', $fixture['shows'][0]));
			$show->show_date = $date; $show->show_expire = $date;
			$checks['rss_event_date_dst_' . $date] = substr(gigpress_prepare($show, 'feed')['rss_date'], -5) === $expected;
		}
		update_option('timezone_string', $oldZone); update_option('gmt_offset', $oldOffset);
	} finally { unlink($path); update_option('gigpress_settings', $settings); $gpo = $original; }
	return array('checks' => $checks, 'http' => array('calendar_bytes' => strlen($first['body']), 'revalidated_bytes' => strlen($repeat['body']),
		'first' => array('status' => $first['status'], 'headers' => $first['headers']), 'repeat' => $repeat, 'head' => $head, 'rss_repeat' => $rssRepeat));
}
