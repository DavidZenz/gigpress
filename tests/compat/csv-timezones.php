<?php
/** Both CSV paths on a Vienna site with a matching venue that defaults to Tokyo. */
function gigpress_check_csv_zones(array $base): array {
    global $admin, $wpdb;
    $site = get_option('timezone_string');
    $owner = get_current_user_id();
    $previous = array($_POST, $_SERVER['REQUEST_METHOD'] ?? 'GET');
    $checks = array();
    $legacy = array_replace($base, array('Artist' => 'Zone CSV Band', 'Venue' => 'Zone CSV Hall', 'Venue phone' => '', 'Date' => '2027-07-14',
        'Time' => '20:00:17', 'End date' => '2027-07-15'));
    $ny = $legacy + array('Show timezone' => 'America/New_York');
    $another = array_replace($ny, array('Show timezone' => 'site', 'Date' => '2027-07-15', 'End date' => '', 'Time' => '00:00:00'));
    $untimed = array_replace($ny, array('Date' => '2027-07-16', 'End date' => '2027-07-17', 'Show timezone' => 'UTC', 'Time' => ''));
    $confirm = static function ($preview, $selected) {
        $_POST = array('gpaction' => 'import-confirm', 'review_token' => $preview['token'], '_wpnonce' => wp_create_nonce('gigpress-csv-confirm'),
            'selection_page' => '1', 'selection_end' => '1', 'selected' => $selected, 'show_timezone' => 'Asia/Seoul');
        return gigpress_csv_confirm_preview();
    };
    try {
        wp_set_current_user($admin->ID);
        $_SERVER['REQUEST_METHOD'] = 'POST';
        update_option('timezone_string', 'Europe/Vienna');
        $headers = array_merge(gigpress_csv_columns(), array('Show timezone'));
        $checks['csv_zone_header'] = gigpress_csv_validate_headers($headers)['valid'] && !gigpress_csv_validate_headers(array_merge($headers, array('Extra')))['valid']
            && !gigpress_csv_validate_headers(array_merge(array('Show timezone'), gigpress_csv_columns()))['valid'];
        if (!$checks['csv_zone_header']) return $checks;
        $wpdb->insert(GIGPRESS_VENUES, array('venue_name' => $legacy['Venue'], 'venue_city' => 'Vienna', 'venue_country' => 'AT', 'venue_timezone' => 'Asia/Tokyo'));
        $venue = $wpdb->insert_id;
        $venueRecord = static fn() => $wpdb->get_row($wpdb->prepare('SELECT * FROM ' . GIGPRESS_VENUES . ' WHERE venue_id = %d', $venue), ARRAY_A);
        $before = $venueRecord();
        $encoded = gigpress_csv_export_encode(array($ny, $another, $untimed), true);
        $decoded = gigpress_csv_decode($encoded);
        $checks['csv_zone_encode_exact'] = $decoded['headers'] === $headers && $decoded['records'] === array($ny, $another, $untimed)
            && !str_contains(gigpress_csv_export_encode(array($ny)), 'Show timezone');
        $bad = gigpress_csv_decode(str_replace(',"America/New_York"', '', $encoded));
        $checks['csv_zone_width'] = $bad['records'][0]['group'] === 'rejected' && str_contains($bad['records'][0]['next_step'], '24');
        $checks['csv_zone_identifiers'] = true;
        foreach (array('', 'SITE', ' site', 'venue', '+02:00', 'EST', 'America/new_york', 'Europe/Vienna ', array('UTC')) as $value) {
            $problem = gigpress_csv_validate_record(array_replace($ny, array('Show timezone' => $value)), 5, false);
            $checks['csv_zone_identifiers'] = $checks['csv_zone_identifiers'] && $problem['group'] === 'rejected' && $problem['field'] === 'Show timezone';
        }
        $good = array_replace($ny, array('Date' => '2027-03-28', 'Time' => '02:30:27', 'End date' => ''));
        $gap = array_replace($good, array('Date' => '2027-03-14'));
        $fold = array_replace($good, array('Date' => '2027-11-06', 'End date' => '2027-11-07', 'Time' => '01:30:00'));
        $sameSlot = array_replace($ny, array('Show timezone' => 'UTC'));
        $old = array_replace($legacy, array('Date' => '2027-07-18', 'End date' => ''));
        $snapshot = gigpress_csv_import_snapshot();
        $preview = gigpress_csv_create_preview(array($ny, $another, $untimed, $ny, $sameSlot, $gap, $fold, $good, $old), false, 'published');
        $html = gigpress_csv_render_preview($preview);
        $checks['csv_zone_preview'] = array_column($preview['items'], 'group') === array('ready','ready','ready','duplicate','conflict','rejected','rejected','ready','ready')
            && $snapshot === gigpress_csv_import_snapshot() && str_contains($html, 'WordPress site time (Europe/Vienna)')
            && str_contains($html, '2027-07-16 00:00:17 UTC') && str_contains($html, 'occurs twice on 2027-11-07')
            && str_contains($html, 'does not exist on 2027-03-14') && $preview['items'][4]['earlier_row'] === 2;
        if (!$checks['csv_zone_preview']) return $checks;
        $result = $confirm($preview, array('2','3','4','10'));
        $read = static fn() => $wpdb->get_results($wpdb->prepare('SELECT show_date, show_expire, show_time, show_timezone FROM ' . GIGPRESS_SHOWS
            . ' WHERE show_venue_id = %d ORDER BY show_date', $venue), ARRAY_N);
        $checks['csv_zone_save_selected'] = $result['counts']['imported'] === 4 && $result['review_skipped'] === 4 && $result['unselected'] === 1
            && $read() === array(array('2027-07-14','2027-07-15','20:00:17','America/New_York'), array('2027-07-15','2027-07-15','00:00:00',''),
                array('2027-07-16','2027-07-17','00:00:01','UTC'), array('2027-07-18','2027-07-18','20:00:17',''));
        if (!$checks['csv_zone_save_selected']) return $checks;
        $correction = gigpress_csv_report_for_user($result['report_token']);
        $checks['csv_zone_report'] = array_keys($correction) === array(5,6,7,8) && $correction[6][2] === 'Show timezone';
        $retry = gigpress_csv_create_preview(array($ny, $legacy, $sameSlot, $another), false);
        $checks['csv_zone_conflict_existing'] = array_column($retry['items'], 'group') === array('duplicate','conflict','conflict','duplicate')
            && $retry['token'] === '' && str_contains(gigpress_csv_render_preview($retry), 'Saved show');
        $later = array_replace($another, array('Date' => '2027-07-20'));
        $preview = gigpress_csv_create_preview(array($later, $good), false, 'published');
        update_option('timezone_string', 'Europe/London');
        $result = $confirm($preview, array('2','3'));
        $checks['csv_zone_site_changed'] = ($result['counts']['conflict'] ?? 0) === 1 && $result['counts']['imported'] === 1 && count($read()) === 5;
        $preview = gigpress_csv_create_preview(array($later), false);
        $concurrent = gigpress_csv_import_records(array(array_replace($later, array('Show timezone' => 'Europe/London'))), false, 'published');
        $result = $confirm($preview, array('2'));
        $checks['csv_zone_late_conflict'] = $concurrent['counts']['imported'] === 1 && $result['counts']['conflict'] === 1 && count($read()) === 6;
        $checks += gigpress_check_csv_mapped_zone($read);
        $checks['csv_zone_venue_unchanged'] = $before === $venueRecord();
        $checks += gigpress_check_csv_zone_export($concurrent['records']['imported'][0]['artist_id']);
        return $checks;
    } finally {
        list($_POST, $_SERVER['REQUEST_METHOD']) = $previous;
        update_option('timezone_string', $site);
        wp_set_current_user($owner);
    }
}

function gigpress_check_csv_mapped_zone(callable $read): array {
    $text = "Show date;Artist;Venue;City;Country;Show time;Show timezone\n"
        . "22.07.2027;Zone CSV Band;Zone CSV Hall;Vienna;AT;22:00;Asia/Kathmandu\n"
        . "23.07.2027;Zone CSV Band;Zone CSV Hall;Vienna;AT;22:00;No/Zone\n";
    $map = gigpress_csv_start_mapping($text, false, 'published');
    $request = static function ($page, $action, $extra) {
        $_POST = array('gpaction' => $action, 'review_token' => $page['token'], '_wpnonce' => wp_create_nonce('gigpress-csv-confirm')) + $extra;
        return gigpress_csv_confirm_preview();
    };
    $review = $request($map, 'import-map', array('mapping' => $map['custom']['map'], 'date_format' => 'DD.MM.YYYY'));
    ob_start(); gigpress_csv_render_custom($review); $html = ob_get_clean();
    $checks['csv_zone_mapped'] = $map['custom']['map'][6] === 'Show timezone' && $review['accepted_count'] === 1
        && $review['custom']['issues'][3]['field'] === 'Show timezone' && str_contains($html, '2027-07-22 16:15:00 UTC');
    $result = $request($review, 'import-confirm', array('selection_page' => '1', 'selection_end' => '1', 'selected' => array('2')));
    $rows = $read();
    $checks['csv_zone_mapped_exact'] = $result['counts']['imported'] === 1 && count($rows) === 7
        && end($rows) === array('2027-07-22','2027-07-22','22:00:00','Asia/Kathmandu');
    return $checks;
}

function gigpress_check_csv_zone_export(int $artist): array {
    $state = gigpress_csv_export_state(array('artist_id' => $artist));
    $preview = gigpress_csv_export_selection($state, false);
    $classic = gigpress_csv_export_selection($state);
    $zones = gigpress_csv_export_selection($state, true, true);
    $checks['csv_zone_loss_count'] = $preview['count'] === 7 && $preview['zoned'] === 5 && $preview['rows'] === array()
        && $classic['zoned'] === 5 && $zones['zoned'] === 5 && array_keys($classic['rows'][0]) === gigpress_csv_columns();
    $_POST = array('_wpnonce' => wp_create_nonce('gigpress-action'));
    ob_start(); gigpress_csv_emit_download($classic); $refused = ob_get_clean();
    $checks['csv_zone_prevent_loss'] = $refused === '' && str_contains(gigpress_csv_export_warning($preview), '5');
    ob_start(); gigpress_csv_emit_download($zones); $download = ob_get_clean();
    $records = gigpress_csv_decode($download)['records'] ?? array();
    $checks['csv_zone_exported'] = array_column($records, 'Show timezone') === array('Asia/Kathmandu','Europe/London','site','UTC','site','America/New_York','America/New_York')
        && $records[3]['Time'] === '' && $records[4]['Time'] === '00:00:00';
    $_POST['confirm_loss'] = gigpress_csv_loss_token($preview);
    ob_start(); gigpress_csv_emit_download($classic); $download = ob_get_clean();
    $checks['csv_zone_acknowledged_legacy'] = $download !== '' && $download === gigpress_csv_export_encode($zones['rows'])
        && gigpress_csv_decode($download)['headers'] === gigpress_csv_columns();
    $other = $classic;
    $other['zoned']++;
    $checks['csv_zone_stale_warning'] = !gigpress_csv_download_allowed($other);
    return $checks;
}
