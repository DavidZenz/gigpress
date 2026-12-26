<?php
/** An exact selection with a single calendar-day offset. The review owns both date columns. */
require_once __DIR__ . '/reschedule-dates.php';
require_once __DIR__ . '/reschedule-screen.php';
require_once __DIR__ . '/reschedule-apply.php';

function gigpress_move_dispatch(string $command, array $record, array $post): array|WP_Error {
	if ($record['stage'] === 'draft' && $command === 'review') {
		$days = $post['gp_days'] ?? null;
		$direction = $post['gp_direction'] ?? null;
		$error = null;
		if (!in_array($direction, array('earlier', 'later'), true)) {
			$error = new WP_Error('direction', __('Choose earlier or later.', 'gigpress'));
		} elseif (!is_string($days) || !preg_match('/\A[1-9][0-9]{0,6}\z/', $days)) {
			$error = new WP_Error('days', __('Enter a positive whole number of days.', 'gigpress'));
		}
		if ($error) return array('kind' => 'bulk', 'record' => $record, 'input' => $post, 'error' => $error);
		$offset = (int) $days * ($direction === 'earlier' ? -1 : 1);
		$timezone = wp_timezone_string();
		$data = gigpress_bulk_snapshot($record['ids'], array());
		$rows = gigpress_move_proposals($record['ids'], $offset, $data);
		$review = gigpress_bulk_record('review', compact('offset', 'timezone', 'rows') + $record);
		return gigpress_bulk_open($review, $record);
	}
	if ($record['stage'] === 'review' && $command === 'correct') {
		$draft = gigpress_bulk_record('draft', $record);
		unset($draft['rows'], $draft['timezone']);
		return gigpress_bulk_open($draft, $record);
	}
	if ($record['stage'] === 'review' && $command === 'confirm') return gigpress_move_apply($record);
	if ($record['stage'] === 'report' && $command === 'undo') return gigpress_move_apply($record);
	if ($record['stage'] === 'report' && $command === 'view') return array('kind' => 'bulk', 'record' => $record);
	return gigpress_bulk_invalid('move');
}
