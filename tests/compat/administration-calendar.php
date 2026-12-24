<?php
/** Compare preview fields with independently downloaded calendars on the disposable site. */
function gigpress_administration_calendar_checks(): array {
	global $wpdb, $gpo;
	require_once __DIR__ . '/public-feeds.php';
	$checks = array();
	$original = get_option('gigpress_settings');
	$old_options = $gpo;
	$old_get = $_GET;
	$created = array();
	$insert = function ($table, $key, $fields) use ($wpdb, &$created) {
		if (!$wpdb->insert($table, $fields)) throw new RuntimeException('Calendar preview fixture failed.');
		$created[] = array($table, $key, $wpdb->insert_id);
		return (int) $wpdb->insert_id;
	};
	try {
		$artist = $insert(GIGPRESS_ARTISTS, 'artist_id', array('artist_name' => 'Alice & the Band', 'artist_alpha' => 'alice'));
		$other = $insert(GIGPRESS_ARTISTS, 'artist_id', array('artist_name' => 'Bob', 'artist_alpha' => 'bob'));
		$venue = $insert(GIGPRESS_VENUES, 'venue_id', array('venue_name' => 'Jazz Club', 'venue_city' => 'Vienna', 'venue_country' => 'AT'));
		$hall = $insert(GIGPRESS_VENUES, 'venue_id', array('venue_name' => 'Hall', 'venue_city' => 'Graz', 'venue_country' => 'AT'));
		$tour = $insert(GIGPRESS_TOURS, 'tour_id', array('tour_name' => 'Encore'));
		$empty = $insert(GIGPRESS_TOURS, 'tour_id', array('tour_name' => 'No shows'));
		$deleted = $insert(GIGPRESS_TOURS, 'tour_id', array('tour_name' => 'Removed', 'tour_status' => 'deleted'));
		$date = fn($days) => date('Y-m-d', strtotime(GIGPRESS_NOW . ' ' . $days . ' days'));
		foreach (array(
			[-6, -6, 'active', $artist, $venue, $tour],
			[-5, -5, 'cancelled', $artist, $venue, $tour],
			[-4, -4, 'soldout', $artist, $venue, $tour],
			[-3, -3, 'active', $other, $venue, $tour],
			[-2, 0, 'active', $artist, $venue, $tour],
			[1, 1, 'cancelled', $artist, $venue, $tour],
			[2, 2, 'deleted', $artist, $venue, $tour],
			[3, 3, 'active', $artist, $hall, $tour],
			[4, 4, 'active', $artist, $venue, 0],
		) as [$start, $end, $status, $act, $place, $group]) {
			$insert(GIGPRESS_SHOWS, 'show_id', array('show_artist_id' => $act, 'show_venue_id' => $place, 'show_tour_id' => $group,
				'show_date' => $date($start), 'show_time' => '19:30:00', 'show_expire' => $date($end),
				'show_status' => $status, 'show_multi' => (int) ($start !== $end)));
		}
		$filters = compact('artist', 'tour', 'venue');
		foreach (array('limited' => [2, 1], 'unlimited' => [0, 0]) as $mode => [$past_limit, $upcoming_limit]) {
			$gpo = array_replace($original, array('ical_all_past_limit' => $past_limit, 'rss_limit' => $upcoming_limit, 'ical_all_title' => 'Gigs'));
			update_option('gigpress_settings', $gpo);
			$saved = get_option('gigpress_settings');
			$urls = $previews = array();
			foreach (array('all', 'upcoming') as $scope) {
				foreach (array('site', 'artist', 'tour', 'venue', 'artist_tour', 'artist_venue', 'tour_venue', 'artist_tour_venue', 'empty') as $selection) {
					$selected = $selection === 'empty' ? array('tour' => $empty) : array_intersect_key($filters, array_flip(explode('_', $selection)));
					$key = $mode . '_' . $scope . '_' . $selection;
					$preview = gigpress_calendar_preview_data(array('scope' => $scope) + array_reverse($selected, true));
					if (is_wp_error($preview)) { $checks[$key] = false; continue; }
					$previews[$key] = $preview;
					$urls[$key] = 'http://127.0.0.1/?' . wp_parse_url($preview['url'], PHP_URL_QUERY);
					if ($scope === 'all') {
						$dom = gigpress_administration_settings_dom(do_shortcode($preview['shortcode']));
						$link = $dom->query('//a')->item(0);
						$checks['shortcode_' . $key] = $link && $link->getAttribute('href') === $preview['url'];
					} else {
						$checks['url_only_' . $key] = $preview['shortcode'] === '';
					}
				}
			}
			$multi = gigpress_calendar_preview_data(array('scope' => 'all', 'artist' => [$other, $artist, $other],
				'tour' => [$empty, $tour], 'venue' => [$venue, $hall]));
			$link = gigpress_administration_settings_dom(do_shortcode($multi['shortcode']))->query('//a')->item(0);
			$response = gigpress_public_feeds_http(array('http://127.0.0.1/?' . wp_parse_url($multi['url'], PHP_URL_QUERY)))[0];
			$parsed = gigpress_public_feeds_parse_ical($response['body']);
			$checks['calendar_multi_parity_' . $mode] = $link && $link->getAttribute('href') === $multi['url']
				&& $response['status'] === 200 && count($parsed['events']) === $multi['total']
				&& $multi['past'] === ($past_limit ?: 4) && $multi['upcoming'] === 3
				&& count($multi['sample']) === 3 && str_contains($multi['sample'][0], 'Alice & the Band')
				&& str_contains($multi['sample'][1], $past_limit ? 'Bob' : 'Alice & the Band')
				&& !$previews[$mode . '_all_empty']['sample'];
			$checks['calendar_preview_read_only_' . $mode] = $saved === get_option('gigpress_settings');
			foreach (array_chunk($urls, 4, true) as $batch) {
				foreach (gigpress_public_feeds_http($batch) as $key => $response) {
					$parsed = gigpress_public_feeds_parse_ical($response['body']);
					$preview = $previews[$key];
					$checks['calendar_count_' . $key] = $response['status'] === 200 && $parsed['valid_envelope']
						&& count($parsed['events']) === $preview['total'] && $preview['total'] === $preview['past'] + $preview['upcoming'];
				}
			}
			$full = $previews[$mode . '_all_artist_tour_venue'];
			$next = $previews[$mode . '_upcoming_artist_tour_venue'];
			$checks['calendar_counts_and_limits_' . $mode] = $full['past'] === ($past_limit ?: 3) && $full['upcoming'] === 2
				&& $full['limit'] === $past_limit && $next['past'] === 0 && $next['upcoming'] === ($upcoming_limit ?: 2)
				&& $next['limit'] === ($upcoming_limit ?: 100) && $previews[$mode . '_all_empty']['total'] === 0;
			$checks['calendar_canonical_title_and_shortcode_' . $mode] = $full['title'] === 'Gigs — Alice & the Band — Encore at Jazz Club'
				&& $full['shortcode'] === sprintf('[gigpress_ical_all artist="%d" tour="%d" venue="%d"]', $artist, $tour, $venue);
		}
		foreach (array('deleted' => ['tour' => $deleted], 'unknown' => ['artist' => 99999999],
			'nested' => ['artist' => [[$artist]]], 'mixed' => ['artist' => [$artist, 0]],
			'upcoming_list' => ['scope' => 'upcoming', 'artist' => [$artist, $other]], 'invalid' => ['venue' => '0'], 'scope' => ['scope' => 'stable']) as $reason => $bad) {
			$checks['calendar_refuses_' . $reason] = is_wp_error(gigpress_calendar_preview_data($bad + array('scope' => 'all')));
		}
		$before = get_option('gigpress_settings');
		$render = function ($input) use ($gpo) {
			$_GET = array('gp_calendar' => $input);
			return gigpress_administration_settings_dom(gigpress_administration_settings_render($gpo));
		};
		$dom = $render(array('scope' => 'all') + $filters);
		$checks['calendar_get_preserves_filter_selection'] = $dom->query('//*[@id="gp-calendar-builder"]//input[@type="checkbox" and @checked]')->length === 3
			&& $dom->query('//*[@id="gp-calendar-title"]')->item(0)->textContent === $full['title'];
		$checks['calendar_get_outputs_match_preview'] = $dom->query('//*[@id="gigpress-ical-all-url"]')->item(0)->getAttribute('value') === $full['url']
			&& $dom->query('//input[@id="gp-calendar-shortcode" and @readonly]')->item(0)->getAttribute('value') === $full['shortcode'];
		$dom = $render(array('scope' => 'upcoming') + $filters);
		$checks['calendar_get_upcoming_only'] = $dom->query('//*[@id="gigpress-ical-all-url"]')->item(0)->getAttribute('value') === $next['url']
			&& $dom->query('//*[@id="gp-calendar-shortcode" and @value="" and ancestor::*[@hidden]]')->length === 1;
		$dom = $render(array('scope' => 'all', 'tour' => $deleted));
		$checks['calendar_get_unavailable_never_widens'] = $dom->query('//*[@id="gp-calendar-outputs" and @hidden]//input[@value=""]')->length === 2;
		$checks['calendar_get_is_read_only'] = $before === get_option('gigpress_settings');
	} finally {
		$_GET = $old_get;
		$gpo = $old_options;
		update_option('gigpress_settings', $original);
		foreach (array_reverse($created) as [$table, $key, $id]) $wpdb->delete($table, array($key => $id));
	}
	return $checks;
}
