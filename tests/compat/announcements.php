<?php
/** The same request second has to reach nested directory, count, filter and download queries. */
function gigpress_test_announcement_visibility(): array {
	global $wpdb;
	$fixture = gigpress_administration_list_seed(7);
	$wpdb->update(GIGPRESS_VENUES, array('venue_country' => 'GB'), array('venue_id' => $fixture['state']['venue_id']));
	[$live, $due, $next, $draft, $deleted, $invalid, $incomplete] = $fixture['ids'];
	$scheduled = array('show_publication' => 'scheduled', 'show_announcement' => str_repeat('c', 32), 'show_announce_at' => GIGPRESS_REQUEST_TIME);
	$set = static fn($id, $change) => $wpdb->update(GIGPRESS_SHOWS, $change, array('show_id' => $id));
	$set($due, $scheduled);
	$set($next, array('show_announce_at' => GIGPRESS_REQUEST_TIME + 1) + $scheduled);
	$set($draft, array('show_publication' => 'draft'));
	$set($deleted, array('show_status' => 'deleted') + $scheduled);
	$set($invalid, array('show_announce_at' => 0) + $scheduled);
	$set($incomplete, array('show_announcement' => '') + $scheduled);
	$public = static function ($alias, $at) use ($wpdb, $fixture) {
		$sql = "SELECT $alias.show_id FROM " . GIGPRESS_SHOWS . " AS $alias WHERE "
			. gigpress_public_show_sql($alias, $at) . " AND $alias.show_artist_id=" . (int) $fixture['state']['artist_id'] . " ORDER BY $alias.show_id";
		return array_map('intval', $wpdb->get_col($sql));
	};
	$filter = static function ($value) use ($fixture) {
		$state = gigpress_list_state(array('gp_visibility' => $value) + $fixture['state']);
		$result = gigpress_list_query($state);
		return array_map('intval', array_column($result['rows'], 'show_id'));
	};
	$summary = gigpress_csv_export_selection($fixture['state'], false);
	$export = gigpress_csv_export_selection($fixture['state']);
	$checks = array();
	foreach (array('s', 'past_s', 'booking') as $alias) {
		$checks['announcement_cutoff_' . $alias] = $public($alias, GIGPRESS_REQUEST_TIME - 1) === array($live)
			&& $public($alias, GIGPRESS_REQUEST_TIME) === array($live, $due)
			&& $public($alias, GIGPRESS_REQUEST_TIME + 1) === array($live, $due, $next);
	}
	$shown = gigpress_list_state(array('gp_visibility' => 'published') + $fixture['state']);
	$publicRow = gigpress_list_query($shown)['rows'][0];
	$checks['announcement_legacy_country'] = gigpress_prepare($publicRow, 'admin')['country'] === 'GB';
	$checks['announcement_effective_filter'] = $filter('scheduled') === array($next)
		&& $filter('published') === array($due, $live) && $filter('draft') === array($draft);
	$checks['announcement_effective_permissions'] = gigpress_can_change_show(gigpress_trash_row($due))
		&& !gigpress_can_change_show(gigpress_trash_row($next))
		&& !gigpress_test_without_publish(static fn() => gigpress_can_change_show(gigpress_trash_row($due)));
	$checks['announcement_export_cutoff'] = $summary['count'] === 2 && $summary['drafts'] === 1
		&& $summary['scheduled'] === 1 && count($export['rows']) === 2;
	// Avoid an orphaned synthetic projection in later pending-list checks.
	$set($next, array('show_publication' => 'draft', 'show_announcement' => '', 'show_announce_at' => 0));
	return $checks;
}

function gigpress_test_announcement_clocks(): array {
	$checks = array();
	$input = static fn($date, $time, $zone = 'Europe/Vienna', $choice = '') =>
		array('gp_announce_date' => $date, 'gp_announce_time' => $time, 'gp_announce_zone' => $zone, 'gp_occurrence' => $choice);
	$resolve = static fn($values, $after = 0) => gigpress_announcement_clock($values, $after);
	$error = static fn($clock, $code) => is_wp_error($clock) && $clock->get_error_code() === $code;
	$summer = $input('2027-07-02', '10:00');
	$clock = $resolve($summer);
	$at = gmmktime(8, 0, 0, 7, 2, 2027);
	$checks['announcement_vienna_clock'] = !is_wp_error($clock) && $clock['at'] === $at
		&& gigpress_announcement_label($clock) === '2027-07-02 10:00 Europe/Vienna (UTC+02:00) · 2027-07-02 08:00 UTC'
		&& $resolve($input('2027-07-02', '09:00', 'Europe/London'))['at'] === $at
		&& $resolve($input('2027-07-02', '04:00', 'America/New_York'))['at'] === $at;
	$checks['announcement_clock_validation'] = $error($resolve($summer, $at), 'early') && $error($resolve($summer, $at + 1), 'early')
		&& $error($resolve($input('2027-02-29', '10:00')), 'clock') && $error($resolve($input('2027-02-01', '24:00')), 'clock')
		&& $error($resolve($input('2027-07-02', '11:00', 'Invalid/City')), 'zone')
		&& $error($resolve($input(array(), '10:00')), 'clock') && $error($resolve($input('2027-07-02', '10:00', array())), 'zone')
		&& $error($resolve($input('2027-07-02', '10:00', 'UTC', array())), 'clock');
	$checks['announcement_wall_gap'] = $error($resolve($input('2027-03-28', '02:30')), 'gap')
		&& $error($resolve($input('2027-10-03', '02:15', 'Australia/Lord_Howe')), 'gap');
	$fold = $input('2027-10-31', '02:30');
	$both = $resolve($fold);
	$instants = array(gmmktime(0, 30, 0, 10, 31, 2027), gmmktime(1, 30, 0, 10, 31, 2027));
	$checks['announcement_wall_fold'] = $error($both, 'overlap') && array_keys($both->get_error_data()) === $instants
		&& array_column($both->get_error_data(), 'offset') === array('+02:00', '+01:00')
		&& $error($resolve(array('gp_occurrence' => (string) $at) + $fold), 'overlap');
	foreach ($instants as $index => $second) {
		$selected = array('gp_occurrence' => (string) $second) + $fold;
		$checks['announcement_occurrence_' . $index] = $resolve($selected)['at'] === $second && $error($resolve($selected, $second), 'early');
	}
	$half = $resolve($input('2027-04-04', '01:45', 'Australia/Lord_Howe'));
	$checks['announcement_half_hour_fold'] = $error($half, 'overlap') && max(array_keys($half->get_error_data())) - min(array_keys($half->get_error_data())) === 1800;
	$site = static fn() => '+05:45';
	add_filter('pre_option_timezone_string', $site);
	try {
		$fixed = $resolve($input('2044-01-02', '00:00', '+05:45'));
		$checks['announcement_fixed_site_zone'] = array_key_first(gigpress_announcement_zones()) === '+05:45'
			&& !is_wp_error($fixed) && gmdate('Y-m-d H:i', $fixed['at']) === '2044-01-01 18:15';
	} finally { remove_filter('pre_option_timezone_string', $site); }
	return $checks;
}

function gigpress_announcement_test_post(array|string $page, string $command, array $values = array()): array {
	$token = is_string($page) ? $page : $page['record']['token'];
	return array('gp_announce' => $token, 'gp_complete' => '1',
		'gp_command' => array($command => wp_create_nonce(gigpress_bulk_action($command, $token, 'announce')))) + $values;
}

function gigpress_announcement_test_send(array|string $page, string $command, array $values = array(), ?callable $fault = null) {
	if ($fault) add_filter('query', $fault);
	try { return gigpress_bulk_submit(gigpress_announcement_test_post($page, $command, $values)); }
	finally { if ($fault) remove_filter('query', $fault); }
}

function gigpress_announcement_test_time(string $date = '2044-07-02'): array {
	return array('gp_announce_date' => $date, 'gp_announce_time' => '10:00', 'gp_announce_zone' => 'Europe/Vienna');
}

function gigpress_test_announcement_review(): array {
	global $wpdb;
	$checks = array();
	$fixture = gigpress_administration_list_seed(13);
	$ids = $fixture['ids'];
	$state = gigpress_list_state(array_replace($fixture['state'], array('sort' => 'asc')));
	$wpdb->query('UPDATE ' . GIGPRESS_SHOWS . " SET show_publication = 'draft', show_date = '2044-12-01', show_expire = '2044-12-01' WHERE show_id IN (" . implode(',', $ids) . ')');
	$wpdb->update(GIGPRESS_SHOWS, array('show_publication' => 'published'), array('show_id' => $ids[1]));
	$first = array($ids[0], $ids[1], $ids[4]);
	$checks['announcement_publisher_only'] = is_wp_error(gigpress_test_without_publish(static fn() => gigpress_bulk_test_list($state, $first, 'schedule-announcement')));
	$page = gigpress_bulk_test_list($state, $first, 'page-2');
	$draft = gigpress_bulk_test_list($page['state'], array($ids[12]), 'schedule-announcement');
	$checks['announcement_exact_selection'] = !is_wp_error($draft) && $draft['record']['ids'] === array_merge($first, array($ids[12]));
	if (!$checks['announcement_exact_selection']) return $checks;
	$send = 'gigpress_announcement_test_send';
	$gap = $send($draft, 'review', array('gp_announce_time' => '02:30') + gigpress_announcement_test_time('2044-03-27'));
	$fold = $send($draft, 'review', array('gp_announce_time' => '02:30') + gigpress_announcement_test_time('2044-10-30'));
	$checks['announcement_correct_without_reselection'] = isset($gap['error'], $fold['error']) && $gap['error']->get_error_code() === 'gap'
		&& $fold['error']->get_error_code() === 'overlap' && $gap['record'] === $draft['record'] && $fold['record'] === $draft['record'];
	$review = $send($draft, 'review', gigpress_announcement_test_time());
	$checks['announcement_eligibility'] = !is_wp_error($review) && $review['record']['stage'] === 'review'
		&& $review['record']['members'] === array($ids[0], $ids[4], $ids[12]) && $review['record']['rows'][$ids[1]]['reason'] === 'published'
		&& $review['record']['expires'] - $review['record']['created'] === 900 && is_wp_error($send($draft, 'review', gigpress_announcement_test_time()));
	if (!$checks['announcement_eligibility']) return $checks;
	$bad = gigpress_announcement_test_post($review, 'confirm');
	$checks['announcement_closed_confirmation'] = is_wp_error(gigpress_bulk_submit($bad + array('show_id' => array($ids[3]))))
		&& is_wp_error(gigpress_bulk_submit($bad + gigpress_announcement_test_time()))
		&& is_wp_error(gigpress_bulk_submit($bad + array('gp_publish' => $bad['gp_announce'])))
		&& is_wp_error(gigpress_bulk_submit(array('gp_command' => array('confirm' => 'no')) + $bad))
		&& is_wp_error(gigpress_bulk_submit(array('gp_complete' => '0') + $bad))
		&& is_wp_error(gigpress_test_without_publish(static fn() => $send($review, 'confirm')));
	$owner = get_current_user_id();
	wp_set_current_user(gigpress_bulk_test_owner());
	$checks['announcement_private_review'] = is_wp_error($send($review, 'confirm'));
	wp_set_current_user($owner);
	$correct = $send($review, 'correct');
	$checks['announcement_correct_review'] = $correct['record']['ids'] === $review['record']['ids']
		&& $correct['record']['clock'] === $review['record']['clock'] && is_wp_error($send($review, 'correct'));
	$discard = $send($correct, 'cancel');
	$checks['announcement_abandon_review'] = $discard['kind'] === 'navigate' && is_wp_error($send($correct, 'cancel'))
		&& gigpress_trash_row($ids[0])['show_publication'] === 'draft';
	return $checks;
}

function gigpress_announcement_test_fixture(int $count = 4): array {
	global $wpdb;
	$fixture = gigpress_administration_list_seed($count);
	$ids = $fixture['ids'];
	$wpdb->query('UPDATE ' . GIGPRESS_SHOWS . " SET show_publication = 'draft', show_date = '2044-12-01',
		show_expire = '2044-12-01', show_time = '20:00:00', show_timezone = 'Europe/Vienna' WHERE show_id IN (" . implode(',', $ids) . ')');
	return array('state' => gigpress_list_state($fixture['state']), 'ids' => $ids);
}

function gigpress_announcement_test_review(array $fixture, ?array $selection = null): array {
	$draft = gigpress_bulk_test_list($fixture['state'], $selection ?? $fixture['ids'], 'schedule-announcement');
	return gigpress_announcement_test_send($draft, 'review', gigpress_announcement_test_time());
}

function gigpress_test_announcement_save(): array {
	global $wpdb;
	$checks = array();
	$fixture = gigpress_announcement_test_fixture();
	[$a, $b, $other, $live] = $fixture['ids'];
	$article = wp_insert_post(array('post_title' => 'Independent draft', 'post_status' => 'draft'));
	$wpdb->update(GIGPRESS_SHOWS, array('show_related' => $article, 'show_status' => 'soldout'), array('show_id' => $a));
	$wpdb->update(GIGPRESS_SHOWS, array('show_timezone' => 'Europe/London'), array('show_id' => $b));
	$wpdb->update(GIGPRESS_SHOWS, array('show_publication' => 'published'), array('show_id' => $live));
	$open = static fn() => gigpress_announcement_test_review($fixture, array($a, $b, $live));
	$send = 'gigpress_announcement_test_send';
	$count = static fn() => (int) $wpdb->get_var($wpdb->prepare("SELECT COUNT(*) FROM {$wpdb->options} WHERE option_name LIKE %s", $wpdb->esc_like('gigpress_announcement_') . '%'));
	$initial = $count();
	$stale = $open();
	$wpdb->update(GIGPRESS_SHOWS, array('show_notes' => 'Revised booking'), array('show_id' => $b));
	$before = gigpress_bulk_test_snapshot();
	$checks['announcement_stale_selection'] = is_wp_error($send($stale, 'confirm')) && $before === gigpress_bulk_test_snapshot() && $count() === $initial;
	$review = $open();
	$racing = $open();
	$bad = static fn($sql) => str_starts_with($sql, 'UPDATE ' . GIGPRESS_SHOWS . ' SET show_publication = ')
		? $sql . ' AND show_id != ' . $b : $sql;
	$checks['announcement_rollback_members'] = is_wp_error($send($review, 'confirm', array(), $bad)) && $before === gigpress_bulk_test_snapshot()
		&& $count() === $initial && gigpress_bulk_read($review['record']['token'], false, 'announce') === $review['record'];
	$bad = static fn($sql) => str_starts_with($sql, "UPDATE `{$wpdb->options}`") && str_contains($sql, 'gigpress_bulk_announce_')
		? 'SELECT * FROM gigpress_intentionally_missing_report' : $sql;
	$checks['announcement_rollback_result'] = is_wp_error($send($review, 'confirm', array(), $bad)) && $before === gigpress_bulk_test_snapshot()
		&& $count() === $initial && gigpress_bulk_read($review['record']['token'], false, 'announce') === $review['record'];
	$saved = $send($review, 'confirm');
	$checks['announcement_committed'] = !is_wp_error($saved) && !empty($saved['record']['complete']) && $count() === $initial + 1;
	if (!$checks['announcement_committed']) return $checks;
	$group = $saved['record']['result'];
	$key = gigpress_announcement_key($group['revision']);
	$row = $wpdb->get_row($wpdb->prepare("SELECT option_value, autoload FROM {$wpdb->options} WHERE option_name=%s", $key), ARRAY_A);
	$checks['announcement_durable_group'] = $group['ids'] === array($a, $b) && $group['clock'] === $review['record']['clock']
		&& json_decode($row['option_value'], true) === $group && $row['autoload'] === 'no' && !isset($group['expires']);
	$expected = $before;
	foreach ($expected['shows'] as &$show) if (in_array((int) $show['show_id'], $group['ids'], true)) {
		$show['show_publication'] = 'scheduled';
		$show['show_announcement'] = $group['revision'];
		$show['show_announce_at'] = (string) $group['clock']['at'];
	}
	unset($show);
	$checks['announcement_only_intended_members'] = $expected === gigpress_bulk_test_snapshot() && get_post_status($article) === 'draft'
		&& gigpress_trash_row($other)['show_publication'] === 'draft';
	$checks['announcement_concurrent_schedule'] = is_wp_error($send($racing, 'confirm')) && is_wp_error($send($review, 'confirm'))
		&& $expected === gigpress_bulk_test_snapshot() && $count() === $initial + 1;
	return $checks;
}

function gigpress_test_announcement_decisions(): array {
	global $wpdb;
	$checks = array();
	$fixture = gigpress_announcement_test_fixture(4);
	[$a, $b, $c, $other] = $fixture['ids'];
	$ids = array($a, $b, $c);
	$send = 'gigpress_announcement_test_send';
	$wpdb->update(GIGPRESS_SHOWS, array('show_status' => 'soldout'), array('show_id' => $a));
	$wpdb->update(GIGPRESS_SHOWS, array('show_status' => 'cancelled'), array('show_id' => $b));
	$wpdb->update(GIGPRESS_SHOWS, array('show_timezone' => 'America/New_York'), array('show_id' => $c));
	$before = gigpress_bulk_test_snapshot();
	$original = gigpress_announcement_test_review($fixture, $ids);
	$stale = gigpress_announcement_test_review($fixture, $ids);
	$group = $send($original, 'confirm')['record']['result'];
	$key = $group['revision'];
	$visible = static fn($at) => array_map('intval', $wpdb->get_col('SELECT s.show_id FROM ' . GIGPRESS_SHOWS . ' AS s WHERE '
		. gigpress_public_show_sql('s', $at) . ' AND s.show_artist_id=' . (int) $fixture['state']['artist_id'] . ' ORDER BY s.show_id'));
	$checks['announcement_pending_visibility'] = $visible($group['clock']['at'] - 1) === array() && $visible($group['clock']['at']) === $ids;
	$oldCancel = $send($key, 'withdraw');
	$owner = get_current_user_id();
	$checks['announcement_manage_requires_access'] = gigpress_test_without_publish(static fn() => gigpress_announcement_pending() === array()
		&& is_wp_error($send($key, 'withdraw')) && is_wp_error($send($key, 'postpone')));
	wp_set_current_user(gigpress_bulk_test_owner());
	$checks['announcement_shared_pending'] = in_array($group, gigpress_announcement_pending(), true) && $send($key, 'inspect')['record']['members'] === $ids;
	$postpone = $send($key, 'postpone');
	$early = $send($postpone, 'review', gigpress_announcement_test_time());
	$checks['announcement_later_only'] = isset($early['error']) && $early['error']->get_error_code() === 'early';
	$review = $send($postpone, 'review', gigpress_announcement_test_time('2044-07-04'));
	$bad = static fn($sql) => str_starts_with($sql, 'UPDATE ' . GIGPRESS_SHOWS . ' SET show_publication = ')
		? $sql . ' AND show_id != ' . $b : $sql;
	$checks['announcement_postpone_rollback'] = is_wp_error($send($review, 'confirm', array(), $bad)) && gigpress_announcement_read($key) === $group
		&& $visible($group['clock']['at']) === $ids;
	// Even an unrelated row incorrectly carrying the same revision must block a partial decision.
	$wpdb->update(GIGPRESS_SHOWS, array('show_publication' => 'scheduled', 'show_announcement' => $key,
		'show_announce_at' => $group['clock']['at']), array('show_id' => $other));
	$checks['announcement_unexpected_member'] = is_wp_error($send($key, 'inspect')) && is_wp_error($send($review, 'confirm'));
	$wpdb->update(GIGPRESS_SHOWS, array('show_publication' => 'draft', 'show_announcement' => '', 'show_announce_at' => 0), array('show_id' => $other));

	// The old instant arrives between the row writes and COMMIT. The original decision must win.
	$crossed = false;
	$tick = static function ($sql) use (&$crossed) {
		if (str_starts_with($sql, 'UPDATE ' . GIGPRESS_SHOWS . ' SET show_publication = ')) $crossed = true;
		return $sql;
	};
	$now = static function ($time) use (&$crossed, $group) { return $crossed ? $group['clock']['at'] : $time; };
	add_filter('gigpress_current_instant', $now);
	try { $late = $send($review, 'confirm', array(), $tick); }
	finally { remove_filter('gigpress_current_instant', $now); }
	$checks['announcement_deadline_during_write'] = $crossed && is_wp_error($late)
		&& gigpress_announcement_read($key) === $group && $visible($group['clock']['at']) === $ids;
	if (!$checks['announcement_deadline_during_write']) return $checks;
	$later = $send($review, 'confirm')['record']['result'];
	$checks['announcement_postpone_atomic'] = $later['revision'] !== $key && $later['ids'] === $ids
		&& gigpress_bulk_raw(gigpress_announcement_key($key)) === null
		&& $visible($group['clock']['at']) === array() && $visible($later['clock']['at'] - 1) === array()
		&& $visible($later['clock']['at']) === $ids && is_wp_error($send($review, 'confirm'));
	wp_set_current_user($owner);
	$checks['announcement_prior_revision_rejected'] = is_wp_error($send($oldCancel, 'confirm')) && is_wp_error($send($key, 'postpone'))
		&& gigpress_announcement_read($later['revision']) === $later;
	$cancel = $send($later['revision'], 'withdraw');
	$race = $send($send($later['revision'], 'postpone'), 'review', gigpress_announcement_test_time('2044-07-06'));
	$calendars = static fn() => $wpdb->get_results($wpdb->prepare("SELECT * FROM {$wpdb->options} WHERE option_name LIKE %s ORDER BY option_name",
		$wpdb->esc_like('gigpress_calendar_event_') . '%'), ARRAY_A);
	$events = $calendars();
	$result = $send($cancel, 'confirm');
	$checks['announcement_cancel_private'] = !is_wp_error($result) && $visible($later['clock']['at'] + DAY_IN_SECONDS) === array()
		&& gigpress_bulk_raw(gigpress_announcement_key($later['revision'])) === null && $calendars() === $events;
	if (is_wp_error($result)) return $checks;
	$revision = $result['record']['result']['revision'];
	foreach ($before['shows'] as &$row) if (in_array((int) $row['show_id'], $ids, true)) $row['show_announcement'] = $revision;
	unset($row);
	$checks['announcement_cancel_status_unchanged'] = $before === gigpress_bulk_test_snapshot();
	$checks['announcement_stale_after_cancel'] = is_wp_error($send($cancel, 'confirm')) && is_wp_error($send($race, 'confirm'))
		&& is_wp_error($send($stale, 'confirm')) && $before === gigpress_bulk_test_snapshot();
	return $checks;
}

function gigpress_test_announcement_changes(): array {
	global $wpdb;
	$checks = array();
	$send = 'gigpress_announcement_test_send';
	$fixture = gigpress_announcement_test_fixture(3);
	[$a, $b, $other] = $fixture['ids'];
	$ids = array($a, $b);
	$state = $fixture['state'];
	$bulk = gigpress_bulk_test_list($state, array($a));
	$price = gigpress_bulk_test_send($bulk, 'review', array('show_price' => '20 EUR'));
	$report = gigpress_bulk_test_send($price, 'confirm');
	$wpdb->update(GIGPRESS_SHOWS, array('show_related' => 999999), array('show_id' => $b));
	$publish = gigpress_bulk_test_list($state, $ids, 'publish-drafts');
	$pre = gigpress_announcement_test_review($fixture, $ids);
	$group = $send($pre, 'confirm')['record']['result'];
	$key = $group['revision'];
	$before = gigpress_bulk_test_snapshot();
	$checks['announcement_blocks_immediate'] = is_wp_error(gigpress_bulk_test_list($state, $ids, 'publish-drafts'))
		&& is_wp_error(gigpress_bulk_test_list($state, $ids, 'bulk')) && is_wp_error(gigpress_bulk_test_list($state, $ids, 'move'));
	$stale = gigpress_publish_test_send($publish, 'confirm');
	$checks['announcement_blocks_old_publish'] = !is_wp_error($stale) && $stale['record']['rows'][$a]['reason'] === 'scheduled';
	gigpress_remove_related(999999);
	$checks['announcement_guard_entry_trash'] = !gigpress_can_change_show(gigpress_trash_row($b))
		&& is_wp_error(gigpress_entry_publication(array('gp_publication' => 'publish'), gigpress_trash_row($a)))
		&& $before === gigpress_bulk_test_snapshot();
	$post = $_POST;
	foreach (array('artist', 'venue', 'tour') as $kind) {
		$_POST = array($kind . '_id' => (string) $state[$kind . '_id']);
		ob_start();
		$guard = gigpress_shared_write_allowed($kind);
		$notice = ob_get_clean();
		$checks['announcement_blocks_shared_' . $kind] = !$guard && str_contains($notice, 'Pending announcements');
	}
	$_POST = $post;
	$checks['announcement_blocks_conversion'] = gigpress_tour_conversion_preview(array($state['tour_id']))['status'] === 'invalid';
	$wpdb->insert(GIGPRESS_VENUES, array('venue_name' => 'Rescheduled Hall', 'venue_city' => 'Vienna', 'venue_country' => 'AT', 'venue_timezone' => 'America/New_York'));
	$venue = (int) $wpdb->insert_id;
	$fields = gigpress_bulk_test_post($bulk, 'review', array('show_venue_id' => (string) $venue));
	$fields = array_intersect_key($fields, array_flip(array('gp_modes', 'gp_values')));
	$checks['announcement_edit_target_bound'] = is_wp_error($send($key, 'change-' . $other));
	$edit = $send($key, 'change-' . $b);
	$checks['announcement_edit_clock_bound'] = is_wp_error($send($edit, 'review', $fields + gigpress_announcement_test_time()));
	$review = $send($edit, 'review', $fields);
	$checks['announcement_edit_compares'] = $review['record']['comparison']['status'] === 'pending'
		&& str_contains($review['record']['comparison']['values']['show_venue_id'][1], 'Rescheduled Hall')
		&& (int) gigpress_trash_row($b)['show_venue_id'] === (int) $state['venue_id'];
	$wpdb->update(GIGPRESS_VENUES, array('venue_name' => 'Revised Hall'), array('venue_id' => $venue));
	$checks['announcement_changed_target_rejected'] = is_wp_error($send($review, 'confirm'))
		&& gigpress_announcement_read($key) === $group && (int) gigpress_trash_row($b)['show_venue_id'] === (int) $state['venue_id'];
	$race = $send($key, 'withdraw');
	$review = $send($send($key, 'change-' . $b), 'review', $fields);
	$before = gigpress_bulk_test_snapshot();
	$bad = static fn($sql) => str_starts_with($sql, 'UPDATE ' . GIGPRESS_SHOWS . ' SET show_publication = ')
		? $sql . ' AND show_id != ' . $a : $sql;
	$checks['announcement_edit_rollback'] = is_wp_error($send($review, 'confirm', array(), $bad)) && $before === gigpress_bulk_test_snapshot()
		&& gigpress_announcement_read($key) === $group;
	$changed = $send($review, 'confirm');
	$checks['announcement_edit_confirm'] = !is_wp_error($changed);
	if (!$checks['announcement_edit_confirm']) return $checks;
	$next = $changed['record']['result'];
	foreach ($before['shows'] as &$row) {
		if (in_array((int) $row['show_id'], $ids, true)) $row['show_announcement'] = $next['revision'];
		if ((int) $row['show_id'] === $b) $row['show_venue_id'] = (string) $venue;
	}
	unset($row);
	$checks['announcement_reviewed_venue_only'] = $next['ids'] === $ids && $next['revision'] !== $key && $next['clock'] === $group['clock']
		&& $before === gigpress_bulk_test_snapshot() && is_wp_error($send($race, 'confirm')) && is_wp_error($send($review, 'confirm'));
	$cancel = $send($send($next['revision'], 'withdraw'), 'confirm');
	$undo = gigpress_bulk_test_send($report, 'undo');
	$checks['announcement_old_undo_after_cancellation'] = !is_wp_error($cancel) && !is_wp_error($undo)
		&& $undo['record']['rows'][$a]['undo'] === 'conflict' && gigpress_trash_row($a)['show_price'] === '20 EUR';
	$checks['announcement_expired_decision_rejected'] = false;
	try {
		gigpress_announcement_assert_pending(array('expires' => time() + 900, 'clock' => $next['clock'],
			'group' => array('clock' => array('at' => time()))));
	} catch (UnexpectedValueException $error) { $checks['announcement_expired_decision_rejected'] = true; }
	return $checks;
}
