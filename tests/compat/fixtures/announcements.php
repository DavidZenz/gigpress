<?php
/** Only browser-bootstrap.php in the owned, loopback-only test stack can move this clock. */
function gigpress_browser_announcements(string $step): array {
    global $wpdb;
    $dates = array('prepare' => '2027-06-30 08:00:00', 'seed' => '2027-01-02 09:00:00', 'old' => '2027-07-01 08:00:00',
        'before' => '2027-07-02 07:59:59', 'due' => '2027-07-02 08:00:00', 'closing' => '2027-07-03 07:59:59',
        'pre-before' => '2027-07-01 07:59:59', 'gap' => '2027-07-01 12:00:00',
        'closed' => '2027-07-03 08:00:00', 'after' => '2027-07-10 12:00:00');
    // Only the disposable CLI accepts the sale tour clock, within the single test day.
    if (preg_match('/^ticket-([01][0-9]|2[0-3])([0-5][0-9])([0-5][0-9])$/D', $step, $clockParts)) {
        $dates[$step] = '2027-07-10 ' . implode(':', array_slice($clockParts, 1));
    }
    if ($step === 'revoke' || $step === 'restore') {
        $user = get_user_by('login', 'browser-admin');
        // Only the disposable CLI accepts the sale tour clock, within the single test day.
    if (preg_match('/^ticket-([01][0-9]|2[0-3])([0-5][0-9])([0-5][0-9])$/D', $step, $clockParts)) {
        $dates[$step] = '2027-07-10 ' . implode(':', array_slice($clockParts, 1));
    }
    if ($step === 'revoke') $user->add_cap('publish_posts', false);
        else $user->remove_cap('publish_posts');
        return array('can_publish' => user_can($user, 'publish_posts'));
    }
    if ($step === 'tour-resume') {
        return array('reset' => unlink('/tmp/gigpress-fixture-sale-failure'));
    }
    if (in_array($step, array('tour-sales', 'tour-edit', 'tour-later', 'tour-checks'), true)) {
        require_once __DIR__ . '/presales.php';
        return gigpress_browser_presales($step);
    }
    if (in_array($step, array('public-tickets', 'ticket-views', 'ticket-transfer'), true)) {
        require_once __DIR__ . '/public-tickets.php';
        return gigpress_browser_public_tickets($step);
    }
    if ($step === 'sales') {
        require_once __DIR__ . '/sales.php';
        return gigpress_browser_sales();
    }
    if ($step === 'cross') {
        if (GIGPRESS_REQUEST_TIME !== strtotime($dates['before'] . ' UTC')) throw new RuntimeException('Unexpected starting instant.');
        if (!file_put_contents('/tmp/gigpress-fixture-cross', 'armed', LOCK_EX)) throw new RuntimeException('Could not arm clock transition.');
        return array('armed' => true);
    }
    if ($step === 'snapshot') {
        $artist = (int) get_option('gigpress_fixture_announcement_artist');
        if (!$artist) throw new RuntimeException('Run the seed step first.');
        $rows = $wpdb->get_results($wpdb->prepare('SELECT * FROM ' . GIGPRESS_SHOWS . ' WHERE show_artist_id = %d ORDER BY show_id', $artist), ARRAY_A);
        $clock = GIGPRESS_REQUEST_TIME;
        $cron = defined('DISABLE_WP_CRON') && DISABLE_WP_CRON;
        $zone = wp_timezone_string();
        $plans = $wpdb->get_results('EXPLAIN ' . gigpress_ical_all_page_sql(2), ARRAY_A);
        if (!$rows || !$plans || $wpdb->last_error) throw new RuntimeException('Missing announcement snapshot.');
        $events = array();
        foreach ($rows as $row) {
            $id = (int) $row['show_id'];
            $raw = get_option(gigpress_calendar_state_key($id), false);
            if ($raw !== false) $events[$id] = gigpress_calendar_decode_state($raw);
        }
        $pages = is_file('/tmp/gigpress-fixture-pages') ? (int) file_get_contents('/tmp/gigpress-fixture-pages') : 0;
        return compact('clock', 'cron', 'rows', 'zone', 'plans', 'events', 'pages');
    }
    if (!isset($dates[$step])) throw new InvalidArgumentException('Unknown test clock.');
    foreach (array('/tmp/gigpress-fixture-cross', '/tmp/gigpress-fixture-pages') as $path) {
        if (is_file($path) && !unlink($path)) throw new RuntimeException('Cannot reset the test clock.');
    }
    $at = strtotime($dates[$step] . ' UTC');
    if (!file_put_contents('/tmp/gigpress-fixture-second', (string) $at, LOCK_EX)) throw new RuntimeException('Test clock unavailable.');
    if ($step !== 'seed' && $step !== 'prepare') {
        if ($step === 'old') update_option('timezone_string', 'Pacific/Auckland');
        return compact('at');
    }
    $mu = WP_CONTENT_DIR . '/mu-plugins/gigpress-fixture-clock.php';
    $source = <<<'PHP'
<?php
if (!defined('DISABLE_WP_CRON')) define('DISABLE_WP_CRON', true);
// The CLI owns the starting instant. Apache writes a separate marker on the first page.
add_filter('gigpress_current_instant', static fn() => is_file('/tmp/gigpress-fixture-pages')
    ? strtotime('2027-07-02 08:00:00 UTC') : (int) file_get_contents('/tmp/gigpress-fixture-second'));
// The test arms one zero-row update to exercise verified failure and retry.
if (PHP_SAPI !== 'cli' && is_file('/tmp/gigpress-fixture-sale-failure')) {
    add_filter('query', static function ($sql) {
        $path = '/tmp/gigpress-fixture-sale-failure';
        if (is_file($path) && defined('GIGPRESS_SHOWS') && str_starts_with($sql, 'UPDATE ' . GIGPRESS_SHOWS . ' SET ')
            && str_contains($sql, chr(96) . 'show_id' . chr(96) . ' = ' . (int) file_get_contents($path) . ' AND')) {
            return $sql . ' AND 0=1';
        }
        return $sql;
    });
}
// In just one HTTP request, advance the server clock while reading the first of several calendar pages.
if (PHP_SAPI !== 'cli' && is_file('/tmp/gigpress-fixture-cross') && !is_file('/tmp/gigpress-fixture-pages')) {
    add_filter('query', static function ($sql) {
        static $pages = 0;
        if (str_contains($sql, 's.show_announce_at') && str_contains($sql, 's.show_id ASC LIMIT 100')) {
            if (!file_put_contents('/tmp/gigpress-fixture-pages', (string) ++$pages, LOCK_EX)) {
                throw new RuntimeException('Cannot advance the test clock.');
            }
        }
        return $sql;
    });
}
PHP;
    if (!file_put_contents($mu, $source)) throw new RuntimeException('Missing disposable clock plugin.');
    wp_set_current_user(get_user_by('login', 'browser-admin')->ID);
    update_option('timezone_string', 'Europe/Vienna');
    update_option('gigpress_settings', array_replace(get_option('gigpress_settings'), array('rss_limit' => 1000, 'ical_all_past_limit' => '2',
        'time_format' => 'H:i:s', 'date_format' => 'Y-m-d', 'output_schema_json' => 'y')));
    $add = static function ($table, $values) use ($wpdb) {
        if ($wpdb->insert($table, $values) !== 1) throw new RuntimeException('Cannot create announcement fixture.');
        return (int) $wpdb->insert_id;
    };
    if ($step === 'prepare') {
        require_once __DIR__ . '/publication-tour.php';
        return gigpress_browser_publication_controls($add, $at);
    }
    $marker = 'Embargo ' . wp_generate_password(8, false);
    $artist = $add(GIGPRESS_ARTISTS, array('artist_name' => $marker, 'artist_alpha' => strtolower($marker)));
    update_option('gigpress_fixture_announcement_artist', $artist, false);
    $tour = $add(GIGPRESS_TOURS, array('tour_name' => $marker . ' tour', 'tour_staged' => 1));
    $zones = array('Europe/Vienna', 'Europe/London', 'America/New_York');
    $cities = array('Vienna', 'London', 'New York');
    $venues = array();
    foreach ($zones as $i => $zone) {
        $venues[] = $add(GIGPRESS_VENUES, array('venue_name' => $marker . ' Hall ' . $i, 'venue_city' => $cities[$i],
            'venue_country' => array('AT', 'UK', 'US')[$i], 'venue_timezone' => $zone, 'venue_staged' => 1));
    }
    $changed = $add(GIGPRESS_VENUES, array('venue_name' => $marker . ' New Hall', 'venue_city' => 'Vienna',
        'venue_country' => 'AT', 'venue_timezone' => 'Europe/London', 'venue_staged' => 1));
    $first = new DateTimeImmutable('2027-07-12', new DateTimeZone('UTC'));
    $ids = array();
    for ($i = 0; $i < 33; $i++) {
        $day = $first->modify('+' . $i . ' days')->format('Y-m-d');
        $ids[] = $add(GIGPRESS_SHOWS, array('show_artist_id' => $artist, 'show_venue_id' => $venues[$i % 3],
            'show_tour_id' => $i < 30 ? $tour : 0, 'show_date' => $day, 'show_expire' => $day, 'show_time' => '20:00:00',
            'show_timezone' => $zones[$i % 3], 'show_status' => $i === 17 ? 'soldout' : 'active',
            'show_sale_window' => $i === 3 ? wp_json_encode(array('zone' => 'Europe/Vienna',
                'start' => null, 'end' => strtotime($dates['due'] . ' UTC'))) : '',
            'show_publication' => $i === 32 ? 'published' : 'draft', 'show_notes' => 'Performance ' . ($i + 1)));
    }
    // More than one full calendar page, with equal sort keys, before the embargoed dates.
    if (!get_option('gigpress_fixture_archive')) {
        $control = $add(GIGPRESS_ARTISTS, array('artist_name' => 'Archive control', 'artist_alpha' => 'archive control'));
        $hall = $add(GIGPRESS_VENUES, array('venue_name' => 'Control Hall', 'venue_city' => 'London', 'venue_country' => 'UK'));
        for ($i = 0; $i < 105; $i++) {
            $add(GIGPRESS_SHOWS, array('show_artist_id' => $control, 'show_venue_id' => $hall, 'show_date' => '2027-07-11',
                'show_expire' => '2027-07-11', 'show_time' => '20:00:00', 'show_timezone' => 'Europe/London',
                'show_publication' => 'published', 'show_notes' => 'Control ' . $i));
        }
        update_option('gigpress_fixture_archive', $control, false);
    }
    $listing = array('listing' => array('scope' => 'all', 'artist' => array((string) $artist), 'group_artists' => 'no'));
    $pages = array();
    foreach (array('shortcode' => '[gigpress_shows scope="all" artist="' . $artist . '" group_artists="no"]',
        'block' => '<!-- wp:gigpress/shows ' . wp_json_encode($listing) . ' /-->') as $type => $content) {
        $page = wp_insert_post(array('post_type' => 'page', 'post_status' => 'publish', 'post_name' => 'announcement-' . $artist . '-' . $type,
            'post_title' => 'Announcements ' . $type, 'post_content' => $content), true);
        if (is_wp_error($page)) throw new RuntimeException('Missing public page.');
        $pages[$type] = get_permalink($page);
    }
    return compact('ids', 'artist', 'tour', 'marker', 'venues', 'changed', 'zones', 'pages', 'at');
}
