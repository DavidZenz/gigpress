<?php
/** Exercise the real Shows selection, private commands and resulting database rows. */
function gigpress_move_test_seed(array $slots): array {
    global $wpdb;
    $fixture = gigpress_administration_list_seed(count($slots));
    foreach ($slots as $i => $slot) {
        [$date, $time, $last, $status] = $slot + array(1 => '19:30:00', 2 => $slot[0], 3 => 'active');
        $wpdb->update(GIGPRESS_SHOWS, array('show_date' => $date, 'show_expire' => $last, 'show_time' => $time,
            'show_status' => $status), array('show_id' => $fixture['ids'][$i]));
    }
    $fixture['state'] = gigpress_list_state(array_replace($fixture['state'], array('sort' => 'asc')));
    return $fixture;
}

function gigpress_move_test_post($page, $command, $extra = array()) {
    $token = $page['record']['token'];
    return $extra + array('gp_move' => $token, 'gp_complete' => '1',
        'gp_command' => array($command => wp_create_nonce(gigpress_bulk_action($command, $token, 'move'))));
}

function gigpress_move_test_send($page, $command, $extra = array()) {
    return gigpress_bulk_submit(gigpress_move_test_post($page, $command, $extra));
}

function gigpress_move_test_review($fixture, $days = 1, $ids = null) {
    $draft = gigpress_bulk_test_list($fixture['state'], $ids ?? $fixture['ids'], 'move');
    return gigpress_move_test_send($draft, 'review', array('gp_days' => (string) abs($days),
        'gp_direction' => $days < 0 ? 'earlier' : 'later'));
}

function gigpress_move_test_html($page) {
    ob_start();
    gigpress_move_screen($page);
    return ob_get_clean();
}

function gigpress_move_preview_checks() {
    global $wpdb;
    $checks = array();
    $previous = get_option('timezone_string');
    update_option('timezone_string', 'Europe/Vienna');
    try {
        $fixture = gigpress_administration_list_seed(13);
        $ids = $fixture['ids'];
        $state = gigpress_list_state(array_replace($fixture['state'], array('sort' => 'asc')));
        $second = gigpress_bulk_test_list($state, array($ids[1]), 'page-2')['state'];
        $selected = array($ids[1], $ids[12]);
        $draft = gigpress_bulk_test_list($second, array($ids[12]), 'move');
        $checks['move_checked_pages'] = is_array($draft) && $draft['record']['ids'] === $selected
            && $draft['record']['channel'] === 'move' && is_wp_error(gigpress_bulk_test_list($state, array(), 'move'));
        if (!$checks['move_checked_pages']) return $checks;
        $checks['move_native_entry'] = str_contains(gigpress_move_test_html($draft), 'Reschedule selected shows');
        $before = gigpress_bulk_test_snapshot();
        $bad = true;
        foreach (array('0', '-1', '+2', '1.5', '12e2', ' 4', '', '12345678', array('1')) as $value) {
            $failed = gigpress_move_test_send($draft, 'review', array('gp_days' => $value, 'gp_direction' => 'earlier'));
            $bad = $bad && is_wp_error($failed['error'] ?? null) && $failed['record'] === $draft['record'];
        }
        $checks['move_strict_offset'] = $bad && isset(gigpress_move_test_send($draft, 'review',
            array('gp_days' => '2', 'gp_direction' => 'up'))['error']);
        $review = gigpress_move_test_send($draft, 'review', array('gp_direction' => 'earlier', 'gp_days' => '2'));
        $html = gigpress_move_test_html($review);
        $checks['move_duplicate_proposals'] = array_column($review['record']['rows'], 'reason') === array('duplicate', 'duplicate')
            && !str_contains($html, 'gp_command[confirm]') && str_contains($html, '2032-05-04')
            && str_contains($html, 'Time not specified') && str_contains($html, 'List &lt;Band&gt;');
        $checks['move_scoped_review'] = !gigpress_bulk_read($review['record']['token'])
            && !gigpress_bulk_read($review['record']['token'], false, 'dates') && $review['record']['expires'] <= time() + 900
            && is_wp_error(gigpress_bulk_test_send($review, 'cancel'))
            && is_wp_error(gigpress_move_test_send($review, 'cancel', array('gp_bulk' => $review['record']['token'])));
        $correct = gigpress_move_test_send($review, 'correct');
        $checks['move_correction'] = $correct['record']['offset'] === -2 && $correct['record']['ids'] === $selected
            && is_wp_error(gigpress_move_test_send($review, 'cancel'));
        $cancel = gigpress_move_test_send($correct, 'cancel');
        $checks['move_cancel'] = $cancel['state'] === $second && gigpress_list_page($second)['selected'] === $selected
            && $before === gigpress_bulk_test_snapshot() && is_wp_error(gigpress_move_test_send($correct, 'cancel'));

        $fixture = gigpress_move_test_seed(array(
            array('2027-03-26', '19:30:12', '2027-03-28'), array('2027-03-26', '02:30:00'),
            array('2027-03-25', '02:15:00', '2027-03-26'), array('2027-10-29', '02:30:00'),
            array('2027-10-28', '02:30:00', '2027-10-29'), array('2027-10-30', '00:00:01', '2027-11-01'),
            array('2032-02-27', '00:00:00'), array('9999-12-30')));
        $before = gigpress_bulk_test_snapshot();
        $review = gigpress_move_test_review($fixture, 2);
        $rows = array_values($review['record']['rows']);
        $html = gigpress_move_test_html($review);
        $checks['move_clock_boundaries'] = array_column($rows, 'status') === array('pending', 'conflict', 'conflict',
            'conflict', 'conflict', 'pending', 'pending', 'conflict') && substr_count($html, 'does not exist') === 2
            && substr_count($html, 'occurs twice') === 2 && str_contains($html, '19:30:12') && str_contains($html, '00:00:00');
        $checks['move_local_dates'] = $rows[0]['target'] === array('show_date' => '2027-03-28', 'show_expire' => '2027-03-30')
            && $rows[5]['target'] === array('show_date' => '2027-11-01', 'show_expire' => '2027-11-03')
            && $rows[6]['target']['show_date'] === '2032-02-29' && $rows[7]['reason'] === 'range'
            && $before === gigpress_bulk_test_snapshot();
        $checks['move_compact_confirmation'] = gigpress_administration_list_document($html)->query('//input')->length === 2
            && str_contains($html, 'gp_command[confirm]') && str_contains($html, 'Europe/Vienna');
        gigpress_move_test_send($review, 'cancel');

        $fixture = gigpress_move_test_seed(array(array('2032-05-01'), array('2032-05-02'), array('2032-05-03'),
            array('2032-05-04', '19:30:00', '2032-05-04', 'cancelled'), array('2032-05-05'),
            array('2032-05-06', '19:30:00', '2032-05-06', 'soldout'), array('2032-05-07'),
            array('2032-05-08', '19:30:00', '2032-05-08', 'deleted'), array('2032-05-08', '19:30:01')));
        [$a, $b, $c, $cancelled, $d, $sold, $e] = $fixture['ids'];
        $review = gigpress_move_test_review($fixture, 1, array($a, $b, $c, $d, $e));
        $rows = $review['record']['rows'];
        $checks['move_dependency_chain'] = array_column($rows, 'status') === array('conflict', 'conflict', 'conflict', 'conflict', 'pending')
            && $rows[$a]['group'] === $rows[$c]['group'] && $rows[$b]['reason'] === 'linked'
            && $rows[$d]['group'] !== $rows[$c]['group'];
        $checks['move_exact_occupants'] = $rows[$c]['match'] === $cancelled && $rows[$d]['match'] === $sold
            && str_contains(gigpress_move_test_html($review), '#' . $cancelled);
        gigpress_move_test_send($review, 'cancel');
        return $checks;
    } finally { update_option('timezone_string', $previous); }
}
