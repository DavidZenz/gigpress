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
