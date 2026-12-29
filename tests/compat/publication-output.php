<?php
/** Compare ordinary output before saving, during private preparation and after publication. */
function gigpress_publication_output_checks(): array {
	global $wpdb, $post, $is_excerpt, $gpo;
	$old = array($post, $is_excerpt, $gpo, $_GET, $_REQUEST);
	$checks = $created = array();
	$add = static function ($table, $key, $values) use ($wpdb, &$created) {
		if (!$wpdb->insert($table, $values)) throw new RuntimeException('Cannot create publication fixture.');
		$id = (int) $wpdb->insert_id;
		$created[] = array($table, $key, $id);
		return $id;
	};
	$postId = wp_insert_post(array('post_title' => 'Tour article', 'post_status' => 'publish'));
	$story = wp_insert_post(array('post_title' => 'Unannounced story', 'post_status' => 'draft'));
	try {
		$_GET = $_REQUEST = array();
		$post = get_post($postId);
		$is_excerpt = false;
		$gpo['output_schema_json'] = 'y';
		$gpo['relatedlink_city'] = $gpo['relatedlink_date'] = 'y';
		$band = $add(GIGPRESS_ARTISTS, 'artist_id', array('artist_name' => 'Public band', 'artist_alpha' => 'public band'));
		$venue = $add(GIGPRESS_VENUES, 'venue_id', array('venue_name' => 'Published Hall', 'venue_city' => 'Graz', 'venue_country' => 'AT'));
		$show = static function ($date, $data) use ($add, $band, $venue) {
			return $add(GIGPRESS_SHOWS, 'show_id', $data + array('show_artist_id' => $band, 'show_venue_id' => $venue,
				'show_date' => $date, 'show_expire' => $date, 'show_time' => '20:00:00', 'show_status' => 'active'));
		};
		$filters = array('artist' => array($band));
		$empty = gigpress_ical_filter_label($filters);
		$live = $show('2034-05-01', array('show_publication' => 'published', 'show_related' => $story));
		$archive = $show('2020-05-01', array('show_publication' => 'published'));
		$listing = static fn() => gigpress_shows(array('artist' => $band, 'scope' => 'upcoming', 'group_artists' => 'no',
			'show_menu' => 'monthly', 'show_menu_count' => 'yes', 'limit' => 1));
		$before = $listing();
		$checks['publication_empty_label'] = $empty === 'Public band';
		$checks['publication_linked_draft'] = str_contains($before, 'Published Hall') && !str_contains($before, esc_url(get_permalink($story)));
		$artist = $add(GIGPRESS_ARTISTS, 'artist_id', array('artist_name' => 'Secret band', 'artist_alpha' => 'secret', 'artist_staged' => 1));
		$place = $add(GIGPRESS_VENUES, 'venue_id', array('venue_name' => 'Secret Hall', 'venue_city' => 'Bern', 'venue_country' => 'CH', 'venue_staged' => 1));
		$tour = $add(GIGPRESS_TOURS, 'tour_id', array('tour_name' => 'Secret Tour', 'tour_staged' => 1));
		$private = array('show_venue_id' => $place, 'show_tour_id' => $tour, 'show_related' => $postId, 'show_status' => 'soldout');
		$draft = $show('2033-02-01', $private);
		$show('2021-01-01', $private);
		$show('2033-02-02', array('show_publication' => 'PUBLISHED') + $private);
		$alone = $show('2034-05-02', array('show_artist_id' => $artist) + $private);
		$checks['publication_limit_and_menu'] = $listing() === $before && str_contains($before, 'data-show-id="' . $live . '"');
		$checks['publication_hidden_related'] = !str_contains(gigpress_show_related(), 'Secret');
		$checks['publication_empty_upcoming'] = !gigpress_has_upcoming(array('artist' => $artist));
		$source = gigpress_listing_source(array(), 'all');
		// Older themes call the directory helpers without arguments, even for logged-in visitors.
		$directory = static function (string $kind, int $id): bool {
			$fetch = 'fetch_gigpress_' . $kind . 's';
			$contains = static fn($rows) => in_array($id, array_map('intval', array_column($rows, $kind . '_id')), true);
			$manager = get_current_user_id();
			$public = $contains($fetch());
			$workspace = $contains($fetch(false));
			try {
				wp_set_current_user(0);
				$visitor = $contains($fetch());
				$restricted = $contains($fetch(false));
			} finally {
				wp_set_current_user($manager);
			}
			return !$public && $workspace && !$visitor && !$restricted;
		};
		foreach (array('artist' => $artist, 'tour' => $tour, 'venue' => $place) as $kind => $id) {
			$request = new WP_REST_Request('POST', '/');
			$request->set_url_params(array('group' => $kind));
			$request->set_header('Content-Type', 'application/json');
			$request->set_body(wp_json_encode(array('search' => 'Secret', 'selected' => array((string) $id))));
			$names = gigpress_shows_names($request);
			$fetch = 'fetch_gigpress_' . $kind . 's';
			$checks['publication_directory_' . $kind] = $directory($kind, $id);
			$checks['publication_names_' . $kind] = is_array($names) && !$names['options'] && !$names['selected']
				&& !in_array($id, array_map('intval', array_column($fetch(true), $kind . '_id')), true);
			$checks['publication_private_' . $kind] = gigpress_selection_names(array($kind => array($id))) === null
				&& gigpress_ical_all_shortcode(array($kind => (string) $id)) === ''
				&& !isset(gigpress_visitor_options($kind, $source)[$id]);
		}
		foreach (array(0, 1) as $group) {
			ob_start();
			$result = gigpress_sidebar(array('scope' => 'all', 'group_artists' => $group ? 'yes' : 'no', 'limit' => 100));
			$html = ob_get_clean() . $result;
			$checks['publication_sidebar_' . $group] = str_contains($html, 'Published Hall') && !str_contains($html, 'Secret');
		}
		$ids = static fn($rows) => array_map('intval', array_column(is_array($rows) ? $rows : iterator_to_array($rows), 'show_id'));
		$checks['publication_calendar_direct'] = !gigpress_ical_upcoming_rows(array('show_id' => $draft), 1);
		$checks['publication_feed_limit'] = $ids(gigpress_ical_upcoming_rows(array('artist' => $band), 1)) === array($live);
		$checks['publication_history_cap'] = $ids(gigpress_ical_all_rows(1, $filters)) === array($archive, $live);
		$checks['publication_calendar_total'] = gigpress_calendar_counts($filters, true)['total'] === 2;
		$wpdb->update(GIGPRESS_SHOWS, array('show_publication' => 'published'), array('show_id' => $draft));
		$checks['publication_appears_once'] = $ids(gigpress_ical_all_rows(1, $filters)) === array($archive, $draft, $live);
		$checks['publication_visible_listing'] = preg_match_all('/<tr class="gigpress-row [^"]*" data-show-id="' . $draft . '"/', $listing()) === 1;
		$checks['publication_visible_related'] = str_contains(gigpress_show_related(), 'Secret Hall');
		$checks['publication_released_label'] = gigpress_ical_filter_label(array('tour' => array($tour))) === 'Secret Tour'
			&& gigpress_ical_filter_label(array('artist' => array($artist))) === null;
		$checks['publication_public_directories'] = in_array($band, array_map('intval', array_column(fetch_gigpress_artists(), 'artist_id')), true)
			&& !in_array($artist, array_map('intval', array_column(fetch_gigpress_artists(), 'artist_id')), true)
			&& in_array($tour, array_map('intval', array_column(fetch_gigpress_tours(), 'tour_id')), true)
			&& in_array($place, array_map('intval', array_column(fetch_gigpress_venues(), 'venue_id')), true);
		$checks['publication_unchanged_control'] = !gigpress_ical_upcoming_rows(array('show_id' => $alone), 1);
	} finally {
		foreach (array_reverse($created) as [$table, $key, $id]) {
			$wpdb->delete($table, array($key => $id));
			if ($table === GIGPRESS_SHOWS) delete_option(gigpress_calendar_state_key($id));
		}
		wp_delete_post($story, true);
		wp_delete_post($postId, true);
		[$post, $is_excerpt, $gpo, $_GET, $_REQUEST] = $old;
	}
	return $checks;
}
