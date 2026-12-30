<?php
/** Check the real saved row using the disposable site's clock at the inclusive start. */
function gigpress_browser_sales(): array {
    global $wpdb;
    require_once WP_PLUGIN_DIR . '/gigpress/admin/handlers.php';
    require_once WP_PLUGIN_DIR . '/gigpress/admin/csv-export.php';
    $artist = (int) get_option('gigpress_fixture_announcement_artist');
    $show = $wpdb->get_row($wpdb->prepare('SELECT * FROM ' . GIGPRESS_SHOWS
        . " WHERE show_artist_id = %d AND show_publication = 'published'", $artist), ARRAY_A);
    $id = (int) $show['show_id'];
    $sale = gigpress_sale_decode($show['show_sale_window']);
    $at = GIGPRESS_REQUEST_TIME;
    $check = static function ($condition, $case) {
        if (!$condition) throw new RuntimeException('Ticket window failed ' . $case);
    };
    $check($sale && $at === $sale['start'] && gigpress_sale_state((object) $show) === 'open', 'real clock');
    foreach (array(false, true) as $zones) {
        $csv = gigpress_csv_export_selection(array('artist_id' => $artist), true, $zones);
        $check(!$csv['error'] && $csv['count'] === 1 && $csv['rows'][0]['Ticket URL'] === ''
            && $csv['rows'][0]['Ticket phone'] === '' && isset($csv['rows'][0]['Show timezone']) === $zones, 'transfer');
    }
    foreach (array('soldout', 'cancelled', 'deleted') as $status) {
        $row = (object) (array('show_status' => $status) + $show);
        $filtered = gigpress_sale_public_row($row);
        $check($filtered->show_tix_url === '' && $filtered->show_tix_phone === '' && $row->show_tix_url !== '', $status);
    }
    foreach (array(array('show_expire' => '2027-06-30'), array('show_publication' => 'draft'),
        array('show_sale_window' => '{'), array('show_sale_window' => 'null'),
        array('show_publication' => 'scheduled', 'show_announcement' => str_repeat('a', 32), 'show_announce_at' => $at + 1)) as $patch) {
        $check(gigpress_sale_state((object) ($patch + $show)) === 'unavailable', 'ineligible');
    }
    $window = static fn($changes) => (object) (array('show_sale_window' => wp_json_encode($changes + $sale)) + $show);
    $check(gigpress_sale_state($window(array('end' => null)), $sale['end']) === 'open', 'open only');
    $check(gigpress_sale_state($window(array('start' => null)), $at - 1) === 'open', 'close only');
    $check(gigpress_sale_state($window(array('start' => null, 'end' => null))) === 'unavailable', 'no instants');
    $check(gigpress_sale_state($window(array('end' => $at))) === 'unavailable', 'empty interval');
    $check(gigpress_sale_state((object) (array('show_sale_window' => '') + $show)) === 'legacy', 'legacy');
    $errors = array();
    $clock = gigpress_sale_clock(array('gp_sale_start' => '2027-07-02T04:00'), $show, null, $errors);
    $default = gigpress_sale_decode($clock['value']);
    $check(!$errors && $default['zone'] === 'America/New_York' && $default['start'] === $at, 'performance zone');
    $fixed = gigpress_sale_clock(array('gp_sale_start' => '2027-07-02T13:30', 'gp_sale_zone' => '+05:30'), $show, null, $errors);
    $check(!$errors && gigpress_sale_decode($fixed['value'])['start'] === $at, 'fixed zone');
    $check(gigpress_sale_conflict($sale, $show, $sale['end']) !== '', 'announcement after closing');
    $check(gigpress_sale_conflict($sale, $show, $at + 1) !== '', 'announcement after opening');
    $data = gigpress_bulk_snapshot(array($id), array());
    $move = gigpress_move_proposal($id, -50, $data);
    $check(str_contains($move['sale_message'], 'after the last performance day'), 'move warning');
    $check(gigpress_sale_conflict($sale, $show) === '', 'no conflict');
    $check(is_wp_error(gigpress_entry_publication(array('gp_publication' => 'update'), $show)), 'anonymous update');
    wp_set_current_user(get_user_by('login', 'browser-admin')->ID);
    $ticket = gigpress_entry_ticket($show);
    $check($ticket !== '' && !gigpress_entry_ticket_valid($ticket, array('show_sale_window' => '') + $show), 'changed schedule');
    $copy = gigpress_entry_ticket(null, '', true, true);
    $check($copy !== '' && !gigpress_entry_ticket_valid($copy, null, true, false), 'missing copy choice');
    return array('passed' => true);
}
