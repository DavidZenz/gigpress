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
        return $checks;
    } finally {
        if ($method === null) unset($_SERVER['REQUEST_METHOD']);
        else $_SERVER['REQUEST_METHOD'] = $method;
        list($_GET, $_POST, $_REQUEST) = $original;
        update_option('timezone_string', $tz);
    }
}
