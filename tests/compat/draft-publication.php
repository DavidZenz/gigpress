<?php
/** Drive the signed Shows actions and inject failures into the real per-row and transaction boundaries. */
function gigpress_publish_test_post(array $page, string $command): array {
	$token = $page['record']['token'];
	return array('gp_publish' => $token, 'gp_complete' => '1',
		'gp_command' => array($command => wp_create_nonce(gigpress_bulk_action($command, $token, 'publish'))));
}

function gigpress_publish_test_send(array $page, string $command, ?callable $fault = null) {
	if ($fault) add_filter('query', $fault);
	try { return gigpress_bulk_submit(gigpress_publish_test_post($page, $command)); }
	finally { if ($fault) remove_filter('query', $fault); }
}

function gigpress_publish_test_checks(): array {
	global $wpdb;
	$checks = array();
	$fixture = gigpress_administration_list_seed(14);
	$ids = $fixture['ids'];
	[$ok, $changed, $gone, $failed, $live, $other, $later, $trash, $clock, $missing] = $ids;
	$last = $ids[13];
	$state = gigpress_list_state(array_replace($fixture['state'], array('sort' => 'asc')));
	$article = wp_insert_post(array('post_title' => 'Unreleased post', 'post_status' => 'draft'));
	$wpdb->query('UPDATE ' . GIGPRESS_SHOWS . " SET show_publication = 'draft' WHERE show_id IN (" . implode(',', $ids) . ')');
	$set = static fn($id, $data) => $wpdb->update(GIGPRESS_SHOWS, $data, array('show_id' => $id));
	$set($ok, array('show_related' => $article, 'show_time' => '18:15:12', 'show_timezone' => 'America/New_York',
		'show_multi' => 1, 'show_expire' => '2032-05-09', 'show_status' => 'soldout'));
	$set($live, array('show_publication' => 'published'));
	$set($last, array('show_status' => 'cancelled'));
	$set($clock, array('show_time' => '02:30:00', 'show_date' => '2032-03-28', 'show_expire' => '2032-03-28', 'show_timezone' => 'Europe/Vienna'));
	$open = static fn($ids) => gigpress_bulk_test_list($state, $ids, 'publish-drafts');
	$send = 'gigpress_publish_test_send';
	$before = gigpress_bulk_test_snapshot();
	$checks['publish_manager_denied'] = is_wp_error(gigpress_test_without_publish(static fn() => $open(array($ok))));
	$first = array($changed, $gone, $failed, $live, $later, $trash, $clock, $missing);
	$page = gigpress_bulk_test_list($state, $first, 'page-2');
	$checks['publish_selection_page'] = !is_wp_error($page);
	if (!$checks['publish_selection_page']) return $checks;
	$review = gigpress_bulk_test_list($page['state'], array($ok, $last), 'publish-drafts');
	$checks['publish_exact_pages'] = !is_wp_error($review) && $review['record']['ids'] === array_merge(array($ok), $first, array($last))
		&& $review['record']['expires'] - $review['record']['created'] === 900 && $before === gigpress_bulk_test_snapshot();
	if (!$checks['publish_exact_pages']) return $checks;
	$rows = $review['record']['rows'];
	$checks['publish_excludes_ineligible'] = $rows[$live]['reason'] === 'published' && $rows[$clock]['reason'] === 'clock'
		&& count(array_filter($rows, static fn($row) => $row['status'] === 'pending')) === 8;
	$checks['publish_access_rechecked'] = is_wp_error(gigpress_test_without_publish(static fn() => $send($review, 'confirm')))
		&& $before === gigpress_bulk_test_snapshot();
	$payload = gigpress_publish_test_post($review, 'confirm');
	$checks['publish_closed_payload'] = is_wp_error(gigpress_bulk_submit($payload + array('show_id' => array($other))))
		&& is_wp_error(gigpress_bulk_submit($payload + array('gp_bulk' => $payload['gp_publish'])))
		&& is_wp_error(gigpress_bulk_submit(array('gp_command' => array('confirm' => 'bad')) + $payload))
		&& is_wp_error(gigpress_bulk_test_send($review, 'confirm')) && is_wp_error($send($review, 'undo'));
	$owner = get_current_user_id();
	wp_set_current_user(gigpress_bulk_test_owner());
	$checks['publish_review_owner'] = is_wp_error($send($review, 'confirm')) && !$wpdb->last_error;
	wp_set_current_user($owner);
	$set($changed, array('show_notes' => 'A concurrent change'));
	$set($later, array('show_publication' => 'published'));
	$set($trash, array('show_status' => 'deleted'));
	$wpdb->delete(GIGPRESS_SHOWS, array('show_id' => $gone));
	$set($missing, array('show_venue_id' => 2147483647));
	$before = gigpress_bulk_test_snapshot();
	$interrupt = static fn($sql) => str_starts_with($sql, "UPDATE `{$wpdb->options}`") && str_contains($sql, 'gigpress_bulk_publish_')
		? 'SELECT * FROM gigpress_missing_result_table' : $sql;
	$checks['publish_atomic_report'] = is_wp_error($send($review, 'confirm', $interrupt))
		&& $before === gigpress_bulk_test_snapshot() && gigpress_bulk_read($payload['gp_publish'], false, 'publish') === $review['record'];
	$result = $send($review, 'confirm', gigpress_bulk_test_fail_show($failed));
	$checks['publish_report_saved'] = !is_wp_error($result) && $result['record']['stage'] === 'report'
		&& $result['record']['expires'] - $result['record']['created'] === 86400;
	if (!$checks['publish_report_saved']) return $checks;
	$rows = $result['record']['rows'];
	$expected = $before;
	foreach ($expected['shows'] as &$row) if (in_array((int) $row['show_id'], array($ok, $last), true)) $row['show_publication'] = 'published';
	unset($row);
	$checks['publish_only_reviewed'] = $expected === gigpress_bulk_test_snapshot()
		&& $rows[$ok]['status'] === 'published' && $rows[$last]['status'] === 'published' && $rows[$failed]['status'] === 'failed'
		&& $rows[$changed]['reason'] === 'stale' && $rows[$later]['reason'] === 'published'
		&& $rows[$gone]['reason'] === 'missing' && $rows[$trash]['reason'] === 'missing' && $rows[$missing]['reason'] === 'missing'
		&& get_post_status($article) === 'draft';
	$checks['publish_consumed_once'] = is_wp_error($send($review, 'confirm')) && is_wp_error($send($result, 'undo'))
		&& $expected === gigpress_bulk_test_snapshot();
	$checks['publish_retry_access'] = is_wp_error(gigpress_test_without_publish(static fn() => $send($result, 'retry')));
	$retry = $send($result, 'retry');
	$second = $send($result, 'retry');
	$checks['publish_retry_fixed'] = $retry['record']['ids'] === array($failed) && $retry['record']['stage'] === 'review'
		&& $retry['record']['token'] !== $review['record']['token'] && $expected === gigpress_bulk_test_snapshot();
	$retried = $send($retry, 'confirm');
	$checks['publish_retry_once'] = $retried['record']['rows'][$failed]['status'] === 'published'
		&& is_wp_error($send($second, 'confirm')) && is_wp_error($send($result, 'retry')) && is_wp_error($send($retried, 'retry'))
		&& gigpress_trash_row($other)['show_publication'] === 'draft';
	return $checks;
}
