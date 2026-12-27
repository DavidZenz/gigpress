<?php
/** Real admin requests on the compatibility site's private fixtures. */
function gigpress_international_dates(array $input): array {
    global $wpdb;
    $wpdb->insert(GIGPRESS_VENUES, array('venue_name' => 'The Clock', 'venue_city' => 'Brooklyn', 'venue_country' => 'US',
        'venue_timezone' => 'America/New_York'));
    $ny = (string) $wpdb->insert_id;
    $local = $input['show_venue_id'];
    $input = array_replace($input, array('show_venue_id' => $ny, 'clock' => '02:30:17', 'dates' => "2027-03-14\n2027-03-28\n2027-10-31"));
    $checks = array();
    try {
        $page = gigpress_dates_send('review', array(), $input);
        $review = $page['record'];
        $checks['dates_venue_zone_transitions'] = array_column($review['rows'], 'state') === array('invalid', 'ready', 'ready')
            && str_contains($page['html'], 'America/New_York') && str_contains($page['html'], '2027-03-28 06:30:17 UTC')
            && str_contains($page['html'], 'UTC-04:00') && !str_contains($page['html'], 'gp_dates[confirm]');
        if (!$checks['dates_venue_zone_transitions']) return $checks;
        $fixed = gigpress_dates_send('update_0', $review, array('clock' => '02:30:17', 'venue' => $ny, 'timezone' => ''));
        $checks['dates_zone_correction'] = array_column($fixed['record']['rows'], 'timezone') === array('', 'America/New_York', 'America/New_York')
            && str_contains($fixed['html'], '2027-03-14 01:30:17 UTC') && str_contains($fixed['html'], 'gp_dates[confirm]');
        gigpress_dates_send('cancel', $fixed['record']);
        $fold = gigpress_dates_send('review', array(), array_replace($input, array('clock' => '01:30', 'dates' => '2027-11-06', 'length' => '2')));
        $checks['dates_zone_end_fold'] = ($fold['record']['rows'][0]['state'] ?? '') === 'invalid'
            && str_contains($fold['html'], 'occurs twice on 2027-11-07') && str_contains($fold['html'], 'America/New_York');
        gigpress_dates_send('cancel', $fold['record']);
        $halfHour = gigpress_dates_send('review', array(), array_replace($input, array('timezone' => 'Australia/Lord_Howe',
            'clock' => '02:15:17', 'dates' => "2027-10-03\n2027-10-04")));
        $checks['dates_zone_partial_gap'] = array_column($halfHour['record']['rows'], 'state') === array('invalid', 'ready')
            && str_contains($halfHour['html'], 'does not exist on 2027-10-03 in Australia/Lord_Howe')
            && str_contains($halfHour['html'], '2027-10-03 15:15:17 UTC') && str_contains($halfHour['html'], 'UTC+11:00');
        gigpress_dates_send('cancel', $halfHour['record']);
        $bad = gigpress_dates_send('review', array(), array_replace($input, array('timezone' => '+01:00')));
        $checks['dates_zone_reject_invalid'] = !empty($bad['errors']['timezone']) && !isset($bad['record']['token']);

        $input = array_replace($input, array('dates' => "2027-07-14\n2027-07-15\n2027-07-16", 'clock' => '20:00:37', 'length' => '2'));
        $start = gigpress_dates_send('review', array(), $input)['record'];
        $second = gigpress_dates_send('update_1', $start, array('venue' => $local, 'clock' => '20:00:37', 'timezone' => 'Europe/London'))['record'];
        $third = gigpress_dates_send('update_2', $second, array('venue' => $local, 'clock' => '', 'timezone' => 'venue'));
        $checks['dates_zone_mixed_review'] = array_column($third['record']['rows'], 'timezone') === array('America/New_York', 'Europe/London', '')
            && str_contains($third['html'], '2027-07-15 00:00:37 UTC') && str_contains($third['html'], '2027-07-16 19:00:37 UTC')
            && str_contains($third['html'], 'Time not specified') && !str_contains($third['html'], '00:00:01');
        $partial = gigpress_dates_fault($third['record'], static fn($sql) => str_starts_with($sql, 'INSERT INTO ' . GIGPRESS_SHOWS . ' ')
            ? str_replace("'Europe/London'", "'UTC'", $sql) : $sql);
        $report = $partial['record'];
        $checks['dates_zone_rollback'] = array_column($report['rows'], 'state') === array('saved', 'failed', 'saved');
        if (!$checks['dates_zone_rollback']) return $checks;
        $retry = gigpress_dates_send('retry', $report)['record'];
        $saved = gigpress_dates_send('confirm', $retry)['record'];
        $actual = $wpdb->get_results("SELECT show_date,show_expire,show_time,show_timezone FROM " . GIGPRESS_SHOWS
            . " WHERE show_date BETWEEN '2027-07-14' AND '2027-07-16' ORDER BY show_date", ARRAY_N);
        $checks['dates_zone_retry_exact'] = array_column($saved['rows'], 'state') === array('saved') && $actual === array(
            array('2027-07-14', '2027-07-15', '20:00:37', 'America/New_York'), array('2027-07-15', '2027-07-16', '20:00:37', 'Europe/London'),
            array('2027-07-16', '2027-07-17', '00:00:01', ''));
        $input['dates'] = "2027-07-14\n2027-07-20\n2027-07-21\n2027-07-21";
        $review = gigpress_dates_send('review', array(), $input)['record'];
        $changed = gigpress_dates_send('update_1', $review, array('venue' => $local, 'clock' => '00:00', 'timezone' => 'UTC'))['record'];
        $wpdb->update(GIGPRESS_VENUES, array('venue_timezone' => 'Asia/Tokyo'), array('venue_id' => $ny));
        $result = gigpress_dates_send('confirm', $changed);
        $checks['dates_zone_venue_recheck'] = array_column($result['record']['rows'], 'state') === array('existing', 'saved', 'unavailable', 'duplicate')
            && $wpdb->get_var("SELECT show_timezone FROM " . GIGPRESS_SHOWS . " WHERE show_date = '2027-07-14'") === 'America/New_York';
        $input['dates'] = "2027-07-25\n2027-07-26";
        $review = gigpress_dates_send('review', array(), $input)['record'];
        $changed = gigpress_dates_send('update_1', $review, array('venue' => $ny, 'clock' => '20:00', 'timezone' => ''))['record'];
        update_option('timezone_string', 'Europe/London');
        $result = gigpress_dates_send('confirm', $changed);
        $checks['dates_zone_site_recheck'] = array_column($result['record']['rows'] ?? array(), 'state') === array('saved', 'unavailable');
        update_option('timezone_string', '');
        $offset = static fn() => 5.75;
        add_filter('pre_option_gmt_offset', $offset, 99);
        try {
            $review = gigpress_dates_send('review', array(), array_replace($input, array('timezone' => '')))['record'];
            $manual = gigpress_dates_send('update_0', $review, array('venue' => $ny, 'clock' => '20:00:37', 'timezone' => 'UTC'));
            $checks['dates_zone_manual_site'] = array_column($manual['record']['rows'], 'timezone') === array('UTC', '')
                && str_contains($manual['html'], 'WordPress site time (+05:45)') && str_contains($manual['html'], '2027-07-26 14:15:37 UTC')
                && str_contains($manual['html'], '2027-07-25 20:00:37 UTC');
            gigpress_dates_send('cancel', $manual['record']);
        } finally {
            remove_filter('pre_option_gmt_offset', $offset, 99);
        }
        return $checks;
    } finally {
        update_option('timezone_string', 'Europe/Vienna');
        $wpdb->delete(GIGPRESS_SHOWS, array('show_venue_id' => $ny));
        $wpdb->delete(GIGPRESS_VENUES, array('venue_id' => $ny));
    }
}

function gigpress_international_bulk(): array {
    global $wpdb;
    $site = get_option('timezone_string');
    $checks = array();
    try {
        update_option('timezone_string', 'Europe/Vienna');
        $fixture = gigpress_administration_list_seed(4);
        list($first, $second, $last, $neighbor) = $fixture['ids'];
        $venue = $fixture['state']['venue_id'];
        $wpdb->update(GIGPRESS_VENUES, array('venue_timezone' => 'Europe/London'), array('venue_id' => $venue));
        $wpdb->insert(GIGPRESS_VENUES, array('venue_name' => 'West Stage', 'venue_city' => 'New York', 'venue_country' => 'US',
            'venue_timezone' => 'America/New_York'));
        $other = (string) $wpdb->insert_id;
        foreach (array($first => 'Europe/Vienna', $second => '', $last => 'UTC') as $id => $zone) {
            $wpdb->update(GIGPRESS_SHOWS, array('show_date' => '2027-03-13', 'show_expire' => '2027-03-14', 'show_multi' => '1',
                'show_time' => $id === $first ? '02:30:27' : ($id === $second ? '20:00:17' : '00:00:01'),
                'show_timezone' => $zone), array('show_id' => $id));
        }
        $ids = array($first, $second, $last);
        $before = gigpress_bulk_test_snapshot();
        // A 2.8 form did not have either timezone input. A partial control pair is still invalid.
        $draft = gigpress_bulk_test_list(gigpress_list_state($fixture['state']), $ids);
        $legacy = gigpress_bulk_test_post($draft, 'review', array('show_venue_id' => $other));
        unset($legacy['gp_modes']['show_timezone']);
        $incomplete = gigpress_bulk_patch($legacy['gp_modes'], $legacy['gp_values']);
        unset($legacy['gp_values']['show_timezone']);
        $review = gigpress_bulk_submit($legacy);
        $checks['bulk_zone_upgrade_form'] = is_wp_error($incomplete)
            && ($review['record']['patch'] ?? null) === array('show_venue_id' => $other);
        $html = gigpress_bulk_test_html($review);
        $checks['bulk_zone_keep_preview'] = str_contains($html, 'WordPress site time (Europe/Vienna)')
            && str_contains($html, '2027-03-14 19:00:17 UTC') && str_contains($html, 'Time not specified') && $before === gigpress_bulk_test_snapshot();
        if (!$checks['bulk_zone_keep_preview']) return $checks;
        $result = gigpress_bulk_test_send($review, 'confirm');
        $shows = gigpress_bulk_records(GIGPRESS_SHOWS, 'show_id', $fixture['ids'], false);
        $checks['bulk_zone_keep_on_move'] = array_column($shows, 'show_timezone') === array('Europe/Vienna', '', 'UTC', '')
            && array_column($shows, 'show_venue_id') === array($other, $other, $other, (string) $venue);
        gigpress_bulk_test_send($result, 'undo');
        $checks['bulk_zone_undo_venue'] = $before === gigpress_bulk_test_snapshot();
        $patch = array('show_venue_id' => $other, 'show_timezone' => 'venue');
        $review = gigpress_bulk_test_review($fixture, $patch, $ids);
        $html = gigpress_bulk_test_html($review);
        $checks['bulk_zone_copy_preview'] = array_column($review['record']['rows'], 'status') === array('conflict', 'pending', 'pending')
            && str_contains($html, 'does not exist on 2027-03-14 in America/New_York')
            && str_contains($html, '2027-03-14 01:00:17 UTC') && str_contains($html, '2027-03-15 00:00:17 UTC');
        $result = gigpress_bulk_test_send($review, 'confirm');
        $shows = gigpress_bulk_records(GIGPRESS_SHOWS, 'show_id', $fixture['ids'], false);
        $checks['bulk_zone_resolved_write'] = array_column($shows, 'show_timezone') === array('Europe/Vienna', 'America/New_York', 'America/New_York', '')
            && $shows[$first]['show_venue_id'] === (string) $venue && $shows[$second]['show_time'] === '20:00:17' && $shows[$last]['show_time'] === '00:00:01';
        $wpdb->update(GIGPRESS_SHOWS, array('show_timezone' => 'Asia/Tokyo'), array('show_id' => $last));
        $undo = gigpress_bulk_test_send($result, 'undo');
        $shows = gigpress_bulk_records(GIGPRESS_SHOWS, 'show_id', $fixture['ids'], false);
        $checks['bulk_zone_undo_later_edit'] = array_column($undo['record']['rows'], 'undo') === array('restored', 'conflict')
            && $shows[$second]['show_timezone'] === '' && $shows[$second]['show_venue_id'] === (string) $venue
            && $shows[$last]['show_timezone'] === 'Asia/Tokyo' && $shows[$last]['show_venue_id'] === $other;
        unset($fixture['state']['venue_id']);
        $review = gigpress_bulk_test_review($fixture, array('show_timezone' => 'venue'), array($first, $last));
        $result = gigpress_bulk_test_send($review, 'confirm');
        $shows = gigpress_bulk_records(GIGPRESS_SHOWS, 'show_id', $ids, false);
        $checks['bulk_zone_each_venue'] = array_column($shows, 'show_timezone') === array('Europe/London', '', 'America/New_York');
        gigpress_bulk_test_send($result, 'undo');
        $review = gigpress_bulk_test_review($fixture, array('show_timezone' => 'site'), array($first));
        $result = gigpress_bulk_test_send($review, 'confirm');
        $checks['bulk_zone_choose_site'] = gigpress_bulk_records(GIGPRESS_SHOWS, 'show_id', $ids, false)[$first]['show_timezone'] === '';
        gigpress_bulk_test_send($result, 'undo');
        $bad = gigpress_bulk_test_review($fixture, array('show_timezone' => 'CET'), array($first));
        $checks['bulk_zone_no_abbreviations'] = isset($bad['error']) && $bad['error']->get_error_code() === 'show_timezone';
        $review = gigpress_bulk_test_review($fixture, array('show_timezone' => 'Asia/Kathmandu'), $ids);
        update_option('timezone_string', 'America/Toronto');
        $result = gigpress_bulk_test_fault($review, 'confirm', gigpress_bulk_test_fail_show($last));
        $checks['bulk_zone_stale_site'] = array_column($result['record']['rows'], 'status') === array('changed', 'conflict', 'failed');
        $retry = gigpress_bulk_test_send($result, 'retry');
        $saved = gigpress_bulk_test_send($retry, 'confirm');
        $shows = gigpress_bulk_records(GIGPRESS_SHOWS, 'show_id', $fixture['ids'], false);
        $checks['bulk_zone_retry_one'] = array_keys($saved['record']['rows']) === array($last)
            && array_column($shows, 'show_timezone') === array('Asia/Kathmandu', '', 'Asia/Kathmandu', '');
        $review = gigpress_bulk_test_review($fixture, $patch, array($second));
        $wpdb->update(GIGPRESS_VENUES, array('venue_timezone' => 'UTC'), array('venue_id' => $other));
        $before = gigpress_bulk_test_snapshot();
        $result = gigpress_bulk_test_send($review, 'confirm');
        $checks['bulk_zone_stale_destination'] = $result['record']['rows'][$second]['status'] === 'conflict' && $before === gigpress_bulk_test_snapshot();
        $review = gigpress_bulk_test_review($fixture, array('show_timezone' => 'Europe/Paris'), array($second, $last));
        $applied = gigpress_bulk_test_send($review, 'confirm');
        update_option('timezone_string', 'Europe/Vienna');
        $undo = gigpress_bulk_test_send($applied, 'undo');
        $shows = gigpress_bulk_records(GIGPRESS_SHOWS, 'show_id', array($second, $last), false);
        $checks['bulk_zone_undo_stale_site'] = array_column($undo['record']['rows'], 'undo') === array('conflict', 'restored')
            && array_column($shows, 'show_timezone') === array('Europe/Paris', 'Asia/Kathmandu');
        return $checks;
    } finally {
        update_option('timezone_string', $site);
    }
}

function gigpress_international_moves(): array {
    global $wpdb;
    $site = get_option('timezone_string');
    $checks = array();
    try {
        update_option('timezone_string', 'Europe/Vienna');
        $fixture = gigpress_move_test_seed(array(
            array('2027-03-13', '02:30:01'), array('2027-03-27', '02:30:02'), array('2027-10-30', '02:30:03'),
            array('2027-11-06', '01:30:04'), array('2027-03-12', '02:30:05', '2027-03-13'),
            array('2027-03-12', '20:00:17', '2027-03-13'), array('2027-03-13', '00:00:01', '2027-03-16'),
            array('2027-03-13', '00:00:00'), array('2027-03-13', '02:30:09'), array('2027-10-02', '02:15:00')));
        $ids = $fixture['ids'];
        foreach ($ids as $i => $id) {
            $wpdb->update(GIGPRESS_SHOWS, array('show_timezone' => match ($i) {
                8 => '', 9 => 'Australia/Lord_Howe', default => 'America/New_York',
            }, 'show_multi' => in_array($i, array(4,5,6), true) ? 1 : 0), array('show_id' => $id));
        }
        $before = gigpress_bulk_records(GIGPRESS_SHOWS, 'show_id', $ids, false);
        $review = gigpress_move_test_review($fixture);
        $rows = $review['record']['rows'];
        $html = gigpress_move_test_html($review);
        $checks['move_zone_dst_dates'] = array_column($rows, 'status') === array('conflict', 'pending', 'pending',
            'conflict', 'conflict', 'pending', 'pending', 'pending', 'pending', 'conflict')
            && str_contains($html, 'occurs twice on 2027-11-07 in America/New_York')
            && str_contains($html, 'does not exist on 2027-10-03 in Australia/Lord_Howe');
        if (!$checks['move_zone_dst_dates']) return $checks;
        $checks['move_zone_boundary_previews'] = str_contains($html, '2027-03-14 01:00:17 UTC')
            && str_contains($html, '2027-03-15 00:00:17 UTC') && str_contains($html, 'UTC-05:00') && str_contains($html, 'UTC-04:00')
            && str_contains($html, 'Time not specified') && str_contains($html, '00:00:00');
        $result = gigpress_move_test_send($review, 'confirm');
        $expected = $before;
        foreach (array(1,2,5,6,7,8) as $index) {
            foreach (array('show_date','show_expire') as $column) {
                $expected[$ids[$index]][$column] = gmdate('Y-m-d', strtotime($before[$ids[$index]][$column] . ' UTC +1 day'));
            }
        }
        $checks['move_zone_exact_rows'] = gigpress_bulk_records(GIGPRESS_SHOWS, 'show_id', $ids, false) === $expected;
        $undo = gigpress_move_test_send($result, 'undo');
        $checks['move_zone_exact_undo'] = gigpress_bulk_records(GIGPRESS_SHOWS, 'show_id', $ids, false) === $before
            && array_count_values(array_column($undo['record']['rows'], 'undo')) === array('restored' => 6);

        $fixture = gigpress_move_test_seed(array(array('2027-07-14'), array('2027-07-15'), array('2027-07-17'), array('2027-07-19')));
        list($one, $two, $three, $four) = $fixture['ids'];
        foreach (array($one => 'America/New_York', $three => 'Asia/Kathmandu', $four => 'UTC') as $id => $zone) {
            $wpdb->update(GIGPRESS_SHOWS, array('show_timezone' => $zone), array('show_id' => $id));
        }
        $before = gigpress_bulk_records(GIGPRESS_SHOWS, 'show_id', $fixture['ids'], false);
        $review = gigpress_move_test_review($fixture);
        update_option('timezone_string', 'Asia/Tokyo');
        $result = gigpress_move_test_send($review, 'confirm');
        $checks['move_zone_linked_stale_site'] = array_column($result['record']['rows'] ?? array(), 'status') === array('conflict','conflict','changed','changed')
            && $result['record']['rows'][$one]['reason'] === 'linked' && $result['record']['rows'][$two]['reason'] === 'stale_clock';
        if (!$checks['move_zone_linked_stale_site']) return $checks;
        update_option('timezone_string', 'Europe/London');
        $wpdb->update(GIGPRESS_SHOWS, array('show_timezone' => 'Europe/Paris'), array('show_id' => $three));
        $undo = gigpress_move_test_send($result, 'undo');
        $shows = gigpress_bulk_records(GIGPRESS_SHOWS, 'show_id', $fixture['ids'], false);
        $checks['move_zone_independent_undo'] = array_column($undo['record']['rows'], 'undo') === array('conflict', 'restored')
            && $shows[$one] === $before[$one] && $shows[$two] === $before[$two] && $shows[$four] === $before[$four]
            && $shows[$three]['show_date'] === '2027-07-18' && $shows[$three]['show_timezone'] === 'Europe/Paris';
        $review = gigpress_move_test_review($fixture, 1, array($one, $two, $four));
        $result = gigpress_move_test_send($review, 'confirm');
        update_option('timezone_string', 'UTC');
        $undo = gigpress_move_test_send($result, 'undo');
        $checks['move_zone_linked_undo_site'] = array_column($undo['record']['rows'], 'undo') === array('conflict', 'conflict', 'restored')
            && $undo['record']['rows'][$one]['undo_problem']['reason'] === 'linked';
        return $checks;
    } finally {
        update_option('timezone_string', $site);
    }
}
