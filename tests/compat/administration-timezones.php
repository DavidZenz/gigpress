<?php
/** Drive the same non-scripted preview, validation, save and retry paths as an administrator. */
function gigpress_timezone_entry_checks(array $base): array {
	global $wpdb, $gpo;
	$checks = array();
	$site = get_option('timezone_string');
	$settings = get_option('gigpress_settings');
	$admin = get_current_user_id();
	$original = $gpo;
	$read = static function ($id) use ($wpdb) {
		return $wpdb->get_row($wpdb->prepare('SELECT * FROM ' . GIGPRESS_SHOWS . ' WHERE show_id=%d', $id));
	};
	$venueZone = static function ($id) use ($wpdb) {
		return $wpdb->get_row($wpdb->prepare('SELECT venue_timezone FROM ' . GIGPRESS_VENUES . ' WHERE venue_id=%d', $id))->venue_timezone ?? null;
	};
	$venue = static function (array $inputs) {
		$_POST = wp_slash($inputs);
		$_POST['_wpnonce'] = wp_create_nonce('gigpress-action');
		$_GET = array();
		$_REQUEST = $_POST;
		ob_start();
		gigpress_venues();
		return ob_get_clean();
	};
	$preview = static function (array $fields) {
		$result = gigpress_administration_entry_request(array('gp_preview_time' => '1') + $fields, true);
		preg_match('/name="gp_time_confirm" value="([^"]*)"/', $result['html'], $match);
		return [$result, $match[1] ?? ''];
	};
	$save = static function (array $fields) use ($preview) {
		[, $token] = $preview($fields);
		return gigpress_administration_entry_request(array('gp_time_confirm' => $token) + $fields, true)['outcome'];
	};
	try {
		update_option('timezone_string', 'Europe/Vienna');
		$add = array_merge($base, array('show_date' => '2027-07-15', 'gp_hh' => '20', 'gp_min' => '00', 'gp_sec' => '00',
			'show_timezone' => 'venue', 'venue_name' => 'Brooklyn Hall', 'venue_city' => 'New York', 'venue_country' => 'US',
			'venue_timezone' => 'America/New_York', 'show_venue_id' => 'new', 'show_related' => 'new', 'show_related_date' => 'show'));
		$before = gigpress_administration_entry_snapshot();
		[$view, $token] = $preview($add);
		$checks['clock_preview_is_read_only'] = ($view['outcome']['status'] ?? '') === 'preview' && $token !== ''
			&& $before === gigpress_administration_entry_snapshot();
		$checks['clock_preview_utc_site_and_offset'] = str_contains($view['html'], '2027-07-16 00:00:00')
			&& str_contains($view['html'], '2027-07-16 02:00:00') && str_contains($view['html'], 'UTC-04:00');
		if (!$checks['clock_preview_is_read_only']) return $checks;
		require_once __DIR__ . '/upgrade-preservation-crud.php';
		$checks['clock_preview_requires_nonce'] = gigpress_upgrade_preservation_nonce_blocks_request('gigpress_add_show',
			array('gp_preview_time' => '1') + $add) && $before === gigpress_administration_entry_snapshot();
		foreach (array('missing' => array(), 'wrong' => array('gp_time_confirm' => 'invalid'),
			'clock' => array('gp_time_confirm' => $token, 'gp_min' => '15'),
			'zone' => array('gp_time_confirm' => $token, 'show_timezone' => 'UTC')) as $reason => $change) {
			$review = gigpress_administration_entry_request($change + $add, true);
			$checks['clock_review_' . $reason] = $review['outcome']['status'] === 'preview'
				&& !empty($review['outcome']['review_changed']) && $before === gigpress_administration_entry_snapshot();
		}
		$created = gigpress_administration_entry_request(array('gp_time_confirm' => $token) + $add, true)['outcome'];
		$show = $read($created['show_id'] ?? 0);
		$checks['inline_default_saved_once'] = $show && $show->show_timezone === 'America/New_York'
			&& $venueZone($show->show_venue_id) === 'America/New_York' && $show->show_time === '20:00:00';
		if (!$show) return $checks;
		$post = get_post((int) $show->show_related);
		$checks['related_post_follows_instant'] = $post && $post->post_date === '2027-07-16 02:00:00'
			&& $post->post_date_gmt === '2027-07-16 00:00:00';
		$venueEdit = array_merge($add, array('gpaction' => 'update', 'venue_id' => $show->show_venue_id, 'venue_timezone' => 'Europe/London'));
		$venue($venueEdit);
		$checks['venue_edit_independent'] = $venueZone($show->show_venue_id) === 'Europe/London' && $show == $read($show->show_id);
		$edit = array_merge($base, array('gpaction' => 'update', 'show_id' => $show->show_id,
			'show_date' => '2027-07-15', 'gp_hh' => '20', 'gp_min' => '00', 'gp_sec' => '00',
			'show_related' => $show->show_related, 'show_notes' => 'Only notes and venue changed'));
		$old = gigpress_administration_entry_request($edit, true);
		$checks['old_form_preserves_choice_across_venue_switch'] = $old['outcome']['status'] === 'saved'
			&& $read($show->show_id)->show_timezone === 'America/New_York';
		foreach (array('edit','copy') as $action) {
			$html = gigpress_administration_entry_request(array(), true, array('gpaction' => $action, 'show_id' => $show->show_id))['html'];
			$checks[$action . '_selected_stored_zone'] = preg_match('/value="America\/New_York" selected=[\'"]selected[\'"]/', $html) === 1;
		}
		$apply = array_merge($edit, array('show_venue_id' => $show->show_venue_id, 'show_timezone' => 'venue'));
		[, $oldToken] = $preview($apply);
		$venue(array_merge($venueEdit, array('venue_timezone' => 'Asia/Kathmandu')));
		$before = gigpress_administration_entry_snapshot();
		$stale = gigpress_administration_entry_request(array('gp_time_confirm' => $oldToken) + $apply, true);
		$checks['stale_venue_preview_requires_review'] = $stale['outcome']['status'] === 'preview'
			&& $before === gigpress_administration_entry_snapshot() && str_contains($stale['html'], 'UTC+05:45');
		$changed = $save($apply);
		$row = $read($show->show_id);
		$checks['reapply_default_preserves_ticket'] = $changed['status'] === 'saved' && $row->show_timezone === 'Asia/Kathmandu'
			&& $row->show_date === '2027-07-15' && $row->show_time === '20:00:00' && gigpress_event_dates($row)['ical_start'] === '20270715T141500Z';
		$checks['existing_related_post_unchanged'] = $post && get_post((int) $row->show_related)->post_date_gmt === $post->post_date_gmt;
		$reset = $save(array('show_timezone' => '') + $edit);
		$checks['explicit_reset_to_site'] = $reset['status'] === 'saved' && $read($show->show_id)->show_timezone === '';
		$override = $save(array('show_timezone' => 'UTC') + $edit);
		$checks['named_override'] = $override['status'] === 'saved' && $read($show->show_id)->show_timezone === 'UTC';
		$venue(array_merge($venueEdit, array('venue_timezone' => '')));
		$checks['clear_venue_default_only'] = $venueZone($show->show_venue_id) === '' && $read($show->show_id)->show_timezone === 'UTC';
		$before = gigpress_administration_entry_snapshot();
		foreach (array('Europe/Wrong', 'EST', '+03:00', array('UTC'), "UTC\0", '"><em>unsafe</em>') as $index => $invalid) {
			$bad = gigpress_administration_entry_request(array_merge($add, array('show_timezone' => $invalid)), true);
			$checks['bad_show_zone_' . $index] = isset($bad['outcome']['field_errors']['show_timezone'])
				&& !str_contains($bad['html'], '<em>unsafe</em>') && $before === gigpress_administration_entry_snapshot();
			$html = $venue(array_merge($venueEdit, array('venue_timezone' => $invalid)));
			$checks['bad_venue_zone_' . $index] = str_contains($html, 'venue_timezone-error')
				&& !str_contains($html, '<em>unsafe</em>') && $before === gigpress_administration_entry_snapshot();
		}
		$bad = gigpress_administration_entry_request(array_merge($add, array('venue_timezone' => 'Wrong/Zone')), true);
		$checks['invalid_inline_zone_no_side_effects'] = isset($bad['outcome']['field_errors']['venue_timezone'])
			&& $before === gigpress_administration_entry_snapshot();
		foreach (array(
			array('2027-03-28', '', '02', '30', 'Europe/Vienna', 'does not exist'),
			array('2027-10-31', '', '02', '30', 'Europe/Vienna', 'occurs twice'),
			array('2027-03-27', '2027-03-28', '02', '30', 'Europe/Vienna', 'does not exist'),
			array('2027-10-30', '2027-10-31', '02', '30', 'Europe/Vienna', 'occurs twice'),
			array('2027-04-04', '', '01', '45', 'Australia/Lord_Howe', 'occurs twice'),
			array('2027-10-03', '', '02', '15', 'Australia/Lord_Howe', 'does not exist'),
		) as $index => [$first, $last, $hour, $minute, $zone, $why]) {
			$bad = gigpress_administration_entry_request(array_merge($add, array('show_date' => $first, 'show_end_date' => $last,
				'show_multi' => $last ? '1' : '0', 'gp_hh' => $hour, 'gp_min' => $minute, 'show_timezone' => $zone)), true);
			$checks['bad_local_boundary_' . $index] = $bad['outcome']['status'] === 'invalid'
				&& str_contains($bad['html'], $why) && str_contains($bad['html'], $last ?: $first)
				&& str_contains($bad['html'], 'Brooklyn Hall') && $before === gigpress_administration_entry_snapshot();
		}
		$dates = array_merge($base, array('show_date' => '2027-03-27', 'show_end_date' => '2027-03-29', 'show_multi' => '1',
			'show_timezone' => 'Europe/Vienna', 'gp_hh' => '20', 'gp_min' => '00', 'gp_sec' => '01'));
		[$view] = $preview($dates);
		$checks['preview_each_boundary_offset'] = str_contains($view['html'], 'UTC+01:00') && str_contains($view['html'], 'UTC+02:00');
		foreach (array('20' => '20:00:01', '00' => '00:00:00', 'na' => '00:00:01') as $hour => $expected) {
			$saved = $save(array_merge($dates, array('gp_hh' => (string) $hour, 'gp_sec' => $hour === '00' ? '00' : '01')));
			$row = $read($saved['show_id'] ?? 0);
			$checks['precise_clock_' . $hour] = $row && $row->show_time === $expected && $row->show_expire === '2027-03-29'
				&& $row->show_timezone === 'Europe/Vienna';
		}

		// If the last insert fails, retry against the already created venue and post.
		$failShow = static function ($query) {
			return preg_match('/^INSERT\s+INTO\s+`?' . preg_quote(GIGPRESS_SHOWS, '/') . '`?\s/i', $query)
				? 'SELECT * FROM gigpress_intentionally_missing_failure_table' : $query;
		};
		$retryAdd = array('venue_name' => 'Retry Hall', 'venue_timezone' => 'Pacific/Auckland') + $add;
		$prior = $wpdb->suppress_errors(true);
		add_filter('query', $failShow);
		try {
			$failed = $save($retryAdd);
		} finally {
			remove_filter('query', $failShow);
			$wpdb->suppress_errors($prior);
		}
		$partial = gigpress_administration_entry_snapshot();
		$retry = $save($failed['raw_state']);
		$after = gigpress_administration_entry_snapshot();
		$retried = $read($retry['show_id'] ?? 0);
		$checks['clock_retry_preserves_related_records'] = $failed['status'] === 'failed' && $retry['status'] === 'saved'
			&& $retried && $retried->show_timezone === 'Pacific/Auckland'
			&& (int) $retried->show_venue_id === ($failed['created_ids']['venue'] ?? 0)
			&& (int) $retried->show_related === ($failed['created_ids']['post'] ?? 0)
			&& $after['venues'] === $partial['venues'] && $after['posts'] === $partial['posts'];

		// Editing notes on an old repeated clock is safe. Copy would create a new ambiguous show.
		$wpdb->update(GIGPRESS_SHOWS, array('show_timezone' => '', 'show_date' => '2027-10-31',
			'show_expire' => '2027-10-31', 'show_time' => '02:30:00'), array('show_id' => $show->show_id));
		$legacy = array_merge($edit, array('show_date' => '2027-10-31', 'gp_hh' => '02', 'gp_min' => '30',
			'show_timezone' => '', 'show_notes' => 'Existing overlap'));
		$updated = gigpress_administration_entry_request($legacy)['outcome'];
		$checks['unchanged_legacy_overlap_editable'] = $updated['status'] === 'saved' && $read($show->show_id)->show_notes === 'Existing overlap';
		$checks['copy_requires_unambiguous_time'] = gigpress_administration_entry_request(array('gpaction' => 'add') + $legacy)['outcome']['status'] === 'invalid';
		$before = gigpress_administration_entry_snapshot();
		wp_set_current_user(0);
		$blocked = gigpress_administration_entry_request(array('gp_preview_time' => '1') + $add)['outcome'];
		$checks['clock_preview_requires_permission'] = $blocked['status'] === 'blocked' && $before === gigpress_administration_entry_snapshot();
	} finally {
		wp_set_current_user($admin);
		update_option('timezone_string', $site);
		update_option('gigpress_settings', $settings);
		$gpo = $original;
		$_POST = $_GET = $_REQUEST = array();
	}
	return $checks;
}
