<?php
/** Uses the isolated 1701–1705 entities and 17001–17028 shows from public-listings.php. */
function gigpress_visitor_checks(callable $ids): array {
	global $gpo;
	$settings = $gpo;
	$checks = array();
	$previous = $_GET;
	$query = $_SERVER['QUERY_STRING'] ?? null;
	try {
		unset($_SERVER['QUERY_STRING']);
		$_GET = array('gpv_stage_artist' => '1702', 'gpv_side_artist' => '1701', 'lang' => 'de',
			'view' => array('tab' => 'x & y'), 'gigpress_date' => '1990', '_wpnonce' => 'private-test-field');
		$shortcode = '[gigpress_shows artist="1701,1702" limit="1" group_artists="no" visitor_filters="artist" filter_id="stage"]';
		$html = do_shortcode($shortcode);
		$checks['visitor_artist'] = $ids($html) === array(17025)
			&& str_contains($html, 'name="gpv_stage_artist"') && str_contains($html, 'value="1702" selected')
			&& str_contains($html, '>Zulu</option>') && !str_contains($html, '>Other</option>');
		$checks['visitor_query'] = str_contains($html, 'name="lang" value="de"')
			&& str_contains($html, 'name="view[tab]" value="x &amp; y"')
			&& str_contains($html, 'name="gpv_side_artist" value="1701"')
			&& str_contains($html, 'name="gigpress_date" value="1990"')
			&& !str_contains($html, 'private-test-field') && substr_count($html, 'name="gpv_stage_artist"') === 1;
		preg_match('/href="([^"]*)"[^>]*>Reset filters<\/a>/', $html, $reset);
		$link = html_entity_decode($reset[1] ?? '', ENT_QUOTES | ENT_HTML5, 'UTF-8');
		parse_str((string) wp_parse_url($link, PHP_URL_QUERY), $args);
		$checks['visitor_reset'] = $args === array_diff_key($_GET, array_flip(array('gpv_stage_artist', '_wpnonce')))
			&& wp_parse_url($link, PHP_URL_FRAGMENT) === 'gpv_stage';
		$_GET = array('gpv_stage_2_artist' => '1701', 'gpv_stage_artist' => '1702');
		$copy = do_shortcode($shortcode);
		$checks['visitor_duplicate_key'] = $ids($copy) === array(17001) && str_contains($copy, 'name="gpv_stage_2_artist"');
		$checks['visitor_legacy_isolation'] = $ids(gigpress_shows(array('artist' => '1701', 'limit' => '1'))) === array(17001)
			&& !str_contains(do_shortcode('[gigpress_shows limit="1"]'), 'gigpress-visitor');
		$_GET = array('gpv_other_artist' => '1703');
		$outside = do_shortcode(str_replace('stage', 'other', $shortcode));
		$checks['visitor_outside_scope'] = !$ids($outside) && str_contains($outside, 'Reset filters')
			&& !str_contains($outside, 'gigpress-subscribe') && !str_contains($outside, 'application/ld+json');

		$base = array('visitor_filters' => 'artist,tour,venue,date', 'artist' => '1701,1702', 'tour' => '1701,1702',
			'venue' => '1701,1702', 'show_menu_count' => 'yes', 'group_artists' => 'no', 'limit' => '1');
		$view = static function (string $key, array $choices, array $settings = array()) use ($base) {
			$_GET = array();
			foreach ($choices as $field => $value) $_GET["gpv_{$key}_{$field}"] = $value;
			return gigpress_shows(array('filter_id' => $key) + $settings + $base);
		};
		$year = (string) ((int) substr(GIGPRESS_NOW, 0, 4) + 2);
		$month = $year . '-05';
		$active = array('artist' => '1701', 'tour' => '1702', 'venue' => '1701');
		$narrowed = $view('narrow', $active);
		$expected = array_values(array_diff(range(17002, 17024, 2), array(17004)));
		$checks['visitor_intersection'] = $ids($narrowed) === array(17002)
			&& substr_count($narrowed, '<select ') === 4 && str_contains($narrowed, "May $year (11)")
			&& !str_contains($narrowed, 'Other Hall') && !str_contains($narrowed, 'Other Tour')
			&& !str_contains($narrowed, 'Removed') && !str_contains($narrowed, 'value="1703"');
		$checks['visitor_monthly'] = $ids($view('monthly', $active + array('date' => $month))) === $expected;
		$annual = $view('annual', $active + array('date' => $year), array('show_menu' => 'yearly', 'menu_title' => 'Pick a year'));
		$checks['visitor_yearly'] = $ids($annual) === $expected && str_contains($annual, '>Pick a year</label>')
			&& str_contains($annual, 'value="' . $year . '" selected');
		$ongoing = (new DateTimeImmutable(GIGPRESS_NOW))->modify('last day of last month')->format('Y-m');
		$checks['visitor_date_scope'] = $ids($view('ongoing', array('date' => $ongoing), array('scope' => 'today'))) === array(17001)
			&& $ids($view('archive', array(), array('scope' => 'past'))) === array(17027)
			&& $ids($view('grouped', array(), array('group_artists' => 'yes'))) === array(17001, 17025);
		$fixed = array('year' => $year, 'month' => 'May');
		$checks['visitor_fixed_period'] = $ids($view('fixed', array('date' => ''), $fixed)) === array(17002)
			&& !$ids($view('before', array('date' => $ongoing), $fixed))
			&& !$ids($view('after', array('date' => $year . '-06'), $fixed))
			&& !$ids($view('cross', array('date' => $year), array('show_menu' => 'yearly', 'year' => $year, 'month' => 'July')))
			&& $ids($view('fixedyear', array('date' => $month), array('year' => $year))) === array_values(array_diff(range(17002, 17025), array(17003, 17004)));
		$empty = $view('empty', array('artist' => '1702', 'venue' => '1701'));
		$stale = $view('stale', $active + array('date' => $year . '-06'));
		$checks['visitor_valid_empty'] = !$ids($empty) && !$ids($stale) && str_contains($empty, 'gigpress-empty')
			&& !str_contains($empty . $stale, 'gigpress-filter-error') && str_contains($stale, "June $year (0)")
			&& str_contains($stale, 'value="' . $year . '-06" selected');
		$checks['visitor_empty_recovery'] = str_contains($empty, "May $year (0)")
			&& str_contains($empty, 'value="1702" selected') && str_contains($empty, 'value="1701" selected')
			&& str_contains($narrowed, 'value="' . $ongoing . '"')
			&& str_contains($view('recover', array('artist' => '1702', 'venue' => '1701'), array('show_menu_count' => 'no')),
				'value="' . $month . '"');
		$checks['visitor_accessible_controls'] = substr_count($narrowed, '<label for="gpv_narrow_') === 4
			&& substr_count($narrowed, '<select id="gpv_narrow_') === 4
			&& str_contains($narrowed, 'aria-label="Filter shows, listing ') && str_contains($narrowed, '>Apply filters</button>')
			&& !str_contains($narrowed, 'onchange=') && str_contains($narrowed, 'Applied filters')
			&& str_contains($empty, 'role="status">No shows match these filters.') && str_contains($empty, 'Reset filters');
		$checks['visitor_disabled_fields'] = $ids($view('single', array('tour' => '1702', 'date' => '1990', 'artist' => '1702'),
			array('visitor_filters' => 'artist'))) === array(17025);
		$invalid = true;
		foreach (array(array('venue' => '1703'), array('tour' => '1704'), array('artist' => '1702,1701'),
			array('artist' => array('1701')), array('tour' => '0'), array('venue' => '9223372036854775808'),
			array('date' => '2025-13'), array('date' => '2025'), array('date' => array('2026-02'))) as $i => $bad) {
			$result = $view("bad-$i", $bad);
			$invalid = $invalid && !$ids($result) && str_contains($result, 'gigpress-filter-error')
				&& str_contains($result, 'Reset filters') && !str_contains($result, 'gigpress-subscribe');
		}
		$_SERVER['QUERY_STRING'] = 'gpv_repeat_artist=1703&gpv_repeat_artist=1701';
		$checks['visitor_reject_invalid'] = $invalid && !$ids($view('repeat', array('artist' => '1701')));
		$_SERVER['QUERY_STRING'] = 'gpv_repeat_artist=1703&gpv_repeat_artist=1701&tagset=a&tagset=b&display.mode=wide&_wpnonce=private';
		parse_str($_SERVER['QUERY_STRING'], $_GET);
		$other = gigpress_shows(array('filter_id' => 'sibling') + $base);
		$checks['visitor_query'] = $checks['visitor_query'] && substr_count($other, 'name="gpv_repeat_artist"') === 2
			&& substr_count($other, 'name="tagset"') === 2 && str_contains($other, 'name="display.mode" value="wide"')
			&& !str_contains($other, '_wpnonce');
		unset($_SERVER['QUERY_STRING']);
		$checks['visitor_invalid_settings'] = !$ids($view('', array())) && !$ids($view('!invalid', array()))
			&& !$ids($view('unknown', array(), array('visitor_filters' => 'artist,other')))
			&& !$ids($view('twice', array(), array('visitor_filters' => 'tour,tour')));
		$calendar = static function (string $html): array {
			preg_match_all('/<a [^>]*href="([^"]*feed=gigpress-ical-(?:filtered|all)[^"]*)"/', $html, $matches);
			return array_map(static fn($link) => html_entity_decode($link, ENT_QUOTES | ENT_HTML5, 'UTF-8'), $matches[1]);
		};
		$target = home_url('/?feed=gigpress-ical-filtered&artist=1701&tour=1702&venue=1701');
		$checks['visitor_calendar_exact'] = $calendar($narrowed) === array($target) && $calendar($annual) === array($target)
			&& $calendar($stale) === array($target) && !str_contains($narrowed, 'gigpress-rss')
			&& $calendar($empty) === array(home_url('/?feed=gigpress-ical-filtered&artist=1702&tour=1701,1702&venue=1701'));
		$fixedVenue = array('artist' => false, 'tour' => false, 'venue' => '1701');
		$checks['visitor_calendar_groups'] = $calendar($view('pair', array('artist' => '1701'), $fixedVenue))
			=== array(home_url('/?feed=gigpress-ical-filtered&artist=1701&venue=1701'))
			&& $calendar($view('venue', array(), $fixedVenue)) === array(home_url('/?feed=gigpress-ical-filtered&venue=1701'));
		$unrestricted = array('artist' => false, 'tour' => false, 'venue' => false, 'group_artists' => 'yes');
		$gpo['ical_all_past_limit'] = 0;
		$full = $view('all', array(), $unrestricted);
		$checks['visitor_calendar_all'] = $calendar($full) === array(gigpress_ical_all_url())
			&& !str_contains($full, 'gigpress-artist-subscriptions') && str_contains($full, 'Includes past, ongoing and future shows.');
		$gpo['ical_all_past_limit'] = '1';
		$history = $view('history', $active);
		$checks['visitor_calendar_note'] = str_contains($history, 'aria-describedby="gpv_history_calendar"')
			&& str_contains($history, 'id="gpv_history_calendar"') && str_contains($history, 'up to 1 recent past show.')
			&& str_contains($history, 'Date filters and show limits apply only to this page.');
		$gpo['display_subscriptions'] = 0;
		$checks['visitor_calendar_disabled'] = !$calendar($view('hide', $active))
			&& !$calendar($view('hidden', array('artist' => '1702', 'venue' => '1701')));
		$gpo = $settings;
		$_GET = array('gpv_headline_artist' => '1702', 'gpv_support_venue' => '1702', 'gigpress_date' => '1990');
		$support = gigpress_test_shows_block(array('filter_id' => 'support') + $base);
		$headline = gigpress_test_shows_block(array('filter_id' => 'headline') + $base);
		$checks['visitor_block_scoping'] = $ids($support) === array(17001) && $ids($headline) === array(17025)
			&& str_contains($headline, 'name="gpv_support_venue" value="1702"')
			&& str_contains($support, 'name="gpv_headline_artist" value="1702"')
			&& !str_contains($headline, 'gigpress-date-filter') && !str_contains($support, 'gigpress-date-filter')
			&& !$ids(gigpress_test_shows_block(array('filter_id' => 'invalid id') + $base));
		$_GET = array('gpv_left_artist' => '1701', 'gpv_left_date' => $month, 'gpv_right_2_tour' => '1702');
		$legacy = gigpress_menu(array('artist' => '1701'));
		$external = gigpress_menu(array('artist' => '1701', 'base' => 'https://example.test/'));
		$checks['visitor_mixed_menus'] = substr_count($legacy, 'name="gpv_') === 3 && !str_contains($external, 'gpv_');
	} finally {
		$gpo = $settings;
		$_GET = $previous;
		if ($query === null) unset($_SERVER['QUERY_STRING']);
		else $_SERVER['QUERY_STRING'] = $query;
	}
	return $checks;
}
