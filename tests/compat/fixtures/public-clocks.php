<?php
function gigpress_calendar_clock_rows(): array {
	// Repeat the July 2027 fixture in the next year with the same weekdays once it has expired.
	$year = 2027;
	while ("$year-03-12" <= GIGPRESS_NOW || gmdate('w', strtotime("$year-03-14 UTC")) !== '0') $year++;
	$rows = array(
		'span' => array('show_timezone' => 'America/New_York', 'show_date' => "$year-03-13", 'show_expire' => "$year-03-14",
			'show_multi' => 1, 'show_time' => '20:00:17'),
		'vienna' => array('show_timezone' => 'Europe/Vienna', 'show_date' => "$year-07-15"),
		'london' => array('show_timezone' => 'Europe/London', 'show_date' => "$year-07-15"),
		'newyork' => array('show_timezone' => 'America/New_York', 'show_date' => "$year-07-15"),
		'midnight' => array('show_timezone' => 'America/New_York', 'show_date' => "$year-07-16", 'show_time' => '00:00:00'),
		'cancel' => array('show_timezone' => 'UTC', 'show_date' => "$year-07-17", 'show_status' => 'cancelled'),
		'dates' => array('show_timezone' => '', 'show_date' => "$year-07-19", 'show_expire' => "$year-07-20",
			'show_multi' => 1, 'show_time' => '00:00:01'),
	);
	return array($year, $rows);
}

/** Publish a dedicated artist only after the visitor and tour tests have finished counting shows. */
function gigpress_browser_clock_pages(): array {
    global $wpdb;
    $saved = get_option('gigpress_browser_clocks');
    if ($saved) return $saved;
    wp_set_current_user(get_user_by('login', 'browser-admin')->ID);
    $add = static function ($table, $values) use ($wpdb) {
        if (!$wpdb->insert($table, $values)) throw new RuntimeException('Could not insert a public clock fixture.');
        return (int) $wpdb->insert_id;
    };
    $artist = $add(GIGPRESS_ARTISTS, array('artist_name' => 'The Metronomes', 'artist_alpha' => 'metronomes'));
    $venue = $add(GIGPRESS_VENUES, array('venue_name' => 'Clock Hall', 'venue_city' => 'Brooklyn', 'venue_country' => 'US',
        'venue_timezone' => 'Asia/Tokyo'));
    // Render the actual sidebar through the WordPress Legacy Widget block.
    $instance = serialize(array('artist' => $artist, 'limit' => 20));
    $widget = array('idBase' => 'gigpress', 'instance' => array('encoded' => base64_encode($instance), 'hash' => wp_hash($instance)));
    $listing = array('listing' => array('artist' => array((string) $artist), 'group_artists' => 'no'));
    $content = array(
        'shortcode' => '[gigpress_shows artist="' . $artist . '" group_artists="no"]',
        'block' => '<!-- wp:gigpress/shows ' . wp_json_encode($listing) . ' /-->',
        'sidebar' => '<!-- wp:legacy-widget ' . wp_json_encode($widget) . ' /-->',
        'related' => 'On tour with The Metronomes.',
    );
    foreach ($content as $surface => $markup) {
        $post = wp_insert_post(array('post_type' => 'page', 'post_status' => 'publish', 'post_name' => 'clock-' . $surface,
            'post_title' => 'The Metronomes', 'post_content' => $markup), true);
        if (is_wp_error($post)) throw new RuntimeException('Could not publish public clock page.');
        $pages[$surface] = get_permalink($post);
        if ($surface === 'related') $related = $post;
    }
    [$year, $rows] = gigpress_calendar_clock_rows();
    $rows['site'] = array('show_date' => "$year-07-21", 'show_timezone' => '');
    $rows['sold'] = array('show_date' => "$year-07-22", 'show_timezone' => 'Asia/Kathmandu', 'show_status' => 'soldout');
    foreach ($rows as $name => $row) {
        $ids[$name] = $add(GIGPRESS_SHOWS, $row + array('show_publication' => 'published',
            'show_artist_id' => $artist, 'show_venue_id' => $venue, 'show_related' => $related,
            'show_time' => '20:00:00', 'show_expire' => $row['show_date'], 'show_status' => 'active', 'show_tix_url' => 'https://tickets.example/' . $name));
    }
    $data = compact('pages', 'ids', 'year');
    if (!add_option('gigpress_browser_clocks', $data)) throw new RuntimeException('Could not save clock fixture.');
    return $data;
}
