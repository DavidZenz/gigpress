<?php
/** Independent data shared by the public clock, feed and revision checks. */
function gigpress_public_zone_fixture(array $shows, callable $verify): array {
	global $wpdb, $post, $is_excerpt;
	$old = array($post, $is_excerpt, $_GET, $_REQUEST);
	$_GET = $_REQUEST = array();
	$is_excerpt = false;
	$postId = wp_insert_post(array('post_title' => 'Tour clocks', 'post_status' => 'publish'));
	if (!$postId) throw new RuntimeException('Could not create the related tour post.');
	$post = get_post($postId);
	$ids = array();
	$artist = $venue = 0;
	try {
		$add = static function ($table, $values) use ($wpdb) {
			if (!$wpdb->insert($table, $values)) throw new RuntimeException('Could not create a public timezone fixture.');
			return (int) $wpdb->insert_id;
		};
		$artist = $add(GIGPRESS_ARTISTS, array('artist_name' => 'Date Line Players', 'artist_alpha' => 'date line players'));
		$venue = $add(GIGPRESS_VENUES, array('venue_name' => 'Clock Hall', 'venue_city' => 'Brooklyn', 'venue_country' => 'US',
			'venue_timezone' => 'Asia/Tokyo'));
		foreach ($shows as $name => $row) {
			$ids[$name] = $add(GIGPRESS_SHOWS, $row + array('show_publication' => 'published', 'show_artist_id' => $artist, 'show_venue_id' => $venue,
				'show_related' => $postId, 'show_time' => '20:00:00', 'show_expire' => $row['show_date'],
				'show_status' => 'active', 'show_notes' => 'Show ' . $name, 'show_tix_url' => 'https://tickets.example/' . $name));
		}
		return $verify($ids, $artist, $venue);
	} finally {
		foreach ($ids as $id) {
			delete_option(gigpress_calendar_state_key($id));
			$wpdb->delete(GIGPRESS_SHOWS, array('show_id' => $id));
		}
		if ($artist) $wpdb->delete(GIGPRESS_ARTISTS, array('artist_id' => $artist));
		if ($venue) $wpdb->delete(GIGPRESS_VENUES, array('venue_id' => $venue));
		wp_delete_post($postId, true);
		list($post, $is_excerpt, $_GET, $_REQUEST) = $old;
	}
}

function gigpress_public_zone_ids(string $html): array {
	preg_match_all('/<tr class="gigpress-row [^"]*" data-show-id="(\d+)"/', $html, $matches);
	return array_map('intval', $matches[1]);
}

/** Pago Pago's day is always the old cutoff. Kiritimati is 25 hours ahead. */
function gigpress_public_day_fixture(): array {
	$west = GIGPRESS_NOW;
	$east = (new DateTimeImmutable('@' . GIGPRESS_REQUEST_TIME))->setTimezone(new DateTimeZone('Pacific/Kiritimati'))->format('Y-m-d');
	return array(
		'expired' => array('show_date' => $west, 'show_time' => '01:00:00', 'show_timezone' => 'Pacific/Kiritimati'),
		'west' => array('show_date' => $west, 'show_timezone' => 'Pacific/Pago_Pago'),
		'site' => array('show_date' => $west, 'show_timezone' => ''),
		'ongoing' => array('show_date' => $west, 'show_expire' => $east, 'show_multi' => 1, 'show_timezone' => 'Pacific/Kiritimati'),
		'east' => array('show_date' => $east, 'show_time' => '00:00:01', 'show_timezone' => 'Pacific/Kiritimati'),
		'next' => array('show_date' => $east, 'show_timezone' => 'Pacific/Pago_Pago'),
	);
}

function gigpress_check_public_days(): array {
	global $wpdb;
	$checks = gigpress_public_zone_fixture(gigpress_public_day_fixture(), static function ($ids, $artist) {
		$checks = array();
		$list = static fn($scope, $other = array()) => gigpress_shows($other + array('scope' => $scope,
			'artist' => $artist, 'group_artists' => 'no', 'sort' => 'asc'));
		$today = array($ids['west'], $ids['site'], $ids['ongoing'], $ids['east']);
		$checks['day_today_local'] = gigpress_public_zone_ids($list('today')) === $today;
		$checks['day_upcoming_local'] = gigpress_public_zone_ids($list('upcoming')) === array_merge($today, array($ids['next']));
		$checks['day_past_local'] = gigpress_public_zone_ids($list('past')) === array($ids['expired']);
		$all = $list('all');
		$checks['day_all_and_tickets'] = gigpress_public_zone_ids($all) === array_values($ids)
			&& !str_contains($all, 'tickets.example/expired') && str_contains($all, 'tickets.example/ongoing');
		$checks['day_limit_before_display'] = gigpress_public_zone_ids($list('upcoming', array('limit' => 1))) === array($ids['west']);
		$checks['day_reverse_ties'] = gigpress_public_zone_ids($list('today', array('sort' => 'desc'))) === array_reverse($today);
		$menu = $list('upcoming', array('show_menu' => 'monthly', 'show_menu_count' => 'yes'));
		$expected = array_count_values(array_map(static fn($row) => substr($row['show_date'], 0, 7),
			array_diff_key(gigpress_public_day_fixture(), array('expired' => true))));
		$dates = gigpress_hardening_dom($menu);
		$counts = true;
		foreach ($expected as $month => $count) {
			$label = $dates->query('//option[@value="' . $month . '"]')->item(0);
			$counts = $counts && $label && str_ends_with(trim($label->textContent), "($count)");
		}
		$checks['day_menu_counts'] = $counts;
		$period = substr(GIGPRESS_NOW, 0, 7);
		$query = $_SERVER['QUERY_STRING'] ?? null;
		unset($_SERVER['QUERY_STRING']);
		try {
			$_GET = array('gpv_tourclock_date' => $period, 'gpv_tourclock_artist' => (string) $artist);
			$filtered = $list('today', array('visitor_filters' => 'artist,date', 'filter_id' => 'tourclock',
				'limit' => '1', 'show_menu_count' => 'yes'));
			$requested = array_filter(gigpress_public_day_fixture(), static fn($row) => str_starts_with($row['show_date'], $period));
			$checks['day_visitor_period'] = gigpress_public_zone_ids($filtered) === array_values(array_intersect($today, array_intersect_key($ids, $requested)))
				&& str_contains($filtered, 'value="' . $period . '" selected');
		} finally {
			$_GET = array();
			if ($query !== null) $_SERVER['QUERY_STRING'] = $query;
		}
		$preview = gigpress_listing_preview_data(array('artist' => array((string) $artist), 'scope' => 'today', 'limit' => '2'));
		$checks['day_builder_before_limit'] = !is_wp_error($preview) && $preview['total'] === 4 && $preview['displayed'] === 2
			&& array_column($preview['sample'], 'id') === array_slice($today, 0, 2);
		$sidebar = gigpress_sidebar(array('artist' => $artist, 'scope' => 'today', 'limit' => 2));
		$checks['day_sidebar_limit'] = str_contains($sidebar, 'tickets.example/west') && str_contains($sidebar, 'tickets.example/site')
			&& !str_contains($sidebar, 'tickets.example/expired') && !str_contains($sidebar, 'tickets.example/ongoing');
		$group = gigpress_sidebar(array('group_artists' => 'yes', 'scope' => 'today', 'limit' => 1));
		$checks['day_sidebar_groups'] = str_contains($group, 'tickets.example/west') && !str_contains($group, 'tickets.example/expired');
		$related = gigpress_show_related(array('scope' => 'upcoming'));
		$checks['day_related'] = str_contains($related, 'Show west') && str_contains($related, 'Show ongoing')
			&& !str_contains($related, 'Show expired') && str_contains(gigpress_show_related(array('scope' => 'past')), 'Show expired');
		return $checks;
	});

	// Supply the instant to the production expression and execute it on real MariaDB.
	$cases = array(
		'jul' => array('2027-07-15T23:30:00Z', '2027-07-15', '2027-07-16', '2027-07-15', '2027-07-15', '2027-07-16'),
		'new_year' => array('2027-01-01T04:59:59Z', '2026-12-31', '2027-01-01', '2026-12-31', '2027-01-01', '2027-01-01'),
		'new_york' => array('2027-01-01T05:00:00Z', '2026-12-31', '2027-01-01', '2027-01-01', '2027-01-01', '2027-01-01'),
		'before_cutoff' => array('2027-01-01T10:59:59Z', '2026-12-31', '2027-01-01', '2027-01-01', '2027-01-01', '2027-01-02'),
		'cutoff' => array('2027-01-01T11:00:00Z', '2027-01-01', '2027-01-01', '2027-01-01', '2027-01-01', '2027-01-02'),
	);
	foreach ($cases as $key => $expected) {
		$at = strtotime(array_shift($expected));
		$days = array();
		if (function_exists('gigpress_public_day_sql')) {
			$expression = gigpress_public_day_sql('s', $at);
			foreach (array('', 'Europe/Vienna', 'America/New_York', 'UTC', 'Pacific/Kiritimati') as $zone) {
				$days[] = $wpdb->get_var("SELECT $expression FROM " . $wpdb->prepare('(SELECT %s AS show_timezone) AS s', $zone));
			}
		}
		$checks['day_sql_' . $key] = $days === $expected;
	}
	// Include fractional offsets and all three simultaneous dates. Compare PHP and SQL against the timezone transition data.
	$utc = strtotime('2027-01-01T10:35:00Z');
	$days = $queries = array();
	foreach (array_keys(gigpress_timezone_choices()) as $zone) {
		$offset = (new DateTimeZone($zone))->getOffset(new DateTimeImmutable('@' . $utc));
		$days[$zone] = gmdate('Y-m-d', $utc + $offset);
		$queries[] = $wpdb->prepare('SELECT %s AS show_timezone', $zone);
	}
	$case = gigpress_public_day_sql('s', $utc);
	$actual = $wpdb->get_results("SELECT show_timezone, $case AS today FROM (" . implode(' UNION ALL ', $queries) . ') AS s');
	$checks['day_all_zones'] = count(array_unique($days)) === 3 && array_column($actual, 'today', 'show_timezone') == $days;
	return $checks;
}
