<?php
/** Disposable WordPress only. The PHP bootstrap exposes no public clock control. */
function gigpress_browser_presales(string $step): array {
    global $wpdb;
    if ($step === 'tour-sales') {
        $data = gigpress_browser_announcements('seed');
        foreach ($data['ids'] as $index => $id) {
            $sale = array('zone' => 'Europe/Vienna', 'start' => strtotime('2027-07-02 08:00 UTC'),
                'end' => strtotime('2027-07-03 08:00 UTC'), 'pre' => strtotime('2027-07-01 08:00 UTC'),
                'until' => $index === 32 ? strtotime('2027-07-01 12:00 UTC') : null);
            if ($wpdb->update(GIGPRESS_SHOWS, array(
                'show_sale_window' => wp_json_encode($sale, JSON_UNESCAPED_SLASHES),
                'show_presale_url' => 'https://tickets.example.org/early-' . $id,
                'show_tix_url' => 'https://tickets.example.org/regular-' . $id,
                'show_tix_phone' => '787650' . $id,
                'show_publication' => $index >= 31 ? 'published' : 'draft',
            ), array('show_id' => $id)) !== 1) throw new RuntimeException('Cannot seed tickets.');
        }
        return $data;
    }
    $rows = gigpress_browser_announcements('snapshot')['rows'];
    if ($step === 'tour-checks') {
        require_once WP_PLUGIN_DIR . '/gigpress/admin/handlers.php';
        require_once WP_PLUGIN_DIR . '/gigpress/admin/csv-export.php';
        $show = $rows[32];
        $id = (int) $show['show_id'];
        $data = gigpress_bulk_snapshot(array($id), array());
        $project = static fn($intent) => gigpress_bulk_sale_proposal($show, array('tickets' =>
            $intent + array('zone' => 'Europe/Vienna', 'fold' => 'ask')), $data);
        $check = static function ($ok, $name) {
            if (!$ok) throw new RuntimeException('Presale check failed ' . $name);
        };
        $check(gigpress_sale_state((object) $show) === 'presale', 'fixture clock');
        $public = gigpress_sale_public_row((object) $show);
        $check($public->show_tix_url === $show['show_presale_url'] && $public->show_tix_phone === ''
            && !str_contains(wp_json_encode($public), $show['show_tix_url']), 'raw row');
        foreach (array(false, true) as $withZones) {
            $csv = gigpress_csv_export_selection(array('artist_id' => $show['show_artist_id']), true, $withZones);
            $check($csv['count'] === 2 && !str_contains(wp_json_encode($csv['rows']), 'tickets.example.org')
                && !str_contains(wp_json_encode($csv['rows']), '787650'), 'CSV contacts');
        }
        $check(is_wp_error($project(array('pre' => '2027-03-28T02:30'))), 'missing minute');
        $repeat = array('pre' => '2027-10-31T02:30', 'until' => '', 'start' => '2027-11-02T10:00', 'end' => '');
        $check(is_wp_error($project($repeat)), 'ambiguous minute');
        foreach (array('first' => '00:30', 'last' => '01:30') as $fold => $time) {
            $result = $project(array('fold' => $fold) + $repeat);
            $check(!is_wp_error($result) && gigpress_sale_decode($result['show_sale_window'])['pre']
                === strtotime('2027-10-31 ' . $time . ' UTC'), $fold);
        }
        $check(is_wp_error($project(array('url' => 'https://user:pass@example.org/'))), 'credentials');
        $check(is_wp_error($project(array('start' => ''))), 'missing handoff');
        $check(is_wp_error($project(array('url' => ''))), 'missing destination');
        $removed = $project(array('pre' => '', 'until' => '', 'url' => ''));
        $check($removed['show_presale_url'] === '' && !isset(gigpress_sale_decode($removed['show_sale_window'])['pre']),
            'explicit removal');
        return array('passed' => true);
    }
    $id = $rows[$step === 'tour-edit' ? 1 : 0]['show_id'];
    if ($wpdb->update(GIGPRESS_SHOWS, array('show_notes' => 'Changed separately'), array('show_id' => $id)) !== 1) {
        throw new RuntimeException('Missing later edit.');
    }
    if ($step === 'tour-edit') {
        $new = $rows[0];
        unset($new['show_id']);
        $new['show_date'] = $new['show_expire'] = '2027-09-10';
        if ($wpdb->insert(GIGPRESS_SHOWS, $new) !== 1
            || !file_put_contents('/tmp/gigpress-fixture-sale-failure', $rows[2]['show_id'], LOCK_EX)) {
            throw new RuntimeException('Missing retry case.');
        }
    }
    return array('changed' => $id);
}
