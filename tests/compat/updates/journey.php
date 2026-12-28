<?php
/** Disposable upgrade site only. Set up relationships, then inspect independent database and calendar state. */
if (PHP_SAPI !== 'cli' || !defined('ABSPATH') || !is_readable('/releases/transition.json')) exit(1);

$artist_name = 'Meridian Trio';
if ($task === 'journey-prepare') {
	$add = static function ($table, $values) use ($wpdb) {
		if (!$wpdb->insert($table, $values)) throw new RuntimeException('Cannot add tour fixture data');
		return (int) $wpdb->insert_id;
	};
	$artist = $add(GIGPRESS_ARTISTS, array('artist_name' => $artist_name, 'artist_alpha' => 'meridian trio'));
	$tour = $add(GIGPRESS_TOURS, array('tour_name' => 'Meridian 12', 'tour_status' => 'active'));
	$venues = array();
	foreach (array('US','AT','AT','UK','US','US','NZ','NP','UK','NP','UK','US') as $index => $country) {
		$city = array('New York','Vienna','Vienna','London','New York','New York','Auckland',
			'Kathmandu','London','Kathmandu','London','New York')[$index];
		$venues[] = $add(GIGPRESS_VENUES, array('venue_name' => sprintf('Room %02d', $index + 1),
			'venue_city' => $city, 'venue_country' => $country));
	}
	$settings = get_option('gigpress_settings');
	update_option('gigpress_settings', array_replace($settings, array('date_format' => 'Y-m-d', 'time_format' => 'H:i:s',
		'output_schema_json' => 'y')));
	$attrs = array('scope' => 'all', 'artist' => array((string) $artist), 'group_artists' => 'no');
	$pages = array();
	foreach (array('shortcode' => '[gigpress_shows scope="all" group_artists="no" artist="' . $artist . '"]',
		'block' => '<!-- wp:gigpress/shows ' . wp_json_encode(array('listing' => $attrs)) . ' /-->') as $key => $content) {
		$id = wp_insert_post(wp_slash(array('post_type' => 'page', 'post_status' => 'publish',
			'post_title' => 'Meridian ' . $key, 'post_content' => $content)), true);
		if (is_wp_error($id)) throw new RuntimeException('Could not publish schedule');
		$pages[$key] = get_permalink($id);
	}
	echo wp_json_encode(compact('artist', 'tour', 'venues', 'pages') + array('version' => GIGPRESS_VERSION));
} elseif ($task === 'journey-verify') {
	gigpress_check_upgrade_files();
	if (wp_timezone_string() !== '+05:45' || !is_plugin_active($plugin)) throw new RuntimeException('Changed site clock or activation');
	echo GIGPRESS_VERSION;
} else {
	$rows = $wpdb->get_results($wpdb->prepare("SELECT s.*, a.artist_name, v.venue_name, t.tour_name FROM " . GIGPRESS_SHOWS .
		" s JOIN " . GIGPRESS_ARTISTS . " a ON a.artist_id=s.show_artist_id JOIN " . GIGPRESS_VENUES .
		" v ON v.venue_id=s.show_venue_id LEFT JOIN " . GIGPRESS_TOURS .
		" t ON t.tour_id=s.show_tour_id WHERE a.artist_name=%s ORDER BY v.venue_name, s.show_id", $artist_name));
	$data = array();
	foreach ($rows as $show) {
		$row = array('id' => (int) $show->show_id, 'artist' => (int) $show->show_artist_id,
			'venue' => (int) $show->show_venue_id, 'tour' => (int) $show->show_tour_id,
			'room' => $show->venue_name, 'title' => $show->tour_name, 'date' => $show->show_date,
			'last' => $show->show_expire, 'clock' => $show->show_time, 'zone' => $show->show_timezone ?? '',
			'status' => $show->show_status, 'notes' => $show->show_notes);
		if ($task === 'journey-rows') {
			$record = gigpress_calendar_decode_state(get_option(gigpress_calendar_state_key($row['id'])));
			$row['uids'] = array_intersect_key($record, array_flip(array('regular_uid','all_uid','stable_uid')));
		}
		$data[] = $row;
	}
	echo wp_json_encode($data);
}
