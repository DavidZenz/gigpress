<?php
/* Independent anonymous feed parsers and hostile-value contracts. */

function gigpress_public_feeds_http($urls) {
	if (!function_exists('curl_multi_init')) return array();
	$multi = curl_multi_init();
	$handles = array();
	foreach ($urls as $key => $url) {
		$handle = curl_init($url);
		$headers = (object) array('values' => array());
		curl_setopt_array($handle, array(
			CURLOPT_RETURNTRANSFER => true,
			CURLOPT_FOLLOWLOCATION => false,
			CURLOPT_CONNECTTIMEOUT => 5,
			CURLOPT_TIMEOUT => 15,
			CURLOPT_HTTPHEADER => array('Host: ' . wp_parse_url(home_url('/'), PHP_URL_HOST)),
			CURLOPT_HEADERFUNCTION => function ($curl, $line) use ($headers) {
				$length = strlen($line);
				$separator = strpos($line, ':');
				if ($separator !== false) $headers->values[strtolower(trim(substr($line, 0, $separator)))] = trim(substr($line, $separator + 1));
				return $length;
			},
		));
		curl_multi_add_handle($multi, $handle);
		$handles[$key] = array('handle' => $handle, 'headers' => &$headers);
	}
	$running = null;
	do {
		$status = curl_multi_exec($multi, $running);
		if ($status !== CURLM_OK) break;
		if ($running > 0 && curl_multi_select($multi, 1.0) === -1) usleep(100000);
	} while ($running > 0);
	$results = array();
	foreach ($handles as $key => $entry) {
		$handle = $entry['handle'];
		$results[$key] = array(
			'body' => curl_multi_getcontent($handle),
			'status' => (int) curl_getinfo($handle, CURLINFO_RESPONSE_CODE),
			'content_type' => (string) curl_getinfo($handle, CURLINFO_CONTENT_TYPE),
			'headers' => $entry['headers']->values,
			'error' => curl_error($handle),
		);
		curl_multi_remove_handle($multi, $handle);
	}
	curl_multi_close($multi);
	return $results;
}

function gigpress_public_feeds_seed() {
	static $seed = null;
	if ($seed !== null) return $seed;
	global $wpdb;
	$artist = array('artist_id' => 1891, 'artist_name' => "A&B <Orchestra> \"quoted\" 東京" . str_repeat('🎻', 40) . "\r\nSecond line", 'artist_alpha' => 'hostile feed orchestra', 'artist_order' => 1, 'artist_url' => 'https://artists.example.test/feed');
	$venue = array('venue_id' => 1891, 'venue_name' => 'Hall & <Room> "Vienna"', 'venue_address' => '1 & <2> "Way"', 'venue_city' => "Wien & <City>\nSecond line", 'venue_state' => 'AT', 'venue_postal_code' => '1010', 'venue_country' => 'AT', 'venue_url' => 'https://venues.example.test/feed', 'venue_phone' => '+43 & 555');
	$tour = array('tour_id' => 1891, 'tour_name' => 'Notes & <More> "Tour"', 'tour_status' => 'active');
	$notes = "<p>Doors <strong>open</strong> &amp; music</p>\r\nCDATA closer: ]]>\nBEGIN:VEVENT\nX-Injected: no\nBackslash \\route, commas ; semicolons.\nEnd.";
	$shows = array(
		array('show_publication' => 'published', 'show_id' => 1891, 'show_artist_id' => 1891, 'show_venue_id' => 1891, 'show_tour_id' => 1891, 'show_date' => '2031-06-10', 'show_multi' => 0, 'show_time' => '19:30:00', 'show_expire' => '2031-06-10', 'show_price' => '24 & <free>', 'show_tix_url' => 'https://tickets.example.test/1891?a=1&b=2', 'show_tix_phone' => '+43 "box"', 'show_ages' => 'All ages & <12', 'show_notes' => $notes, 'show_related' => 0, 'show_status' => 'active', 'show_external_url' => 'https://events.example.test/1891?a=1&b=2', 'show_tour_restore' => 0, 'show_address' => '1 & <2> "Way"', 'show_locale' => 'Wien & <City>', 'show_country' => 'AT', 'show_venue' => 'Hall & <Room>', 'show_venue_url' => 'https://venues.example.test/feed', 'show_venue_phone' => '+43 & 555'),
		array('show_publication' => 'published', 'show_id' => 1892, 'show_artist_id' => 1891, 'show_venue_id' => 1891, 'show_tour_id' => 1891, 'show_date' => '2031-06-11', 'show_multi' => 1, 'show_time' => '00:00:01', 'show_expire' => '2031-06-13', 'show_price' => '31', 'show_tix_url' => '', 'show_tix_phone' => '', 'show_ages' => '', 'show_notes' => 'Second item & <ordered>', 'show_related' => 0, 'show_status' => 'active', 'show_external_url' => 'javascript:alert(1)', 'show_tour_restore' => 0, 'show_address' => '1 & <2> "Way"', 'show_locale' => 'Wien & <City>', 'show_country' => 'AT', 'show_venue' => 'Hall & <Room>', 'show_venue_url' => 'https://venues.example.test/feed', 'show_venue_phone' => '+43 & 555'),
		array('show_publication' => 'published', 'show_id' => 1893, 'show_artist_id' => 1891, 'show_venue_id' => 1891, 'show_tour_id' => 1891, 'show_date' => '2031-06-14', 'show_multi' => 0, 'show_time' => '00:00:00', 'show_expire' => '2031-06-14', 'show_price' => '32', 'show_tix_url' => '', 'show_tix_phone' => '', 'show_ages' => '', 'show_notes' => 'Actual midnight & <kept>', 'show_related' => 0, 'show_status' => 'active', 'show_external_url' => '', 'show_tour_restore' => 0, 'show_address' => '1 & <2> "Way"', 'show_locale' => 'Wien & <City>', 'show_country' => 'AT', 'show_venue' => 'Hall & <Room>', 'show_venue_url' => 'https://venues.example.test/feed', 'show_venue_phone' => '+43 & 555'),
		array('show_publication' => 'published', 'show_id' => 1894, 'show_artist_id' => 1891, 'show_venue_id' => 1891, 'show_tour_id' => 1891, 'show_date' => '2031-06-15', 'show_multi' => 1, 'show_time' => '20:00:00', 'show_expire' => '2031-06-17', 'show_price' => '33', 'show_tix_url' => '', 'show_tix_phone' => '', 'show_ages' => '', 'show_notes' => 'Timed multi-day & <kept>', 'show_related' => 0, 'show_status' => 'active', 'show_external_url' => '', 'show_tour_restore' => 0, 'show_address' => '1 & <2> "Way"', 'show_locale' => 'Wien & <City>', 'show_country' => 'AT', 'show_venue' => 'Hall & <Room>', 'show_venue_url' => 'https://venues.example.test/feed', 'show_venue_phone' => '+43 & 555'),
	);
	if ($wpdb->insert(GIGPRESS_ARTISTS, $artist) === false || $wpdb->insert(GIGPRESS_VENUES, $venue) === false || $wpdb->insert(GIGPRESS_TOURS, $tour) === false) return false;
	foreach ($shows as $show) if ($wpdb->insert(GIGPRESS_SHOWS, $show) === false) return false;
	$seed = array('artist' => $artist, 'venue' => $venue, 'tour' => $tour, 'shows' => $shows, 'notes' => $notes);
	return $seed;
}

function gigpress_public_feeds_snapshot() {
	if (!function_exists('gigpress_upgrade_preservation_snapshot')) {
		$module = WP_PLUGIN_DIR . '/gigpress/tests/compat/upgrade-preservation-migrations.php';
		if (is_readable($module)) require_once $module;
	}
	return function_exists('gigpress_upgrade_preservation_snapshot') ? gigpress_upgrade_preservation_snapshot() : null;
}

function gigpress_public_feeds_parse_xml($xml) {
	$document = new DOMDocument('1.0', 'UTF-8');
	$previous = libxml_use_internal_errors(true);
	$loaded = $document->loadXML((string) $xml, LIBXML_NONET | LIBXML_NOBLANKS);
	$errors = libxml_get_errors();
	libxml_clear_errors();
	libxml_use_internal_errors($previous);
	return array($loaded ? $document : null, $errors);
}

function gigpress_public_feeds_ids($document) {
	$ids = array();
	if (!$document) return $ids;
	foreach ($document->getElementsByTagName('guid') as $guid) {
		if (preg_match('/^#show-(\d+)$/', $guid->textContent, $matches)) $ids[] = (int) $matches[1];
	}
	return $ids;
}

function gigpress_public_feeds_unescape_text($value) {
	return preg_replace_callback('/\\\\([\\\\nN;,])/', function ($match) {
		switch ($match[1]) {
			case 'n': case 'N': return "\n";
			case ',': return ',';
			case ';': return ';';
			case '\\': return '\\';
		}
		return $match[0];
	}, (string) $value);
}

function gigpress_public_feeds_parse_ical($body) {
	$body = (string) $body;
	$physicalLines = explode("\r\n", $body);
	$crlfOnly = substr($body, -2) === "\r\n" && !preg_match('/(?<!\r)\n|\r(?!\n)/', $body);
	$folded = false;
	$validUtf8Lines = true;
	$withinLimits = true;
	foreach ($physicalLines as $line) {
		if ($line === '') continue;
		if (strlen($line) > 75) $withinLimits = false;
		if (preg_match('//u', $line) !== 1) $validUtf8Lines = false;
		if (strpos($line, ' ') === 0 || strpos($line, "\t") === 0) $folded = true;
	}
	$logical = preg_replace("/\r\n[ \t]/", '', $body);
	$lines = explode("\r\n", $logical);
	$events = array();
	$current = null;
	$propertiesOutside = array();
	foreach ($lines as $line) {
		if ($line === '' || $line === 'BEGIN:VCALENDAR' || $line === 'END:VCALENDAR') continue;
		if ($line === 'BEGIN:VEVENT') { $current = array(); continue; }
		if ($line === 'END:VEVENT') { if (is_array($current)) $events[] = $current; $current = null; continue; }
		$split = strpos($line, ':');
		if ($split === false) continue;
		$name = substr($line, 0, $split);
		$value = substr($line, $split + 1);
		$property = array('raw_name' => $name, 'value' => $value);
		if (preg_match('/;VALUE=([^;]+)/', $name, $matches)) $property['value_type'] = strtoupper($matches[1]);
		if (strpos($name, 'DTSTART') === 0 || strpos($name, 'DTEND') === 0 || strpos($name, 'DTSTAMP') === 0) {
			$property['value_type'] = strpos($name, 'VALUE=DATE') !== false && strpos($name, 'VALUE=DATE-TIME') === false ? 'DATE' : 'DATE-TIME';
		}
		if (in_array(substr($name, 0, strpos($name, ';') === false ? strlen($name) : strpos($name, ';')), array('SUMMARY', 'DESCRIPTION', 'LOCATION', 'UID', 'X-WR-CALNAME', 'PRODID', 'METHOD', 'CALSCALE', 'X-WR-TIMEZONE'), true)) {
			$property['decoded'] = gigpress_public_feeds_unescape_text($value);
		}
		if (is_array($current)) $current[$name] = $property;
		else $propertiesOutside[$name][] = $property;
	}
	return array(
		'valid_envelope' => strpos($body, "BEGIN:VCALENDAR\r\n") === 0 && substr($body, -strlen("END:VCALENDAR\r\n")) === "END:VCALENDAR\r\n",
		'crlf_only' => $crlfOnly,
		'within_limits' => $withinLimits,
		'valid_utf8_lines' => $validUtf8Lines,
		'has_fold' => $folded,
		'events' => $events,
		'properties' => $propertiesOutside,
	);
}

function gigpress_public_feeds_ical_ids($parsed) {
	$ids = array();
	foreach ($parsed['events'] ?? array() as $event) {
		$uid = $event['UID']['decoded'] ?? '';
		if (preg_match('/^show-(\d+)@/i', $uid, $matches) || preg_match('/-(\d+)-[^-]+@?/', $uid, $matches)) $ids[] = (int) $matches[1];
	}
	return $ids;
}

function gigpress_public_feeds_ical_event_by_id($parsed, $showId) {
	foreach ($parsed['events'] ?? array() as $event) {
		if (gigpress_public_feeds_ical_ids(array('events' => array($event))) === array((int) $showId)) return $event;
	}
	return null;
}

function gigpress_public_feeds_expected_utc($date, $time) {
	$gmt = get_gmt_from_date((string) $date . ' ' . (string) $time);
	$stamp = DateTime::createFromFormat('!Y-m-d H:i:s', $gmt, new DateTimeZone('UTC'));
	return $stamp ? $stamp->format('Ymd\THis\Z') : '';
}

function gigpress_public_feeds_query_evidence_case() {
	global $wpdb;
	$seed = gigpress_public_feeds_seed();
	if (!$seed) return array('case' => 'ical-query-evidence', 'checks' => array('fixture_seeded' => false));
	$today = (string) GIGPRESS_NOW;
	$todayTimestamp = strtotime($today . ' 12:00:00');
	$fixtureSize = 6100;
	$fixtureIds = array();
	$distribution = array('past' => 0, 'ongoing' => 0, 'future' => 0, 'cancelled' => 0, 'soldout' => 0, 'deleted' => 0, 'multi_day' => 0, 'tied_order_rows' => 0);
	$base = $seed['shows'][0];
	unset($base['show_id']);
	$insertedAll = true;
	$started = microtime(true);
	try {
		for ($i = 0; $i < $fixtureSize; $i++) {
			$bucket = $i % 10;
			$tied = $i < 210;
			$multi = ($i % 4) === 0 || ($bucket >= 6 && $bucket < 8);
			if ($bucket < 6) {
				$distribution['past']++;
				$daysBack = $tied ? 2 : 1 + (int) (floor($i / 10) % 180);
				$expireTimestamp = strtotime('-' . $daysBack . ' days', $todayTimestamp);
				$expire = date('Y-m-d', $expireTimestamp);
				$date = $multi ? date('Y-m-d', strtotime('-' . (1 + ($i % 3)) . ' days', $expireTimestamp)) : $expire;
			} elseif ($bucket < 8) {
				$distribution['ongoing']++;
				$expire = $today;
				$date = date('Y-m-d', strtotime('-' . (1 + ($i % 90)) . ' days', $todayTimestamp));
				$multi = true;
			} else {
				$distribution['future']++;
				$date = date('Y-m-d', strtotime('+' . (1 + ($i % 120)) . ' days', $todayTimestamp));
				$expire = $multi ? date('Y-m-d', strtotime('+' . (1 + ($i % 3)) . ' days', strtotime($date))) : $date;
			}
			if ($i % 19 === 0) { $status = 'deleted'; $distribution['deleted']++; }
			elseif ($i % 23 === 0) { $status = 'cancelled'; $distribution['cancelled']++; }
			elseif ($i % 29 === 0) { $status = 'soldout'; $distribution['soldout']++; }
			else $status = 'active';
			if ($multi) $distribution['multi_day']++;
			if ($tied) $distribution['tied_order_rows']++;
			$row = array_merge($base, array(
				'show_date' => $date,
				'show_expire' => $expire,
				'show_time' => $tied ? '20:00:00' : sprintf('%02d:00:00', 18 + ($i % 6)),
				'show_multi' => $multi ? 1 : 0,
				'show_status' => $status,
			));
			if ($wpdb->insert(GIGPRESS_SHOWS, $row) === false) { $insertedAll = false; break; }
			$fixtureIds[] = (int) $wpdb->insert_id;
		}

		$unlimitedSql = gigpress_ical_all_page_sql(0);
		$positiveCap = 300;
		$positiveSql = gigpress_ical_all_page_sql($positiveCap);
		$pastScope = gigpress_public_scope_sql('past', 'past_s');
		$rankSql = $wpdb->prepare(
			'SELECT past_s.show_id FROM ' . GIGPRESS_SHOWS . ' AS past_s INNER JOIN ' . GIGPRESS_ARTISTS . ' AS past_a ON past_s.show_artist_id = past_a.artist_id INNER JOIN ' . GIGPRESS_VENUES . ' AS past_v ON past_s.show_venue_id = past_v.venue_id WHERE past_s.show_status != \'deleted\' AND ' . $pastScope . ' ORDER BY past_s.show_expire DESC, past_s.show_date DESC, past_s.show_time DESC, past_s.show_id DESC LIMIT %d',
			$positiveCap
		);
		$multiCap = 10000;
		$firstPage = $wpdb->get_results(gigpress_ical_all_page_sql($multiCap));
		$firstPage = is_array($firstPage) ? $firstPage : array();
		$last = $firstPage ? $firstPage[count($firstPage) - 1] : null;
		$cursor = $last ? array((string) $last->show_date, (string) $last->show_expire, (string) $last->show_time, (int) $last->show_id) : null;
		$continuationSql = gigpress_ical_all_page_sql($multiCap, $cursor);
		$explain = function ($sql) use ($wpdb) {
			$rows = $wpdb->get_results('EXPLAIN ' . $sql, ARRAY_A);
			return is_array($rows) ? $rows : array();
		};
		$measurePage = function ($sql) use ($wpdb) {
			$times = array(); $counts = array(); $ok = true;
			for ($i = 0; $i < 5; $i++) {
				$at = hrtime(true); $rows = $wpdb->get_results($sql);
				$times[] = max(0, (hrtime(true) - $at) / 1000000);
				$counts[] = is_array($rows) ? count($rows) : 0;
				$ok = $ok && is_array($rows) && $wpdb->last_error === '';
			}
			sort($times, SORT_NUMERIC);
			return array('timings_ms' => $times, 'median_ms' => $times[2] ?? null, 'row_counts' => $counts, 'ok' => $ok);
		};
		$expectedCount = (int) $wpdb->get_var('SELECT COUNT(*) FROM ' . GIGPRESS_SHOWS . ' AS s INNER JOIN ' . GIGPRESS_ARTISTS . ' AS a ON s.show_artist_id = a.artist_id INNER JOIN ' . GIGPRESS_VENUES . ' AS v ON s.show_venue_id = v.venue_id WHERE s.show_status != \'deleted\'');
		$measureTraversal = function () use ($multiCap, $expectedCount) {
			$times = array(); $counts = array(); $ok = true;
			for ($i = 0; $i < 5; $i++) {
				$count = 0; $at = hrtime(true);
				foreach (gigpress_ical_all_rows($multiCap) as $row) $count++;
				$times[] = max(0, (hrtime(true) - $at) / 1000000);
				$counts[] = $count; $ok = $ok && $count === $expectedCount;
			}
			sort($times, SORT_NUMERIC);
			return array('timings_ms' => $times, 'median_ms' => $times[2] ?? null, 'row_counts' => $counts, 'ok' => $ok);
		};
		$unlimited = $measurePage($unlimitedSql);
		$positive = $measurePage($positiveSql);
		$unlimitedExplain = $explain($unlimitedSql);
		$rankExplain = $explain($rankSql);
		$positiveExplain = $explain($positiveSql);
		$continuationExplain = $explain($continuationSql);
		$cursor = null; $pages = 0; $maxRows = 0; $traversed = 0; $seen = array();
		while (true) {
			$rows = $wpdb->get_results(gigpress_ical_all_page_sql($multiCap, $cursor));
			if (!is_array($rows) || !$rows) break;
			$pages++; $maxRows = max($maxRows, count($rows));
			foreach ($rows as $row) {
				$id = (int) $row->show_id;
				$seen[$id] = ($seen[$id] ?? 0) + 1;
				$cursor = array((string) $row->show_date, (string) $row->show_expire, (string) $row->show_time, $id);
				$traversed++;
			}
			if (count($rows) < 100) break;
		}
		$multi = $measureTraversal();
		$elapsed = microtime(true) - $started;
		$peakBytes = memory_get_peak_usage(true);
		$memoryLimit = (string) ini_get('memory_limit');
		$memoryLimitBytes = -1;
		if (preg_match('/^([0-9]+)([KMG])?$/i', $memoryLimit, $matches)) {
			$unit = strtoupper($matches[2] ?? '');
			$memoryLimitBytes = (int) $matches[1] * ($unit === 'G' ? 1073741824 : ($unit === 'M' ? 1048576 : ($unit === 'K' ? 1024 : 1)));
		}
		$eligibleUnique = !array_filter($seen, function ($count) { return $count !== 1; });
		$bounded = $maxRows <= 100 && $pages >= 51 && $traversed === $expectedCount && $eligibleUnique;
		$checks = array(
			'fixture_seeded_6100_production_shaped_rows' => $insertedAll && count($fixtureIds) === $fixtureSize,
			'fixture_covers_time_status_multiday_and_ties' => $distribution['past'] > 0 && $distribution['ongoing'] > 0 && $distribution['future'] > 0 && $distribution['cancelled'] > 0 && $distribution['soldout'] > 0 && $distribution['deleted'] > 0 && $distribution['multi_day'] > 0 && $distribution['tied_order_rows'] >= 200,
			'explain_and_repeated_timings_available' => (bool) $unlimitedExplain && (bool) $rankExplain && (bool) $positiveExplain && (bool) $continuationExplain && $unlimited['ok'] && $positive['ok'] && $multi['ok'],
			'multipage_traversal_has_50_boundaries_and_100_row_bound' => $bounded,
			'multipage_generator_returns_over_5000_exact_eligible_rows' => $multi['ok'] && $expectedCount > 5000,
			'query_fixture_within_php_memory_limit' => $memoryLimitBytes < 0 || $peakBytes < $memoryLimitBytes,
			'query_shapes_do_not_use_offset' => strpos(strtoupper($unlimitedSql . $positiveSql . $continuationSql), ' OFFSET ') === false,
		);
		$failedChecks = array_filter($checks, function ($passed) { return $passed !== true; });
		$evidence = array(
			'fixture' => array('total_rows' => count($fixtureIds), 'eligible_rows' => $expectedCount, 'distribution' => $distribution),
			'page_size' => 100,
			'queries' => array('unlimited_first_page' => $unlimitedSql, 'capped_past_rank' => $rankSql, 'capped_union_page' => $positiveSql, 'capped_continuation_page' => $continuationSql),
			'scenarios' => array(
				'unlimited' => array('sql' => $unlimitedSql, 'explain' => array(array('query' => 'unlimited_page', 'rows' => $unlimitedExplain)), 'timings_ms' => $unlimited['timings_ms'], 'median_ms' => $unlimited['median_ms'], 'row_counts' => $unlimited['row_counts']),
				'positive_cap' => array('sql' => $positiveSql, 'explain' => array(array('query' => 'capped_past_rank', 'rows' => $rankExplain), array('query' => 'capped_union_page', 'rows' => $positiveExplain)), 'timings_ms' => $positive['timings_ms'], 'median_ms' => $positive['median_ms'], 'row_counts' => $positive['row_counts'], 'cap' => $positiveCap),
				'multi_page' => array('sql' => $continuationSql, 'explain' => array(array('query' => 'capped_continuation_page', 'rows' => $continuationExplain)), 'timings_ms' => $multi['timings_ms'], 'median_ms' => $multi['median_ms'], 'row_counts' => $multi['row_counts'], 'page_count' => $pages, 'page_boundaries' => max(0, $pages - 1)),
			),
			'bounds' => array('max_rows_per_page' => $maxRows, 'page_count' => $pages, 'page_boundaries' => max(0, $pages - 1), 'traversed_rows' => $traversed, 'duplicate_rows' => $traversed - count($seen)),
			'resource' => array('elapsed_seconds' => $elapsed, 'php_memory_limit' => $memoryLimit, 'peak_memory_bytes' => $peakBytes),
			'verdict' => $failedChecks ? 'unacceptable' : 'acceptable',
			'index_decision' => $failedChecks ? 'pending' : 'no-index',
		);
		return array('case' => 'ical-query-evidence', 'checks' => $checks, 'evidence' => $evidence);
	} finally {
		foreach ($fixtureIds as $fixtureId) $wpdb->delete(GIGPRESS_SHOWS, array('show_id' => $fixtureId));
	}
}

function gigpress_public_feeds_case($case) {
	global $wpdb, $gpo;
	$valid = array('rss-contract', 'ical-contract', 'ical-all-contract', 'ical-query-evidence', 'empty-contracts');
	if (!in_array($case, $valid, true)) return array('case' => $case, 'checks' => array('known_feed_case' => false));
	if ($case === 'ical-query-evidence') return gigpress_public_feeds_query_evidence_case();
	$seed = gigpress_public_feeds_seed();
	if (!$seed) return array('case' => $case, 'checks' => array('feed_fixture_seeded' => false), 'reason' => 'hostile feed fixture could not be seeded');
	$oldSettings = $gpo;
	$storedSettings = get_option('gigpress_settings');
	$rssBaseTitle = is_array($storedSettings) ? (string) ($storedSettings['rss_title'] ?? '') : '';
	$gpo['rss_title'] = $rssBaseTitle;
	$gpo['rss_limit'] = 100;
	$gpo['artist_label'] = 'Acts & <Artists>';
	$gpo['tour_label'] = 'Tour & <Route>';
	$gpo['external_link_label'] = 'More & <Events>';
	$gpo['related'] = 'Related & <Post>';
	$relatedPostSeeded = true;
	if ($case === 'rss-contract') {
		$relatedPostId = wp_insert_post(array('post_title' => 'Related public show', 'post_status' => 'publish', 'post_type' => 'post'), true);
		$relatedPostSeeded = !is_wp_error($relatedPostId) && (int) $relatedPostId > 0
			&& $wpdb->update(GIGPRESS_SHOWS, array('show_related' => (int) $relatedPostId), array('show_id' => 1891)) === 1;
		if (!$relatedPostSeeded) return array('case' => $case, 'checks' => array('related_post_fixture_seeded' => false));
		$seed['shows'][0]['show_related'] = (int) $relatedPostId;
	}
	$controlArtistName = $seed['artist']['artist_name'] . "\x01" . ($case === 'ical-contract' ? "\xC2\x85" : '');
	$controlArtistSeeded = !in_array($case, array('rss-contract', 'ical-contract', 'ical-all-contract'), true)
		|| $wpdb->update(GIGPRESS_ARTISTS, array('artist_name' => $controlArtistName), array('artist_id' => 1891)) === 1;
	$controlNotes = $seed['notes'] . "\x01";
	$controlNotesSeeded = $case !== 'rss-contract' || $wpdb->update(GIGPRESS_SHOWS, array('show_notes' => $controlNotes), array('show_id' => 1891)) === 1;
	$before = gigpress_public_feeds_snapshot();
	$base = 'http://127.0.0.1/?feed=gigpress';
	$filterUrls = array(
		$base . '&artist=1891',
		$base . '&tour=1891',
		$base . '&venue=1891',
		$base . '&artist=1891&tour=1891&venue=1891',
	);
	$checks = array('feed_fixture_seeded' => true, 'anonymous_http_client_available' => function_exists('curl_multi_init'));
	$evidence = array();

	if ($case === 'rss-contract') {
		$reads = gigpress_public_feeds_http($filterUrls);
		$exactIds = array();
		$allParsed = count($reads) === count($filterUrls);
		$headersOk = $allParsed;
		foreach ($reads as $index => $response) {
			list($document, $xmlErrors) = gigpress_public_feeds_parse_xml($response['body']);
			$allParsed = $allParsed && $document instanceof DOMDocument && count($xmlErrors) === 0;
			$headersOk = $headersOk && $response['status'] === 200 && strpos(strtolower($response['content_type']), 'text/xml') === 0 && $response['error'] === '';
			$exactIds[] = gigpress_public_feeds_ids($document);
		}
		$expectedIds = array(1891, 1892, 1893, 1894);
		$firstDocument = isset($reads[0]) ? gigpress_public_feeds_parse_xml($reads[0]['body'])[0] : null;
		$items = $firstDocument ? $firstDocument->getElementsByTagName('item') : array();
		$firstItem = $items && $items->length ? $items->item(0) : null;
		$firstDescription = $firstItem instanceof DOMElement ? $firstItem->getElementsByTagName('description')->item(0)->textContent : '';
		$secondItem = $items && $items->length > 1 ? $items->item(1) : null;
		$secondDescription = $secondItem instanceof DOMElement ? $secondItem->getElementsByTagName('description')->item(0)->textContent : '';
		$descriptionDom = new DOMDocument('1.0', 'UTF-8');
		$descriptionPrev = libxml_use_internal_errors(true);
		$descriptionParsed = $descriptionDom->loadHTML('<?xml encoding="UTF-8">' . $firstDescription, LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING);
		libxml_clear_errors();
		libxml_use_internal_errors($descriptionPrev);
		$channelTitle = $firstDocument ? $firstDocument->getElementsByTagName('title')->item(0)->textContent : '';
		$channelDescription = $firstDocument ? $firstDocument->getElementsByTagName('description')->item(0)->textContent : '';
		$atomLinks = $firstDocument ? $firstDocument->getElementsByTagNameNS('http://www.w3.org/2005/Atom', 'link') : array();
		$selfHref = $atomLinks && $atomLinks->length ? $atomLinks->item(0)->getAttribute('href') : '';
		$firstTitle = $firstItem instanceof DOMElement ? $firstItem->getElementsByTagName('title')->item(0)->textContent : '';
		$firstLink = $firstItem instanceof DOMElement ? $firstItem->getElementsByTagName('link')->item(0)->textContent : '';
		$guid = $firstItem instanceof DOMElement ? $firstItem->getElementsByTagName('guid')->item(0)->textContent : '';
		$repeat = gigpress_public_feeds_http(array_fill(0, 4, $filterUrls[3]));
		$repeatBodies = array_column($repeat, 'body');
		$limit = $gpo['rss_limit'];
		$gpo['rss_limit'] = 1;
		$_GET = array('artist' => '1891', 'tour' => '1891', 'venue' => '1891');
		ob_start(); gigpress_feed(); $limitedBody = ob_get_clean();
		$_GET = array();
		$gpo['rss_limit'] = $limit;
		$limitedDocument = gigpress_public_feeds_parse_xml($limitedBody)[0];
		$limitedIds = gigpress_public_feeds_ids($limitedDocument);
		$expectedItemTitle = $seed['artist']['artist_name'] . ' ' . __('in', 'gigpress') . ' ' . $seed['venue']['venue_city'] . ' ' . __('on', 'gigpress') . ' ' . mysql2date($gpo['date_format'], $seed['shows'][0]['show_date']);
		$checks['rss_all_artist_tour_venue_filters_keep_exact_order'] = $exactIds === array($expectedIds, $expectedIds, $expectedIds, $expectedIds);
		$checks['rss_real_anonymous_responses_have_valid_headers'] = $headersOk;
		$checks['rss_independent_xml_parse_has_one_channel_and_exact_count'] = $allParsed && $firstDocument && $firstDocument->getElementsByTagName('channel')->length === 1 && $items->length === count($expectedIds);
		$checks['rss_related_post_fixture_seeded'] = $relatedPostSeeded;
		$checks['rss_channel_text_and_self_url_are_xml_safe_and_exact'] = $channelTitle === $rssBaseTitle . ': ' . $seed['artist']['artist_name'] && $channelDescription === $channelTitle && $selfHref === GIGPRESS_RSS . '&artist=1891';
		$relatedUrl = get_permalink((int) $seed['shows'][0]['show_related']);
		$checks['rss_title_link_guid_and_hostile_unicode_values_decode_exactly'] = $firstTitle === $expectedItemTitle && $firstLink === $relatedUrl && $guid === '#show-1891';
		$descriptionText = $descriptionParsed ? $descriptionDom->textContent : '';
		$richTextPreserved = false;
		if ($descriptionParsed) foreach ($descriptionDom->getElementsByTagName('strong') as $strong) if ($strong->textContent === 'open') $richTextPreserved = true;
		$descriptionLinks = $descriptionDom->getElementsByTagName('a');
		$ticketLink = $descriptionLinks->length ? $descriptionLinks->item(0)->getAttribute('href') : '';
		$externalLink = $descriptionLinks->length > 1 ? $descriptionLinks->item(1)->getAttribute('href') : '';
		$relatedLink = $descriptionLinks->length > 2 ? $descriptionLinks->item(2)->getAttribute('href') : '';
		$calendarLink = $descriptionLinks->length > 3 ? $descriptionLinks->item(3)->getAttribute('href') : '';
		$icalLink = $descriptionLinks->length > 4 ? $descriptionLinks->item(4)->getAttribute('href') : '';
		$calendarQuery = array();
		if ($calendarLink !== '') parse_str((string) wp_parse_url($calendarLink, PHP_URL_QUERY), $calendarQuery);
		$secondDescriptionDom = new DOMDocument('1.0', 'UTF-8');
		$secondDescriptionPrev = libxml_use_internal_errors(true);
		$secondDescriptionParsed = $secondDescriptionDom->loadHTML('<?xml encoding="UTF-8">' . $secondDescription, LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING);
		libxml_clear_errors();
		libxml_use_internal_errors($secondDescriptionPrev);
		$unsafeExternalLabelPresent = false;
		foreach ($secondDescriptionDom->getElementsByTagName('a') as $descriptionLink) {
			if ($descriptionLink->textContent === 'More & <Events>') $unsafeExternalLabelPresent = true;
		}
		$checks['rss_rich_notes_are_safe_and_cdata_terminator_round_trips'] = $descriptionParsed && strpos($descriptionText, ']]>') !== false && $richTextPreserved && !$descriptionDom->getElementsByTagName('script')->length && strpos($descriptionText, 'X-Injected: no') !== false;
		$checks['rss_description_links_keep_saved_destinations_and_calendar_identity'] = $ticketLink === $seed['shows'][0]['show_tix_url'] && $externalLink === $seed['shows'][0]['show_external_url'] && $relatedLink === $relatedUrl && strpos($calendarLink, 'https://www.google.com/calendar/event?action=TEMPLATE') === 0 && strpos($icalLink, GIGPRESS_ICAL . '&show_id=1891') === 0;
		$checks['rss_unsafe_external_url_is_omitted'] = $secondDescriptionParsed && !$unsafeExternalLabelPresent && strpos($reads[0]['body'] ?? '', 'javascript:alert(1)') === false;
		$checks['rss_xml_10_control_characters_are_removed_from_text_and_cdata'] = $controlArtistSeeded && $controlNotesSeeded && strpos($reads[0]['body'] ?? '', "\x01") === false && strpos($descriptionText, "\x01") === false;
		$checks['rss_google_calendar_values_are_plain_text_with_readable_notes'] = isset($calendarQuery['text'], $calendarQuery['location'], $calendarQuery['details'])
			&& strpos($calendarQuery['text'], '<Orchestra>') === false && strpos($calendarQuery['location'], '<Room>') === false
			&& strpos($calendarQuery['details'], '<p>') === false && strpos($calendarQuery['details'], '<strong>') === false
			&& strpos($calendarQuery['details'], 'Notes: Doors open & music CDATA closer:') !== false;
		$checks['rss_xml_text_has_no_injected_markup_or_unexpected_entities'] = $firstDocument && $firstDocument->getElementsByTagName('free')->length === 0 && $firstDocument->getElementsByTagName('script')->length === 0 && strpos($firstDocument->saveXML(), '&amp;amp;') === false;
		$checks['rss_configured_limit_is_preserved'] = $limitedDocument && $limitedIds === array(1891);
		$checks['rss_repeated_and_concurrent_reads_are_complete'] = count($repeat) === 4 && count(array_unique($repeatBodies)) === 1 && !array_filter($repeat, function ($response) { return $response['status'] !== 200 || $response['error'] !== ''; }) && gigpress_public_feeds_ids(gigpress_public_feeds_parse_xml($repeatBodies[0] ?? '')[0]) === $expectedIds;
		$after = gigpress_public_feeds_snapshot();
		$checks['rss_public_reads_leave_migrated_rows_settings_schema_and_links_unchanged'] = $before === $after;
		$evidence = array('expected_ids' => $expectedIds, 'filter_ids' => $exactIds, 'channel_title' => $channelTitle, 'expected_channel_title' => $rssBaseTitle . ': ' . $seed['artist']['artist_name'], 'item_title' => $firstTitle, 'description' => $firstDescription, 'description_strong_count' => $descriptionDom->getElementsByTagName('strong')->length, 'description_has_injection_marker' => strpos($firstDescription, 'X-Injected: no') !== false, 'related_url' => $relatedUrl, 'unsafe_external_link_omitted' => !$unsafeExternalLabelPresent, 'control_character_removed' => strpos($reads[0]['body'] ?? '', "\x01") === false, 'concurrent_responses' => count($repeat), 'limited_ids' => $limitedIds, 'snapshot_unchanged' => $before === $after);
		$wpdb->update(GIGPRESS_SHOWS, array('show_notes' => $seed['notes']), array('show_id' => 1891));
		$wpdb->update(GIGPRESS_SHOWS, array('show_related' => 0), array('show_id' => 1891));
		$wpdb->update(GIGPRESS_ARTISTS, array('artist_name' => $seed['artist']['artist_name']), array('artist_id' => 1891));
	}

	if ($case === 'ical-contract') {
		$icalBase = 'http://127.0.0.1/?feed=gigpress-ical';
		$legacyOriginalStatus = $wpdb->get_var($wpdb->prepare('SELECT show_status FROM ' . GIGPRESS_SHOWS . ' WHERE show_id = %d', 1891));
		$activeRead = gigpress_public_feeds_http(array($icalBase . '&show_id=1891'))[0] ?? array();
		$activeEvent = gigpress_public_feeds_parse_ical($activeRead['body'] ?? '')['events'][0] ?? array();
		$legacyCancelledFixture = $wpdb->update(GIGPRESS_SHOWS, array('show_status' => 'cancelled'), array('show_id' => 1891)) === 1;
		$filterReads = gigpress_public_feeds_http(array($icalBase . '&artist=1891', $icalBase . '&tour=1891', $icalBase . '&venue=1891'));
		$repeatReads = gigpress_public_feeds_http(array_fill(0, 4, $icalBase . '&artist=1891'));
		$limitSettings = is_array($storedSettings) ? $storedSettings : array();
		$limitSettings['rss_limit'] = 1;
		update_option('gigpress_settings', $limitSettings);
		$limitedRead = gigpress_public_feeds_http(array($icalBase . '&artist=1891'))[0] ?? array('body' => '', 'status' => 0, 'content_type' => '', 'headers' => array(), 'error' => 'missing response');
		if (is_array($storedSettings)) update_option('gigpress_settings', $storedSettings);
		$limitedParsed = gigpress_public_feeds_parse_ical($limitedRead['body']);
		$selectedReads = array();
		foreach (array(1891, 1892, 1893, 1894) as $id) $selectedReads[$id] = gigpress_public_feeds_http(array($icalBase . '&show_id=' . $id))[0] ?? array('body' => '', 'status' => 0, 'content_type' => '', 'error' => 'missing response');
		$singleArtistRead = gigpress_public_feeds_http(array($icalBase . '&artist=1891'))[0] ?? array('headers' => array());
		$filterParsed = array_map(function ($response) { return gigpress_public_feeds_parse_ical($response['body']); }, $filterReads);
		$selectedParsed = array();
		foreach ($selectedReads as $id => $response) $selectedParsed[$id] = gigpress_public_feeds_parse_ical($response['body']);
		$expectedIds = array(1891, 1892, 1893, 1894);
		$allHttp = count($filterReads) === 3 && count($repeatReads) === 4 && count($selectedReads) === 4;
		foreach (array_merge($filterReads, $repeatReads, array_values($selectedReads)) as $response) {
		$allHttp = $allHttp && $response['status'] === 200 && strpos(strtolower($response['content_type']), 'text/calendar') === 0 && $response['error'] === '';
		}
		$filterIds = array_map('gigpress_public_feeds_ical_ids', $filterParsed);
		$repeatBodies = array_map(function ($response) { return preg_replace('/^DTSTAMP:[^\r\n]+/m', 'DTSTAMP:normalized', $response['body']); }, $repeatReads);
		$repeatComplete = count(array_unique($repeatBodies)) === 1;
		foreach ($repeatReads as $response) {
			$repeated = gigpress_public_feeds_parse_ical($response['body']);
			$repeatComplete = $repeatComplete && $repeated['valid_envelope'] && count($repeated['events']) === 4 && gigpress_public_feeds_ical_ids($repeated) === array(1891, 1892, 1893, 1894);
		}
		$formatChecks = true;
		$allIcalResponses = array_merge($filterReads, $repeatReads, array_values($selectedReads));
		foreach ($allIcalResponses as $response) {
			$parsed = gigpress_public_feeds_parse_ical($response['body']);
			$formatChecks = $formatChecks && $parsed['valid_envelope'] && $parsed['crlf_only'] && $parsed['within_limits'] && $parsed['valid_utf8_lines'];
		}
		$controlCharacterResponses = array_filter($allIcalResponses, function ($response) { return strpos($response['body'] ?? '', "\x01") !== false; });
		$parsedAll = $filterParsed[0] ?? array();
		$events = $parsedAll['events'] ?? array();
		$byId = array();
		foreach ($events as $event) {
			$uid = $event['UID']['decoded'] ?? '';
			if (preg_match('/-(\d+)-[^-]+@?/', $uid, $matches)) $byId[(int) $matches[1]] = $event;
		}
		$first = $byId[1891] ?? array();
		$noTime = $byId[1892] ?? array();
		$midnight = $byId[1893] ?? array();
		$multiTimed = $byId[1894] ?? array();
		$expectedArtistName = $seed['artist']['artist_name'] . ($case === 'ical-contract' ? "\xC2\x85" : '');
		$expectedSummary = str_replace(array("\r\n", "\r"), "\n", $expectedArtistName) . ' at ' . $seed['venue']['venue_name'];
		$expectedLocation = $seed['venue']['venue_name'] . ', ' . $seed['venue']['venue_address'] . ', ' . $seed['venue']['venue_city'] . ', ' . $seed['venue']['venue_country'];
		$plainNotes = str_replace(array("\r\n", "\r"), "\n", wp_strip_all_tags($seed['notes']));
		$activeDescription = $oldSettings['tour_label'] . ': ' . $seed['tour']['tour_name'] . '. Price: ' . $seed['shows'][0]['show_price'] . '. Box office: ' . $seed['shows'][0]['show_tix_phone'] . '. Venue phone: ' . $seed['venue']['venue_phone'] . '. Notes: ' . $plainNotes . ' ' . $seed['shows'][0]['show_ages'];
		$expectedStart = gigpress_public_feeds_expected_utc($seed['shows'][0]['show_date'], $seed['shows'][0]['show_time']);
		$expectedMultiStart = gigpress_public_feeds_expected_utc($seed['shows'][3]['show_date'], $seed['shows'][3]['show_time']);
		$expectedMultiEnd = gigpress_public_feeds_expected_utc($seed['shows'][3]['show_expire'], $seed['shows'][3]['show_time']);
		$firstSummary = $first['SUMMARY']['decoded'] ?? null;
		$firstDescription = $first['DESCRIPTION']['decoded'] ?? null;
		// The cancellation keeps its identity and venue details, but no longer advertises ticket contacts.
		$expectedDescription = str_replace('Box office: ' . $seed['shows'][0]['show_tix_phone'] . '. ', '', $activeDescription);
		$checks['ical_active_box_office_removed_on_cancellation'] = ($activeRead['status'] ?? 0) === 200
			&& ($activeEvent['DESCRIPTION']['decoded'] ?? null) === $activeDescription
			&& ($activeEvent['UID']['decoded'] ?? null) === ($first['UID']['decoded'] ?? null)
			&& !str_contains((string) $firstDescription, $seed['shows'][0]['show_tix_phone']);
		$firstLocation = $first['LOCATION']['decoded'] ?? null;
		$firstUid = $first['UID']['decoded'] ?? null;
		$firstStart = $first['DTSTART;VALUE=DATE-TIME']['value'] ?? null;
		$firstEndCount = count(array_filter(array_keys($first), function ($key) { return strpos($key, 'DTEND') === 0; }));
		$noTimeStart = $noTime['DTSTART;VALUE=DATE']['value'] ?? null;
		$noTimeEnd = $noTime['DTEND;VALUE=DATE']['value'] ?? null;
		$midnightStart = $midnight['DTSTART;VALUE=DATE-TIME']['value'] ?? null;
		$midnightEndCount = count(array_filter(array_keys($midnight), function ($key) { return strpos($key, 'DTEND') === 0; }));
		$multiStart = $multiTimed['DTSTART;VALUE=DATE-TIME']['value'] ?? null;
		$multiEnd = $multiTimed['DTEND;VALUE=DATE-TIME']['value'] ?? null;
		$timeStampsValid = true;
		foreach ($events as $event) $timeStampsValid = $timeStampsValid && preg_match('/^\d{8}T\d{6}Z$/', $event['DTSTAMP']['value'] ?? '') === 1;
		$noTZID = true;
		foreach ($events as $event) foreach (array_keys($event) as $key) if (strpos($key, 'TZID=') !== false) $noTZID = false;
		$noInjection = count($events) === 4 && !isset($first['X-INJECTED']);
		$checks['ical_real_anonymous_endpoints_and_all_filters_keep_exact_membership_order'] = $allHttp && $filterIds === array($expectedIds, $expectedIds, $expectedIds) && gigpress_public_feeds_ical_ids($selectedParsed[1891]) === array(1891) && gigpress_public_feeds_ical_ids($selectedParsed[1892]) === array(1892) && gigpress_public_feeds_ical_ids($selectedParsed[1893]) === array(1893) && gigpress_public_feeds_ical_ids($selectedParsed[1894]) === array(1894);
		$checks['ical_legacy_shared_rss_limit_truncates_the_upcoming_filtered_route'] = $limitedRead['status'] === 200 && gigpress_public_feeds_ical_ids($limitedParsed) === array(1891);
		$legacyTitle = $filterParsed[0]['properties']['X-WR-CALNAME'][0]['decoded'] ?? null;
		$legacyDisposition = $singleArtistRead['headers']['content-disposition'] ?? '';
		$summarySeparator = strpos((string) $firstSummary, ' at ');
		$expectedLegacyTitle = $summarySeparator === false ? null : substr($firstSummary, 0, $summarySeparator);
		$checks['ical_legacy_filter_title_remains_the_selected_artist'] = $legacyTitle === $expectedLegacyTitle;
		$checks['ical_legacy_filter_filename_remains_artist_derived'] = strpos($legacyDisposition, 'attachment; filename="ab-quoted-') === 0 && substr($legacyDisposition, -strlen('-icalendar.ics"')) === '-icalendar.ics"';
		$checks['ical_independent_parser_confirms_crlf_envelope_types_folds_and_utf8'] = $formatChecks && count($events) === 4 && $parsedAll['has_fold'] && $parsedAll['valid_envelope'];
		$checks['ical_text_removes_forbidden_control_characters'] = $controlArtistSeeded && count($controlCharacterResponses) === 0 && $firstSummary === $expectedSummary;
		$checks['ical_text_preserves_valid_c1_unicode'] = strpos($firstSummary ?? '', "\xC2\x85") !== false;
		$malformedSequence = chr(0xC3) . '(';
		$malformedText = 'A' . $malformedSequence . 'B';
		$previousCharset = get_option('blog_charset', 'UTF-8');
		update_option('blog_charset', 'ISO-8859-1');
		try {
			$serializedMalformedText = gigpress_ical_property('SUMMARY', $malformedText, 'text');
		} finally {
			update_option('blog_charset', $previousCharset);
		}
		$expectedMalformedProperty = "SUMMARY:A\xEF\xBF\xBD(B\r\n";
		$checks['ical_malformed_utf8_is_replaced_before_serialization_with_legacy_blog_charset'] = $serializedMalformedText === $expectedMalformedProperty
			&& preg_match('//u', $serializedMalformedText) === 1 && strpos($serializedMalformedText, $malformedSequence) === false;
		$checks['ical_decoded_text_uri_uid_and_filter_identity_are_exact'] = $firstSummary === $expectedSummary && $firstDescription === $expectedDescription && $firstLocation === $expectedLocation && $firstUid === $expectedStart . '-1891-' . get_bloginfo('admin_email') && ($first['URL']['value'] ?? null) === get_bloginfo('url') && gigpress_public_feeds_ical_ids($parsedAll) === $expectedIds;
		$checks['ical_text_escapes_backslash_punctuation_and_newlines_without_injection'] = strpos($firstDescription ?? '', "CDATA closer: ]]>\nBEGIN:VEVENT\nX-Injected: no") !== false && strpos($firstDescription ?? '', 'Backslash \\route, commas ; semicolons.') !== false && $noInjection;
		$checks['ical_date_only_exclusive_end_preserves_no_time_multi_day_range'] = $noTimeStart === '20310611' && $noTimeEnd === '20310614' && ($noTime['DTSTART;VALUE=DATE']['value_type'] ?? null) === 'DATE' && ($noTime['DTEND;VALUE=DATE']['value_type'] ?? null) === 'DATE';
		$checks['ical_actual_midnight_is_timed_and_equal_end_is_omitted'] = $midnightStart === gigpress_public_feeds_expected_utc('2031-06-14', '00:00:00') && $midnightEndCount === 0 && $firstStart === $expectedStart && $firstEndCount === 0;
		$checks['ical_meaningful_timed_multi_day_end_is_preserved'] = $multiStart === $expectedMultiStart && $multiEnd === $expectedMultiEnd && $multiEnd > $multiStart;
		$checks['ical_utc_stamps_are_valid_and_timezone_is_not_misapplied'] = $timeStampsValid && $noTZID;
		$checks['ical_legacy_cancelled_event_keeps_legacy_uid_with_cancellation_status'] = $legacyCancelledFixture
			&& ($first['UID']['decoded'] ?? null) === $expectedStart . '-1891-' . get_bloginfo('admin_email')
			&& ($first['STATUS']['value'] ?? null) === 'CANCELLED';
		if ($legacyOriginalStatus !== null) $wpdb->update(GIGPRESS_SHOWS, array('show_status' => $legacyOriginalStatus), array('show_id' => 1891));
		$after = gigpress_public_feeds_snapshot();
		$checks['ical_public_reads_leave_migrated_rows_settings_schema_and_links_unchanged'] = $before === $after;
		$checks['ical_repeated_and_concurrent_reads_are_complete'] = $repeatComplete && count($repeatReads) === 4;
		$evidence = array('expected_ids' => $expectedIds, 'filter_ids' => $filterIds, 'event_count' => count($events), 'folded' => $parsedAll['has_fold'] ?? false, 'repeated_responses' => count($repeatReads), 'repeated_complete' => $repeatComplete, 'legacy_filter_title' => $legacyTitle, 'legacy_filter_filename' => $legacyDisposition, 'expected_filter_filename' => 'attachment; filename="' . sanitize_title($expectedArtistName) . '-icalendar.ics"', 'limited_ids' => gigpress_public_feeds_ical_ids($limitedParsed), 'decoded' => array('summary' => $firstSummary, 'expected_summary' => $expectedSummary, 'description' => $firstDescription, 'expected_description' => $expectedDescription, 'location' => $firstLocation, 'expected_location' => $expectedLocation, 'uid' => $firstUid, 'expected_uid' => $expectedStart . '-1891-' . get_bloginfo('admin_email'), 'url' => $first['URL']['value'] ?? null, 'expected_url' => get_bloginfo('url')), 'no_time' => array('start' => $noTimeStart, 'end' => $noTimeEnd), 'midnight' => array('start' => $midnightStart, 'dtend_count' => $midnightEndCount), 'timed_multi' => array('start' => $multiStart, 'end' => $multiEnd), 'snapshot_unchanged' => $before === $after);
		$evidence['malformed_utf8'] = array('input_hex' => bin2hex($malformedText), 'serialized_property_hex' => bin2hex($serializedMalformedText), 'valid_utf8' => preg_match('//u', $serializedMalformedText) === 1, 'invalid_sequence_removed' => strpos($serializedMalformedText, $malformedSequence) === false, 'legacy_blog_charset' => 'ISO-8859-1');
		$wpdb->update(GIGPRESS_ARTISTS, array('artist_name' => $seed['artist']['artist_name']), array('artist_id' => 1891));
	}

	if ($case === 'ical-all-contract') {
		$today = (string) GIGPRESS_NOW;
		$relativeDate = function ($modifier) use ($today) { return date('Y-m-d', strtotime($today . ' ' . $modifier)); };
		$shows = array(
			1891 => array('show_date' => '2001-06-10', 'show_expire' => '2001-06-10', 'show_time' => '19:30:00', 'show_status' => 'active'),
			1892 => array('show_date' => $relativeDate('-1 day'), 'show_expire' => $relativeDate('+2 days'), 'show_time' => '19:30:00', 'show_status' => 'active'),
			1893 => array('show_date' => $relativeDate('-1 day'), 'show_expire' => $relativeDate('+2 days'), 'show_time' => '19:30:00', 'show_status' => 'cancelled'),
			1894 => array('show_date' => '2031-06-15', 'show_expire' => '2031-06-17', 'show_time' => '20:00:00', 'show_status' => 'deleted'),
		);
		foreach ($shows as $id => $values) $wpdb->update(GIGPRESS_SHOWS, $values, array('show_id' => $id));
		$future = $seed['shows'][3];
		$future['show_id'] = 1895;
		$future['show_date'] = $relativeDate('+3 days');
		$future['show_expire'] = $relativeDate('+3 days');
		$future['show_status'] = 'active';
		$futureSeeded = $wpdb->insert(GIGPRESS_SHOWS, $future) !== false;
		$pastFixtureSpecs = array(
			1896 => array('show_date' => $relativeDate('-10 days'), 'show_expire' => $relativeDate('-10 days'), 'show_status' => 'active', 'show_multi' => 0),
			1897 => array('show_date' => $relativeDate('-30 days'), 'show_expire' => $relativeDate('-1 day'), 'show_status' => 'cancelled', 'show_multi' => 1),
			1898 => array('show_date' => $relativeDate('-2 days'), 'show_expire' => $relativeDate('-2 days'), 'show_status' => 'soldout', 'show_multi' => 0),
			1899 => array('show_date' => $relativeDate('-20 days'), 'show_expire' => $relativeDate('-20 days'), 'show_status' => 'active', 'show_multi' => 0),
			1900 => array('show_date' => $relativeDate('-1 day'), 'show_expire' => $relativeDate('-1 day'), 'show_status' => 'deleted', 'show_multi' => 0),
		);
		$pastFixturesSeeded = true;
		foreach ($pastFixtureSpecs as $id => $values) {
			$fixture = $seed['shows'][0];
			$fixture['show_id'] = $id;
			$fixture = array_merge($fixture, $values);
			$pastFixturesSeeded = $pastFixturesSeeded && $wpdb->insert(GIGPRESS_SHOWS, $fixture) !== false;
		}
		$tieFixtureSpecs = array(
			1901 => array('show_date' => $relativeDate('-10 days'), 'show_expire' => $relativeDate('-4 days'), 'show_time' => '18:00:00', 'show_status' => 'active', 'show_multi' => 0),
			1902 => array('show_date' => $relativeDate('-10 days'), 'show_expire' => $relativeDate('-4 days'), 'show_time' => '18:00:00', 'show_status' => 'active', 'show_multi' => 0),
			1903 => array('show_date' => $relativeDate('-5 days'), 'show_expire' => $today, 'show_time' => '19:00:00', 'show_status' => 'active', 'show_multi' => 1),
		);
		$tieFixturesSeeded = true;
		foreach ($tieFixtureSpecs as $id => $values) {
			$fixture = array_merge($seed['shows'][0], $values, array('show_id' => $id));
			$tieFixturesSeeded = $tieFixturesSeeded && $wpdb->insert(GIGPRESS_SHOWS, $fixture) !== false;
		}
		$pageFixtureIds = array();
		$pageFixturesSeeded = true;
		for ($pageFixtureIndex = 0; $pageFixtureIndex < 205; $pageFixtureIndex++) {
			$pageFixture = $seed['shows'][0];
			unset($pageFixture['show_id']);
			$pageFixture['show_date'] = $relativeDate('-5 days');
			$pageFixture['show_expire'] = $today;
			$pageFixture['show_time'] = '20:00:00';
			$pageFixture['show_status'] = 'active';
			$pageFixture['show_multi'] = 1;
			if ($wpdb->insert(GIGPRESS_SHOWS, $pageFixture) === false) {
				$pageFixturesSeeded = false;
			} else {
				$pageFixtureIds[] = (int) $wpdb->insert_id;
			}
		}
		$limitOption = get_option('gigpress_settings');
		if (!is_array($limitOption)) $limitOption = array();
		$limitOption['rss_limit'] = 1;
		$limitOption['ical_all_past_limit'] = '';
		update_option('gigpress_settings', $limitOption);
		$controlArtistName = $seed['artist']['artist_name'] . "\xC2\x85";
		$controlArtistSeeded = $wpdb->update(GIGPRESS_ARTISTS, array('artist_name' => $controlArtistName), array('artist_id' => 1891)) === 1;
		$before = gigpress_public_feeds_snapshot();
		$allBase = 'http://127.0.0.1/?feed=gigpress-ical-all';
		$allUrls = array($allBase, $allBase . '&show_id=1891', $allBase . '&artist=99999999', $allBase . '&tour=99999999', $allBase . '&venue=99999999');
		$allReads = gigpress_public_feeds_http($allUrls);
		$expectedRows = $wpdb->get_results("SELECT show_id, show_date, show_expire, show_time FROM " . GIGPRESS_SHOWS . " WHERE show_status != 'deleted'");
		$expectedRows = is_array($expectedRows) ? $expectedRows : array();
		usort($expectedRows, function ($left, $right) {
			foreach (array('show_date', 'show_expire', 'show_time', 'show_id') as $key) {
				$comparison = strcmp((string) $left->$key, (string) $right->$key);
				if ($comparison !== 0) return $comparison;
			}
			return 0;
		});
		$expectedIds = array_map(function ($show) { return (int) $show->show_id; }, $expectedRows);
		$allHttp = count($allReads) === count($allUrls);
		$allMembership = true;
		$formatChecks = true;
		foreach ($allReads as $response) {
			$allHttp = $allHttp && $response['status'] === 200 && strpos(strtolower($response['content_type']), 'text/calendar') === 0 && $response['error'] === '';
			$parsed = gigpress_public_feeds_parse_ical($response['body']);
			$allMembership = $allMembership && gigpress_public_feeds_ical_ids($parsed) === $expectedIds && !in_array(1894, gigpress_public_feeds_ical_ids($parsed), true);
			$formatChecks = $formatChecks && $parsed['valid_envelope'] && $parsed['crlf_only'] && $parsed['within_limits'] && $parsed['valid_utf8_lines'];
		}
		$parsed = gigpress_public_feeds_parse_ical($allReads[0]['body'] ?? '');
		$after = gigpress_public_feeds_snapshot();
		$checks['ical_all_public_endpoint_returns_historical_ongoing_future_and_excludes_deleted'] = $futureSeeded && $allHttp && $allMembership;
		$checks['ical_all_route_ignores_legacy_selectors_and_shared_limit'] = $allMembership && count($parsed['events']) === count($expectedIds) && count(array_unique(gigpress_public_feeds_ical_ids($parsed))) === count($expectedIds);
		$checks['ical_all_independent_parser_confirms_crlf_folding_and_utf8'] = $formatChecks && $parsed['has_fold'] && $parsed['valid_envelope'];
		$checks['ical_all_deterministic_order_uses_show_id_for_matching_date_time'] = array_search(1892, $expectedIds, true) !== false && array_search(1893, $expectedIds, true) === array_search(1892, $expectedIds, true) + 1 && array_slice(gigpress_public_feeds_ical_ids($parsed), array_search(1892, $expectedIds, true), 2) === array(1892, 1893);
		$checks['ical_all_hostile_unicode_values_are_encoded'] = $controlArtistSeeded && strpos($allReads[0]['body'] ?? '', "\xC2\x85") !== false && strpos($allReads[0]['body'] ?? '', "\x01") === false;
		$allTitle = $parsed['properties']['X-WR-CALNAME'][0]['decoded'] ?? null;
		$expectedAllTitle = get_bloginfo('name') . ' — ' . __('All dates', 'gigpress');
		$showStatuses = $wpdb->get_results("SELECT show_id, show_status FROM " . GIGPRESS_SHOWS, ARRAY_A);
		$emptyAllBody = '';
		$singleAllBody = '';
		try {
			if (is_array($showStatuses) && $showStatuses) {
				$wpdb->query("UPDATE " . GIGPRESS_SHOWS . " SET show_status = 'deleted'");
				ob_start();
				gigpress_ical_all();
				$emptyAllBody = ob_get_clean();
				$wpdb->update(GIGPRESS_SHOWS, array('show_status' => 'active'), array('show_id' => 1891));
				ob_start();
				gigpress_ical_all();
				$singleAllBody = ob_get_clean();
			}
		} finally {
			if (is_array($showStatuses)) {
				foreach ($showStatuses as $statusRow) {
					$wpdb->update(GIGPRESS_SHOWS, array('show_status' => $statusRow['show_status']), array('show_id' => (int) $statusRow['show_id']));
				}
			}
		}
		$emptyAll = gigpress_public_feeds_parse_ical($emptyAllBody);
		$singleAll = gigpress_public_feeds_parse_ical($singleAllBody);
		$emptyAllTitle = $emptyAll['properties']['X-WR-CALNAME'][0]['decoded'] ?? null;
		$singleAllTitle = $singleAll['properties']['X-WR-CALNAME'][0]['decoded'] ?? null;
		$checks['ical_all_calendar_name_is_present_for_empty_and_single_event_feeds'] = count($emptyAll['events']) === 0
			&& count($singleAll['events']) === 1
			&& $emptyAllTitle === $expectedAllTitle
			&& $singleAllTitle === $expectedAllTitle;
		$allDisposition = $allReads[0]['headers']['content-disposition'] ?? '';
		$checks['ical_all_uses_canonical_query_url_and_dynamic_default_title'] = function_exists('gigpress_ical_all_url') && gigpress_ical_all_url() === add_query_arg('feed', 'gigpress-ical-all', home_url('/')) && $allTitle === $expectedAllTitle;
		$checks['ical_all_filename_is_distinct_from_legacy_filename'] = $allDisposition === 'attachment; filename="' . sanitize_title(get_bloginfo('name')) . '-icalendar-all.ics"';
		$checks['ical_all_public_reads_leave_migrated_rows_settings_schema_and_links_unchanged'] = $before === $after;
		$settingsBeforeCap = get_option('gigpress_settings');
		$capSettings = is_array($settingsBeforeCap) ? $settingsBeforeCap : array();
		$capSettings['ical_all_past_limit'] = 2;
		update_option('gigpress_settings', $capSettings);
		$capUrls = array($allBase, $allBase . '&show_id=1891', $allBase . '&artist=99999999&tour=99999999&venue=99999999');
		$capReads = gigpress_public_feeds_http($capUrls);
		$expectedForCap = function ($cap) use ($wpdb, $today) {
			$eligible = $wpdb->get_results("SELECT show_id, show_date, show_expire, show_time FROM " . GIGPRESS_SHOWS . " WHERE show_status != 'deleted'");
			$eligible = is_array($eligible) ? $eligible : array();
			$past = array_values(array_filter($eligible, function ($row) use ($today) { return (string) $row->show_expire < $today; }));
			$current = array_values(array_filter($eligible, function ($row) use ($today) { return (string) $row->show_expire >= $today; }));
			usort($past, function ($left, $right) {
				foreach (array('show_expire', 'show_date', 'show_time', 'show_id') as $key) {
					$comparison = strcmp((string) $right->$key, (string) $left->$key);
					if ($comparison !== 0) return $comparison;
				}
				return 0;
			});
			$selected = array_merge(array_slice($past, 0, $cap), $current);
			usort($selected, function ($left, $right) {
				foreach (array('show_date', 'show_expire', 'show_time', 'show_id') as $key) {
					$comparison = strcmp((string) $left->$key, (string) $right->$key);
					if ($comparison !== 0) return $comparison;
				}
				return 0;
			});
			return array_map(function ($row) { return (int) $row->show_id; }, $selected);
		};
		$cappedExpectedIds = $expectedForCap(2);
		$capReadIds = array();
		$capHttp = count($capReads) === count($capUrls);
		foreach ($capReads as $capRead) {
			$capHttp = $capHttp && $capRead['status'] === 200 && strpos(strtolower($capRead['content_type']), 'text/calendar') === 0 && $capRead['error'] === '';
			$capReadIds[] = gigpress_public_feeds_ical_ids(gigpress_public_feeds_parse_ical($capRead['body']));
		}
		$cappedParsed = gigpress_public_feeds_parse_ical($capReads[0]['body'] ?? '');
		$cappedCancelled = gigpress_public_feeds_ical_event_by_id($cappedParsed, 1897);
		$cappedSoldout = gigpress_public_feeds_ical_event_by_id($cappedParsed, 1898);
		$checks['ical_all_positive_cap_two_selects_end_date_ranked_past_plus_all_current_rows'] = $pastFixturesSeeded && $tieFixturesSeeded && $pageFixturesSeeded && $futureSeeded && $capHttp
			&& $capReadIds === array($cappedExpectedIds, $cappedExpectedIds, $cappedExpectedIds)
			&& in_array(1897, $cappedExpectedIds, true) && in_array(1898, $cappedExpectedIds, true)
			&& !in_array(1896, $cappedExpectedIds, true) && !in_array(1899, $cappedExpectedIds, true)
			&& in_array(1903, $cappedExpectedIds, true);
		$checks['ical_all_positive_cap_counts_cancelled_and_soldout_and_excludes_deleted_before_limit'] = $cappedCancelled !== null
			&& ($cappedCancelled['STATUS']['value'] ?? null) === 'CANCELLED'
			&& $cappedSoldout !== null && ($cappedSoldout['STATUS']['value'] ?? null) === 'CONFIRMED'
			&& !in_array(1900, $cappedExpectedIds, true)
			&& count($cappedExpectedIds) === count(array_unique($cappedExpectedIds));
		$checks['ical_all_positive_cap_keeps_deterministic_order_and_one_envelope'] = $cappedParsed['valid_envelope']
			&& count($cappedParsed['events']) === count($cappedExpectedIds)
			&& gigpress_public_feeds_ical_ids($cappedParsed) === $cappedExpectedIds
			&& substr_count($capReads[0]['body'] ?? '', 'BEGIN:VCALENDAR') === 1
			&& substr_count($capReads[0]['body'] ?? '', 'END:VCALENDAR') === 1;
		$settingsBeforeSentinels = get_option('gigpress_settings');
		$sentinelReadIds = array();
		$sentinelEvidence = array();
		$sentinelSettingsPreserved = true;
		foreach (array('missing' => null, 'blank' => '', 'zero' => 0, 'above_past_count' => 999999) as $sentinel => $value) {
			$sentinelSettings = is_array($settingsBeforeSentinels) ? $settingsBeforeSentinels : array();
			if ($sentinel === 'missing') unset($sentinelSettings['ical_all_past_limit']);
			else $sentinelSettings['ical_all_past_limit'] = $value;
			update_option('gigpress_settings', $sentinelSettings);
			$sentinelResponse = gigpress_public_feeds_http(array($allBase))[0] ?? array('body' => '', 'status' => 0, 'content_type' => '', 'error' => 'missing response');
			$sentinelParsed = gigpress_public_feeds_parse_ical($sentinelResponse['body']);
			$sentinelReadIds[$sentinel] = gigpress_public_feeds_ical_ids($sentinelParsed);
			$observedSettings = get_option('gigpress_settings');
			if ($sentinel === 'missing' && is_array($observedSettings)) unset($observedSettings['ical_all_past_limit']);
			$settingsToCompare = $sentinelSettings;
			if ($sentinel === 'missing') unset($settingsToCompare['ical_all_past_limit']);
			$settingsMatch = $observedSettings === $settingsToCompare;
			$sentinelSettingsPreserved = $sentinelSettingsPreserved && $settingsMatch;
			$sentinelEvidence[$sentinel] = array(
				'http_status' => $sentinelResponse['status'],
				'http_error' => $sentinelResponse['error'],
				'event_count' => count($sentinelReadIds[$sentinel]),
				'expected_count' => count($expectedIds),
				'membership_matches' => $sentinelReadIds[$sentinel] === $expectedIds,
				'settings_match' => $settingsMatch,
			);
		}
		if (is_array($settingsBeforeSentinels)) update_option('gigpress_settings', $settingsBeforeSentinels);
		$checks['ical_all_missing_blank_zero_and_above_count_caps_have_expected_membership'] = $sentinelSettingsPreserved
			&& $sentinelReadIds['missing'] === $expectedIds
			&& $sentinelReadIds['blank'] === $expectedIds
			&& $sentinelReadIds['zero'] === $expectedIds
			&& $sentinelReadIds['above_past_count'] === $expectedIds;
		$oneCapSettings = is_array($settingsBeforeSentinels) ? $settingsBeforeSentinels : array();
		$oneCapSettings['ical_all_past_limit'] = 1;
		update_option('gigpress_settings', $oneCapSettings);
		$oneCapRead = gigpress_public_feeds_http(array($allBase))[0] ?? array('body' => '', 'status' => 0, 'content_type' => '', 'error' => 'missing response');
		$checks['ical_all_positive_cap_one_selects_exactly_one_ranked_past_show'] = gigpress_public_feeds_ical_ids(gigpress_public_feeds_parse_ical($oneCapRead['body'])) === $expectedForCap(1);
		$threeCapSettings = is_array($settingsBeforeSentinels) ? $settingsBeforeSentinels : array();
		$threeCapSettings['ical_all_past_limit'] = 3;
		update_option('gigpress_settings', $threeCapSettings);
		$threeCapRead = gigpress_public_feeds_http(array($allBase))[0] ?? array('body' => '', 'status' => 0, 'content_type' => '', 'error' => 'missing response');
		$threeCapParsed = gigpress_public_feeds_parse_ical($threeCapRead['body']);
		$checks['ical_all_equal_end_rank_ties_use_descending_show_id'] = gigpress_public_feeds_ical_ids($threeCapParsed) === $expectedForCap(3)
			&& in_array(1902, gigpress_public_feeds_ical_ids($threeCapParsed), true)
			&& !in_array(1901, gigpress_public_feeds_ical_ids($threeCapParsed), true);
		$largePageReadIds = gigpress_public_feeds_ical_ids($parsed);
		$checks['ical_all_today_end_date_is_ongoing_and_205_tied_rows_cross_keyset_pages_once'] = $pageFixturesSeeded
			&& in_array(1903, $largePageReadIds, true)
			&& count($largePageReadIds) === count(array_unique($largePageReadIds))
			&& $largePageReadIds === $expectedIds;
		if (is_array($settingsBeforeSentinels)) update_option('gigpress_settings', $settingsBeforeSentinels);
		if (is_array($settingsBeforeCap)) update_option('gigpress_settings', $settingsBeforeCap);
		$baselineEvent = gigpress_public_feeds_ical_event_by_id($parsed, 1891);
		$baselineUid = $baselineEvent['UID']['decoded'] ?? '';
		$canonicalHost = strtolower((string) wp_parse_url(home_url('/'), PHP_URL_HOST));
		$expectedStableUid = 'show-1891@' . $canonicalHost;
		$checks['ical_all_uid_uses_only_stable_show_id_and_canonical_public_host'] = $baselineEvent !== null
			&& $baselineUid === $expectedStableUid
			&& strpos($baselineUid, (string) get_bloginfo('admin_email')) === false;
		$checks['ical_all_calendar_keeps_publish_method'] = ($parsed['properties']['METHOD'][0]['decoded'] ?? null) === 'PUBLISH';
		$originalShow = $wpdb->get_row($wpdb->prepare('SELECT * FROM ' . GIGPRESS_SHOWS . ' WHERE show_id = %d', 1891), ARRAY_A);
		$originalArtist = $wpdb->get_row($wpdb->prepare('SELECT * FROM ' . GIGPRESS_ARTISTS . ' WHERE artist_id = %d', 1891), ARRAY_A);
		$originalVenue = $wpdb->get_row($wpdb->prepare('SELECT * FROM ' . GIGPRESS_VENUES . ' WHERE venue_id = %d', 1891), ARRAY_A);
		$readAllEvent = function () use ($allBase) {
			$reads = gigpress_public_feeds_http(array($allBase));
			$body = $reads[0]['body'] ?? '';
			$parsedRead = gigpress_public_feeds_parse_ical($body);
			return array($body, $parsedRead, gigpress_public_feeds_ical_event_by_id($parsedRead, 1891));
		};
		$ordinaryPropertiesUnchanged = true;
		$ordinaryPropertyNames = array('SUMMARY', 'DESCRIPTION', 'LOCATION', 'URL', 'DTSTART;VALUE=DATE-TIME', 'DTEND;VALUE=DATE-TIME');
		$cancelledBody = '';
		$cancelledEvent = null;
		$soldoutEvent = null;
		$activeAgainEvent = null;
		$originalLinkSettings = get_option('gigpress_settings');
		$editUidStable = is_array($originalShow) && is_array($originalArtist) && is_array($originalVenue);
		try {
			$wpdb->update(GIGPRESS_SHOWS, array('show_status' => 'cancelled'), array('show_id' => 1891));
			list($cancelledBody, $cancelledParsed, $cancelledEvent) = $readAllEvent();
			foreach ($ordinaryPropertyNames as $propertyName) {
				if (($baselineEvent[$propertyName] ?? null) !== ($cancelledEvent[$propertyName] ?? null)) $ordinaryPropertiesUnchanged = false;
			}
			$cancelledCount = substr_count($cancelledBody, "\r\nSTATUS:CANCELLED\r\n");
			$expectedCancelledCount = (int) $wpdb->get_var("SELECT COUNT(*) FROM " . GIGPRESS_SHOWS . " AS s INNER JOIN " . GIGPRESS_ARTISTS . " AS a ON s.show_artist_id = a.artist_id INNER JOIN " . GIGPRESS_VENUES . " AS v ON s.show_venue_id = v.venue_id WHERE s.show_status = 'cancelled'");
			$parsedCancelledCount = count(array_filter($cancelledParsed['events'], function ($event) {
				return ($event['STATUS']['value'] ?? null) === 'CANCELLED';
			}));
			$checks['ical_all_cancelled_uid_is_unchanged'] = $cancelledEvent !== null && ($cancelledEvent['UID']['decoded'] ?? null) === $baselineUid;
			$checks['ical_all_cancelled_status_is_native_and_unique'] = ($cancelledEvent['STATUS']['value'] ?? null) === 'CANCELLED'
				&& $parsedCancelledCount === $expectedCancelledCount
				&& $cancelledCount === $parsedCancelledCount;
			$checks['ical_all_cancelled_event_retains_ordinary_properties'] = $baselineEvent !== null && $cancelledEvent !== null && $ordinaryPropertiesUnchanged;
			$checks['ical_all_cancelled_calendar_keeps_publish_method'] = ($cancelledParsed['properties']['METHOD'][0]['decoded'] ?? null) === 'PUBLISH';
			$wpdb->update(GIGPRESS_SHOWS, array('show_status' => 'soldout'), array('show_id' => 1891));
			list(, $soldoutParsed, $soldoutEvent) = $readAllEvent();
			$checks['ical_all_soldout_event_keeps_normal_status_and_stable_uid'] = $soldoutEvent !== null
				&& ($soldoutEvent['UID']['decoded'] ?? null) === $baselineUid
				&& ($soldoutEvent['STATUS']['value'] ?? null) === 'CONFIRMED'
				&& isset($soldoutEvent['SUMMARY'], $soldoutEvent['DESCRIPTION'], $soldoutEvent['LOCATION'])
				&& ($soldoutParsed['properties']['METHOD'][0]['decoded'] ?? null) === 'PUBLISH';
			$wpdb->update(GIGPRESS_SHOWS, array('show_status' => 'active'), array('show_id' => 1891));
			list(, $activeParsed, $activeAgainEvent) = $readAllEvent();
			$checks['ical_all_cancellation_reversal_restores_same_uid_with_confirmed_status'] = $activeAgainEvent !== null
				&& ($activeAgainEvent['UID']['decoded'] ?? null) === $baselineUid
				&& ($activeAgainEvent['STATUS']['value'] ?? null) === 'CONFIRMED'
				&& ($activeParsed['properties']['METHOD'][0]['decoded'] ?? null) === 'PUBLISH';
			$editMutations = array(
				array('show', array('show_date' => '2001-06-09')),
				array('show', array('show_time' => '20:15:00')),
				array('artist', array('artist_name' => 'Changed Artist Title')),
				array('show', array('show_notes' => 'Changed notes and details')),
				array('show', array('show_price' => '55')),
				array('venue', array('venue_name' => 'Changed Venue', 'venue_address' => '2 Changed Street', 'venue_city' => 'Changed City')),
				array('show', array('show_external_url' => 'https://events.example.test/changed')),
			);
			foreach ($editMutations as $mutation) {
				$table = $mutation[0] === 'artist' ? GIGPRESS_ARTISTS : ($mutation[0] === 'venue' ? GIGPRESS_VENUES : GIGPRESS_SHOWS);
				$key = $mutation[0] === 'artist' ? 'artist_id' : ($mutation[0] === 'venue' ? 'venue_id' : 'show_id');
				$wpdb->update($table, $mutation[1], array($key => 1891));
				list(, , $editedEvent) = $readAllEvent();
				$editUidStable = $editUidStable && $editedEvent !== null && ($editedEvent['UID']['decoded'] ?? null) === $baselineUid;
			}
			$checks['ical_all_uid_survives_date_time_title_details_location_and_external_link_edits'] = $editUidStable;
			$linkSettings = is_array($originalLinkSettings) ? $originalLinkSettings : array();
			$linkSettings['shows_page'] = home_url('/changed-gigpress-page/');
			update_option('gigpress_settings', $linkSettings);
			list(, , $changedLinkEvent) = $readAllEvent();
			$checks['ical_all_uid_survives_show_page_permalink_setting_change'] = $changedLinkEvent !== null
				&& ($changedLinkEvent['UID']['decoded'] ?? null) === $baselineUid
				&& ($changedLinkEvent['URL']['value'] ?? null) === home_url('/changed-gigpress-page/');
		} finally {
			if (is_array($originalLinkSettings)) update_option('gigpress_settings', $originalLinkSettings);
			if (is_array($originalShow)) $wpdb->update(GIGPRESS_SHOWS, $originalShow, array('show_id' => 1891));
			if (is_array($originalArtist)) $wpdb->update(GIGPRESS_ARTISTS, $originalArtist, array('artist_id' => 1891));
			if (is_array($originalVenue)) $wpdb->update(GIGPRESS_VENUES, $originalVenue, array('venue_id' => 1891));
		}
		$parseHtml = function ($html) {
			$dom = new DOMDocument();
			$previous = libxml_use_internal_errors(true);
			$dom->loadHTML('<?xml encoding="UTF-8">' . (string) $html, LIBXML_NONET);
			libxml_clear_errors();
			libxml_use_internal_errors($previous);
			return new DOMXPath($dom);
		};
		$shortcodeUrl = gigpress_ical_all_url();
		$hostileShortcodeText = 'Unsafe <img src=x onerror=alert(9)> & visible text';
		$defaultShortcodeOutputs = array();
		$shortcodeRegistered = shortcode_exists('gigpress_ical_all');
		$bundledFooterPath = gigpress_template('shows-list-footer');
		$checks['ical_all_footer_path_resolves_to_unchanged_bundled_template'] = realpath($bundledFooterPath) === realpath(WP_PLUGIN_DIR . '/gigpress/templates/shows-list-footer.php');
		foreach (array(0, 1) as $display_subscriptions) {
			$gpo = array_merge((array) $oldSettings, array('display_subscriptions' => $display_subscriptions));
			$defaultOutput = do_shortcode('[gigpress_ical_all]');
			$defaultShortcodeOutputs[] = $defaultOutput;
			$defaultXpath = $parseHtml($defaultOutput);
			$defaultLinks = $defaultXpath->query('//a[contains(concat(" ", normalize-space(@class), " "), " gigpress-ical-all ")]');
			$defaultLink = $defaultLinks->item(0);
			$suffix = '_subscriptions_' . $display_subscriptions;
			$checks['ical_all_shortcode_default_link_is_canonical' . $suffix] = $shortcodeRegistered && $defaultLinks->length === 1 && $defaultLink
				&& $defaultLink->getAttribute('href') === $shortcodeUrl
				&& $defaultLink->getAttribute('type') === 'text/calendar'
				&& trim($defaultLink->textContent) === __('Past and upcoming shows', 'gigpress');

			$customOutput = do_shortcode('[gigpress_ical_all text="' . $hostileShortcodeText . '"]');
			$customXpath = $parseHtml($customOutput);
			$customLinks = $customXpath->query('//a[contains(concat(" ", normalize-space(@class), " "), " gigpress-ical-all ")]');
			$customLink = $customLinks->item(0);
			$checks['ical_all_shortcode_custom_text_is_visible_and_inert' . $suffix] = $shortcodeRegistered && $customLinks->length === 1 && $customLink
				&& $customLink->getAttribute('href') === $shortcodeUrl
				&& $customLink->getAttribute('type') === 'text/calendar'
				&& $customLink->textContent === $hostileShortcodeText
				&& $customXpath->query('//img | //script | //*[@onerror] | //*[@onclick]')->length === 0;

			$artist = false;
			$tour = false;
			$venue = false;
			$showdata = array();
			ob_start();
			include $bundledFooterPath;
			$footerHtml = ob_get_clean();
			$footerXpath = $parseHtml($footerHtml);
			$footerRss = $footerXpath->query('//a[contains(concat(" ", normalize-space(@class), " "), " gigpress-rss ")]');
			$footerIcal = $footerXpath->query('//a[contains(concat(" ", normalize-space(@class), " "), " gigpress-ical ")]');
			$checks['ical_all_footer_never_adds_default_all_dates_link' . $suffix] = strpos($footerHtml, $shortcodeUrl) === false
				&& strpos($footerHtml, 'gigpress-ical-all') === false
				&& strpos($footerHtml, 'Past and upcoming shows') === false;
			$checks['ical_all_footer_preserves_legacy_subscription_visibility' . $suffix] = $display_subscriptions
				? $footerRss->length === 1 && $footerIcal->length === 1
				: $footerRss->length === 0 && $footerIcal->length === 0;
		}
		$checks['ical_all_shortcode_output_ignores_legacy_visibility'] = count($defaultShortcodeOutputs) === 2
			&& $defaultShortcodeOutputs[0] === $defaultShortcodeOutputs[1];
		$evidence = array('expected_ids' => $expectedIds, 'read_ids' => array_map('gigpress_public_feeds_ical_ids', array_map('gigpress_public_feeds_parse_ical', array_column($allReads, 'body'))), 'snapshot_unchanged' => $before === $after, 'future_fixture_seeded' => $futureSeeded, 'sentinel_cases' => $sentinelEvidence);
		$wpdb->delete(GIGPRESS_SHOWS, array('show_id' => 1895));
		foreach (array_keys($pastFixtureSpecs) as $pastFixtureId) $wpdb->delete(GIGPRESS_SHOWS, array('show_id' => (int) $pastFixtureId));
		foreach (array_keys($tieFixtureSpecs) as $tieFixtureId) $wpdb->delete(GIGPRESS_SHOWS, array('show_id' => (int) $tieFixtureId));
		foreach ($pageFixtureIds as $pageFixtureId) $wpdb->delete(GIGPRESS_SHOWS, array('show_id' => (int) $pageFixtureId));
		$wpdb->update(GIGPRESS_SHOWS, $seed['shows'][0], array('show_id' => 1891));
		$wpdb->update(GIGPRESS_SHOWS, $seed['shows'][1], array('show_id' => 1892));
		$wpdb->update(GIGPRESS_SHOWS, $seed['shows'][2], array('show_id' => 1893));
		$wpdb->update(GIGPRESS_SHOWS, $seed['shows'][3], array('show_id' => 1894));
		$wpdb->update(GIGPRESS_ARTISTS, array('artist_name' => $seed['artist']['artist_name']), array('artist_id' => 1891));
		if (is_array($storedSettings)) update_option('gigpress_settings', $storedSettings);
		require_once __DIR__ . '/public-filtered-calendar.php';
		$checks += gigpress_public_filtered_calendar_checks($seed, $parseHtml);
	}

	if ($case === 'empty-contracts') {
		$reads = gigpress_public_feeds_http(array($base . '&artist=99999999'));
		$icalReads = gigpress_public_feeds_http(array('http://127.0.0.1/?feed=gigpress-ical&artist=99999999'));
		$rss = isset($reads[0]) ? $reads[0] : array('body' => '', 'status' => 0, 'content_type' => '', 'error' => 'missing response');
		$ical = isset($icalReads[0]) ? $icalReads[0] : array('body' => '', 'status' => 0, 'content_type' => '', 'error' => 'missing response');
		list($document, $xmlErrors) = gigpress_public_feeds_parse_xml($rss['body']);
		$parsedIcal = gigpress_public_feeds_parse_ical($ical['body']);
		$checks['empty_rss_anonymous_endpoint_has_valid_xml_header'] = $rss['status'] === 200 && strpos(strtolower($rss['content_type']), 'text/xml') === 0 && $rss['error'] === '' && $document instanceof DOMDocument && !$xmlErrors;
		$checks['empty_rss_retains_channel_and_has_zero_items'] = $document && $document->getElementsByTagName('channel')->length === 1 && $document->getElementsByTagName('item')->length === 0;
		$checks['empty_ical_anonymous_endpoint_has_calendar_header_and_valid_envelope'] = $ical['status'] === 200 && strpos(strtolower($ical['content_type']), 'text/calendar') === 0 && $ical['error'] === '' && $parsedIcal['valid_envelope'] && $parsedIcal['crlf_only'];
		$checks['empty_ical_calendar_parses_with_zero_events'] = count($parsedIcal['events']) === 0;
		$evidence = array('rss_status' => $rss['status'], 'rss_item_count' => $document ? $document->getElementsByTagName('item')->length : null, 'ical_status' => $ical['status'], 'ical_event_count' => count($parsedIcal['events']));
	}

	$gpo = $oldSettings;
	return array('case' => $case, 'checks' => $checks, 'evidence' => $evidence);
}
