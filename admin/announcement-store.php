<?php
/** Each confirmed group is a site record. No usernames, post data or expiring review token. */
function gigpress_announcement_key(string $revision): string {
	if (!preg_match('/\A[0-9a-f]{32}\z/', $revision)) throw new UnexpectedValueException('invalid_revision');
	return 'gigpress_announcement_' . $revision;
}

function gigpress_announcement_create(array $group): void {
	global $wpdb;
	$key = gigpress_announcement_key($group['revision']);
	$value = json_encode($group, JSON_THROW_ON_ERROR);
	$sql = $wpdb->prepare("INSERT INTO {$wpdb->options} (option_name, option_value, autoload)
		SELECT %s, %s, 'no' WHERE IS_USED_LOCK(%s) = CONNECTION_ID()", $key, $value, gigpress_uninstall_lock_name());
	if (gigpress_permanent_query($sql) !== 1 || gigpress_bulk_raw($key, true) !== $value) throw new RuntimeException('group_write');
}

/** A decision is valid until the earlier of the original and proposed deadlines. Recheck just before COMMIT. */
function gigpress_announcement_assert_pending(array $review): void {
	$now = max(time(), GIGPRESS_REQUEST_TIME);
	if ($review['expires'] <= $now || $review['clock']['at'] <= $now
		|| (isset($review['group']) && $review['group']['clock']['at'] <= $now)) {
		throw new UnexpectedValueException('deadline_passed');
	}
}

/** Under the data lock and row locks, project the same revision and UTC second onto every member.
 * One mismatched result rolls the entire decision back, including the review claim.
 */
function gigpress_announcement_project(array $group, array $shows, bool $cancel = false): void {
	global $wpdb;
	$fields = array('show_publication' => $cancel ? 'draft' : 'scheduled',
		'show_announcement' => $group['revision'], 'show_announce_at' => $cancel ? '0' : (string) $group['clock']['at']);
	foreach (array_chunk($group['ids'], 100) as $ids) {
		$sql = 'UPDATE ' . GIGPRESS_SHOWS . ' SET show_publication = %s, show_announcement = %s, show_announce_at = %d'
			. ' WHERE show_id IN (' . implode(',', array_map('intval', $ids)) . ") AND show_status != 'deleted'"
			. ' AND IS_USED_LOCK(%s) = CONNECTION_ID()';
		$values = array_merge(array_values($fields), array(gigpress_uninstall_lock_name()));
		if (gigpress_permanent_query($wpdb->prepare($sql, $values)) !== count($ids)) throw new RuntimeException('group_incomplete');
	}
	$saved = gigpress_bulk_records(GIGPRESS_SHOWS, 'show_id', $group['ids'], true);
	foreach ($group['ids'] as $id) {
		if (($saved[$id] ?? null) !== array_replace($shows[$id], $fields)) throw new RuntimeException('member_unverified');
	}
}

function gigpress_announcement_confirm(array $record): array|WP_Error {
	if (empty($record['members']) || !gigpress_announcement_allowed()) return gigpress_announcement_invalid();
	return gigpress_bulk_transaction($record, static function ($review, $report) {
		gigpress_announcement_assert_pending($review);
		$ids = $review['members'];
		$data = gigpress_bulk_snapshot($ids, array(), true);
		foreach ($ids as $id) {
			$row = gigpress_publish_row($id, $data, $review['rows'][$id]);
			if ($row['status'] !== 'pending') throw new UnexpectedValueException('stale_selection');
		}
		$group = array('version' => 1, 'site' => get_current_blog_id(), 'revision' => str_replace('-', '', wp_generate_uuid4()),
			'ids' => $ids, 'clock' => $review['clock']);
		gigpress_bulk_consume($review);
		gigpress_announcement_create($group);
		gigpress_announcement_project($group, $data['shows']);
		$report['result'] = $group;
		gigpress_bulk_save($report, true);
		return $report;
	});
}
