<?php
/** A saved review cannot carry a publisher's old rights into a new request. */
function gigpress_publication_bulk_checks(): array {
	global $wpdb;
	$checks = array();
	require_once __DIR__ . '/publication-permissions.php';
	foreach (array('edit', 'move') as $channel) {
		$fixture = gigpress_move_test_seed(array(array('2036-11-07'), array('2036-11-15')));
		[$live, $draft] = $fixture['ids'];
		$wpdb->update(GIGPRESS_SHOWS, array('show_publication' => 'draft'), array('show_id' => $draft));
		$review = static fn($ids) => $channel === 'move' ? gigpress_move_test_review($fixture, 1, $ids)
			: gigpress_bulk_test_review($fixture, array('show_status' => 'soldout'), $ids);
		$send = $channel === 'move' ? 'gigpress_move_test_send' : 'gigpress_bulk_test_send';
		$prefix = 'publication_' . $channel . '_';
		$mixed = $review(array($live, $draft));
		$before = gigpress_bulk_test_snapshot();
		$denied = gigpress_test_without_publish(static fn() => $send($mixed, 'confirm'));
		$checks[$prefix . 'confirm_rechecks_access'] = is_wp_error($denied) && $before === gigpress_bulk_test_snapshot()
			&& gigpress_bulk_read($mixed['record']['token'], false, $channel) === $mixed['record'];
		if (!$checks[$prefix . 'confirm_rechecks_access']) continue;
		$report = $send($mixed, 'confirm');
		$after = gigpress_bulk_test_snapshot();
		$checks[$prefix . 'preserves_publication'] = gigpress_trash_row($live)['show_publication'] === 'published'
			&& gigpress_trash_row($draft)['show_publication'] === 'draft'
			&& array_column($report['record']['rows'], 'status') === array('changed', 'changed');
		$denied = gigpress_test_without_publish(static fn() => $send($report, 'undo'));
		$checks[$prefix . 'undo_rechecks_access'] = is_wp_error($denied) && $after === gigpress_bulk_test_snapshot();
		$send($report, 'undo');
		$checks[$prefix . 'authorized_restore'] = gigpress_bulk_test_snapshot() === $before;
		$checks[$prefix . 'draft_only'] = gigpress_test_without_publish(static function () use ($review, $send, $draft, $before) {
			$report = $send($review(array($draft)), 'confirm');
			if (is_wp_error($report) || $report['record']['rows'][$draft]['status'] !== 'changed' || gigpress_trash_row($draft)['show_publication'] !== 'draft') return false;
			$send($report, 'undo');
			return gigpress_bulk_test_snapshot() === $before;
		});
		$privateReview = $review(array($draft));
		$wpdb->update(GIGPRESS_SHOWS, array('show_publication' => 'published'), array('show_id' => $draft));
		$changed = gigpress_bulk_test_snapshot();
		$denied = gigpress_test_without_publish(static fn() => $send($privateReview, 'confirm'));
		$checks[$prefix . 'draft_was_published'] = is_wp_error($denied) && $changed === gigpress_bulk_test_snapshot();
		$report = $send($privateReview, 'confirm');
		$checks[$prefix . 'stale_for_publisher'] = $report['record']['rows'][$draft]['status'] === 'conflict' && $changed === gigpress_bulk_test_snapshot();
	}
	return $checks;
}
