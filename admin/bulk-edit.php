<?php
/** Native Shows commands. All changes to the draft or review run under the site's data lock. */
require_once __DIR__ . '/bulk-fields.php';
require_once __DIR__ . '/bulk-apply.php';
require_once __DIR__ . '/bulk-screen.php';
require_once __DIR__ . '/reschedule.php';
require_once __DIR__ . '/bulk-publish.php';
require_once __DIR__ . '/announcements.php';

function gigpress_bulk_action(string $command, string $token, string $channel = 'edit'): string {
	$prefix = match ($channel) { 'announce' => 'gigpress-announce-', 'move' => 'gigpress-move-', 'publish' => 'gigpress-publish-', default => 'gigpress-bulk-' };
	return $prefix . get_current_blog_id() . '-' . $command . '-' . $token;
}

function gigpress_bulk_invalid(string $channel = 'edit'): WP_Error {
	if ($channel === 'announce') return gigpress_announcement_invalid();
	if ($channel === 'publish') return new WP_Error('invalid', __('This publication review is unavailable, expired or already used. Check publication history or select drafts again.', 'gigpress'));
	if ($channel === 'move') return new WP_Error('invalid', __('This rescheduling request is unavailable, expired or already used. Check your rescheduling history or start again from Shows.', 'gigpress'));
	return new WP_Error('invalid', __('This bulk edit is unavailable, expired or already used. Check your bulk edit history or start again from Shows.', 'gigpress'));
}

function gigpress_bulk_open(array $record, array $previous = array()): array {
	gigpress_bulk_schedule($record);
	gigpress_bulk_save($record, true);
	if ($previous) gigpress_bulk_consume($previous);
	return array('kind' => 'bulk', 'record' => $record);
}

/** Called only after the list handler has verified and saved the exact checked set. */
function gigpress_bulk_start(array $state, array $ids, string $channel = 'edit'): array|WP_Error {
	global $wpdb;
	$previous = $wpdb->suppress_errors(true);
	try {
		if (!gigpress_bulk_allowed($ids, $channel)) return new WP_Error('publication', gigpress_publication_denied());
		if ($channel === 'publish') return gigpress_publish_review($state, $ids);
		return gigpress_bulk_open(gigpress_bulk_record('draft', compact('state', 'ids', 'channel')));
	} catch (Throwable $error) {
		return new WP_Error('storage', __('Your selection could not be opened. Check the selected shows and try again.', 'gigpress'));
	} finally { $wpdb->suppress_errors($previous); }
}

function gigpress_bulk_review(array $record, array $post): array {
	$patch = gigpress_bulk_input_patch($post);
	if (!is_wp_error($patch)) {
		$data = gigpress_bulk_snapshot($record['ids'], $patch);
		$destination = gigpress_bulk_destination($patch, $data);
		if ($destination !== '') {
			$rows = gigpress_bulk_comparison($record['ids'], $patch, $data);
			return gigpress_bulk_open(gigpress_bulk_record('review', compact('patch', 'destination', 'rows') + $record), $record);
		}
		$patch = new WP_Error('destination', __('Choose an existing venue and an active tour, or keep those fields unchanged.', 'gigpress'));
	}
	return array('kind' => 'bulk', 'record' => $record, 'error' => $patch, 'input' => $post);
}

function gigpress_bulk_failures(array $report): array {
	if (!empty($report['retried'])) return array();
	return array_keys(array_filter($report['rows'], static fn($row) => $row['status'] === 'failed'));
}

/** Only an unresolved failure can enter a second review. Its patch and original snapshot stay fixed. */
function gigpress_bulk_retry(array $report): array|WP_Error {
	$ids = gigpress_bulk_failures($report);
	if (!$ids) return gigpress_bulk_invalid();
	if (!gigpress_bulk_allowed($ids)) return new WP_Error('publication', gigpress_publication_denied());
	$patch = $report['patch'];
	$data = gigpress_bulk_snapshot($ids, $patch);
	$destination = gigpress_bulk_destination($patch, $data);
	if (!$destination || $destination !== $report['destination']) {
		return new WP_Error('destination', __('The proposed venue or tour has changed. Start a new edit from Shows.', 'gigpress'));
	}
	$rows = gigpress_bulk_comparison($ids, $patch, $data);
	foreach ($ids as $id) {
		if (($rows[$id]['before'] ?? '') !== $report['rows'][$id]['before']
			|| ($report['rows'][$id]['sale_signature'] ?? null) !== ($rows[$id]['sale_signature'] ?? null)
			|| ($report['rows'][$id]['sale_changes'] ?? null) !== ($rows[$id]['sale_changes'] ?? null)
			|| (isset($report['rows'][$id]['clock_signature'])
				&& $report['rows'][$id]['clock_signature'] !== ($rows[$id]['clock_signature'] ?? ''))) {
			$rows[$id]['status'] = 'conflict';
			$rows[$id]['reason'] = 'stale';
		}
	}
	$review = gigpress_bulk_record('review', compact('ids', 'patch', 'destination', 'rows')
		+ array('parent' => $report['token'], 'state' => $report['state']));
	$review['expires'] = min($review['expires'], $report['expires']);
	return gigpress_bulk_open($review);
}

function gigpress_bulk_dispatch(string $command, array $record, array $post): array|WP_Error {
	$stage = $record['stage'];
	if ($command === 'cancel' && in_array($stage, array('draft', 'review'), true)) {
		gigpress_bulk_consume($record);
		return array('kind' => 'navigate', 'state' => gigpress_bulk_return_state($record['state']));
	}
	if (($record['channel'] ?? '') === 'publish') return gigpress_publish_dispatch($command, $record);
	if (in_array($command, array('review', 'correct'), true) && !gigpress_bulk_allowed($record['ids'])) {
		return new WP_Error('publication', gigpress_publication_denied());
	}
	if (($record['channel'] ?? '') === 'move') return gigpress_move_dispatch($command, $record, $post);
	if ($stage === 'draft' && $command === 'review') return gigpress_bulk_review($record, $post);
	if ($stage === 'review' && $command === 'confirm') return gigpress_bulk_apply($record);
	if ($stage === 'report' && $command === 'view') return array('kind' => 'bulk', 'record' => $record);
	if ($stage === 'report' && $command === 'undo') return gigpress_bulk_undo($record);
	if ($stage === 'report' && $command === 'retry') return gigpress_bulk_retry($record);
	if ($stage === 'review' && $command === 'correct' && !isset($record['parent'])) {
		return gigpress_bulk_open(gigpress_bulk_record('draft', array('state' => $record['state'],
			'ids' => $record['ids'], 'patch' => $record['patch'])), $record);
	}
	return gigpress_bulk_invalid();
}

function gigpress_bulk_submit(array $post): array|WP_Error {
	if (array_key_exists('gp_announce', $post)) return gigpress_announcement_submit($post);
	$commands = $post['gp_command'] ?? null;
	$move = isset($post['gp_move']);
	$publish = isset($post['gp_publish']);
	$channel = $publish ? 'publish' : ($move ? 'move' : 'edit');
	$token = $post[$publish ? 'gp_publish' : ($move ? 'gp_move' : 'gp_bulk')] ?? null;
	if ($publish && array_diff_key($post, array_flip(array('gp_publish', 'gp_command', 'gp_complete')))) return gigpress_bulk_invalid($channel);
	if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST' || !gigpress_listing_allowed() || ($post['gp_complete'] ?? '') !== '1'
		|| !is_array($commands) || count($commands) !== 1 || !is_string($token) || strlen($token) > 48) return gigpress_bulk_invalid($channel);
	$command = array_key_first($commands);
	if (!is_string($command) || !is_string($commands[$command]) || isset($post['show_id']) || isset($post['gp_list'])
		|| (!in_array($command, array('review', 'cancel'), true) && (isset($post['gp_modes']) || isset($post['gp_values'])))
		|| (isset($post['gp_tickets']) && ($move || !in_array($command, array('review', 'cancel'), true)))
		|| ($move && (isset($post['gp_bulk']) || isset($post['gp_modes']) || isset($post['gp_values'])))
		|| ((!$move || !in_array($command, array('review', 'cancel'), true)) && (isset($post['gp_days']) || isset($post['gp_direction'])))
		|| !wp_verify_nonce($commands[$command], gigpress_bulk_action($command, $token, $channel))) return gigpress_bulk_invalid($channel);

	return gigpress_with_data_lock(static function () use ($token, $command, $post, $channel) {
		global $wpdb;
		$previous = $wpdb->suppress_errors(true);
		try {
			$record = gigpress_bulk_read($token, false, $channel);
			if (!$record) return gigpress_bulk_invalid($channel);
			return gigpress_bulk_dispatch($command, $record, $post);
		} catch (Throwable $error) {
			if ($channel === 'publish') return new WP_Error('storage', __('Publication could not be verified. Check publication history and the current shows before trying again.', 'gigpress'));
			if ($channel === 'move') return new WP_Error('storage', __('The move could not be verified. Check rescheduling history and the current dates before trying again.', 'gigpress'));
			return new WP_Error('storage', __('The bulk edit could not be verified. Check your history and the current shows before trying again.', 'gigpress'));
		} finally { $wpdb->suppress_errors($previous); }
	}, static fn() => new WP_Error('busy', __('Another show change is in progress. Try again.', 'gigpress')));
}
