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
