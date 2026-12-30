<?php
/** The same request second has to reach nested directory, count, filter and download queries. */
function gigpress_test_announcement_visibility(): array {
	global $wpdb;
	$fixture = gigpress_administration_list_seed(7);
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
	$checks['announcement_effective_filter'] = $filter('scheduled') === array($next)
		&& $filter('published') === array($due, $live) && $filter('draft') === array($draft);
	$checks['announcement_effective_permissions'] = gigpress_can_change_show(gigpress_trash_row($due))
		&& !gigpress_can_change_show(gigpress_trash_row($next))
		&& !gigpress_test_without_publish(static fn() => gigpress_can_change_show(gigpress_trash_row($due)));
	$checks['announcement_export_cutoff'] = $summary['count'] === 2 && $summary['drafts'] === 1
		&& $summary['scheduled'] === 1 && count($export['rows']) === 2;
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
