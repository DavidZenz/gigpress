<?php
/** Check real shortcode output against an independent, isolated 26-show set. */
function gigpress_public_listing_checks(): array {
	global $wpdb, $gpo;
	$checks = $created = array();
	$oldGet = $_GET;
	$oldSettings = $gpo;
	$insert = static function ($table, $key, $data) use ($wpdb, &$created) {
		if (!$wpdb->insert($table, $data)) throw new RuntimeException('Could not seed the listing fixture.');
		$created[$table][$key][] = $data[$key];
	};
	$ids = static function (string $html): array {
		preg_match_all('/<tr class="gigpress-row [^"]*" data-show-id="(\d+)"/', $html, $matches);
		return array_map('intval', $matches[1]);
	};
	try {
		$_GET = array();
		$gpo['output_schema_json'] = 'y';
		$artist = $wpdb->get_row('SELECT * FROM ' . GIGPRESS_ARTISTS . ' WHERE artist_id = 702', ARRAY_A);
		$venue = $wpdb->get_row('SELECT * FROM ' . GIGPRESS_VENUES . ' WHERE venue_id = 702', ARRAY_A);
		$show = $wpdb->get_row('SELECT * FROM ' . GIGPRESS_SHOWS . ' WHERE show_id = 802', ARRAY_A);
		foreach (array(1701 => 'Zulu', 1702 => 'Alpha', 1703 => 'Other') as $id => $name) {
			$insert(GIGPRESS_ARTISTS, 'artist_id', array_replace($artist, array('artist_id' => $id,
				'artist_name' => $name, 'artist_alpha' => $name, 'artist_order' => $id - 1700)));
			$insert(GIGPRESS_VENUES, 'venue_id', array_replace($venue, array('venue_id' => $id, 'venue_name' => $name . ' Hall')));
			$insert(GIGPRESS_TOURS, 'tour_id', array('tour_id' => $id, 'tour_name' => $name . ' Tour', 'tour_status' => 'active'));
		}
		$insert(GIGPRESS_TOURS, 'tour_id', array('tour_id' => 1704, 'tour_name' => 'Removed', 'tour_status' => 'deleted'));
		$insert(GIGPRESS_TOURS, 'tour_id', array('tour_id' => 1705, 'tour_name' => 'Empty', 'tour_status' => 'active'));
		$now = new DateTimeImmutable(GIGPRESS_NOW);
		$ongoing = $now->modify('last day of last month')->format('Y-m-d');
		$future = ($now->format('Y') + 2) . '-05-06';
		// 24 shows by Zulu, one by Alpha, one by Other. Two shows miss exactly one other group.
		for ($n = 1; $n <= 26; $n++) {
			$insert(GIGPRESS_SHOWS, 'show_id', array_replace($show, array(
				'show_id' => 17000 + $n, 'show_artist_id' => $n <= 24 ? 1701 : 1702 + ($n - 25),
				'show_venue_id' => $n === 3 ? 1703 : 1701 + $n % 2, 'show_tour_id' => $n === 4 ? 1703 : 1702 - $n % 2,
				'show_date' => $n === 1 ? $ongoing : $future, 'show_multi' => (int) ($n === 1),
				'show_expire' => $n === 1 ? $now->modify('+1 day')->format('Y-m-d') : $future,
				'show_status' => $n === 2 ? 'soldout' : ($n === 25 ? 'cancelled' : 'active'),
			)));
		}
		$flat = array('artist' => '1702,1701,1702', 'group_artists' => 'no');
		$combined = $flat + array('tour' => '1701,1702', 'venue' => '1702,1701');
		$all = range(17001, 17025);
		$eligible = array_values(array_diff($all, array(17003, 17004)));
		$checks['listing_exact_artist_membership'] = $ids(do_shortcode('[gigpress_shows artist="1702,1701,1702" group_artists="no"]')) === $all
			&& $ids(gigpress_shows(array('artist' => 1701))) === range(17001, 17024);
		$checks['listing_combined_membership'] = $ids(gigpress_shows($combined)) === $eligible
			&& $ids(do_shortcode('[gigpress_shows artist="1701,1702" venue="1701,1702" tour="1702,1701" group_artists="no"]')) === $eligible;
		$bad = array('', '0', '1701,', '1701,,1702', '1702, 1701', '1701,b', '1701,999999', '1701,-1',
			'1701,9223372036854775808', array(1701), implode(',', array_fill(0, 26, 1701)));
		$invalid = true;
		foreach (array('artist', 'venue', 'tour') as $kind) {
			foreach ($bad as $value) {
				$options = array($kind => $value) + $combined;
				$html = gigpress_shows($options);
				$invalid = $invalid && !$ids($html) && str_contains($html, 'gigpress-filter-error')
					&& !str_contains($html, 'gigpress-subscribe') && !gigpress_has_upcoming($options);
			}
		}
		$checks['listing_invalid_whole_selection'] = $invalid && !$ids(gigpress_shows(array('tour' => '1701,1704')))
			&& $ids(gigpress_shows(array('artist' => implode(',', array_fill(0, 25, 1702))))) === array(17025);
		$empty = gigpress_shows(array('tour' => '1705') + $flat);
		$checks['listing_valid_empty'] = str_contains($empty, 'gigpress-empty') && !str_contains($empty, 'gigpress-filter-error')
			&& !$ids($empty) && !gigpress_has_upcoming(array('tour' => '1705') + $flat);
		$checks['listing_upcoming_helper'] = gigpress_has_upcoming(array('tour' => '1705,1701') + $flat)
			&& !gigpress_has_upcoming(array('artist' => '1702,1703', 'venue' => 1703));

		$group = array('group_artists' => 'yes') + $flat;
		$limited = gigpress_shows($group + array('limit' => 2));
		$alphabetical = gigpress_shows($group + array('artist_order' => 'alphabetical'));
		$plain = gigpress_shows($flat + array('limit' => 2));
		$checks['listing_group_limits'] = $ids($limited) === array(17001, 17002, 17025)
			&& substr_count($limited, '<h3 class="gigpress-artist-heading') === 2
			&& !str_contains($limited, 'class="gigpress-artist"')
			&& $ids($alphabetical) === array_merge(array(17025), range(17001, 17024))
			&& $ids(gigpress_shows($group + array('artist_order' => 'alphabetical', 'limit' => 1))) === array(17025, 17001);
		$checks['listing_flat_limits'] = $ids($plain) === array(17001, 17002)
			&& substr_count($plain, '<th scope="col" class="gigpress-artist">') === 1
			&& substr_count($plain, '<td class="gigpress-artist">') === 2 && !str_contains($plain, 'gigpress-artist-heading')
			&& $ids(gigpress_shows($flat + array('sort' => 'desc', 'limit' => 3))) === array(17025, 17024, 17023)
			&& $ids(gigpress_shows($group + array('sort' => 'desc', 'limit' => 1))) === array(17024, 17025);
		$checks['listing_tour_headings'] = str_contains($plain, 'Zulu Tour') && str_contains($plain, 'Alpha Tour')
			&& substr_count($plain, 'class="gigpress-heading"') === 2
			&& !str_contains(gigpress_shows(array('tour' => '1701,1701') + $flat), 'class="gigpress-heading"');
		preg_match('#<script type="application/ld\+json">(.*?)</script>#s', $limited, $script);
		$events = json_decode($script[1] ?? '', true);
		$checks['listing_schema_parity'] = is_array($events) && count($events) === 3
			&& array_column(array_column($events, 'performers'), 'name') === array('Zulu', 'Zulu', 'Alpha')
			&& ($events[1]['offers']['availability'] ?? '') === 'SoldOut' && ($events[2]['eventStatus'] ?? '') === 'EventCancelled';
		$checks['listing_legacy_aliases'] = $ids(do_shortcode('[gigpress_upcoming artist="1701,1702" group_artists="no"]')) === $all
			&& !$ids(do_shortcode('[gigpress_archive artist="1701,1702"]'));

		$ended = ($now->format('Y') - 2) . '-11-20';
		foreach (array(17027 => 'active', 17028 => 'deleted') as $id => $status) {
			$insert(GIGPRESS_SHOWS, 'show_id', array_replace($show, array('show_id' => $id,
				'show_artist_id' => 1702, 'show_venue_id' => 1701, 'show_tour_id' => 1702,
				'show_date' => $ended, 'show_expire' => $ended, 'show_status' => $status)));
		}
		$periods = static function (string $html): array {
			preg_match_all('/<option value="([0-9-]+)"[^>]*>[^<]*\((\d+)\)<\/option>/', $html, $options);
			return array_combine($options[1], array_map('intval', $options[2]));
		};
		$counts = array(
			'upcoming' => array($ongoing => 1, $future => 22),
			'past' => array($ended => 1),
			'today' => array($ongoing => 1),
			'all' => array($ended => 1, $ongoing => 1, $future => 22),
		);
		$rows = array('upcoming' => $eligible, 'past' => array(17027), 'today' => array(17001),
			'all' => array_merge(array(17027), $eligible));
		foreach (array('monthly' => 7, 'yearly' => 4) as $type => $length) {
			foreach ($counts as $scope => $dates) {
				$expected = array();
				foreach ($dates as $date => $count) $expected[substr($date, 0, $length)] = $count;
				$menu = gigpress_menu($combined + array('scope' => $scope, 'type' => $type, 'show_count' => 'yes', 'sort' => 'asc'));
				$options = $combined + array('scope' => $scope, 'show_menu' => $type, 'show_menu_count' => 'yes', 'sort' => 'asc');
				$listing = gigpress_shows($options);
				$checks["listing_{$type}_{$scope}"] = $periods($menu) === $expected && $ids($listing) === $rows[$scope]
					&& $periods($listing) === array_reverse($expected, true)
					&& $periods(gigpress_shows($options + array('limit' => 1, 'menu_sort' => 'asc'))) === $expected;
			}
		}
		$options = $flat + array('limit' => 2, 'show_menu' => 'monthly', 'show_menu_count' => 'yes');
		$month = substr($future, 0, 7);
		$_GET = array('gigpress_date' => $month);
		$selected = gigpress_shows($options);
		$checks['listing_date_selected'] = $ids($selected) === range(17002, 17025)
			&& str_contains($selected, 'value="' . $month . '" selected')
			&& $periods($selected) === array($month => 24, substr($ongoing, 0, 7) => 1);
		$_GET = array('gpy' => substr($future, 0, 4), 'gpm' => 'May');
		$checks['listing_date_legacy'] = $ids(gigpress_shows($options)) === range(17002, 17025);
		$_GET = array('gigpress_date' => '');
		$checks['listing_date_reset'] = $ids(gigpress_shows($options + array('year' => '1990'))) === array(17001, 17002);
		$_GET = array('gigpress_date' => 'bad');
		$checks['listing_date_error_once'] = substr_count(gigpress_shows($options), 'gigpress-filter-error') === 1;
		$_GET = array();
		$invalidMenu = do_shortcode('[gigpress_menu artist="1701,999999"]');
		$invalidList = do_shortcode('[gigpress_shows artist="1701," show_menu="yearly"]');
		$checks['listing_invalid_menu'] = str_contains($invalidMenu, 'gigpress-filter-error') && !str_contains($invalidMenu, '<form')
			&& str_contains($invalidList, 'gigpress-filter-error') && !str_contains($invalidList, '<form') && !$ids($invalidList)
			&& !str_contains(gigpress_menu(array('tour' => '1705')), '<form');
		$checks['listing_archive_alias'] = $ids(do_shortcode('[gigpress_archive artist="1701,1702"]')) === array(17027);
		require_once __DIR__ . '/listing-preview.php';
		$checks += gigpress_listing_builder_checks($ids);
		require_once __DIR__ . '/shows-block.php';
		$checks += gigpress_shows_block_checks($ids);
		require_once __DIR__ . '/visitor-filters.php';
		$checks += gigpress_visitor_checks($ids);

		$target = home_url('/?feed=gigpress-ical-filtered&artist=1701,1702&tour=1701,1702&venue=1701,1702');
		$href = static fn($html) => html_entity_decode($html, ENT_QUOTES | ENT_HTML5, 'UTF-8');
		$links = $href(gigpress_shows(array('group_artists' => 'yes', 'limit' => 1) + $combined));
		$checks['listing_selection_calendar'] = substr_count($links, 'href="' . $target . '"') === 1
			&& substr_count($links, 'All dates for this selection') === 1 && !str_contains($links, 'gigpress-rss')
			&& !str_contains($links, 'gigpress-artist-subscriptions')
			&& str_contains($href(gigpress_shows(array('scope' => 'today') + $combined)), 'href="' . $target . '"')
			&& str_contains($href($empty), 'feed=gigpress-ical-filtered&artist=1701,1702&tour=1705');
		$single = $href(gigpress_shows(array('artist' => '1702,1702')));
		$checks['listing_single_calendar'] = str_contains($single, GIGPRESS_RSS . '&artist=1702')
			&& str_contains($single, GIGPRESS_WEBCAL . '&artist=1702') && !str_contains($single, 'gigpress-ical-filtered')
			&& !str_contains($single, 'class="gigpress-artist"');
		$gpo['display_subscriptions'] = 0;
		$checks['listing_hidden_subscription'] = !str_contains(gigpress_shows($group), 'gigpress-subscribe')
			&& !str_contains(gigpress_shows($combined), 'gigpress-ical-filtered')
			&& !str_contains(gigpress_shows(array('tour' => '1705') + $flat), 'gigpress-ical-filtered');
	} finally {
		$_GET = $oldGet;
		$gpo = $oldSettings;
		foreach (array_reverse($created, true) as $table => $keys) {
			foreach ($keys as $key => $values) {
				$wpdb->query("DELETE FROM $table WHERE $key IN (" . implode(',', array_map('intval', $values)) . ')');
			}
		}
	}
	return $checks;
}
