<?php
/** Drive the real Add screen and its native forms in a disposable WordPress site. */
function gigpress_dates_form(string $command, array $record = array(), array $input = array()): array {
    $token = $record['token'] ?? '';
    $post = array('gp_dates' => array($command => wp_create_nonce(gigpress_schedule_action($command, $token))),
        'gp_record' => $token, 'gp_complete' => '1');
    if ($input) $post['gp_input'] = $input;
    return $post;
}

function gigpress_dates_send(string $command, array $record = array(), array $input = array()): array {
    $response = gigpress_administration_entry_request(gigpress_dates_form($command, $record, $input), true, array('gp_schedule' => 'dates'));
    $result = $response['outcome'];
    if (is_wp_error($result)) return array('error' => $result->get_error_code(), 'html' => $response['html']);
    return $result + array('html' => $response['html']);
}

function gigpress_dates_checks(array $request): array {
    require_once __DIR__ . '/publication-permissions.php';
    $method = $_SERVER['REQUEST_METHOD'] ?? null;
    $original = array($_GET, $_POST, $_REQUEST);
    $tz = get_option('timezone_string');
    $checks = array();
    try {
        $_SERVER['REQUEST_METHOD'] = 'GET';
        $single = gigpress_administration_entry_request(array(), true);
        $checks['dates_entry_link'] = str_contains($single['html'], 'gp_schedule=dates');
        if (!$checks['dates_entry_link']) return $checks;
        $entry = gigpress_administration_entry_request(array(), true, array('gp_schedule' => 'dates'));
        $checks['dates_separate_form'] = str_contains($entry['html'], 'gp_dates[review]')
            && !str_contains($entry['html'], 'value="new"') && !str_contains($entry['html'], 'name="gpaction"');
        $_SERVER['REQUEST_METHOD'] = 'POST';
        update_option('timezone_string', 'Europe/Vienna');
        $input = array_replace(gigpress_schedule_defaults(), array('show_artist_id' => (string) $request['show_artist_id'],
            'show_venue_id' => (string) $request['show_venue_id'], 'show_price' => '€0', 'clock' => '19:30',
            'dates' => "2032-05-15\r\n2032-05-08", 'show_notes' => 'Concert & friends'));
        $before = gigpress_administration_entry_snapshot();
        $result = gigpress_dates_send('review', array(), $input);
        $review = $result['record'];
        $checks['dates_individual_ordered'] = $review['stage'] === 'review'
            && array_column($review['rows'], 'date') === array('2032-05-08', '2032-05-15')
            && array_column($review['rows'], 'time') === array('19:30:00', '19:30:00')
            && str_contains($result['html'], '€0') && str_contains($result['html'], 'Concert &amp; friends');
        $checks['dates_private_review'] = $review['expires'] - $review['created'] === 900 && !gigpress_bulk_read($review['token'])
            && gigpress_bulk_read($review['token'], false, 'dates') === $review;
        $cancelled = gigpress_dates_send('cancel', $review);
        $checks['dates_cancel_revokes'] = ($cancelled['kind'] ?? '') === 'entry'
            && !gigpress_bulk_read($review['token'], false, 'dates') && $before === gigpress_administration_entry_snapshot();
        $weekly = array_replace($input, array('mode' => 'weekly', 'dates' => '', 'from' => '2027-03-05', 'through' => '2027-05-28',
            'weekdays' => array('5'), 'exclude' => '2027-04-02', 'length' => '2'));
        $tour = gigpress_dates_send('review', array(), $weekly)['record'];
        $expected = array('03-05', '03-12', '03-19', '03-26', '04-09', '04-16', '04-23', '04-30', '05-07', '05-14', '05-21', '05-28');
        $checks['dates_twelve_fridays'] = array_column($tour['rows'], 'date') === array_map(static fn($date) => '2027-' . $date, $expected)
            && array_column($tour['rows'], 'time') === array_fill(0, 12, '19:30:00')
            && $tour['rows'][11]['end'] === '2027-05-29';
        gigpress_dates_send('cancel', $tour);
        $bad = array(
            'empty' => array('dates' => ''), 'invalid' => array('dates' => "2027-02-29\n2027-04-01"),
            'missing_end' => array_merge($weekly, array('through' => '')),
            'backwards' => array_merge($weekly, array('through' => '2026-03-01')),
            'days' => array_merge($weekly, array('weekdays' => array())),
            'excluded' => array_merge($weekly, array('from' => '2027-04-02', 'through' => '2027-04-02')),
            'oversize' => array_merge($weekly, array('through' => '9999-12-31')),
            'new_artist' => array('show_artist_id' => 'new'), 'new_post' => array('show_related' => 'new'),
            'new_tour' => array('show_tour_id' => 'new'), 'new_venue' => array('show_venue_id' => 'new'),
            'zero_length' => array('length' => '0'), 'overflow' => array('length' => '2', 'dates' => '9999-12-31'),
            'reserved' => array('clock' => '00:00:01'));
        foreach ($bad as $name => $override) {
            $invalid = gigpress_dates_send('review', array(), array_replace($input, $override));
            $checks['dates_reject_' . $name] = !empty($invalid['errors']) && empty($invalid['record'])
                && str_contains($invalid['html'], 'aria-invalid="true"') && str_contains($invalid['html'], 'Concert &amp; friends');
        }
        $boundary = array_replace($weekly, array('weekdays' => array('1', '2', '3', '4', '5', '6', '7'),
            'from' => '2028-01-01', 'through' => '2028-04-09', 'exclude' => '', 'clock' => ''));
        $hundred = gigpress_dates_send('review', array(), $boundary)['record'];
        $checks['dates_limit_and_leap'] = count($hundred['rows']) === 100 && $hundred['rows'][59]['date'] === '2028-02-29'
            && array_unique(array_column($hundred['rows'], 'time')) === array('00:00:01')
            && !empty(gigpress_dates_send('review', array(), array_replace($boundary, array('through' => '2028-04-10')))['errors']);
        gigpress_dates_send('cancel', $hundred);
        $clocks = gigpress_dates_send('review', array(), array_replace($input, array('clock' => '02:30',
            'dates' => "2027-03-27\n2027-10-31\n2027-11-07", 'length' => '2')))['record'];
        $checks['dates_clock_gaps_and_folds'] = array_column($clocks['rows'], 'state') === array('invalid', 'invalid', 'ready')
            && str_contains($clocks['rows'][0]['problem'], '2027-03-28') && str_contains($clocks['rows'][1]['problem'], '2027-10-31');
        gigpress_dates_send('cancel', $clocks);
        $autumn = gigpress_dates_send('review', array(), array_replace($weekly, array('from' => '2027-10-29',
            'through' => '2027-11-05', 'weekdays' => array('5', '7'), 'exclude' => '', 'length' => '3')))['record'];
        $checks['dates_weekdays_and_autumn'] = array_column($autumn['rows'], 'date') === array('2027-10-29', '2027-10-31', '2027-11-05')
            && array_column($autumn['rows'], 'end') === array('2027-10-31', '2027-11-02', '2027-11-07')
            && array_column($autumn['rows'], 'time') === array_fill(0, 3, '19:30:00');
        gigpress_dates_send('cancel', $autumn);
        $checks['dates_all_previews_read_only'] = $before === gigpress_administration_entry_snapshot();
        global $wpdb;
        $wpdb->insert(GIGPRESS_VENUES, array('venue_name' => 'South Stage', 'venue_city' => 'Graz', 'venue_country' => 'AT'));
        $otherVenue = (string) $wpdb->insert_id;
        $checks = array_merge($checks, gigpress_dates_comparison_checks($input, $otherVenue));
        $checks = array_merge($checks, gigpress_dates_confirm_checks($input, $weekly, $otherVenue, $request));
        if (!empty($checks['dates_saved_twelve'])) $checks = array_merge($checks, gigpress_dates_transaction_checks($input));
        require_once __DIR__ . '/international-tours.php';
        return array_merge($checks, gigpress_international_dates($input));
    } finally {
        if ($method === null) unset($_SERVER['REQUEST_METHOD']);
        else $_SERVER['REQUEST_METHOD'] = $method;
        list($_GET, $_POST, $_REQUEST) = $original;
        update_option('timezone_string', $tz);
    }
}

function gigpress_dates_comparison_checks(array $input, string $otherVenue): array {
    global $wpdb;
    $checks = array();
    $individual = array_replace($input, array('dates' => "2034-01-05\n2034-01-05\n2034-01-07"));
    $start = gigpress_dates_send('review', array(), $individual);
    $first = $start['record'];
    $checks['dates_repeated_proposal'] = array_column($first['rows'], 'state') === array('ready', 'duplicate', 'ready')
        && str_contains($start['html'], 'gp_dates[change_1]') && str_contains($start['html'], 'Repeated');
    if (!$checks['dates_repeated_proposal']) return $checks;
    $before = gigpress_administration_entry_snapshot();
    $editor = gigpress_dates_send('change_1', $first);
    $bad = gigpress_dates_send('update_1', $first, array('venue' => 'new', 'clock' => '25:30'));
    $checks['dates_override_editor'] = str_contains($editor['html'], 'gp_dates[update_1]')
        && !empty($bad['errors']['venue']) && !empty($bad['errors']['clock'])
        && isset(gigpress_dates_send('change_99', $first)['error']);
    $second = gigpress_dates_send('update_1', $first, array('venue' => $input['show_venue_id'], 'clock' => '14:00'))['record'];
    $checks['dates_matinee_and_evening'] = array_column($second['rows'], 'state') === array_fill(0, 3, 'ready')
        && array_column($second['rows'], 'time') === array('14:00:00', '19:30:00', '19:30:00')
        && isset(gigpress_dates_send('cancel', $first)['error']);
    $third = gigpress_dates_send('update_1', $second, array('venue' => $otherVenue, 'clock' => '14:00'))['record'];
    $checks['dates_separate_venues'] = array_column($third['rows'], 'state') === array_fill(0, 3, 'ready')
        && count(array_unique(array_column($third['rows'], 'venue'))) === 2;
    $fourth = gigpress_dates_send('update_2', $third, array('venue' => $otherVenue, 'clock' => ''))['record'];
    $draft = gigpress_dates_send('correct', $fourth);
    $checks['dates_shared_correction'] = $draft['kind'] === 'entry' && $draft['input'] === $individual
        && isset(gigpress_dates_send('cancel', $fourth)['error']);
    $modified = array_replace($individual, array('show_price' => '£11', 'dates' => "2034-01-04\n" . $individual['dates']));
    $review = gigpress_dates_send('review', $draft['record'], $modified)['record'];
    $checks['dates_override_by_occurrence'] = $review['rows'][3]['date'] === '2034-01-07'
        && $review['rows'][3]['time'] === '00:00:01' && $review['rows'][3]['venue'] === $otherVenue
        && $review['rows'][0]['venue'] === $input['show_venue_id'] && $review['shared']['show_price'] === '£11';
    $reset = gigpress_dates_send('reset_3', $review)['record'];
    $checks['dates_reset_one_override'] = $reset['rows'][3]['time'] === '19:30:00'
        && $reset['rows'][3]['venue'] === $input['show_venue_id'] && $reset['rows'][1]['time'] === '14:00:00';
    gigpress_dates_send('cancel', $reset);
    $checks['dates_correction_read_only'] = $before === gigpress_administration_entry_snapshot();
    $ids = array();
    foreach (array('active', 'cancelled', 'soldout', 'deleted') as $index => $status) {
        $date = '2034-02-0' . ($index + 1);
        $wpdb->insert(GIGPRESS_SHOWS, array('show_publication' => 'published', 'show_artist_id' => $input['show_artist_id'], 'show_venue_id' => $input['show_venue_id'],
            'show_date' => $date, 'show_expire' => $date, 'show_time' => '19:30:00', 'show_status' => $status));
        $ids[] = (int) $wpdb->insert_id;
    }
    $matches = array_replace($input, array('dates' => "2034-02-01\n2034-02-02\n2034-02-03\n2034-02-04"));
    $test = gigpress_dates_send('review', array(), $matches);
    $checks['dates_existing_and_trash'] = array_column($test['record']['rows'], 'state') === array('existing', 'existing', 'existing', 'ready')
        && array_column($test['record']['rows'], 'match') === array_slice($ids, 0, 3)
        && str_contains(html_entity_decode($test['html']), 'gpaction=edit&show_id=' . $ids[1]);
    gigpress_dates_send('cancel', $test['record']);
    $midnight = gigpress_dates_send('review', array(), array_replace($matches, array('clock' => '00:00')))['record'];
    $checks['dates_different_clock'] = array_column($midnight['rows'], 'state') === array_fill(0, 4, 'ready')
        && $midnight['rows'][0]['time'] === '00:00:00';
    gigpress_dates_send('cancel', $midnight);
    foreach ($ids as $id) $wpdb->delete(GIGPRESS_SHOWS, array('show_id' => $id));
    $record = gigpress_dates_send('review', array(), $input)['record'];
    $cmd = gigpress_dates_form('cancel', $record);
    $bad = $cmd;
    unset($bad['gp_complete']);
    $checks['dates_reject_truncated'] = is_wp_error(gigpress_schedule_submit($bad))
        && is_wp_error(gigpress_schedule_submit(array_merge($cmd, array('gpaction' => 'add'))));
    $bad = $cmd;
    $bad['gp_dates']['cancel'] = 'mismatch';
    $checks['dates_scope_command'] = is_wp_error(gigpress_schedule_submit($bad))
        && is_wp_error(gigpress_schedule_submit($cmd + array('gp_bulk' => $record['token'])));
    $admin = get_current_user_id();
    $foreign = wp_insert_user(array('user_login' => 'dates-editor', 'user_pass' => wp_generate_password(), 'role' => 'administrator'));
    wp_set_current_user($foreign);
    $checks['dates_foreign_review'] = is_wp_error(gigpress_schedule_submit(gigpress_dates_form('cancel', $record)));
    wp_set_current_user(0);
    $checks['dates_permission'] = is_wp_error(gigpress_schedule_submit(gigpress_dates_form('correct', $record)));
    wp_set_current_user($admin);
    $record['expires'] = time() - 1;
    gigpress_bulk_save($record);
    $checks['dates_expired_review'] = is_wp_error(gigpress_schedule_submit($cmd));
    $key = gigpress_bulk_prefix('dates') . $record['token'];
    gigpress_bulk_expire($key);
    $checks['dates_clean_review'] = gigpress_bulk_raw($key) === null;
    return $checks;
}

function gigpress_dates_recovery_checks(array $report, array $another): array {
    global $wpdb;
    $checks = array();
    $opened = gigpress_dates_send('view', $report);
    $checks['dates_history_open'] = ($opened['record'] ?? null) === $report && str_contains($opened['html'], 'gp_dates[retry]');
    if (!$checks['dates_history_open']) return $checks;
    $history = gigpress_schedule_history();
    $checks['dates_history_multiple'] = isset($history[$report['token']], $history[$another['token']])
        && !isset(gigpress_bulk_history()[$report['token']]) && !isset($history[$report['token']]['shared']);
    $admin = get_current_user_id();
    $other = get_user_by('login', 'dates-editor');
    wp_set_current_user($other->ID);
    $checks['dates_private_results'] = !gigpress_schedule_history() && isset(gigpress_dates_send('retry', $report)['error'])
        && isset(gigpress_dates_send('view', $report)['error']);
    wp_set_current_user($admin);
    $crossSite = $report;
    $crossSite['site']++;
    gigpress_bulk_save($crossSite);
    $checks['dates_wrong_site_refused'] = !gigpress_bulk_read($report['token'], false, 'dates') && isset(gigpress_dates_send('view', $report)['error']);
    gigpress_bulk_save($report);
    $before = gigpress_administration_entry_snapshot();
    $denied = gigpress_test_without_publish(static fn() => gigpress_dates_send('retry', $report));
    $checks['publication_multiple_retry_blocked'] = isset($denied['error']) && $before === gigpress_administration_entry_snapshot();
    $first = gigpress_dates_send('retry', $report)['record'];
    $cancelled = gigpress_dates_send('cancel', $first);
    $checks['dates_retry_cancel'] = ($cancelled['record'] ?? null) === $report
        && isset(gigpress_dates_send('confirm', $first)['error']) && $before === gigpress_administration_entry_snapshot();
    $first = gigpress_dates_send('retry', $report)['record'];
    $second = gigpress_dates_send('retry', $report)['record'];
    $checks['dates_retry_only_failed'] = array_column($first['rows'], 'date') === array('2036-02-02')
        && $report['shared'] === $first['shared'] && $first['parent'] === $report['token']
        && isset(gigpress_dates_send('change_0', $first)['error']) && isset(gigpress_dates_send('correct', $first)['error']);
    // Move a previous success away. A retry derived from the initial range would recreate it.
    $success = $report['rows'][0]['show_id'];
    $wpdb->update(GIGPRESS_SHOWS, array('show_date' => '2036-03-01', 'show_expire' => '2036-03-01'), array('show_id' => $success));
    $before = gigpress_administration_entry_snapshot();
    $rollback = gigpress_dates_fault($first, static fn($sql) => str_starts_with($sql, 'INSERT') && str_contains($sql, 'gigpress_bulk_dates_')
        && str_contains($sql, '_report_') && !str_contains($sql, "'cron'") ? 'SELECT * FROM gigpress_missing_date_result' : $sql);
    $checks['dates_retry_failed_claim_rollback'] = isset($rollback['error']) && gigpress_bulk_read($report['token'], false, 'dates') === $report
        && $before === gigpress_administration_entry_snapshot();
    $result = gigpress_dates_send('confirm', $first);
    $after = gigpress_administration_entry_snapshot();
    $new = array_pop($after['shows']);
    $checks['dates_retry_preserves_success'] = ($result['record']['rows'][0]['state'] ?? '') === 'saved'
        && $before === $after && $new['show_date'] === '2036-02-02'
        && $wpdb->get_var("SELECT COUNT(*) FROM " . GIGPRESS_SHOWS . " WHERE show_date='2036-02-01'") === '0';
    $wpdb->delete(GIGPRESS_SHOWS, array('show_id' => $new['show_id']));
    $before = gigpress_administration_entry_snapshot();
    $claimed = gigpress_bulk_read($report['token'], false, 'dates');
    $checks['dates_retry_discards_details'] = !empty($claimed['retried']) && !isset($claimed['shared'])
        && !isset($result['record']['shared']) && isset(gigpress_dates_send('view', $report)['record']);
    $checks['dates_retry_claimed_once'] = isset(gigpress_dates_send('confirm', $second)['error'])
        && isset(gigpress_dates_send('retry', $report)['error']) && $before === gigpress_administration_entry_snapshot();
    $match = gigpress_dates_show('2036-02-11', $another['shared'] + array('show_venue_id' => $another['rows'][0]['venue']));
    $third = gigpress_dates_send('retry', $another)['record'];
    $checks['dates_retry_rechecks'] = array_column($third['rows'], 'state') === array('existing', 'ready') && $third['rows'][0]['match'] === $match;
    $match2 = gigpress_dates_show('2036-02-12', $another['shared'] + array('show_venue_id' => $another['rows'][1]['venue']));
    $before = gigpress_administration_entry_snapshot();
    $final = gigpress_dates_send('confirm', $third);
    $checks['dates_retry_late_match'] = array_column($final['record']['rows'] ?? array(), 'match') === array($match, $match2)
        && $before === gigpress_administration_entry_snapshot();
    $expired = $final['record'];
    $expired['expires'] = time() - 1;
    gigpress_bulk_save($expired);
    $checks['dates_history_expires'] = !isset(gigpress_schedule_history()[$expired['token']]) && isset(gigpress_dates_send('view', $expired)['error']);
    $key = gigpress_bulk_prefix('dates') . $expired['token'];
    gigpress_bulk_expire($key);
    $checks['dates_expired_cleanup'] = gigpress_bulk_raw($key) === null;
    return $checks;
}

function gigpress_dates_transaction_checks(array $input): array {
    global $wpdb;
    $checks = array();
    $input = array_replace($input, array('dates' => "2036-02-01\n2036-02-02\n2036-02-03"));
    $page = gigpress_dates_send('review', array(), $input);
    $review = $page['record'];
    $before = gigpress_administration_entry_snapshot();
    $refused = gigpress_dates_send('confirm', $review, $input);
    $checks['dates_reject_modified_confirmation'] = isset($refused['error']) && $before === gigpress_administration_entry_snapshot();
    $other = new wpdb(DB_USER, DB_PASSWORD, DB_NAME, DB_HOST);
    $lock = gigpress_uninstall_lock_name();
    $taken = $other->get_var($other->prepare('SELECT GET_LOCK(%s, 0)', $lock));
    $busy = gigpress_dates_send('confirm', $review);
    $other->get_var($other->prepare('SELECT RELEASE_LOCK(%s)', $lock));
    $other->close();
    $checks['dates_busy_review'] = (int) $taken === 1 && ($busy['error'] ?? '') === 'busy' && $before === gigpress_administration_entry_snapshot();
    $rejected = gigpress_dates_fault($review, static fn($sql) => str_starts_with($sql, 'SHOW TABLE STATUS') && str_contains($sql, GIGPRESS_SHOWS)
        ? "SELECT 'MyISAM' AS Engine" : $sql);
    $checks['dates_transactional_storage'] = ($rejected['error'] ?? '') === 'storage' && $before === gigpress_administration_entry_snapshot();
    update_option('timezone_string', 'America/Toronto');
    $rejected = gigpress_dates_send('confirm', $review);
    update_option('timezone_string', 'Europe/Vienna');
    $checks['dates_timezone_recheck'] = isset($rejected['error']) && $before === gigpress_administration_entry_snapshot();
    foreach (array('INSERT', 'UPDATE') as $operation) {
        $writes = 0;
        $failure = gigpress_dates_fault($review, static function ($sql) use ($operation, &$writes) {
            if (str_starts_with($sql, 'INSERT INTO ' . GIGPRESS_SHOWS . ' ')) $writes++;
            if (str_starts_with($sql, $operation) && str_contains($sql, 'gigpress_bulk_dates_') && str_contains($sql, '_report_')
                && !str_contains($sql, "'cron'")) return 'SELECT * FROM gigpress_missing_schedule_result';
            return $sql;
        });
        $checks['dates_history_rollback_' . strtolower($operation)] = ($failure['error'] ?? '') === 'storage'
            && $writes === ($operation === 'INSERT' ? 0 : 3) && $before === gigpress_administration_entry_snapshot()
            && gigpress_bulk_read($review['token'], false, 'dates') === $review;
    }
    $failedRead = gigpress_dates_fault($review, static fn($sql) => str_starts_with($sql, 'SELECT show_id, show_venue_id, show_date, show_time')
        ? 'SELECT * FROM gigpress_missing_match_check' : $sql);
    $checks['dates_match_read_failure'] = ($failedRead['error'] ?? '') === 'storage' && $before === gigpress_administration_entry_snapshot();
    $missing = 0;
    $partial = gigpress_dates_fault($review, static function ($sql) use (&$missing) {
        if (str_starts_with($sql, 'INSERT INTO ' . GIGPRESS_SHOWS . ' ') && str_contains($sql, "'2036-02-02'")) {
            $missing++;
            return 'SELECT * FROM gigpress_missing_date_fixture';
        }
        return $sql;
    });
    $checks['dates_partial_failure'] = $missing === 1 && array_column($partial['record']['rows'] ?? array(), 'state') === array('saved', 'failed', 'saved')
        && count(gigpress_administration_entry_snapshot()['shows']) === count($before['shows']) + 2;
    if (!$checks['dates_partial_failure']) return $checks;
    $report = $partial['record'];
    $checks['dates_report_lifetime'] = $report['complete'] && $report['expires'] - $report['created'] === DAY_IN_SECONDS
        && !gigpress_bulk_read($report['token']) && gigpress_bulk_read($report['token'], false, 'dates') === $report;
    $writes = 0;
    $review = gigpress_dates_send('review', array(), array_replace($input, array('dates' => "2036-02-11\n2036-02-12\n2036-02-13")))['record'];
    $verify = gigpress_dates_fault($review, static function ($sql) use (&$writes) {
        if (str_starts_with($sql, 'INSERT INTO ' . GIGPRESS_SHOWS . ' ')) {
            $writes++;
            if ($writes === 1) return str_replace("'19:30:00'", "'20:00:00'", $sql);
        }
        if ($writes === 2 && str_starts_with($sql, 'SELECT * FROM ' . GIGPRESS_SHOWS . ' WHERE show_id IN (')) {
            $writes++;
            return 'SELECT * FROM gigpress_unavailable_readback';
        }
        return $sql;
    });
    $checks['dates_failed_readback'] = $writes === 4 && array_column($verify['record']['rows'] ?? array(), 'state') === array('failed', 'failed', 'saved')
        && (int) $wpdb->get_var("SELECT COUNT(*) FROM " . GIGPRESS_SHOWS . " WHERE show_date IN ('2036-02-11','2036-02-12')") === 0;
    if ($checks['dates_failed_readback']) $checks = array_merge($checks, gigpress_dates_recovery_checks($report, $verify['record']));
    return $checks;
}

function gigpress_dates_fault(array $review, callable $filter): array {
    add_filter('query', $filter);
    try { return gigpress_dates_send('confirm', $review); }
    finally { remove_filter('query', $filter); }
}

function gigpress_dates_show(string $date, array $input): int {
    global $wpdb;
    $wpdb->insert(GIGPRESS_SHOWS, array('show_publication' => 'published', 'show_date' => $date, 'show_expire' => $date, 'show_time' => '19:30:00',
        'show_artist_id' => $input['show_artist_id'], 'show_venue_id' => $input['show_venue_id'], 'show_notes' => 'Other administrator'));
    return (int) $wpdb->insert_id;
}

function gigpress_dates_confirm_checks(array $input, array $weekly, string $otherVenue, array $request): array {
    global $wpdb;
    $checks = array();
    $wpdb->insert(GIGPRESS_TOURS, array('tour_name' => 'Twelve Fridays', 'tour_status' => 'active'));
    $tour = (string) $wpdb->insert_id;
    $post = wp_insert_post(array('post_title' => 'Concert dates', 'post_status' => 'draft', 'post_content' => 'Preserve exactly.'));
    $weekly = array_replace($weekly, array('show_tour_id' => $tour, 'show_related' => (string) $post, 'show_status' => 'soldout',
        'show_tix_url' => 'https://tickets.example.org/buy?a=1&b=2', 'show_tix_phone' => '+43 123', 'show_external_url' => 'https://example.org/',
        'show_notes' => "One & two — O'Neil \\ concert", 'show_price' => '0'));
    $page = gigpress_dates_send('review', array(), $weekly);
    $checks['dates_explicit_confirm'] = $post > 0 && str_contains($page['html'], 'gp_dates[confirm]') && str_contains($page['html'], '12 shows');
    if (!$checks['dates_explicit_confirm']) return $checks;
    $before = gigpress_administration_entry_snapshot();
    $review = gigpress_dates_send('update_3', $page['record'], array('venue' => $otherVenue, 'clock' => '00:00:00'))['record'];
    $review = gigpress_dates_send('update_4', $review, array('venue' => $otherVenue, 'clock' => ''))['record'];
    $denied = gigpress_test_without_publish(static fn() => gigpress_dates_send('confirm', $review));
    $checks['publication_multiple_confirm_blocked'] = isset($denied['error']) && $before === gigpress_administration_entry_snapshot();
    $response = gigpress_dates_send('confirm', $review);
    if (!isset($response['record'])) {
        $checks['dates_saved_twelve'] = false;
        return $checks;
    }
    $report = $response['record'];
    $ids = array_column($report['rows'], 'show_id');
    $after = gigpress_administration_entry_snapshot();
    $created = array_values(array_filter($after['shows'], static fn($show) => in_array((int) $show['show_id'], $ids, true)));
    $checks['publication_multiple_public'] = array_column($created, 'show_publication') === array_fill(0, 12, 'published');
    $checks['dates_saved_twelve'] = count($ids) === 12 && count(array_unique($ids)) === 12
        && count($after['shows']) === count($before['shows']) + 12 && count($created) === 12
        && array_column($created, 'show_date') === array_column($review['rows'], 'date')
        && array_column($created, 'show_expire') === array_column($review['rows'], 'end');
    if (!$checks['dates_saved_twelve']) return $checks;
    $checks['dates_exact_overrides'] = array_column($created, 'show_venue_id') === array_column($review['rows'], 'venue')
        && array_column($created, 'show_time') === array_column($review['rows'], 'time')
        && $created[3]['show_time'] === '00:00:00' && $created[4]['show_time'] === '00:00:01';
    $checks['dates_discard_completed_details'] = !isset($report['shared']) && !isset($report['input'])
        && !isset($report['overrides']) && !isset($report['names']['post'])
        && gigpress_dates_send('view', $report)['record'] === $report;
    $checks['dates_shared_columns'] = true;
    foreach ($review['shared'] as $name => $value) {
        if (array_column($created, $name) !== array_fill(0, 12, $value)) $checks['dates_shared_columns'] = false;
    }
    $expected = $before;
    $expected['shows'] = array_merge($expected['shows'], $created);
    $checks['dates_related_unchanged'] = $expected === $after;
    $checks['dates_existing_links'] = $created[0]['show_tour_id'] === $tour && $created[0]['show_related'] === (string) $post;
    $checks['dates_notes_like_add'] = $created[0]['show_notes'] === "One &amp; two — O'Neil \\ concert"
        && html_entity_decode($created[0]['show_notes'], ENT_QUOTES, 'UTF-8') === $weekly['show_notes'];
    $checks['dates_edit_links'] = count(array_filter($ids, static fn($id) => str_contains(html_entity_decode($response['html']),
        'gpaction=edit&show_id=' . $id))) === 12;
    $checks['dates_confirm_once'] = isset(gigpress_dates_send('confirm', $review)['error']) && $after === gigpress_administration_entry_snapshot();
    $copy = gigpress_administration_entry_request(array(), true, array('gpaction' => 'copy', 'show_id' => $ids[3]));
    $checks['dates_copy_unchanged'] = str_contains($copy['html'], 'name="gpaction" value="add"') && !str_contains($copy['html'], 'name="show_id"')
        && str_contains($copy['html'], $created[3]['show_date']) && $after === gigpress_administration_entry_snapshot();
    $edit = gigpress_administration_entry_request(array_merge($request, array('gpaction' => 'update', 'show_id' => (string) $ids[3],
        'gp_publication' => 'update', 'gp_entry_ticket' => gigpress_entry_ticket($created[3]),
        'show_date' => $created[3]['show_date'], 'show_notes' => 'One independent show.')));
    $edited = gigpress_administration_entry_snapshot();
    $siblings = static fn($snapshot) => array_values(array_filter($snapshot['shows'], static fn($row) => (int) $row['show_id'] !== $ids[3]));
    $checks['dates_independent_edit'] = $edit['outcome']['status'] === 'saved' && $siblings($edited) === $siblings($after)
        && $wpdb->get_var($wpdb->prepare('SELECT show_notes FROM ' . GIGPRESS_SHOWS . ' WHERE show_id=%d', $ids[3])) === 'One independent show.';
    $late = array_replace($input, array('dates' => "2035-02-01\n2035-02-02\n2035-02-02\n2035-02-03"));
    $match = gigpress_dates_show('2035-02-01', $late);
    $review = gigpress_dates_send('review', array(), $late)['record'];
    $wpdb->delete(GIGPRESS_SHOWS, array('show_id' => $match));
    $new = gigpress_dates_show('2035-02-03', $late);
    $snapshot = gigpress_administration_entry_snapshot();
    $result = gigpress_dates_send('confirm', $review);
    $rows = $result['record']['rows'];
    $checks['dates_retire_stale_link'] = !isset($rows[0]['match']) && !str_contains($result['html'], 'Edit show #' . $match . '<')
        && str_contains($rows[0]['problem'], 'review');
    $checks['dates_late_duplicate'] = array_column($rows, 'state') === array('existing', 'saved', 'duplicate', 'existing')
        && $rows[3]['match'] === $new && count(array_column($rows, 'show_id')) === 1;
    $after = gigpress_administration_entry_snapshot();
    array_pop($after['shows']);
    $checks['dates_never_promote_skipped'] = $after === $snapshot
        && !str_contains($result['html'], 'gp_dates[retry]') && str_contains($result['html'], 'Skipped 3');
    $checks['dates_unavailable_destination'] = false;
    $review = gigpress_dates_send('review', array(), array_replace($input, array('dates' => '2035-06-07', 'show_tour_id' => $tour)))['record'];
    $editing = gigpress_dates_send('review', array(), array_replace($input, array('show_tour_id' => $tour)))['record'];
    $wpdb->update(GIGPRESS_TOURS, array('tour_status' => 'deleted'), array('tour_id' => $tour));
    $before = gigpress_administration_entry_snapshot();
    $response = gigpress_dates_send('confirm', $review);
    $checks['dates_unavailable_destination'] = ($response['record']['rows'][0]['state'] ?? '') === 'unavailable'
        && $before === gigpress_administration_entry_snapshot();
    $draft = gigpress_dates_send('update_0', $editing, array('venue' => $otherVenue, 'clock' => '15:45'));
    $checks['dates_keep_corrections_on_change'] = ($draft['kind'] ?? '') === 'entry' && isset($draft['errors']['show_tour_id'])
        && $draft['input'] === $editing['input'] && ($draft['record']['stage'] ?? '') === 'draft'
        && isset(gigpress_dates_send('confirm', $editing)['error']);
    if ($checks['dates_keep_corrections_on_change']) {
        $updated = gigpress_dates_send('review', $draft['record'], $input);
        $checks['dates_keep_corrections_on_change'] = ($updated['record']['rows'][0]['venue'] ?? '') === $otherVenue
            && $updated['record']['rows'][0]['time'] === '15:45:00' && $before === gigpress_administration_entry_snapshot();
    }
    $wpdb->update(GIGPRESS_TOURS, array('tour_status' => 'active'), array('tour_id' => $tour));
    return $checks;
}
