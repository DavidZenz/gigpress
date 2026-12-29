<?php
/* Disposable benchmark only: candidate indexes are added and removed here. */
function gigpress_hardening_archive_bench() {
	global $wpdb;
	// The old full-row preview exhausts the normal 128 MB fixture at 50k rows.
	// Raise only this disposable comparison harness so both paths can be measured.
	require_once WP_PLUGIN_DIR . '/gigpress/admin/handlers.php';
	$checks = array(); $measurements = array();
	foreach (array(GIGPRESS_SHOWS, GIGPRESS_ARTISTS, GIGPRESS_VENUES, GIGPRESS_TOURS) as $table) $wpdb->query('DELETE FROM ' . $table);
	$artists = array();
	for ($i = 0; $i < 100; $i++) { $wpdb->insert(GIGPRESS_ARTISTS, array('artist_name' => 'Archive Band ' . $i, 'artist_alpha' => 'archive band ' . $i)); $artists[] = (int) $wpdb->insert_id; }
	$wpdb->insert(GIGPRESS_VENUES, array('venue_name' => 'Archive Hall', 'venue_city' => 'Vienna', 'venue_country' => 'AT')); $venue = (int) $wpdb->insert_id;
	$measure = function ($callback) use ($wpdb) {
		$callback(); $times = array(); $queries = array(); $bytes = 0; $memory = 0;
		for ($i = 0; $i < 5; $i++) { $q = $wpdb->num_queries; $m = memory_get_usage(); $start = microtime(true); $output = $callback(); $times[] = round((microtime(true) - $start) * 1000, 3); $queries[] = $wpdb->num_queries - $q; $bytes = strlen(serialize($output)); $memory = max($memory, memory_get_usage() - $m); unset($output); }
		sort($times); sort($queries);
		return array('median_ms' => $times[2], 'median_queries' => $queries[2], 'returned_bytes' => $bytes, 'max_retained_memory_delta' => $memory, 'samples' => 5);
	};
	$queries = array(
		'artist_visible' => $wpdb->prepare("SELECT COUNT(*) FROM " . GIGPRESS_SHOWS . " WHERE show_artist_id = %d AND show_status != 'deleted'", $artists[0]),
		'artist_dependencies' => $wpdb->prepare("SELECT COUNT(*) FROM " . GIGPRESS_SHOWS . " WHERE show_artist_id = %d", $artists[0]),
		'upcoming' => $wpdb->prepare("SELECT show_id FROM " . GIGPRESS_SHOWS . " WHERE show_expire >= %s AND show_status != 'deleted' ORDER BY show_date,show_time,show_id LIMIT 25", GIGPRESS_NOW),
		'artist_upcoming' => $wpdb->prepare("SELECT show_id FROM " . GIGPRESS_SHOWS . " WHERE show_artist_id = %d AND show_expire >= %s AND show_status != 'deleted' ORDER BY show_date,show_time,show_id LIMIT 25", $artists[0], GIGPRESS_NOW),
	);
	try {
		for ($batch = 0; $batch < 50; $batch++) {
			$values = array();
			for ($j = 0; $j < 1000; $j++) {
				$n = $batch * 1000 + $j; $artist = $artists[$n % 100];
				$date = $n % 20 === 0 ? '2032-05-06' : '2000-05-06';
				$status = $n % 11 === 0 ? 'deleted' : 'active';
				$values[] = "({$artist},{$venue},'{$date}','{$date}','19:30:11','{$status}','published','" . str_repeat('Archive detail ', 12) . "')";
			}
			$wpdb->query('INSERT INTO ' . GIGPRESS_SHOWS . ' (show_artist_id,show_venue_id,show_date,show_expire,show_time,show_status,show_publication,show_notes) VALUES ' . implode(',', $values));
			$size = ($batch + 1) * 1000;
			if (!in_array($size, array(1000, 10000, 50000), true)) continue;
			$measurements[$size]['shows'] = gigpress_benchmark_show_list($size, $artists, $venue, $measure, $checks);
			if ($size === 50000) {
				delete_option('gigpress_calendar_identity_state');
				$start = microtime(true); $memory = memory_get_usage(true);
				$checks['calendar_50k_snapshot_completes_under_128mb'] = gigpress_calendar_initialize();
				$measurements['calendar_snapshot_50000'] = array('elapsed_ms' => round((microtime(true) - $start) * 1000, 3), 'retained_memory_delta' => memory_get_usage(true) - $memory, 'peak_bytes' => memory_get_peak_usage(true), 'limit' => ini_get('memory_limit'));
				$events = 0; $tail = ''; $start = microtime(true);
				ob_start(function ($chunk) use (&$events, &$tail) {
					$parts = explode("BEGIN:VEVENT\r\n", $tail . $chunk); $events += count($parts) - 1; $tail = substr(end($parts), -14); return '';
				}, 8192);
				gigpress_ical_body(gigpress_ical_all_rows(0), 'Archive memory check', true, true, true);
				ob_end_flush();
				$expected = (int) $wpdb->get_var("SELECT COUNT(*) FROM " . GIGPRESS_SHOWS . " WHERE show_status != 'deleted'");
				$checks['calendar_50k_bounded_metadata_and_exact_membership_under_128mb'] = $events === $expected && memory_get_peak_usage(true) <= 128 * MB_IN_BYTES;
				$measurements['calendar_stream_50000'] = array('elapsed_ms' => round((microtime(true) - $start) * 1000, 3), 'events' => $events, 'peak_bytes' => memory_get_peak_usage(true), 'limit' => ini_get('memory_limit'));
				ini_set('memory_limit', '512M');
			}
			$_GET = $_POST = $_REQUEST = array(); $counts = array();
			$capture = function ($sql) use (&$counts) { if (stripos(ltrim($sql), 'SELECT') === 0 && strpos($sql, GIGPRESS_SHOWS) !== false) $counts[] = $sql; return $sql; };
			add_filter('query', $capture); ob_start(); gigpress_artists(); $html = ob_get_clean(); remove_filter('query', $capture);
			$checks['artists_' . $size . '_one_aggregate_query'] = count($counts) === 1 && strpos($counts[0], 'GROUP BY show_artist_id') !== false;
			$state = array('scope' => '-1');
			$measurements[$size]['export_old_full_selection'] = $measure(function () use ($state) { return gigpress_csv_export_selection($state); });
			$measurements[$size]['export_count_only'] = $measure(function () use ($state) { return gigpress_csv_export_selection($state, false); });
			$checks['preview_' . $size . '_one_query_no_rows'] = $measurements[$size]['export_count_only']['median_queries'] === 1 && gigpress_csv_export_selection($state, false)['rows'] === array();
			$checks['preview_' . $size . '_same_count'] = gigpress_csv_export_selection($state, false)['count'] === gigpress_csv_export_selection($state)['count'];
			foreach ($queries as $name => $sql) $measurements[$size]['without_indexes'][$name] = array('plan' => $wpdb->get_results('EXPLAIN ' . $sql, ARRAY_A), 'timing' => $measure(function () use ($wpdb, $sql) { return $wpdb->get_results($sql, ARRAY_A); }));
		}
		$start = microtime(true);
		$indexesAdded = $wpdb->query('ALTER TABLE ' . GIGPRESS_SHOWS . ' ADD INDEX gp_bench_artist (show_artist_id,show_status,show_expire), ADD INDEX gp_bench_expire (show_expire,show_status)') !== false;
		$measurements['candidate_index_build_ms'] = round((microtime(true) - $start) * 1000, 3);
		$checks['candidate_indexes_built_in_disposable_fixture'] = $indexesAdded;
		$wpdb->query('ANALYZE TABLE ' . GIGPRESS_SHOWS);
		foreach ($queries as $name => $sql) $measurements[50000]['with_candidate_indexes'][$name] = array('plan' => $wpdb->get_results('EXPLAIN ' . $sql, ARRAY_A), 'timing' => $measure(function () use ($wpdb, $sql) { return $wpdb->get_results($sql, ARRAY_A); }));
		$measurements['environment'] = array('database' => $wpdb->get_var('SELECT VERSION()'), 'shows' => 50000, 'artists' => 100, 'upcoming_fraction' => 0.05, 'cache' => 'warm database; no application count cache; five measured runs after warmup', 'scope' => 'PHP component timings, not HTTP latency');
		$beforeCount = gigpress_csv_export_selection(array('scope' => '-1'), false)['count'];
		$id = $wpdb->get_var("SELECT show_id FROM " . GIGPRESS_SHOWS . " WHERE show_status='active' LIMIT 1");
		$wpdb->update(GIGPRESS_SHOWS, array('show_status' => 'deleted'), array('show_id' => $id));
		$checks['next_preview_reflects_mutation_without_cache_invalidation'] = gigpress_csv_export_selection(array('scope' => '-1'), false)['count'] === $beforeCount - 1;
	} finally {
		$indexes = $wpdb->get_col("SHOW INDEX FROM " . GIGPRESS_SHOWS, 2);
		foreach (array('gp_bench_artist', 'gp_bench_expire') as $index) if (in_array($index, $indexes, true)) $wpdb->query('ALTER TABLE ' . GIGPRESS_SHOWS . ' DROP INDEX ' . $index);
	}
	return array('checks' => $checks, 'measurements' => $measurements);
}

/** Compare exact pages to the fixture generator, independent of production joins and predicates. */
function gigpress_benchmark_show_list($size, $artists, $venue, $measure, &$checks) {
	global $wpdb;
	$first = (int) $wpdb->get_var('SELECT MIN(show_id) FROM ' . GIGPRESS_SHOWS);
	$wide = array();
	$narrow = array();
	for ($n = 0; $n < $size; $n++) {
		if ($n % 11 === 0) continue; // Trash.
		if ($n % 20 !== 0 && count($wide) < 75) $wide[] = $first + $n; // Earlier date sorts first.
		if (in_array($n % 100, array(0, 20), true)) $narrow[] = $first + $n;
	}
	$search = gigpress_list_state(array('scope' => 'all', 'gp_search' => 'Vienna', 'gp-page' => 3, 'limit' => 25));
	$filters = gigpress_list_state(array('scope' => 'all', 'gp_search' => 'Archive Band', 'gp_status' => array('active'),
		'artist_id' => array($artists[0], $artists[20]), 'venue_id' => array($venue), 'gp_from' => '2032-05-06',
		'gp_through' => '2032-05-06', 'gp-page' => 2, 'limit' => 10));
	$selected = array_slice($narrow, 0, 25);
	$cases = array(
		'search' => array($search, array(), $size - (int) ceil($size / 11), array_slice($wide, 50), 2),
		'filters' => array($filters, array(), count($narrow), array_slice($narrow, 10, 10), 4),
		'review' => array($filters + array('gp_review' => 1), array_merge($selected, array($first, $first + 1)),
			count($selected), array_slice($selected, 10, 10), 5),
	);
	$results = array();
	foreach ($cases as $name => [$state, $selection, $count, $expected, $queries]) {
		$load = static function () use ($state, $selection) { return gigpress_list_query($state, $selection); };
		$page = $load();
		$results[$name] = $measure($load) + array('matches' => $page['count'], 'rows' => count($page['rows']));
		$checks['shows_' . $size . '_' . $name . '_exact_page'] = $page['count'] === $count
			&& $page['total_pages'] === (int) ceil($count / $state['limit'])
			&& array_map('intval', array_column($page['rows'], 'show_id')) === $expected
			&& (!$selection || $page['selected'] === $selected);
		$checks['shows_' . $size . '_' . $name . '_bounded_queries'] = $results[$name]['median_queries'] === $queries;
	}
	return $results;
}
