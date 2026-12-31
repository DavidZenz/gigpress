<?php
/** Drive the same commands as the native Shows forms and compare real database rows. */
function gigpress_bulk_test_list($state, $ids, $command = 'bulk') {
    $_SERVER['REQUEST_METHOD'] = 'POST';
    $page = gigpress_list_page($state);
    return gigpress_list_submit($state, array('gp_action' => $command, 'gp_complete' => '1',
        'show_id' => array_map('strval', $ids), 'gp_page_nonce' => wp_create_nonce(gigpress_list_page_action($state, $page))));
}

function gigpress_bulk_test_post($page, $command, $changes = array()) {
    $record = $page['record'];
    $post = array('gp_bulk' => $record['token'], 'gp_complete' => '1',
        'gp_command' => array($command => wp_create_nonce(gigpress_bulk_action($command, $record['token']))));
    if ($command === 'review') {
        $post['gp_modes'] = array_fill_keys(array('show_status', 'show_tour_id', 'show_venue_id', 'show_price', 'show_tix_url', 'show_tix_phone', 'show_timezone'), 'keep');
        $post['gp_values'] = array_fill_keys(array_keys($post['gp_modes']), '');
        foreach ($changes as $field => $value) {
            $post['gp_modes'][$field] = $value === null ? 'clear' : 'set';
            $post['gp_values'][$field] = $value ?? '';
        }
    }
    return $post;
}

function gigpress_bulk_test_send($page, $command, $changes = array()) {
    return gigpress_bulk_submit(gigpress_bulk_test_post($page, $command, $changes));
}

function gigpress_bulk_test_snapshot() {
    global $wpdb;
    return gigpress_administration_list_snapshot() + array('posts' => $wpdb->get_results("SELECT * FROM {$wpdb->posts} ORDER BY ID", ARRAY_A));
}

function gigpress_bulk_test_html($page) {
    ob_start();
    gigpress_bulk_screen($page);
    return ob_get_clean();
}

function gigpress_bulk_review_checks() {
    global $wpdb;
    $fixture = gigpress_administration_list_seed(13);
    $ids = $fixture['ids'];
    $state = gigpress_list_state(array_replace($fixture['state'], array('sort' => 'asc')));
    $wpdb->update(GIGPRESS_SHOWS, array('show_price' => '12 & tax'), array('show_id' => $ids[1]));
    $before = gigpress_bulk_test_snapshot();
    $checks = array('bulk_empty_selection_refused' => is_wp_error(gigpress_bulk_test_list($state, array())));
    $second = gigpress_bulk_test_list($state, array($ids[1]), 'page-2')['state'];
    $draft = gigpress_bulk_test_list($second, array($ids[12]));
    $selected = array($ids[1], $ids[12]);
    $checks['bulk_exact_checked_ids'] = is_array($draft) && ($draft['record']['ids'] ?? null) === $selected;
    if (!$checks['bulk_exact_checked_ids']) return $checks;
    $html = gigpress_bulk_test_html($draft);
    $checks['bulk_editor_defaults'] = gigpress_administration_list_document($html)->query('//select[starts-with(@name,"gp_modes[")]/option[@value="keep" and @selected]')->length === 7
        && gigpress_administration_list_document($html)->query('//select[starts-with(@name,"gp_tickets[")]/option[@value="keep" and @selected]')->length === 5
        && str_contains($html, 'Review changes');
    $review = gigpress_bulk_test_send($draft, 'review', array('show_price' => '24'));
    $rows = $review['record']['rows'];
    $html = gigpress_bulk_test_html($review);
    $checks['bulk_review_exact_differences'] = array_keys($rows) === $selected
        && $rows[$ids[1]]['original'] === array('show_price' => '12 & tax') && $rows[$ids[12]]['original'] === array('show_price' => null)
        && str_contains($html, '12 &amp; tax') && str_contains($html, 'List &lt;Band&gt;') && str_contains($html, '2032-05-06')
        && !str_contains($html, 'List <Band>') && str_contains($html, '24');
    $checks['bulk_review_read_only'] = $before === gigpress_bulk_test_snapshot() && $review['record']['expires'] <= time() + 900;
    $cancel = gigpress_bulk_test_send($review, 'cancel');
    $back = $cancel['state'];
    $checks['bulk_cancel_restores_state'] = $cancel['kind'] === 'navigate' && $back === $second && gigpress_list_page($back)['selected'] === $selected;
    $checks['bulk_cancel_consumes_review'] = is_wp_error(gigpress_bulk_test_send($review, 'cancel')) && $before === gigpress_bulk_test_snapshot();
    return $checks;
}

function gigpress_bulk_calendar_checks() {
    global $wpdb;
    $fixture = gigpress_administration_list_seed(1);
    $id = $fixture['ids'][0];
    $post = wp_insert_post(array('post_title' => 'Linked show announcement', 'post_content' => 'Preserve this content.', 'post_status' => 'draft'));
    $wpdb->update(GIGPRESS_SHOWS, array('show_related' => $post, 'show_time' => '19:30:00'), array('show_id' => $id));
    $observe = static function () use ($id) {
        $state = gigpress_list_state(array('view_show_id' => $id));
        $show = gigpress_list_page($state)['rows'][0];
        $payload = gigpress_calendar_payload($show);
        $revision = gigpress_calendar_revision($show, $payload);
        return array('uids' => array_intersect_key($revision, array_flip(array('regular_uid', 'all_uid', 'stable_uid'))),
            'sequence' => $revision['sequence'], 'status' => $payload['status'], 'start' => $payload['start']);
    };
    $before = gigpress_bulk_test_snapshot();
    $initial = $observe();
    $review = gigpress_bulk_test_review($fixture, array('show_status' => 'cancelled'));
    $checks = array('bulk_calendar_review_stable' => $initial === $observe() && $before === gigpress_bulk_test_snapshot());
    $report = gigpress_bulk_test_send($review, 'confirm');
    $cancelled = $observe();
    $unchanged = $observe();
    $during = gigpress_bulk_test_snapshot();
    gigpress_bulk_test_send($report, 'undo');
    $restored = $observe();
    $checks['bulk_linked_post_unchanged'] = $post > 0 && $before['posts'] === $during['posts'] && $before === gigpress_bulk_test_snapshot()
        && (int) gigpress_trash_row($id)['show_related'] === $post;
    $checks['bulk_calendar_identity_and_revision'] = count($initial['uids']) === 3 && $initial['status'] === 'CONFIRMED'
        && $cancelled === array_replace($initial, array('sequence' => $initial['sequence'] + 1, 'status' => 'CANCELLED'))
        && $unchanged === $cancelled && $restored === array_replace($initial, array('sequence' => $initial['sequence'] + 2));
    return $checks;
}

function gigpress_bulk_integrity_checks() {
    global $wpdb;
    $fixture = gigpress_administration_list_seed(3);
    list($first, $second, $last) = $fixture['ids'];
    $patch = array('show_price' => 'A & B', 'show_tix_phone' => '+41 101');
    $review = gigpress_bulk_test_review($fixture, $patch);
    $before = gigpress_bulk_test_snapshot();
    $checks = array();
    $engine = gigpress_bulk_test_fault($review, 'confirm', static function ($sql) {
        return str_starts_with($sql, 'SHOW TABLE STATUS') && str_contains($sql, GIGPRESS_SHOWS) ? "SELECT 'MyISAM' AS Engine" : $sql;
    });
    $checks['bulk_requires_rollback_support'] = is_wp_error($engine) && $before === gigpress_bulk_test_snapshot()
        && gigpress_bulk_read($review['record']['token']) === $review['record'];
    $other = new wpdb(DB_USER, DB_PASSWORD, DB_NAME, DB_HOST);
    $lock = gigpress_uninstall_lock_name();
    $held = $other->get_var($other->prepare('SELECT GET_LOCK(%s, 0)', $lock));
    $denied = gigpress_bulk_test_send($review, 'confirm');
    $other->get_var($other->prepare('SELECT RELEASE_LOCK(%s)', $lock));
    $other->close();
    $checks['bulk_busy_preserves_review'] = (int) $held === 1 && is_wp_error($denied) && $denied->get_error_code() === 'busy'
        && $before === gigpress_bulk_test_snapshot() && gigpress_bulk_read($review['record']['token']) === $review['record'];
    foreach (array(true, false) as $persistent) {
        $failures = 0;
        $response = gigpress_bulk_test_fault($review, 'confirm', static function ($sql) use ($second, $persistent, &$failures) {
            if (str_starts_with($sql, 'SELECT * FROM ' . GIGPRESS_SHOWS . ' WHERE show_id IN (' . $second . ')')
                && str_ends_with($sql, 'FOR UPDATE') && ($persistent || !$failures)) {
                $failures++;
                return 'SELECT * FROM gigpress_missing_readback_fixture';
            }
            return $sql;
        });
        if ($persistent) {
            $checks['bulk_unverifiable_rollback_aborts'] = $failures === 2 && is_wp_error($response)
                && gigpress_bulk_test_snapshot() === $before && gigpress_bulk_read($review['record']['token']) === $review['record'];
        } else {
            $expected = $before;
            foreach ($expected['shows'] as &$row) if (in_array((int) $row['show_id'], array($first, $last), true)) $row = array_replace($row, $patch);
            unset($row);
            $checks['bulk_isolates_failed_readback'] = $failures === 1 && is_array($response)
                && array_column($response['record']['rows'], 'status') === array('changed', 'failed', 'changed')
                && $expected === gigpress_bulk_test_snapshot();
        }
    }
    return $checks;
}

function gigpress_bulk_large_checks() {
    global $wpdb;
    $fixture = gigpress_administration_list_seed(303);
    $ids = $fixture['ids'];
    $start = gigpress_list_state(array_replace($fixture['state'], array('limit' => 300, 'sort' => 'asc')));
    $wpdb->update(GIGPRESS_SHOWS, array('show_status' => 'soldout', 'show_price' => '14'), array('show_id' => $ids[0]));
    $wpdb->update(GIGPRESS_SHOWS, array('show_status' => 'cancelled', 'show_price' => '18'), array('show_id' => $ids[301]));
    $first = array_slice($ids, 0, 300);
    $checked = array_merge($first, array($ids[301]));
    $before = gigpress_bulk_test_snapshot();
    $second = gigpress_bulk_test_list($start, $first, 'page-2')['state'];
    $draft = gigpress_bulk_test_list($second, array($ids[301]));
    $patch = array('show_status' => 'active', 'show_price' => '20.50', 'show_tix_url' => 'https://tickets.example.org/' . str_repeat('a', 200));
    $review = gigpress_bulk_test_send($draft, 'review', $patch);
    $page = gigpress_administration_list_document(gigpress_bulk_test_html($review));
    $checks = array();
    $checks['bulk_large_preview_compact'] = $page->query('//form//input')->length === 2 && $page->query('//section/h2')->length === 301
        && array_keys($review['record']['rows']) === $checked && $before === gigpress_bulk_test_snapshot();
    $result = gigpress_bulk_test_send($review, 'confirm');
    $expected = $before;
    foreach ($expected['shows'] as &$row) if (in_array((int) $row['show_id'], $checked, true)) $row = array_replace($row, $patch);
    unset($row);
    $checks['bulk_large_exact_ids'] = $expected === gigpress_bulk_test_snapshot() && array_keys($result['record']['rows']) === $checked
        && array_count_values(array_column($result['record']['rows'], 'status')) === array('changed' => 301);
    $undo = gigpress_bulk_test_send($result, 'undo');
    $checks['bulk_large_undo'] = $before === gigpress_bulk_test_snapshot()
        && array_count_values(array_column($undo['record']['rows'], 'undo')) === array('restored' => 301);
    return $checks;
}

function gigpress_bulk_lifetime_checks() {
    global $wpdb;
    $fixture = gigpress_administration_list_seed(3);
    list($id, $second, $third) = $fixture['ids'];
    $state = $fixture['state'];
    $checks = array();
    $wpdb->update(GIGPRESS_SHOWS, array('show_price' => '0', 'show_tix_url' => 'https://tickets.example.org', 'show_tix_phone' => '+41 0'), array('show_id' => $id));
    $original = gigpress_trash_row($id);
    $review = gigpress_bulk_test_review($fixture, array('show_tour_id' => null, 'show_price' => null, 'show_tix_url' => null, 'show_tix_phone' => null), array($id));
    $report = gigpress_bulk_test_send($review, 'confirm');
    $checks['bulk_clears_exact_columns'] = gigpress_trash_row($id) === array_replace($original, array('show_tour_id' => '0', 'show_price' => '',
        'show_tix_url' => '', 'show_tix_phone' => ''));
    $after = gigpress_bulk_test_snapshot();
    $failed = gigpress_bulk_test_fault($report, 'undo', static function ($sql) {
        return str_starts_with($sql, 'UPDATE') && str_contains($sql, 'gigpress_bulk_edit_') && str_contains($sql, 'undo_attempts')
            ? 'SELECT * FROM gigpress_missing_bulk_undo_fixture' : $sql;
    });
    $checks['bulk_undo_journal_rollback'] = is_wp_error($failed) && gigpress_bulk_test_snapshot() === $after
        && gigpress_bulk_read($report['record']['token']) === $report['record'];
    $checks['bulk_reverse_explicit_clears'] = gigpress_bulk_test_send($report, 'undo')['record']['rows'][$id]['undo'] === 'restored'
        && gigpress_trash_row($id) === $original;
    $status = gigpress_bulk_test_send(gigpress_bulk_test_review($fixture, array('show_status' => 'cancelled'), array($id, $second)), 'confirm');
    $preview = gigpress_administration_list_preview(array($id), $state);
    $trashed = gigpress_administration_list_request(gigpress_administration_list_confirmation($preview, array($id), $state));
    $trashKey = gigpress_show_undo_key($id);
    $trashData = get_option($trashKey);
    $undone = gigpress_bulk_test_send($status, 'undo');
    $checks['bulk_undo_separate_from_trash'] = $undone['record']['rows'][$id]['undo'] === 'conflict' && $trashData && get_option($trashKey) === $trashData
        && gigpress_trash_row($id)['show_status'] === 'deleted' && gigpress_trash_row($second)['show_status'] === 'active';
    $undo = gigpress_administration_list_undo_args($trashed['html']);
    gigpress_administration_list_request(array(), $undo, true, 'GET');
    $checks['bulk_trash_recovers_own_status'] = gigpress_trash_row($id)['show_status'] === 'cancelled' && get_option($trashKey) === false;
    $review = gigpress_bulk_test_review($fixture, array('show_price' => '55'), array($third));
    $report = gigpress_bulk_test_send($review, 'confirm');
    $token = $report['record']['token'];
    $key = gigpress_bulk_prefix() . $token;
    $current = gigpress_bulk_test_snapshot();
    do_action('gigpress_bulk_expire', $key);
    $checks['bulk_history_not_expired_early'] = wp_next_scheduled('gigpress_bulk_expire', array($key)) === $report['record']['expires']
        && gigpress_bulk_read($token) === $report['record'];
    gigpress_bulk_test_change_record($report, array('expires' => time()));
    $checks['bulk_expiry_precedes_cleanup'] = !isset(gigpress_bulk_history()[$token]) && is_wp_error(gigpress_bulk_test_send($report, 'undo'))
        && is_wp_error(gigpress_bulk_test_send($report, 'view')) && gigpress_bulk_raw($key) !== null && $current === gigpress_bulk_test_snapshot();
    do_action('gigpress_bulk_expire', $key);
    $checks['bulk_expired_cleanup'] = gigpress_bulk_raw($key) === null && $current === gigpress_bulk_test_snapshot();
    return $checks;
}

function gigpress_bulk_undo_checks() {
    global $wpdb;
    $fixture = gigpress_administration_list_seed(6);
    $target = gigpress_administration_list_seed(1)['state'];
    list($active, $sold, $cancelled, $changed, $failed, $neighbor) = $fixture['ids'];
    $patch = array('show_status' => 'active', 'show_tour_id' => (string) $target['tour_id'], 'show_venue_id' => (string) $target['venue_id'],
        'show_price' => 'CHF 26', 'show_tix_url' => 'https://tickets.example.org/bulk', 'show_tix_phone' => '+41 123');
    $wpdb->update(GIGPRESS_SHOWS, array('show_status' => 'soldout', 'show_price' => '0', 'show_tix_phone' => 'Call', 'show_tix_url' => ''), array('show_id' => $sold));
    $wpdb->update(GIGPRESS_SHOWS, array('show_status' => 'cancelled', 'show_price' => '15', 'show_tix_url' => 'https://old.example.org'), array('show_id' => $cancelled));
    $before = gigpress_bulk_test_snapshot();
    $ids = array_slice($fixture['ids'], 0, 5);
    $review = gigpress_bulk_test_review($fixture, $patch, $ids);
    delete_transient(gigpress_list_selection_key($review['record']['state']['gp_selection']));
    $result = gigpress_bulk_test_send($review, 'confirm');
    $token = $result['record']['token'];
    $expected = $before;
    foreach ($expected['shows'] as &$row) if (in_array((int) $row['show_id'], $ids, true)) $row = array_replace($row, $patch);
    unset($row);
    $checks = array('bulk_all_fields_after_selection_eviction' => $expected === gigpress_bulk_test_snapshot());
    $checks['bulk_history_entry_point'] = str_contains(gigpress_bulk_test_html($result), 'Undo changes');
    if (!$checks['bulk_history_entry_point']) return $checks;
    $other = gigpress_bulk_test_send(gigpress_bulk_test_review($fixture, array('show_price' => '10'), array($neighbor)), 'confirm');
    $owned = gigpress_bulk_history();
    $checks['bulk_history_multiple_operations'] = isset($owned[$token], $owned[$other['record']['token']])
        && $owned[$token]['expires'] - $owned[$token]['created'] === DAY_IN_SECONDS
        && gigpress_bulk_test_send($result, 'view')['record'] === $result['record'];
    $owner = get_current_user_id();
    wp_set_current_user(gigpress_bulk_test_owner());
    $checks['bulk_private_history'] = gigpress_bulk_history() === array() && is_wp_error(gigpress_bulk_test_send($result, 'view'))
        && is_wp_error(gigpress_bulk_test_send($result, 'undo'));
    wp_set_current_user($owner);
    $wpdb->update(GIGPRESS_SHOWS, array('show_notes' => 'Edited after bulk'), array('show_id' => $changed));
    $current = gigpress_bulk_test_snapshot();
    $restored = gigpress_bulk_test_fault($result, 'undo', gigpress_bulk_test_fail_show($failed));
    $expected = $before;
    foreach ($expected['shows'] as $index => &$row) {
        if (in_array((int) $row['show_id'], array($neighbor, $changed, $failed), true)) $row = $current['shows'][$index];
    }
    unset($row);
    $checks['bulk_undo_preserves_later_edit'] = $expected === gigpress_bulk_test_snapshot()
        && array_column($restored['record']['rows'], 'undo') === array('restored', 'restored', 'restored', 'conflict', 'failed');
    $restoredAgain = gigpress_bulk_test_send($restored, 'undo');
    foreach ($expected['shows'] as $index => &$row) if ((int) $row['show_id'] === $failed) $row = $before['shows'][$index];
    unset($row);
    $checks['bulk_undo_only_failed'] = $expected === gigpress_bulk_test_snapshot()
        && array_column($restoredAgain['record']['rows'], 'undo') === array('restored', 'restored', 'restored', 'conflict', 'restored');
    $checks['bulk_undo_once'] = is_wp_error(gigpress_bulk_test_send($result, 'undo')) && $expected === gigpress_bulk_test_snapshot()
        && !str_contains(gigpress_bulk_test_html($restoredAgain), 'Undo changes');
    $checks['bulk_undo_independent_operations'] = gigpress_bulk_test_send($other, 'undo')['record']['rows'][$neighbor]['undo'] === 'restored'
        && gigpress_trash_row($neighbor)['show_price'] === null;
    $missing = gigpress_administration_list_seed(1);
    $result = gigpress_bulk_test_send(gigpress_bulk_test_review($missing, array('show_venue_id' => (string) $target['venue_id'])), 'confirm');
    $wpdb->delete(GIGPRESS_VENUES, array('venue_id' => $missing['state']['venue_id']));
    $current = gigpress_bulk_test_snapshot();
    $checks['bulk_undo_original_venue_gone'] = gigpress_bulk_test_send($result, 'undo')['record']['rows'][$missing['ids'][0]]['undo'] === 'conflict'
        && $current === gigpress_bulk_test_snapshot();
    return $checks;
}

function gigpress_bulk_storage_checks() {
    global $wpdb;
    $fixture = gigpress_administration_list_seed(3);
    list($first, $second, $last) = $fixture['ids'];
    $patch = array('show_price' => '60');
    $review = gigpress_bulk_test_review($fixture, $patch);
    $before = gigpress_bulk_test_snapshot();
    $checks = array();
    foreach (array('INSERT', 'UPDATE') as $operation) {
        $writes = 0;
        $filter = static function ($sql) use ($operation, &$writes) {
            if (str_starts_with($sql, 'UPDATE ' . GIGPRESS_SHOWS . ' ')) $writes++;
            if (str_starts_with($sql, $operation) && str_contains($sql, 'gigpress_bulk_edit_') && str_contains($sql, '_report_')
                && !str_contains($sql, "'cron'")) {
                return 'SELECT * FROM gigpress_missing_bulk_history_fixture';
            }
            return $sql;
        };
        $response = gigpress_bulk_test_fault($review, 'confirm', $filter);
        $checks['bulk_history_failure_at_' . strtolower($operation)] = is_wp_error($response) && $writes === ($operation === 'INSERT' ? 0 : 3);
        $checks['bulk_history_rollback_' . strtolower($operation)] = $before === gigpress_bulk_test_snapshot()
            && gigpress_bulk_read($review['record']['token']) === $review['record'];
    }
    $filter = static function ($sql) use ($first, $last) {
        if (!str_starts_with($sql, 'UPDATE ' . GIGPRESS_SHOWS . ' ')) return $sql;
        if (str_contains($sql, "`show_id` = $first ")) return str_replace("'60'", "'mistake'", $sql);
        if (str_contains($sql, "`show_id` = $last ")) return $sql . ' AND 0';
        return $sql;
    };
    $report = gigpress_bulk_test_fault($review, 'confirm', $filter);
    $expected = $before;
    foreach ($expected['shows'] as &$row) if ((int) $row['show_id'] === $second) $row['show_price'] = '60';
    unset($row);
    $checks['bulk_readback_and_zero_writes'] = array_column($report['record']['rows'], 'status') === array('failed', 'changed', 'failed')
        && $expected === gigpress_bulk_test_snapshot();
    $wpdb->update(GIGPRESS_SHOWS, array('show_notes' => 'New work after failure'), array('show_id' => $first));
    $retry = gigpress_bulk_test_send($report, 'retry');
    $retryResult = gigpress_bulk_test_send($retry, 'confirm');
    $checks['bulk_retry_skips_intervening_edit'] = array_column($retryResult['record']['rows'], 'status') === array('conflict', 'changed')
        && gigpress_trash_row($first)['show_price'] === null && gigpress_trash_row($last)['show_price'] === '60';
    $target = gigpress_administration_list_seed(1)['state'];
    foreach (array('venue', 'tour') as $type) {
        $targetId = $target[$type . '_id'];
        $review = gigpress_bulk_test_review($fixture, array('show_' . $type . '_id' => (string) $targetId, 'show_price' => '70'));
        if ($type === 'venue') $wpdb->update(GIGPRESS_VENUES, array('venue_city' => 'Changed destination'), array('venue_id' => $targetId));
        else $wpdb->update(GIGPRESS_TOURS, array('tour_status' => 'deleted'), array('tour_id' => $targetId));
        $before = gigpress_bulk_test_snapshot();
        $result = gigpress_bulk_test_send($review, 'confirm');
        $checks['bulk_stale_' . $type] = array_column($result['record']['rows'], 'reason') === array_fill(0, 3, 'destination')
            && $before === gigpress_bulk_test_snapshot();
    }
    $review = gigpress_bulk_test_review($fixture, array('show_status' => 'cancelled'));
    gigpress_bulk_test_change_record($review, array('expires' => time()));
    $checks['bulk_expired_confirm_denied'] = is_wp_error(gigpress_bulk_test_send($review, 'confirm')) && $before === gigpress_bulk_test_snapshot();
    return $checks;
}

function gigpress_bulk_test_review($fixture, $patch, $ids = null) {
    $draft = gigpress_bulk_test_list(gigpress_list_state($fixture['state']), $ids ?? $fixture['ids']);
    return gigpress_bulk_test_send($draft, 'review', $patch);
}

function gigpress_bulk_test_fault($page, $command, $filter) {
    add_filter('query', $filter);
    try { return gigpress_bulk_test_send($page, $command); }
    finally { remove_filter('query', $filter); }
}

function gigpress_bulk_test_fail_show($id) {
    return static function ($sql) use ($id) {
        if (preg_match('/^UPDATE\s+' . preg_quote(GIGPRESS_SHOWS, '/') . '\s/i', $sql)
            && preg_match('/\x60show_id\x60\s*=\s*\x27?' . $id . '\b/', $sql)) return 'SELECT * FROM gigpress_missing_bulk_fixture';
        return $sql;
    };
}

function gigpress_bulk_test_owner() {
    $other = get_user_by('login', 'bulk-operator');
    if ($other) return $other->ID;
    $user = new WP_User(wp_create_user('bulk-operator', wp_generate_password(), 'bulk-operator@example.invalid'));
    $user->set_role('administrator');
    return $user->ID;
}

function gigpress_bulk_confirm_checks() {
    global $wpdb;
    $checks = array();
    $fixture = gigpress_administration_list_seed(7);
    list($ok, $same, $later, $gone, $failed, $trash, $neighbor) = $fixture['ids'];
    $patch = array('show_status' => 'soldout', 'show_price' => '32');
    $wpdb->update(GIGPRESS_SHOWS, $patch, array('show_id' => $same));
    $wpdb->update(GIGPRESS_SHOWS, array('show_tix_phone' => '+43 1'), array('show_id' => $ok));
    $review = gigpress_bulk_test_review($fixture, $patch, array_slice($fixture['ids'], 0, 6));
    $wpdb->update(GIGPRESS_SHOWS, array('show_notes' => 'Independent edit'), array('show_id' => $later));
    $wpdb->delete(GIGPRESS_SHOWS, array('show_id' => $gone));
    $wpdb->update(GIGPRESS_SHOWS, array('show_status' => 'deleted'), array('show_id' => $trash));
    $before = gigpress_bulk_test_snapshot();
    $owner = get_current_user_id();
    wp_set_current_user(gigpress_bulk_test_owner());
    $checks['bulk_foreign_confirmation_denied'] = is_wp_error(gigpress_bulk_test_send($review, 'confirm'));
    wp_set_current_user($owner);
    $old = get_option('gigpress_settings');
    update_option('gigpress_settings', array_replace($old, array('user_level' => 'gigpress_missing_capability')));
    $checks['bulk_permission_rechecked'] = is_wp_error(gigpress_bulk_test_send($review, 'confirm'));
    update_option('gigpress_settings', $old);
    $GLOBALS['gigpress_db_bootstrap_result'] = array('status' => 'blocked', 'code' => 'unsafe_metadata');
    $checks['bulk_database_guard'] = is_wp_error(gigpress_bulk_test_send($review, 'confirm'));
    unset($GLOBALS['gigpress_db_bootstrap_result']);
    $post = gigpress_bulk_test_post($review, 'confirm');
    $checks['bulk_rejects_replaced_patch'] = is_wp_error(gigpress_bulk_submit($post + array('gp_values' => array('show_status' => 'active'))));
    $checks['bulk_confirmation_guards_no_writes'] = gigpress_bulk_test_snapshot() === $before;
    $report = gigpress_bulk_test_fault($review, 'confirm', gigpress_bulk_test_fail_show($failed));
    $checks['bulk_report_saved'] = is_array($report) && ($report['record']['stage'] ?? '') === 'report';
    if (!$checks['bulk_report_saved']) return $checks;
    $rows = $report['record']['rows'];
    $checks['bulk_mixed_outcomes'] = array_column($rows, 'status') === array('changed', 'unchanged', 'conflict', 'conflict', 'failed', 'conflict');
    $checks['bulk_only_reviewed_rows'] = array_keys($rows) === array_slice($fixture['ids'], 0, 6) && !isset($rows[$neighbor]);
    $expected = $before;
    foreach ($expected['shows'] as &$row) if ((int) $row['show_id'] === $ok) $row = array_replace($row, $patch);
    unset($row);
    $checks['bulk_preserves_all_other_data'] = gigpress_bulk_test_snapshot() === $expected;
    $checks['bulk_confirm_once'] = is_wp_error(gigpress_bulk_submit($post)) && gigpress_bulk_test_snapshot() === $expected;
    $html = gigpress_bulk_test_html($report);
    $checks['bulk_visible_outcomes'] = str_contains($html, 'Changed') && str_contains($html, 'Unchanged')
        && str_contains($html, 'Conflict') && str_contains($html, 'Failed') && str_contains($html, '#' . $gone);
    $checks['bulk_report_nonautoload'] = $wpdb->get_var($wpdb->prepare("SELECT autoload FROM {$wpdb->options} WHERE option_name = %s",
        gigpress_bulk_prefix() . $report['record']['token'])) === 'no';
    wp_cache_delete(gigpress_bulk_prefix() . $report['record']['token'], 'options');
    $checks['bulk_report_reopens_after_cache_eviction'] = gigpress_bulk_read($report['record']['token']) === $report['record'];
    require_once __DIR__ . '/publication-permissions.php';
    $checks['publication_bulk_retry_denied'] = is_wp_error(gigpress_test_without_publish(static fn() => gigpress_bulk_test_send($report, 'retry')))
        && gigpress_bulk_test_snapshot() === $expected;
    $retry = gigpress_bulk_test_send($report, 'retry');
    $checks['bulk_retry_only_failed'] = str_contains($html, 'Review failed shows') && $retry['record']['ids'] === array($failed)
        && $retry['record']['patch'] === $patch && !str_contains(gigpress_bulk_test_html($retry), 'Edit choices')
        && is_wp_error(gigpress_bulk_test_send($retry, 'correct')) && $expected === gigpress_bulk_test_snapshot();
    gigpress_bulk_test_send($retry, 'cancel');
    $first = gigpress_bulk_test_send($report, 'retry');
    $another = gigpress_bulk_test_send($report, 'retry');
    $wpdb->update(GIGPRESS_SHOWS, array('show_price' => '42'), array('show_id' => $ok));
    $expected = gigpress_bulk_test_snapshot();
    foreach ($expected['shows'] as &$row) if ((int) $row['show_id'] === $failed) $row = array_replace($row, $patch);
    unset($row);
    $retried = gigpress_bulk_test_send($first, 'confirm');
    $checks['bulk_retry_new_result'] = $retried['record']['rows'][$failed]['status'] === 'changed'
        && $retried['record']['token'] !== $report['record']['token'] && $expected === gigpress_bulk_test_snapshot();
    $checks['bulk_retry_claimed_once'] = is_wp_error(gigpress_bulk_test_send($another, 'confirm'))
        && is_wp_error(gigpress_bulk_test_send($report, 'retry')) && is_wp_error(gigpress_bulk_test_send($retried, 'retry'))
        && gigpress_bulk_read($report['record']['token'])['retried'] === $retried['record']['token']
        && $expected === gigpress_bulk_test_snapshot();
    return $checks;
}

function gigpress_bulk_test_change_record($page, $fields) {
    global $wpdb;
    $key = gigpress_bulk_prefix() . $page['record']['token'];
    $wpdb->update($wpdb->options, array('option_value' => json_encode(array_replace($page['record'], $fields))), array('option_name' => $key));
}

function gigpress_bulk_field_checks() {
    global $wpdb;
    $fixture = gigpress_administration_list_seed();
    $state = gigpress_list_state($fixture['state']);
    $dest = gigpress_administration_list_seed(1)['state'];
    $wpdb->insert(GIGPRESS_TOURS, array('tour_name' => 'Unavailable tour', 'tour_status' => 'deleted'));
    $inactive = (string) $wpdb->insert_id;
    $before = gigpress_bulk_test_snapshot();
    $draft = gigpress_bulk_test_list($state, $fixture['ids']);
    $checks = array();
    $changes = array('show_status' => 'soldout', 'show_tour_id' => (string) $dest['tour_id'], 'show_venue_id' => (string) $dest['venue_id'],
        'show_price' => '0', 'show_tix_url' => 'https://tickets.example.org/1?a=1&b=2', 'show_tix_phone' => '+43 1234');
    $valid = gigpress_bulk_test_post($draft, 'review', $changes);
    foreach (array('empty' => array(), 'blank' => array('show_price' => '  '), 'blank_phone' => array('show_tix_phone' => ''),
        'too_long' => array('show_price' => str_repeat('å', 256)), 'venue_required' => array('show_venue_id' => null),
        'missing_venue' => array('show_venue_id' => '2147483647'), 'inactive_tour' => array('show_tour_id' => $inactive),
        'bad_id' => array('show_tour_id' => '01'), 'wrong_status' => array('show_status' => 'deleted'),
        'status_required' => array('show_status' => null), 'nested' => array('show_price' => array('12')),
        'unknown' => array('show_date' => '2030-01-01'), 'url_scheme' => array('show_tix_url' => 'ftp://example.org/'),
        'url_relative' => array('show_tix_url' => '/tickets/'), 'url_credentials' => array('show_tix_url' => 'https://a:b@example.org')) as $name => $patch) {
        $response = gigpress_bulk_test_send($draft, 'review', $patch);
        $checks['bulk_invalid_' . $name] = is_wp_error($response['error'] ?? null) && $response['record'] === $draft['record'];
    }
    foreach (array('missing_mode', 'missing_value', 'invalid_mode', 'nested_mode', 'nested_values', 'unknown_mode') as $case) {
        $post = $valid;
        if ($case === 'missing_mode') unset($post['gp_modes']['show_status']);
        if ($case === 'missing_value') unset($post['gp_values']['show_status']);
        if ($case === 'invalid_mode') $post['gp_modes']['show_price'] = 'delete';
        if ($case === 'nested_mode') $post['gp_modes']['show_price'] = array('keep');
        if ($case === 'nested_values') $post['gp_values'] = 'bad';
        if ($case === 'unknown_mode') $post['gp_modes']['show_related'] = 'set';
        $checks['bulk_' . $case] = is_wp_error(gigpress_bulk_submit($post)['error'] ?? null);
    }
    $checks['bulk_refuses_partial_and_forged'] = is_wp_error(gigpress_bulk_submit(array_replace($valid, array('gp_complete' => ''))))
        && is_wp_error(gigpress_bulk_submit(array_replace($valid, array('show_id' => $fixture['ids']))))
        && is_wp_error(gigpress_bulk_submit(array_replace($valid, array('gp_command' => array('review' => 'bad')))));
    $_SERVER['REQUEST_METHOD'] = 'GET';
    $checks['bulk_post_only'] = is_wp_error(gigpress_bulk_submit($valid));
    $_SERVER['REQUEST_METHOD'] = 'POST';
    $review = gigpress_bulk_submit($valid);
    $checks['bulk_six_choices'] = $review['record']['stage'] === 'review' && $review['record']['patch'] === $changes
        && count($review['record']['rows'][$fixture['ids'][0]]['original']) === 6 && is_wp_error(gigpress_bulk_submit($valid));
    $edit = gigpress_bulk_test_send($review, 'correct');
    $checks['bulk_correct_revokes_old_review'] = $edit['record']['patch'] === $changes && is_wp_error(gigpress_bulk_test_send($review, 'cancel'));
    $html = gigpress_bulk_test_html($edit);
    $checks['bulk_correct_keeps_fields'] = gigpress_administration_list_document($html)->query('//select/option[@value="set" and @selected]')->length === 6
        && str_contains($html, 'tickets.example.org/1?a=1&amp;b=2');
    $clear = gigpress_bulk_test_send($edit, 'review', array('show_tour_id' => null, 'show_price' => null, 'show_tix_url' => null, 'show_tix_phone' => null));
    $checks['bulk_explicit_clears'] = $clear['record']['patch'] === array('show_tour_id' => '0', 'show_price' => '', 'show_tix_url' => '', 'show_tix_phone' => '');
    gigpress_bulk_test_change_record($clear, array('site' => get_current_blog_id() + 1));
    $checks['bulk_site_boundary'] = is_wp_error(gigpress_bulk_test_send($clear, 'correct'));
    gigpress_bulk_test_change_record($clear, array('expires' => time() - 1));
    $checks['bulk_review_expiry'] = is_wp_error(gigpress_bulk_test_send($clear, 'correct'));
    $checks['bulk_correction_abandonment_read_only'] = gigpress_bulk_test_snapshot() === $before;
    return $checks;
}
