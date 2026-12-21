<?php
/* Real authenticated requests against the owned loopback browser fixture. */
function browser_permanent() {
	global $wpdb;
	$fixture = get_option('gigpress_browser_fixture');
	if (!is_array($fixture) || empty($fixture['ids'])) throw new RuntimeException('Owned synthetic browser fixture required');
	$checks = array('authenticated_admin' => browser_login('browser-admin', 'admin'));
	$source = $wpdb->get_row($wpdb->prepare('SELECT * FROM ' . GIGPRESS_SHOWS . ' WHERE show_id = %d', $fixture['ids'][0]), ARRAY_A);
	$wpdb->insert(GIGPRESS_TOURS, array('tour_name' => 'Permanent HTTP Tour', 'tour_status' => 'deleted')); $tour = (int) $wpdb->insert_id;
	$ids = array();
	for ($i = 0; $i < 2; $i++) {
		$row = $source; unset($row['show_id']); $row['show_status'] = 'deleted'; $row['show_tour_id'] = 0; $row['show_notes'] = 'Permanent HTTP show ' . $i;
		$wpdb->insert(GIGPRESS_SHOWS, $row); $ids[] = (int) $wpdb->insert_id;
	}
	$page = '/wp-admin/admin.php?page=gigpress-shows';
	$before = browser_snapshot(); $list = browser_http($page);
	$start = browser_form($list['html'], '//form[contains(@class,"gp-permanent-start") and .//input[@name="delete_kind" and @value="trash"]]');
	$checks['entry_is_post_review_without_get_purge'] = $start['delete_stage'] === 'preview' && strpos($list['html'], 'gpaction=trash') === false;
	$legacy = browser_http($page . '&gpaction=trash&_wpnonce=' . wp_create_nonce('gigpress-action'));
	$checks['legacy_get_rejected_without_changes'] = strpos($legacy['html'], 'GET requests and direct deletion links cannot delete records') !== false && browser_snapshot() === $before;
	$review = browser_http($page, $start);
	$checks['post_preview_exact_counts_read_only'] = $review['status'] === 200 && strpos($review['html'], '2 shows') !== false && strpos($review['html'], '1 tour') !== false && strpos($review['html'], 'Permanently delete 3 records') !== false && browser_snapshot() === $before;
	$fields = browser_form($review['html'], '//form[.//input[@name="delete_token"]]'); $fields['delete_stage'] = 'confirm';
	$noAck = browser_http($page, $fields);
	$checks['actual_route_requires_acknowledgment'] = strpos($noAck['html'], 'Select the acknowledgment') !== false && browser_snapshot() === $before;
	$fields['delete_ack'] = '1'; $invalid = $fields; $invalid['_wpnonce'] = 'invalid';
	$denied = browser_http($page, $invalid);
	$checks['actual_route_rejects_invalid_nonce'] = strpos($denied['html'], 'security check failed') !== false && browser_snapshot() === $before;
	$checks['subscriber_authenticated'] = browser_login('browser-subscriber', 'subscriber');
	$subscriber = browser_http($page, $fields, 'subscriber');
	$checks['subscriber_cannot_confirm_deletion'] = $subscriber['status'] === 403 && browser_snapshot() === $before;
	$cancel = $fields; $cancel['delete_stage'] = 'cancel'; unset($cancel['delete_ack']);
	$cancelled = browser_http($page, $cancel);
	$checks['actual_cancel_is_read_only_and_consumes_review'] = strpos($cancelled['html'], 'Cancelled. No records were deleted.') !== false && browser_snapshot() === $before;
	$replay = browser_http($page, $fields);
	$checks['cancelled_review_replay_rejected'] = strpos($replay['html'], 'invalid, expired or already used') !== false && browser_snapshot() === $before;
	$review = browser_http($page, $start); $fields = browser_form($review['html'], '//form[.//input[@name="delete_token"]]'); $fields += array('delete_stage' => 'confirm', 'delete_ack' => '1');
	$wpdb->update(GIGPRESS_SHOWS, array('show_status' => 'active'), array('show_id' => $ids[0])); $changed = browser_snapshot();
	$stale = browser_http($page, $fields);
	$checks['changed_membership_requires_fresh_review'] = strpos($stale['html'], 'changed after preview') !== false && browser_snapshot() === $changed;
	$wpdb->update(GIGPRESS_SHOWS, array('show_status' => 'deleted'), array('show_id' => $ids[0]));
	$review = browser_http($page, $start); $fields = browser_form($review['html'], '//form[.//input[@name="delete_token"]]'); $fields += array('delete_stage' => 'confirm', 'delete_ack' => '1');
	$before = browser_snapshot(); $confirmed = browser_http($page, $fields); $after = browser_snapshot();
	$expected = $before; $expected['shows'] = array_values(array_filter($before['shows'], function ($row) use ($ids) { return !in_array((int) $row['show_id'], $ids, true); }));
	$expected['tours'] = array_values(array_filter($before['tours'], function ($row) use ($tour) { return (int) $row['tour_id'] !== $tour; }));
	$checks['actual_confirmation_deletes_exact_reviewed_records'] = strpos($confirmed['html'], 'Permanently deleted and verified:') !== false && $after === $expected;
	$checks['successful_review_cannot_replay'] = strpos(browser_http($page, $fields)['html'], 'invalid, expired or already used') !== false && browser_snapshot() === $after;
	foreach (array('artist', 'venue') as $kind) {
		$table = $kind === 'artist' ? GIGPRESS_ARTISTS : GIGPRESS_VENUES;
		$data = $kind === 'artist' ? array('artist_name' => 'Permanent HTTP unused', 'artist_alpha' => 'unused') : array('venue_name' => 'Permanent HTTP unused', 'venue_city' => 'Vienna', 'venue_country' => 'AT');
		$wpdb->insert($table, $data); $id = (int) $wpdb->insert_id; $before = browser_snapshot();
		$entityPage = '/wp-admin/admin.php?page=gigpress-' . ($kind === 'artist' ? 'artists' : 'venues');
		$legacy = browser_http($entityPage . '&gpaction=delete&' . $kind . '_id=' . $id . '&_wpnonce=' . wp_create_nonce('gigpress-action'));
		$checks[$kind . '_legacy_get_cannot_delete'] = browser_snapshot() === $before && strpos($legacy['html'], 'GET requests and direct deletion links cannot delete records') !== false;
		$entityList = browser_http($entityPage);
		$start = browser_form($entityList['html'], '//form[contains(@class,"gp-permanent-start") and .//input[@name="delete_kind" and @value="' . $kind . '"] and .//input[@name="delete_target" and @value="' . $id . '"]]');
		$review = browser_http($entityPage, $start); $fields = browser_form($review['html'], '//form[.//input[@name="delete_token"]]'); $fields += array('delete_stage' => 'confirm', 'delete_ack' => '1');
		$confirmed = browser_http($entityPage, $fields);
		$expected = $before; $plural = $kind === 'artist' ? 'artists' : 'venues';
		$expected[$plural] = array_values(array_filter($before[$plural], function ($row) use ($kind, $id) { return (int) $row[$kind . '_id'] !== $id; }));
		$checks[$kind . '_actual_post_preview_confirm_deletes_only_target'] = strpos($confirmed['html'], 'Permanently deleted and verified:') !== false && browser_snapshot() === $expected;
	}
	return $checks;
}
