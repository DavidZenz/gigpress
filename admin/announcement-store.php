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
	$now = max(gigpress_current_instant(), GIGPRESS_REQUEST_TIME);
	if ($review['expires'] <= time() || $review['clock']['at'] <= $now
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

/** The pending list reads one option per group in one query, independent of review ownership. */
function gigpress_announcement_pending(): array {
	global $wpdb;
	if (!gigpress_announcement_allowed()) return array();
	$now = max(gigpress_current_instant(), GIGPRESS_REQUEST_TIME);
	$sql = "SELECT groups_due.revision, groups_due.deadline, groups_due.members, o.option_value FROM
		(SELECT s.show_announcement AS revision, s.show_announce_at AS deadline, COUNT(*) AS members FROM "
		. GIGPRESS_SHOWS . ' AS s WHERE ' . gigpress_publication_sql('s', 'scheduled', $now)
		. " GROUP BY s.show_announcement, s.show_announce_at) AS groups_due
		LEFT JOIN {$wpdb->options} AS o ON o.option_name = CONCAT('gigpress_announcement_', groups_due.revision)
		ORDER BY groups_due.deadline, groups_due.revision";
	$groups = array();
	foreach (gigpress_permanent_rows($sql) as $row) {
		$group = gigpress_announcement_decode($row['revision'], $row['option_value']);
		if (count($group['ids']) !== (int) $row['members'] || $group['clock']['at'] !== (int) $row['deadline']) {
			throw new UnexpectedValueException('inconsistent_membership');
		}
		$groups[] = $group;
	}
	return $groups;
}

function gigpress_announcement_decode(string $revision, ?string $raw): array {
	$group = $raw === null ? null : json_decode($raw, true, 16, JSON_THROW_ON_ERROR);
	$ids = $group['ids'] ?? null;
	$clock = $group['clock'] ?? null;
	if (($group['version'] ?? 0) !== 1 || ($group['site'] ?? 0) !== get_current_blog_id() || ($group['revision'] ?? '') !== $revision
		|| !is_array($ids) || !$ids || !array_is_list($ids) || count(array_unique($ids)) !== count($ids)
		|| !is_int($clock['at'] ?? null) || !is_string($clock['date'] ?? null) || !is_string($clock['time'] ?? null)
		|| !is_string($clock['zone'] ?? null) || !is_string($clock['offset'] ?? null)) throw new UnexpectedValueException('invalid_group');
	foreach ($ids as $id) if (!is_int($id) || $id < 1) throw new UnexpectedValueException('invalid_member');
	return $group;
}

function gigpress_announcement_read(string $revision, bool $lock = false): array {
	global $wpdb;
	if (!gigpress_announcement_allowed()) throw new UnexpectedValueException('access');
	$group = gigpress_announcement_decode($revision, gigpress_bulk_raw(gigpress_announcement_key($revision), $lock));
	if ($group['clock']['at'] <= max(gigpress_current_instant(), GIGPRESS_REQUEST_TIME)) throw new UnexpectedValueException('already_public');
	// The snapshot checks every expected ID. Count the revision as well so an extra member cannot be left behind.
	$rows = gigpress_permanent_rows($wpdb->prepare('SELECT COUNT(*) AS members FROM ' . GIGPRESS_SHOWS
		. ' WHERE show_announcement = %s', $revision));
	if ((int) $rows[0]['members'] !== count($group['ids'])) throw new UnexpectedValueException('inconsistent_membership');
	return $group;
}

/** Load all members together. Keep the saved announcement clock even when the site timezone changed. */
function gigpress_announcement_rows(array $group, array $data, ?array $original = null): array {
	$rows = array();
	foreach ($group['ids'] as $id) {
		$show = $data['shows'][$id] ?? null;
		if (!$show || $show['show_publication'] !== 'scheduled' || $show['show_announcement'] !== $group['revision']
			|| (int) $show['show_announce_at'] !== $group['clock']['at'] || $show['show_status'] === 'deleted') {
			throw new UnexpectedValueException('changed_member');
		}
		$row = gigpress_publication_details($id, $data);
		if (empty($row['before']) || ($original && ($row['before'] !== $original[$id]['before']
			|| $row['clock_signature'] !== $original[$id]['clock_signature']))) throw new UnexpectedValueException('changed_performance');
		$rows[$id] = $row;
	}
	return $rows;
}

function gigpress_announcement_replace(array $old): void {
	global $wpdb;
	$key = gigpress_announcement_key($old['revision']);
	$sql = $wpdb->prepare("DELETE FROM {$wpdb->options} WHERE option_name = %s AND BINARY option_value = BINARY %s
		AND IS_USED_LOCK(%s) = CONNECTION_ID()", $key, json_encode($old, JSON_THROW_ON_ERROR), gigpress_uninstall_lock_name());
	if (gigpress_permanent_query($sql) !== 1 || gigpress_bulk_raw($key, true) !== null) throw new RuntimeException('group_replace');
	wp_cache_delete($key, 'options');
}

/** A released group's original ID list is obsolete after any member is permanently removed.
 * Surviving rows keep their own committed revision and instant. Never touch a pending decision.
 */
function gigpress_announcement_forget_removed(array $released): void {
	foreach ($released as $revision => $id) {
		$raw = gigpress_bulk_raw(gigpress_announcement_key($revision), true);
		if ($raw === null) continue;
		$group = gigpress_announcement_decode($revision, $raw);
		if ($group['clock']['at'] > GIGPRESS_REQUEST_TIME || !in_array($id, $group['ids'], true)) {
			throw new UnexpectedValueException('unverified_removal');
		}
		gigpress_announcement_replace($group);
	}
}

function gigpress_announcement_confirm(array $record): array|WP_Error {
	if (empty($record['members']) || !gigpress_announcement_allowed()) return gigpress_announcement_invalid();
	return gigpress_bulk_transaction($record, static function ($review, $report) {
		gigpress_announcement_assert_pending($review);
		$ids = $review['members'];
		$data = gigpress_bulk_snapshot($ids, $review['patch'] ?? array(), true);
		$cancel = $review['mode'] === 'withdraw';
		if ($review['mode'] === 'schedule') {
			foreach ($ids as $id) {
				$row = gigpress_publish_row($id, $data, $review['rows'][$id]);
				if ($row['status'] !== 'pending') throw new UnexpectedValueException('stale_selection');
			}
		} else {
			$old = gigpress_announcement_read($review['group']['revision'], true);
			if ($old !== $review['group'] || $ids !== $old['ids']) throw new UnexpectedValueException('stale_group');
			gigpress_announcement_rows($old, $data, $review['rows']);
			if ($review['mode'] === 'change') {
				gigpress_announcement_apply_change($review, $data);
			} elseif (!$cancel && ($review['mode'] !== 'postpone' || $review['clock']['at'] <= $old['clock']['at'])) {
				throw new UnexpectedValueException('not_later');
			}
			gigpress_announcement_replace($old);
		}
		$group = array('version' => 1, 'site' => get_current_blog_id(), 'revision' => str_replace('-', '', wp_generate_uuid4()),
			'ids' => $ids, 'clock' => $review['clock']);
		gigpress_bulk_consume($review);
		if (!$cancel) gigpress_announcement_create($group);
		gigpress_announcement_project($group, $data['shows'], $cancel);
		$report['result'] = $group;
		gigpress_bulk_save($report, true);
		return $report;
	});
}
