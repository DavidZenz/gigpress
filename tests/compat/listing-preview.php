<?php
/** Use the existing Phase 17 show set, including the artist with one show. */
require_once WP_PLUGIN_DIR . '/gigpress/lib/listing-preview.php';

function gigpress_listing_builder_checks(callable $ids): array {
	$checks = array();
	$defaults = gigpress_listing_settings(array());
	$checks['builder_default_shortcode'] = gigpress_listing_shortcode($defaults) === '[gigpress_shows]';
	$input = array('artist' => ['1702', '1701', '1702'], 'tour' => [1702, 1701], 'venue' => '1702,1701',
		'group_artists' => 'no', 'artist_order' => 'alphabetical', 'sort' => 'desc', 'limit' => '2',
		'show_menu' => 'monthly', 'show_menu_count' => 'yes', 'menu_sort' => 'asc', 'menu_title' => 'Pick a month');
	$settings = gigpress_listing_settings($input);
	$code = gigpress_listing_shortcode($settings);
	$attrs = shortcode_parse_atts(substr($code, strlen('[gigpress_shows '), -1));
	$checks['builder_canonical_shortcode'] = $attrs === array(
		'artist' => '1701,1702', 'tour' => '1701,1702', 'venue' => '1701,1702',
		'sort' => 'desc', 'group_artists' => 'no', 'show_menu' => 'monthly', 'show_menu_count' => 'yes',
		'menu_sort' => 'asc', 'limit' => '2', 'menu_title' => 'Pick a month')
		&& gigpress_listing_settings($settings) === $settings
		&& $ids(do_shortcode($code)) === array(17025, 17024)
		&& str_contains(do_shortcode($code), '>Pick a month</label>');
	$_GET = array('gpv_summer_artist' => '1701');
	$visitor = gigpress_listing_preview_data(array('visitor_filters' => array('date', 'venue', 'tour', 'artist'), 'filter_id' => 'summer') + $input);
	$checks['builder_visitor_settings'] = !is_wp_error($visitor) && $visitor['total'] === 23 && $visitor['displayed'] === 2
		&& array_column($visitor['sample'], 'id') === array(17025, 17024)
		&& str_contains($visitor['shortcode'], 'visitor_filters="artist,tour,venue,date" filter_id="summer"')
		&& gigpress_listing_settings($visitor['settings']) === $visitor['settings']
		&& $ids(do_shortcode($visitor['shortcode'])) === array(17024, 17023);
	$_GET = array();
	$checks['builder_visitor_defaults'] = gigpress_listing_shortcode(gigpress_listing_settings(array('filter_id' => 'unused'))) === '[gigpress_shows]'
		&& gigpress_listing_settings(array('visitor_filters' => 'date', 'filter_id' => 'annual'))['show_menu'] === 'monthly'
		&& gigpress_listing_settings(array('visitor_filters' => 'artist', 'filter_id' => 'names') + $input)['show_menu'] === 'off';
	$checks['builder_rejects_bad_options'] = true;
	foreach (array(null, 'bad', ['random' => true], ['scope' => 'future'], ['sort' => []], ['limit' => true],
		['visitor_filters' => 'artist'], ['visitor_filters' => 'date', 'filter_id' => '2nd'],
		['visitor_filters' => 'artist,date', 'filter_id' => ['a']], ['visitor_filters' => ['other'], 'filter_id' => 'stage'],
		['visitor_filters' => ['date', 'date'], 'filter_id' => 'stage'], ['visitor_filters' => null],
		['limit' => '0'], ['limit' => '-1'], ['limit' => '2.1'], ['show_menu' => 'weekly'], ['artist_order' => 'next'],
		['venue' => ''], ['artist' => []], ['artist' => ['1701,1702']], ['artist' => [1701, false]],
		['artist' => [1701, 999999]], ['tour' => [1701, 1704]], ['tour' => [[1701]]],
		['artist' => array_fill(0, 26, 1701)], ['show_menu' => 'yearly', 'menu_title' => 'invalid"]']) as $bad) {
		if (!is_wp_error(gigpress_listing_settings($bad))) $checks['builder_rejects_bad_options'] = false;
	}

	$artists = array('artist' => '1701,1702');
	$cases = array(
		'group_limit' => [['limit' => '2'], 25, 3, [17001, 17002, 17025]],
		'flat_limit' => [['limit' => '2', 'group_artists' => 'no'], 25, 2, [17001, 17002]],
		'group_reverse' => [['sort' => 'desc', 'limit' => '1'], 25, 2, [17024, 17025]],
		'alphabetical' => [['artist_order' => 'alphabetical', 'limit' => '4'], 25, 5, [17025, 17001, 17002, 17003, 17004]],
		'unlimited' => [[], 25, 25, range(17001, 17005)],
		'single' => [['artist' => 1701, 'limit' => 7, 'sort' => 'desc'], 24, 7, range(17024, 17020)],
		'combined' => [$input, 23, 2, [17025, 17024]],
		'past' => [['scope' => 'past', 'show_menu' => 'yearly'], 1, 1, [17027]],
		'today' => [['scope' => 'today', 'show_menu' => 'monthly'], 1, 1, [17001]],
		'all' => [['scope' => 'all', 'group_artists' => 'no'], 26, 26, range(17025, 17021)],
		'empty' => [['tour' => '1705', 'limit' => 4], 0, 0, []],
	);
	foreach ($cases as $name => [$options, $total, $displayed, $expected]) {
		$_GET = array('gigpress_date' => '1990-01', 'gpy' => '1990');
		$preview = gigpress_listing_preview_data($options + $artists);
		$_GET = array();
		if (is_wp_error($preview)) {
			$checks['builder_preview_' . $name] = false;
			continue;
		}
		$public = $ids(do_shortcode($preview['shortcode']));
		$checks['builder_preview_' . $name] = $preview['total'] === $total && $preview['displayed'] === $displayed
			&& count($public) === $displayed && array_column($preview['sample'], 'id') === $expected
			&& array_slice($public, 0, 5) === $expected;
		if ($name === 'group_limit') {
			$checks['builder_preview_status'] = array_column($preview['sample'], 'status') === ['', 'Sold Out', 'Cancelled']
				&& array_column($preview['sample'], 'artist') === ['Zulu', 'Zulu', 'Alpha'];
		}
	}
	$breakCount = static fn($sql) => str_contains($sql, 'COUNT(*) AS total FROM ' . GIGPRESS_SHOWS) ? 'SELECT * FROM missing_preview_table' : $sql;
	add_filter('query', $breakCount);
	try {
		$failed = gigpress_listing_preview_data($artists);
		$checks['builder_count_failure'] = is_wp_error($failed) && $failed->get_error_code() === 'preview_failed';
	} finally {
		remove_filter('query', $breakCount);
	}
	return $checks;
}
