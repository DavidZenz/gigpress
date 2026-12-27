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
        $direction = gigpress_move_test_send($draft, 'review', array('gp_days' => '2', 'gp_direction' => 'up'));
        $checks['move_strict_offset'] = $bad && isset($direction['error']);
        $checks['move_labelled_errors'] = str_contains(gigpress_move_test_html($failed), 'aria-describedby="gp-move-error"')
            && str_contains(gigpress_move_test_html($direction), 'aria-invalid="true"')
            && $direction['error']->get_error_code() === 'direction';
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

        // All-day DTEND is exclusive. A timed event may cross the year boundary when converted to UTC.
        update_option('timezone_string', 'America/New_York');
        $fixture = gigpress_move_test_seed(array(
            array('9999-12-29', '00:00:01', '9999-12-30'), array('9999-12-30', '23:59:59'),
            array('9999-12-28', '23:15:00', '9999-12-30'), array('9999-12-29', '18:15:00', '9999-12-30'),
            array('9999-12-27', '00:00:01', '9999-12-28')));
        $before = gigpress_bulk_test_snapshot();
        $review = gigpress_move_test_review($fixture);
        $rows = array_values($review['record']['rows']);
        $checks['move_calendar_limits'] = array_column($rows, 'status') === array('conflict', 'conflict', 'conflict', 'pending', 'pending')
            && array_column($rows, 'reason') === array('range', 'range', 'range')
            && $rows[3]['target']['show_expire'] === '9999-12-31' && $before === gigpress_bulk_test_snapshot();
        gigpress_move_test_send($review, 'cancel');
        update_option('timezone_string', 'Europe/Vienna');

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
        return $checks + gigpress_international_moves();
    } finally { update_option('timezone_string', $previous); }
}

function gigpress_move_test_fault($page, $command, $filter) {
    add_filter('query', $filter);
    try { return gigpress_move_test_send($page, $command); }
    finally { remove_filter('query', $filter); }
}

function gigpress_move_test_dates($ids) {
    return array_map(static fn($id) => gigpress_trash_row($id)['show_date'], $ids);
}

function gigpress_move_confirm_checks() {
    global $wpdb;
    $owner = get_current_user_id();
    $previous = get_option('timezone_string');
    update_option('timezone_string', 'Europe/Vienna');
    try {
        $fixture = gigpress_move_test_seed(array(array('2027-03-26', '19:30:12', '2027-03-28'),
            array('2027-03-28', '19:30:12'), array('2027-10-30', '00:00:01', '2027-11-01'),
            array('2027-10-30', '00:00:00'), array('2027-10-29', '02:30:00'), array('2027-11-10')));
        [$a, $b, $c, $d, $e, $other] = $fixture['ids'];
        $post = wp_insert_post(array('post_title' => 'Original dates', 'post_status' => 'publish'));
        $wpdb->update(GIGPRESS_SHOWS, array('show_related' => $post, 'show_multi' => 1, 'show_status' => 'soldout'), array('show_id' => $a));
        $wpdb->update(GIGPRESS_SHOWS, array('show_multi' => 1, 'show_status' => 'cancelled'), array('show_id' => $c));
        $before = gigpress_bulk_test_snapshot();
        $review = gigpress_move_test_review($fixture, 2, array($a, $b, $c, $d, $e));
        $state = gigpress_list_state(array('view_show_id' => $a));
        $old = gigpress_list_page($state)['rows'][0];
        $uid = gigpress_calendar_legacy_uid($old);
        $checks = array();
        $checks['move_reject_changed_request'] = is_wp_error(gigpress_move_test_send($review, 'confirm', array('gp_days' => '7')))
            && is_wp_error(gigpress_move_test_send($review, 'confirm', array('show_id' => array($other))))
            && is_wp_error(gigpress_move_test_send($review, 'confirm', array('gp_complete' => '0')))
            && is_wp_error(gigpress_move_test_send($review, 'confirm', array('gp_command' => array('confirm' => 'bad'))));
        $_SERVER['REQUEST_METHOD'] = 'GET';
        $checks['move_post_only'] = is_wp_error(gigpress_move_test_send($review, 'confirm'));
        $_SERVER['REQUEST_METHOD'] = 'POST';
        $settings = get_option('gigpress_settings');
        update_option('gigpress_settings', array_replace($settings, array('user_level' => 'gigpress_missing_capability')));
        $checks['move_permission_rechecked'] = is_wp_error(gigpress_move_test_send($review, 'confirm'));
        update_option('gigpress_settings', $settings);
        gigpress_bulk_save(array_replace($review['record'], array('site' => get_current_blog_id() + 1)));
        $checks['move_site_boundary'] = is_wp_error(gigpress_move_test_send($review, 'confirm'));
        gigpress_bulk_save($review['record']);
        wp_set_current_user(gigpress_bulk_test_owner());
        $checks['move_owner_only'] = is_wp_error(gigpress_move_test_send($review, 'confirm'));
        wp_set_current_user($owner);
        update_option('timezone_string', 'UTC');
        $denied = gigpress_move_test_send($review, 'confirm');
        $checks['move_changed_timezone'] = is_wp_error($denied) && $denied->get_error_code() === 'timezone'
            && $before === gigpress_bulk_test_snapshot();
        update_option('timezone_string', 'Europe/Vienna');
        $unsupported = static fn($sql) => str_starts_with($sql, 'SHOW TABLE STATUS') && str_contains($sql, GIGPRESS_SHOWS)
            ? "SELECT 'MyISAM' AS Engine" : $sql;
        $calendar = get_option(gigpress_calendar_state_key($a));
        $denied = gigpress_move_test_fault($review, 'confirm', $unsupported);
        $checks['move_transactional_storage'] = is_wp_error($denied) && $denied->get_error_code() === 'storage'
            && str_contains($denied->get_error_message(), 'Rescheduling needs InnoDB')
            && $calendar === get_option(gigpress_calendar_state_key($a)) && $before === gigpress_bulk_test_snapshot()
            && gigpress_bulk_read($review['record']['token'], false, 'move') === $review['record'];
        $report = gigpress_move_test_send($review, 'confirm');
        $checks['move_confirm'] = is_array($report) && array_column($report['record']['rows'], 'status')
            === array('changed', 'changed', 'changed', 'changed', 'conflict');
        if (!$checks['move_confirm']) return $checks;
        $changed = $before;
        $expected = array($a => array('2027-03-28', '2027-03-30'), $b => array('2027-03-30', '2027-03-30'),
            $c => array('2027-11-01', '2027-11-03'), $d => array('2027-11-01', '2027-11-01'));
        foreach ($changed['shows'] as &$row) {
            if (isset($expected[$row['show_id']])) [$row['show_date'], $row['show_expire']] = $expected[$row['show_id']];
        }
        unset($row);
        $checks['move_exact_dates_only'] = $changed === gigpress_bulk_test_snapshot() && is_wp_error(gigpress_move_test_send($review, 'confirm'));
        $identity = gigpress_calendar_decode_state(get_option(gigpress_calendar_state_key($a)));
        $checks['move_cold_calendar_identity'] = $identity['regular_uid'] === $uid
            && $identity['fingerprint'] === gigpress_calendar_fingerprint(gigpress_calendar_payload($old));
        $checks['move_visible_results'] = str_contains(gigpress_move_test_html($report), 'Moved 4 · Skipped 1 · Failed 0')
            && $report['record']['expires'] <= time() + DAY_IN_SECONDS && $report['record']['expires'] > time() + DAY_IN_SECONDS - 60;
        $denied = gigpress_move_test_fault($report, 'undo', $unsupported);
        $checks['move_transactional_undo'] = is_wp_error($denied) && $denied->get_error_code() === 'storage'
            && $changed === gigpress_bulk_test_snapshot()
            && gigpress_bulk_read($report['record']['token'], false, 'move') === $report['record'];
        $restored = gigpress_move_test_send($report, 'undo');
        $checks['move_full_undo'] = array_column($restored['record']['rows'], 'undo') === array_fill(0, 4, 'restored')
            && $before === gigpress_bulk_test_snapshot() && is_wp_error(gigpress_move_test_send($report, 'undo'));
        return $checks;
    } finally { update_option('timezone_string', $previous); }
}

function gigpress_move_group_checks() {
    global $wpdb;
    $checks = array();
    foreach (array('late', 'changed', 'write', 'undo-write', 'undo-late', 'undo-changed') as $case) {
        $fixture = gigpress_move_test_seed(array(array('2032-03-04'), array('2032-03-03'), array('2032-03-02'),
            array('2032-03-10'), array('2032-03-19')));
        [$a, $b, $c, $d, $other] = $fixture['ids'];
        $review = gigpress_move_test_review($fixture, -1, array($a, $b, $c, $d));
        $undo = str_starts_with($case, 'undo');
        $page = $undo ? gigpress_move_test_send($review, 'confirm') : $review;
        if (str_ends_with($case, 'late')) {
            $date = $undo ? '2032-03-04' : '2032-03-01';
            $wpdb->update(GIGPRESS_SHOWS, array('show_date' => $date, 'show_expire' => $date), array('show_id' => $other));
        }
        if (str_ends_with($case, 'changed')) $wpdb->update(GIGPRESS_SHOWS, array('show_notes' => 'Later work'), array('show_id' => $b));
        $snapshot = gigpress_bulk_test_snapshot();
        foreach ($snapshot['shows'] as &$row) {
            if ((int) $row['show_id'] === $d) $row['show_expire'] = $row['show_date'] = $undo ? '2032-03-10' : '2032-03-09';
        }
        unset($row);
        $command = $undo ? 'undo' : 'confirm';
        $fault = str_ends_with($case, 'write');
        $result = $fault ? gigpress_move_test_fault($page, $command, gigpress_bulk_test_fail_show($b))
            : gigpress_move_test_send($page, $command);
        $expected = array_fill(0, 3, $fault ? 'failed' : 'conflict');
        $expected[] = $undo ? 'restored' : 'changed';
        $checks['move_group_' . str_replace('-', '_', $case)] = is_array($result) && $snapshot === gigpress_bulk_test_snapshot()
            && array_column($result['record']['rows'], $undo ? 'undo' : 'status') === $expected;
        if ($case === 'undo-write') {
            $retry = gigpress_move_test_send($result, 'undo');
            $checks['move_retry_failed_undo'] = array_column($retry['record']['rows'], 'undo') === array_fill(0, 4, 'restored')
                && gigpress_move_test_dates($fixture['ids']) === array('2032-03-04', '2032-03-03', '2032-03-02', '2032-03-10', '2032-03-19');
        }
    }

    $fixture = gigpress_move_test_seed(array(array('2033-01-02'), array('2033-01-03'), array('2033-01-10')));
    [$a, $b, $c] = $fixture['ids'];
    $review = gigpress_move_test_review($fixture, 1, array($a, $c));
    $wpdb->delete(GIGPRESS_SHOWS, array('show_id' => $b));
    $report = gigpress_move_test_send($review, 'confirm');
    $checks['move_never_promotes_conflict'] = array_column($report['record']['rows'], 'status') === array('conflict', 'changed')
        && gigpress_move_test_dates(array($a, $c)) === array('2033-01-02', '2033-01-11')
        && str_contains(gigpress_move_test_html($report), 'Show #' . $b . ' matched');
    return $checks;
}

function gigpress_move_recovery_checks() {
    global $wpdb;
    $checks = array();
    $fixture = gigpress_move_test_seed(array(array('2032-04-04'), array('2032-04-05'), array('2032-04-20')));
    $review = gigpress_move_test_review($fixture);
    $before = gigpress_bulk_test_snapshot();
    $failReport = static function ($sql) {
        return str_starts_with($sql, 'UPDATE') && str_contains($sql, 'gigpress_bulk_move_') && str_contains($sql, '_report_')
            ? 'SELECT * FROM gigpress_missing_move_report_fixture' : $sql;
    };
    $failed = gigpress_move_test_fault($review, 'confirm', $failReport);
    $checks['move_result_rollback'] = is_wp_error($failed) && $before === gigpress_bulk_test_snapshot()
        && gigpress_bulk_read($review['record']['token'], false, 'move') === $review['record'];
    $failed = gigpress_move_test_fault($review, 'confirm', static function ($sql) {
        return str_starts_with($sql, 'SELECT show_id, show_artist_id, show_venue_id, show_date, show_time')
            && str_ends_with($sql, 'FOR UPDATE') ? 'SELECT * FROM gigpress_missing_move_matches_fixture' : $sql;
    });
    $checks['move_match_read_rollback'] = is_wp_error($failed) && $before === gigpress_bulk_test_snapshot();
    // A failed readback has to roll the entire group back. If even that cannot be verified,
    // the whole operation must fail and leave the original confirmation usable.
    [$a, $b] = $fixture['ids'];
    $group_read = 'SELECT * FROM ' . GIGPRESS_SHOWS . ' WHERE show_id IN (' . $a . ',' . $b . ')';
    $failures = 0;
    $failed = gigpress_move_test_fault($review, 'confirm', static function ($sql) use ($group_read, &$failures) {
        if (str_starts_with($sql, $group_read) && str_ends_with($sql, 'FOR UPDATE')) {
            $failures++;
            return 'SELECT * FROM gigpress_missing_group_readback_fixture';
        }
        return $sql;
    });
    $checks['move_unverified_rollback'] = $failures === 2 && is_wp_error($failed) && $before === gigpress_bulk_test_snapshot()
        && gigpress_bulk_read($review['record']['token'], false, 'move') === $review['record'];
    $report = gigpress_move_test_send($review, 'confirm');
    $token = $report['record']['token'];
    $current = gigpress_bulk_test_snapshot();
    $failed = gigpress_move_test_fault($report, 'undo', $failReport);
    $checks['move_undo_result_rollback'] = is_wp_error($failed) && $current === gigpress_bulk_test_snapshot()
        && gigpress_bulk_read($token, false, 'move') === $report['record'];
    $owner = get_current_user_id();
    $history = gigpress_bulk_history(true);
    wp_set_current_user(gigpress_bulk_test_owner());
    $checks['move_private_history'] = isset($history[$token]) && !isset(gigpress_bulk_history(true)[$token])
        && is_wp_error(gigpress_move_test_send($report, 'view')) && is_wp_error(gigpress_move_test_send($report, 'undo'));
    wp_set_current_user($owner);
    delete_transient(gigpress_list_selection_key($review['record']['state']['gp_selection']));
    $checks['move_selection_independent'] = gigpress_move_test_send($report, 'view')['record'] === $report['record']
        && !isset(gigpress_bulk_history()[$token]) && !str_contains(gigpress_move_test_html($report), 'gp_selection=')
        && gigpress_move_test_send($report, 'undo')['record']['undo_attempts'] === 1 && $before === gigpress_bulk_test_snapshot();

    foreach (array('review', 'report') as $stage) {
        $page = gigpress_move_test_review($fixture);
        if ($stage === 'report') $page = gigpress_move_test_send($page, 'confirm');
        $record = $page['record'];
        $key = gigpress_bulk_prefix('move') . $record['token'];
        $record['expires'] = time() - 1;
        gigpress_bulk_save($record);
        $current = gigpress_bulk_test_snapshot();
        $checks['move_expired_' . $stage] = is_wp_error(gigpress_move_test_send($page, $stage === 'report' ? 'undo' : 'confirm'))
            && !isset(gigpress_bulk_history(true)[$record['token']]) && gigpress_bulk_raw($key) !== null && $current === gigpress_bulk_test_snapshot();
        do_action('gigpress_bulk_expire', $key);
        $checks['move_cleanup_' . $stage] = gigpress_bulk_raw($key) === null;
    }
    return $checks;
}

function gigpress_move_large_checks() {
    $dates = array();
    $start = gigpress_event_date('2032-01-01');
    for ($i = 0; $i < 302; $i++) $dates[] = array($start->modify("+$i days")->format('Y-m-d'));
    $fixture = gigpress_move_test_seed($dates);
    $state = array_replace($fixture['state'], array('limit' => 300));
    $ids = $fixture['ids'];
    $before = gigpress_bulk_test_snapshot();
    $next = gigpress_bulk_test_list($state, array_slice($ids, 0, 300), 'page-2')['state'];
    $draft = gigpress_bulk_test_list($next, array($ids[300]), 'move');
    $review = gigpress_move_test_send($draft, 'review', array('gp_days' => '1', 'gp_direction' => 'earlier'));
    $result = gigpress_move_test_send($review, 'confirm');
    $expected = array_column($dates, 0);
    for ($i = 0; $i <= 300; $i++) $expected[$i] = $i ? $dates[$i - 1][0] : '2031-12-31';
    $checks['move_large_chain'] = array_count_values(array_column($result['record']['rows'], 'status')) === array('changed' => 301)
        && gigpress_move_test_dates($ids) === $expected;
    $undo = gigpress_move_test_send($result, 'undo');
    $checks['move_large_restore'] = array_count_values(array_column($undo['record']['rows'], 'undo')) === array('restored' => 301)
        && $before === gigpress_bulk_test_snapshot();
    return $checks;
}
