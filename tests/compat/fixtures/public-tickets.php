<?php
/** Disposable browser fixture only. No public controls for sale or publication time. */
function gigpress_browser_public_tickets(string $step): array {
    global $wpdb, $post;
    if ($step === 'public-tickets') {
        require_once __DIR__ . '/presales.php';
        $data = gigpress_browser_presales('tour-sales');
        $post = wp_insert_post(array('post_title' => 'Ticket views', 'post_status' => 'publish'));
        update_option('gigpress_ticket_test_post', $post, false);
        foreach (array(28 => 'active', 29 => 'soldout', 30 => 'cancelled', 31 => 'active', 32 => 'active') as $i => $status) {
            $fields = array('show_related' => $post, 'show_price' => '42 EUR', 'show_publication' => 'published', 'show_status' => $status);
            if ($i === 28) $fields += array('show_sale_window' => '', 'show_presale_url' => '');
            if (!$wpdb->update(GIGPRESS_SHOWS, $fields, array('show_id' => $data['ids'][$i]))) throw new RuntimeException('Ticket seed');
        }
        $open = (object) array('show_sale_window' => wp_json_encode(array('zone' => 'UTC', 'start' => 1, 'end' => null)),
            'show_expire' => '2027-10-31', 'show_publication' => 'published', 'show_status' => 'active');
        foreach (array('' => '2027-11-01 11:00 UTC', 'Europe/Vienna' => '2027-10-31 23:00 UTC') as $zone => $date) {
            $open->show_timezone = $zone;
            $expiry = strtotime($date);
            if (gigpress_sale_stage($open)['refresh'] !== $expiry || gigpress_sale_state($open, $expiry - 1) !== 'open'
                || gigpress_sale_state($open, $expiry) !== 'unavailable') throw new RuntimeException('Last performance day rollover');
        }
        return $data;
    }
    $artist = (int) get_option('gigpress_fixture_announcement_artist');
    if ($step === 'ticket-transfer') return gigpress_browser_transfer($artist);
    $post = get_post(get_option('gigpress_ticket_test_post'));
    $args = array('artist' => (string) $artist, 'scope' => 'all', 'group_artists' => 'no', 'limit' => 10);
    $sidebar = gigpress_sidebar($args);
    $related = gigpress_show_related();
    // Exercise the real supported override scope including every raw row available there.
    $directory = get_stylesheet_directory() . '/gigpress-templates';
    $path = $directory . '/shows-list.php';
    if (!wp_mkdir_p($directory) || file_exists($path)) throw new RuntimeException('Expected an unused override');
    $template = <<<'PHP'
<?php
echo '<!-- ticket-fixture -->', $showdata['ticket_link'], esc_html(wp_json_encode(array($shows, $show, $showdata['plain']), JSON_UNESCAPED_SLASHES));
PHP;
    if (!file_put_contents($path, $template)) throw new RuntimeException('Cannot write test override');
    try { $override = gigpress_shows($args); }
    finally { unlink($path); }
    return compact('sidebar', 'related', 'override');
}

function gigpress_browser_transfer(int $artist): array {
    global $wpdb;
    require_once WP_PLUGIN_DIR . '/gigpress/admin/handlers.php';
    require_once WP_PLUGIN_DIR . '/gigpress/admin/csv.php';
    require_once WP_PLUGIN_DIR . '/gigpress/admin/csv-export.php';
    wp_set_current_user(get_user_by('login', 'browser-admin')->ID);
    $filter = array('artist_id' => $artist);
    $counts = gigpress_csv_export_selection($filter, false);
    if ($counts['count'] !== 5 || $counts['restricted'] !== 4) throw new RuntimeException('Incorrect export omissions');
    $result = array();
    foreach (array('classic', 'zones', 'profile') as $layout) {
        $zones = $layout !== 'classic';
        $selection = gigpress_csv_export_selection($filter, true, $zones);
        $csv = gigpress_csv_export_encode($selection['rows'], $zones);
        $decoded = gigpress_csv_decode($csv);
        if ($decoded['error'] || count($decoded['headers']) !== ($zones ? 24 : 23)) throw new RuntimeException('CSV layout');
        $records = $decoded['records'];
        if ($layout === 'profile') {
            $headers = $decoded['headers'];
            $settings = array('map' => $headers, 'format' => 'YYYY-MM-DD', 'separator' => 'comma',
                'layout' => gigpress_csv_profile_layout($headers));
            $saved = gigpress_csv_profile_change('profile-save', '', 'Tickets ' . wp_generate_uuid4(), $settings);
            $_POST['profile_id'] = $saved['id'];
            $start = gigpress_csv_start_mapping($csv, false);
            $review = get_user_meta(get_current_user_id(), gigpress_csv_preview_key(), true);
            $applied = gigpress_csv_apply_profile($review, $start['token'])['custom'];
            if (isset($applied['changed']) || $applied['profile'] !== $saved['id']) throw new RuntimeException('Profile layout');
            $records = array();
            foreach (gigpress_csv_source($csv, $applied['separator'])['rows'] as $i => $cells) {
                $records[] = gigpress_csv_map_record($cells, $applied['map'], $applied['format'], $i + 2);
            }
            gigpress_csv_discard_preview(get_current_user_id());
            gigpress_csv_profile_change('profile-delete', $saved['id'], '');
        }
        // Give each round trip a distinct artist so it writes new shows on the same disposable site.
        $name = 'Transfer ' . $layout . ' ' . wp_generate_password(8, false);
        foreach ($records as $i => $row) $records[$i]['Artist'] = $name;
        $import = gigpress_csv_import_records($records, false, 'published');
        if ($import['counts']['imported'] !== 5) throw new RuntimeException(wp_json_encode($import['records']));
        $stored = $wpdb->get_results($wpdb->prepare('SELECT s.* FROM ' . GIGPRESS_SHOWS . ' s JOIN ' . GIGPRESS_ARTISTS
            . ' a ON s.show_artist_id=a.artist_id WHERE a.artist_name=%s ORDER BY s.show_date ASC', $name));
        $control = array_pop($records);
        if (count($stored) !== 5 || !$control['Ticket URL'] || !$control['Ticket phone']
            || $stored[0]->show_tix_url !== $control['Ticket URL'] || $stored[0]->show_tix_phone !== $control['Ticket phone']) {
            throw new RuntimeException('Lost unrestricted ticket details');
        }
        foreach (array_slice($stored, 1) as $row) {
            if ($row->show_tix_url || $row->show_tix_phone || $row->show_presale_url) throw new RuntimeException('Exposed restricted destination');
        }
        $result[$layout] = count($stored);
    }
    return $result;
}
