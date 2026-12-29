<?php
/* Repeated measurements use the same deterministic fixture before and after changes. */
function gigpress_hardening_performance() {
	global $wpdb, $gpo;
	$original = $gpo; $settings = get_option('gigpress_settings');
	foreach (array(GIGPRESS_SHOWS, GIGPRESS_ARTISTS, GIGPRESS_VENUES, GIGPRESS_TOURS) as $table) $wpdb->query('DELETE FROM ' . $table);
	$gpo = array_replace($gpo, array('output_schema_json' => 'n', 'rss_limit' => 10000, 'ical_all_past_limit' => ''));
	update_option('gigpress_settings', array_replace($settings, array('rss_limit' => 10000, 'ical_all_past_limit' => '')));
	$wpdb->insert(GIGPRESS_VENUES, array('venue_name' => 'Benchmark Hall', 'venue_city' => 'Vienna', 'venue_country' => 'AT'));
	$venue = (int) $wpdb->insert_id;
	for ($artist = 1; $artist <= 50; $artist++) {
		$wpdb->insert(GIGPRESS_ARTISTS, array('artist_name' => sprintf('Benchmark Band %02d', $artist), 'artist_alpha' => sprintf('benchmark band %02d', $artist), 'artist_order' => 51 - $artist));
		$id = (int) $wpdb->insert_id;
		for ($show = 1; $show <= 10; $show++) {
			$date = sprintf('2032-05-%02d', $show);
			$wpdb->insert(GIGPRESS_SHOWS, array('show_publication' => 'published', 'show_artist_id' => $id, 'show_venue_id' => $venue, 'show_date' => $date, 'show_expire' => $date, 'show_time' => '19:30:00', 'show_status' => 'active'));
		}
	}
	$_GET = $_REQUEST = array();
	$callbacks = array(
		'grouped_listing' => function () { return gigpress_shows(array('scope' => 'all', 'group_artists' => 'yes', 'artist_order' => 'custom')); },
		'all_dates_calendar' => function () { ob_start(); gigpress_ical_all(); return ob_get_clean(); },
		'rss' => function () { ob_start(); gigpress_feed(); return ob_get_clean(); },
	);
	$measurements = array(); $checks = array();
	foreach ($callbacks as $name => $callback) {
		$callback(); $times = array(); $queryCounts = array(); $showQueryCounts = array(); $output = '';
		$frequency = array();
		for ($run = 0; $run < 7; $run++) {
			$showQueries = 0;
			$capture = function ($sql) use (&$showQueries, &$frequency) {
				if (stripos(ltrim($sql), 'SELECT') === 0 && strpos($sql, GIGPRESS_SHOWS) !== false) $showQueries++;
				$key = preg_replace('/\s+/', ' ', trim($sql)); $frequency[$key] = ($frequency[$key] ?? 0) + 1;
				return $sql;
			};
			add_filter('query', $capture); $queriesBefore = $wpdb->num_queries; $started = microtime(true);
			$output = $callback();
			$times[] = round((microtime(true) - $started) * 1000, 3); $queryCounts[] = $wpdb->num_queries - $queriesBefore; $showQueryCounts[] = $showQueries;
			remove_filter('query', $capture);
		}
		sort($times); sort($queryCounts); sort($showQueryCounts);
		$measurements[$name] = array('median_ms' => $times[3], 'median_total_queries' => $queryCounts[3], 'median_show_queries' => $showQueryCounts[3], 'response_bytes' => strlen($output), 'samples' => 7);
		arsort($frequency); $measurements[$name]['frequent_queries'] = array_slice($frequency, 0, 5, true);
		if ($name === 'grouped_listing') {
			$xpath = gigpress_hardening_dom($output);
			$checks['grouped_exact_membership'] = $xpath->query('//tr[contains(concat(" ",normalize-space(@class)," ")," gigpress-row ") and @data-show-id]')->length === 500;
			$checks['custom_artist_order_preserved'] = strpos($output, 'Benchmark Band 50') < strpos($output, 'Benchmark Band 01');
		} elseif ($name === 'all_dates_calendar') $checks['calendar_exact_membership'] = substr_count($output, 'BEGIN:VEVENT') === 500;
		else $checks['rss_exact_membership'] = substr_count($output, '<item>') === 500;
	}
	$measurements['fixture'] = array('artists' => 50, 'shows_per_artist' => 10, 'shows' => 500, 'peak_php_memory_bytes' => memory_get_peak_usage(true));
	$limited = gigpress_hardening_dom(gigpress_shows(array('scope' => 'all', 'group_artists' => 'yes', 'limit' => 2)));
	$checks['per_artist_limit_preserved'] = $limited->query('//tr[contains(concat(" ",normalize-space(@class)," ")," gigpress-row ") and @data-show-id]')->length === 100;
	$checks['unlimited_grouping_uses_one_show_query'] = $measurements['grouped_listing']['median_show_queries'] === 1;
	update_option('gigpress_settings', $settings); $gpo = $original;
	return array('checks' => $checks, 'measurements' => $measurements);
}
