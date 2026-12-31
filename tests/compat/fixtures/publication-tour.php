<?php
/** Disposable controls only. All thirty tour performances must come from the organizer's CSV. */
function gigpress_browser_publication_controls(callable $add, int $at): array {
    $artist = $add(GIGPRESS_ARTISTS, array('artist_name' => 'Transit Quartet', 'artist_alpha' => 'transit quartet'));
    update_option('gigpress_fixture_announcement_artist', $artist, false);
    $hall = static fn($name) => $add(GIGPRESS_VENUES, array('venue_name' => $name, 'venue_city' => 'Vienna',
        'venue_country' => 'AT', 'venue_timezone' => 'Europe/Vienna', 'venue_staged' => 1));
    $performance = static fn($band, $venue, $day, $state) => $add(GIGPRESS_SHOWS, array(
        'show_artist_id' => $band, 'show_venue_id' => $venue, 'show_date' => $day,
        'show_expire' => gmdate('Y-m-d', strtotime($day . ' UTC') + DAY_IN_SECONDS), 'show_multi' => 1,
        'show_time' => '20:00:00', 'show_timezone' => 'Europe/Vienna', 'show_status' => 'active',
        'show_publication' => $state));
    $public = $performance($artist, $hall('Opening Hall'), '2027-07-11', 'published');
    $cancel = $performance($artist, $hall('Withdrawn Hall'), '2027-10-12', 'draft');
    $private = $performance($artist, $hall('Private Hall'), '2027-10-14', 'draft');
    $change = $hall('Replacement Hall');

    // The global feed needs a second page. Only the two highest IDs of three tied past rows qualify.
    $archive = $add(GIGPRESS_ARTISTS, array('artist_name' => 'Archive Trio', 'artist_alpha' => 'archive trio'));
    foreach (array('First', 'Second', 'Third') as $label) {
        $performance($archive, $hall($label . ' Archive'), '2027-06-27', 'published');
    }
    $venue = $hall('Page Control');
    for ($i = 0; $i < 105; $i++) $performance($archive, $venue, '2027-07-11', 'published');

    $dir = get_stylesheet_directory() . '/gigpress-templates/';
    if (!wp_mkdir_p($dir)) throw new RuntimeException('Missing disposable theme.');
    foreach (array('shows-list' => '<tr class="gigpress-row ', 'sidebar-list' => '<li class="') as $name => $needle) {
        $source = file_get_contents(WP_PLUGIN_DIR . '/gigpress/templates/' . $name . '.php');
        $tag = str_starts_with($needle, '<tr') ? '<tr data-tour-theme="active" class="gigpress-row '
            : '<li data-sidebar-show="<?php echo (int) $showdata[\'id\']; ?>" class="';
        $copy = str_replace($needle, $tag, $source, $count);
        $file = $dir . $name . '.php';
        if ($count !== 1 || file_exists($file) || file_put_contents($file, $copy) !== strlen($copy)) {
            throw new RuntimeException('Cannot install disposable theme override.');
        }
    }
    $sidebar = <<<'PHP'
<?php
add_shortcode('fixture_sidebar', static function () {
    return gigpress_sidebar(array('artist' => get_option('gigpress_fixture_announcement_artist'),
        'scope' => 'all', 'limit' => 100, 'group_artists' => 'no'));
});
PHP;
    if (!file_put_contents(WP_CONTENT_DIR . '/mu-plugins/gigpress-fixture-sidebar.php', $sidebar)) {
        throw new RuntimeException('Cannot mount the sidebar.');
    }
    $listing = array('listing' => array('scope' => 'all', 'artist' => array((string) $artist), 'group_artists' => 'no'));
    $contents = array(
        'shortcode' => '[gigpress_shows scope="all" artist="' . $artist . '" group_artists="no" visitor_filters="tour,venue" filter_id="transit"]',
        'block' => '<!-- wp:gigpress/shows ' . wp_json_encode($listing) . ' /-->',
        'sidebar' => '[fixture_sidebar]',
    );
    $pages = array();
    foreach ($contents as $type => $content) {
        $id = wp_insert_post(array('post_type' => 'page', 'post_status' => 'publish', 'post_name' => 'transit-' . $type,
            'post_title' => 'Public dates ' . $type, 'post_content' => $content), true);
        if (is_wp_error($id)) throw new RuntimeException('Missing public page.');
        $pages[$type] = get_permalink($id);
    }
    $related = wp_insert_post(array('post_title' => 'Ticket tour', 'post_status' => 'publish',
        'post_content' => '[gigpress_related_shows]'), true);
    if (is_wp_error($related)) throw new RuntimeException('Missing related post.');
    $relatedUrl = get_permalink($related);
    return compact('related', 'relatedUrl', 'artist', 'public', 'private', 'cancel', 'change', 'pages', 'at');
}
