<?php
require_once __DIR__ . '/announcement-time.php';
require_once __DIR__ . '/announcement-store.php';
require_once __DIR__ . '/announcement-change.php';
require_once __DIR__ . '/announcement-screen.php';

function gigpress_announcement_allowed(): bool {
	global $wpdb;
	return GIGPRESS_SHOWS === $wpdb->prefix . 'gigpress_shows' && gigpress_can_publish_shows();
}

function gigpress_announcement_invalid(): WP_Error {
	return new WP_Error('stale', __('This announcement or review changed, expired or has already been used. Check Pending announcements or start again from Shows.', 'gigpress'));
}

/** Only the server-side selection and snapshot can supply IDs. Timing corrections keep that selection. */
function gigpress_announcement_review(array $record, array $post): array|WP_Error {
	$after = max(gigpress_current_instant(), GIGPRESS_REQUEST_TIME);
	if (isset($record['group'])) {
		$group = gigpress_announcement_read($record['group']['revision']);
		if ($group !== $record['group']) return gigpress_announcement_invalid();
		if ($record['mode'] === 'change') {
			if (array_intersect_key($post, array_flip(array('gp_announce_date', 'gp_announce_time', 'gp_announce_zone', 'gp_occurrence')))) {
				return gigpress_announcement_invalid();
			}
			return gigpress_announcement_review_change($record, $post, $group);
		}
		$after = $group['clock']['at'];
	}
	if (isset($post['gp_tickets']) || isset($post['gp_modes']) || isset($post['gp_values'])) return gigpress_announcement_invalid();
	$clock = gigpress_announcement_clock($post, $after);
	if (is_wp_error($clock)) return array('kind' => 'bulk', 'record' => $record, 'error' => $clock, 'input' => $post);
	$data = gigpress_bulk_snapshot($record['ids'], array());
	if (isset($group)) {
		$rows = gigpress_announcement_rows($group, $data, $record['rows']);
		return gigpress_bulk_open(gigpress_bulk_record('review', compact('clock', 'rows') + $record), $record);
	}
	$rows = $members = array();
	foreach ($record['ids'] as $id) {
		$row = gigpress_publish_row($id, $data);
		if ($row['status'] === 'pending') $members[] = $id;
		$rows[$id] = $row;
	}
	$review = gigpress_bulk_record('review', compact('clock', 'rows', 'members') + array('mode' => 'schedule') + $record);
	return gigpress_bulk_open($review, $record);
}

/** Signed actions on a durable revision start a new review owned by the acting publisher. */
function gigpress_announcement_manage(string $revision, string $command): array|WP_Error {
	$group = gigpress_announcement_read($revision);
	$ids = $group['ids'];
	$rows = gigpress_announcement_rows($group, gigpress_bulk_snapshot($ids, array()));
	$base = compact('group', 'ids', 'rows') + array('clock' => $group['clock'], 'members' => $ids,
		'channel' => 'announce', 'state' => gigpress_list_state(array()));
	if (preg_match('/\Achange-([1-9][0-9]{0,17})\z/', $command, $parts)) {
		$id = (int) $parts[1];
		if (!in_array($id, $ids, true)) return gigpress_announcement_invalid();
		return gigpress_bulk_open(gigpress_bulk_record('draft', array('mode' => 'change', 'target' => $id) + $base));
	}
	if ($command === 'inspect') return array('kind' => 'bulk', 'record' => array('stage' => 'pending') + $base);
	if ($command === 'postpone') return gigpress_bulk_open(gigpress_bulk_record('draft', array('mode' => 'postpone') + $base));
	if ($command === 'withdraw') return gigpress_bulk_open(gigpress_bulk_record('review', array('mode' => 'withdraw') + $base));
	return gigpress_announcement_invalid();
}

function gigpress_announcement_dispatch(string $token, string $command, array $post): array|WP_Error {
	if (!gigpress_announcement_allowed()) return new WP_Error('permission', gigpress_publication_denied());
	if (preg_match('/\A[0-9a-f]{32}\z/', $token)) return gigpress_announcement_manage($token, $command);
	$record = gigpress_bulk_read($token, false, 'announce');
	if (!$record || !in_array($record['stage'], array('draft', 'review'), true)) return gigpress_announcement_invalid();
	if ($command === 'cancel') {
		gigpress_bulk_consume($record);
		return array('kind' => 'navigate', 'state' => gigpress_bulk_return_state($record['state']));
	}
	if ($record['stage'] === 'draft' && $command === 'review') return gigpress_announcement_review($record, $post);
	if ($record['stage'] === 'review' && $command === 'confirm') return gigpress_announcement_confirm($record);
	if ($record['stage'] === 'review' && $command === 'correct' && $record['mode'] !== 'withdraw') {
		$draft = gigpress_bulk_record('draft', array_intersect_key($record, array_flip(array('channel', 'ids', 'state', 'clock', 'group', 'mode', 'members', 'rows', 'target', 'patch'))));
		return gigpress_bulk_open($draft, $record);
	}
	return gigpress_announcement_invalid();
}

/** The action, token and site are all signed. Confirmations accept no form data beyond the signed decision. */
function gigpress_announcement_submit(array $post): array|WP_Error {
	$token = $post['gp_announce'] ?? null;
	$commands = $post['gp_command'] ?? null;
	if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST' || !gigpress_announcement_allowed()
		|| ($post['gp_complete'] ?? '') !== '1' || !is_string($token) || strlen($token) > 48
		|| !is_array($commands) || count($commands) !== 1) return gigpress_announcement_invalid();
	$command = array_key_first($commands);
	$fields = array('gp_announce', 'gp_command', 'gp_complete');
	if (in_array($command, array('review', 'cancel'), true)) {
		array_push($fields, 'gp_tickets', 'gp_modes', 'gp_values', 'gp_announce_date', 'gp_announce_time', 'gp_announce_zone', 'gp_occurrence');
	}
	if (array_diff_key($post, array_flip($fields)) || !is_string($command) || !is_string($commands[$command])
		|| !wp_verify_nonce($commands[$command], gigpress_bulk_action($command, $token, 'announce'))) return gigpress_announcement_invalid();

	return gigpress_with_data_lock(static function () use ($token, $command, $post) {
		global $wpdb;
		$previous = $wpdb->suppress_errors(true);
		try {
			return gigpress_announcement_dispatch($token, $command, $post);
		} catch (UnexpectedValueException $error) {
			return gigpress_announcement_invalid();
		} catch (Throwable $error) {
			return new WP_Error('storage', __('The announcement could not be verified. Check Pending announcements before trying again.', 'gigpress'));
		} finally { $wpdb->suppress_errors($previous); }
	}, static fn() => new WP_Error('busy', __('Another show change is in progress. Try again.', 'gigpress')));
}
