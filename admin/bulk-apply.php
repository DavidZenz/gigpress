<?php
/** Under the data lock, reject a mixed selection before consuming its review or Undo. */
function gigpress_bulk_allowed(array $ids, string $channel = 'edit'): bool {
	if ($channel === 'announce') return gigpress_announcement_allowed();
	if (gigpress_can_publish_shows()) return true;
	if ($channel === 'dates' || $channel === 'publish' || !$ids || !gigpress_can_manage_shows()) return false;
	foreach (array_chunk(array_map('intval', $ids), 100) as $chunk) {
		$sql = 'SELECT show_publication FROM ' . GIGPRESS_SHOWS . ' WHERE show_id IN (' . implode(',', $chunk) . ')';
		foreach (gigpress_permanent_rows($sql) as $show) {
			if (!gigpress_can_change_show($show)) return false;
		}
	}
	return true;
}

/** The review claim, show changes and final report commit together. Caller holds the site lock. */
function gigpress_bulk_transaction(array $record, callable $operation, ?callable $prepare = null): array|WP_Error {
	global $wpdb;
	$channel = $record['channel'] ?? 'edit';
	if ((isset($record['patch']['tickets']) && !gigpress_can_publish_shows())
		|| !gigpress_bulk_allowed($record['ids'] ?? array(), $channel)) return new WP_Error('publication', gigpress_publication_denied());
	ob_start();
	try { $ready = gigpress_require_database_ready(); }
	finally { ob_end_clean(); }
	if (!$ready) return new WP_Error('database', __('Resolve the GigPress database or calendar warning before editing shows.', 'gigpress'));
	foreach (array($wpdb->options, GIGPRESS_SHOWS, GIGPRESS_ARTISTS, GIGPRESS_VENUES, GIGPRESS_TOURS) as $table) {
		$info = gigpress_permanent_rows($wpdb->prepare('SHOW TABLE STATUS WHERE Name = %s', $table));
		if (strcasecmp($info[0]['Engine'] ?? '', 'InnoDB') !== 0) {
			return new WP_Error('storage', match ($channel) {
				'announce', 'publish' => __('Publication needs InnoDB for the site options and GigPress tables so results and shows can be saved together.', 'gigpress'),
				'dates' => __('Scheduling needs InnoDB for the site options and GigPress tables so results and shows can be saved together.', 'gigpress'),
				'move' => __('Rescheduling needs InnoDB for the site options and GigPress tables so dates and Undo data can be saved together.', 'gigpress'),
				default => __('Bulk editing needs InnoDB for the site options and GigPress tables so Undo data and edits can be saved together.', 'gigpress'),
			});
		}
	}
	// Calendar state is also cached by WordPress. Prime it outside the rollback boundary.
	if ($prepare) $prepare();
	$report = $record;
	if ($record['stage'] === 'review') {
		$report = gigpress_bulk_record('report', $record);
		gigpress_bulk_schedule($report);
	}
	gigpress_permanent_query('START TRANSACTION');
	$committed = false;
	try {
		if (gigpress_bulk_read($record['token'], true, $channel) !== $record) {
			return $channel === 'dates' ? gigpress_schedule_invalid() : gigpress_bulk_invalid($channel);
		}
		$report = $operation($record, $report);
		$report['complete'] = true;
		gigpress_bulk_save($report);
		if (!gigpress_bulk_allowed($record['ids'] ?? array(), $channel) || (int) $wpdb->get_var($wpdb->prepare('SELECT IS_USED_LOCK(%s) = CONNECTION_ID()', gigpress_uninstall_lock_name())) !== 1) {
			throw new RuntimeException('lost_lock');
		}
		if (isset($record['patch']['tickets']) && !gigpress_can_publish_shows()) throw new RuntimeException('publication_denied');
		if ($channel === 'announce') gigpress_announcement_assert_pending($record);
		gigpress_permanent_query('COMMIT');
		$committed = true;
	} finally {
		if (!$committed) $wpdb->query('ROLLBACK');
	}
	if (gigpress_bulk_read($report['token'], false, $channel) !== $report) throw new RuntimeException('unverified_report');
	return array('kind' => $channel === 'dates' ? 'report' : 'bulk', 'record' => $report);
}

/** The row was read FOR UPDATE. Verify the entire result, rolling back just this row on a mismatch. */
function gigpress_bulk_write(int $id, array $show, array $changes, bool $publish = false, ?string $revision = null): bool {
	global $wpdb;
	if ($revision !== null) {
		if ($publish || !gigpress_announcement_allowed() || $show['show_announcement'] !== $revision
			|| gigpress_effective_publication($show, gigpress_current_instant()) !== 'scheduled') throw new RuntimeException('unreviewed_change');
	} elseif (!gigpress_can_change_show($show)) throw new RuntimeException('publication_denied');
	if ($publish) {
		if (!gigpress_can_publish_shows() || $show['show_publication'] !== 'draft' || $show['show_status'] === 'deleted'
			|| $changes !== array('show_publication' => 'published')) throw new RuntimeException('invalid_publication');
	} elseif (!$changes || array_diff_key($changes, gigpress_bulk_fields() + array('show_sale_window' => true, 'show_presale_url' => true))
		|| !gigpress_bulk_sale_write_allowed($show, $changes)
		|| (array_key_exists('show_timezone', $changes) && (!is_string($changes['show_timezone']) || !gigpress_timezone_valid($changes['show_timezone'])))) throw new RuntimeException('invalid_fields');
	$set = $parameters = array();
	foreach ($changes as $column => $value) {
		$set[] = $value === null ? "`$column` = NULL" : "`$column` = %s";
		if ($value !== null) $parameters[] = $value;
	}
	// A connection re-established by wpdb no longer owns either the transaction or the advisory lock.
	$parameters[] = $id;
	$parameters[] = gigpress_uninstall_lock_name();
	$sql = 'UPDATE ' . GIGPRESS_SHOWS . ' SET ' . implode(', ', $set)
		. ' WHERE `show_id` = %d AND IS_USED_LOCK(%s) = CONNECTION_ID()';
	if ($revision !== null) {
		$sql .= " AND CAST(show_publication AS BINARY) = 'scheduled' AND show_announcement = %s AND show_status != 'deleted'";
		$parameters[] = $revision;
	}
	if ($publish) $sql .= " AND CAST(show_publication AS BINARY) = 'draft' AND show_status != 'deleted'";
	gigpress_permanent_query('SAVEPOINT gigpress_bulk_row');
	$written = $wpdb->query($wpdb->prepare($sql, $parameters));
	try {
		$ok = $written === 1 && $wpdb->last_error === ''
			&& gigpress_bulk_records(GIGPRESS_SHOWS, 'show_id', array($id), true) === array($id => array_replace($show, $changes));
	} catch (RuntimeException $error) {
		// Treat an unreadable result like a mismatch. The rollback below must itself be verified.
		$ok = false;
	}
	if (!$ok) {
		gigpress_permanent_query('ROLLBACK TO SAVEPOINT gigpress_bulk_row');
		if (gigpress_bulk_records(GIGPRESS_SHOWS, 'show_id', array($id), true) !== array($id => $show)) {
			throw new RuntimeException('rollback_failed');
		}
	}
	gigpress_permanent_query('RELEASE SAVEPOINT gigpress_bulk_row');
	return $ok;
}

function gigpress_bulk_apply(array $review): array|WP_Error {
	return gigpress_bulk_transaction($review, static function ($review, $report) {
		if (isset($review['parent'])) {
			$parent = gigpress_bulk_read($review['parent'], true);
			if (!$parent || $parent['patch'] !== $review['patch'] || gigpress_bulk_failures($parent) !== $review['ids']) {
				throw new RuntimeException('retry_unavailable');
			}
			// A cancelled or rolled-back retry must leave the parent usable. Commit the claim with its child.
			$parent['retried'] = $report['token'];
			gigpress_bulk_save($parent);
		}
		gigpress_bulk_consume($review);
		// Reserve the complete inverse before attempting even the first show update.
		gigpress_bulk_save($report, true);
		$data = gigpress_bulk_snapshot($review['ids'], $review['patch'], true);
		$destination = gigpress_bulk_destination($review['patch'], $data);
		foreach ($report['rows'] as $id => &$row) {
			if ($row['status'] === 'conflict') continue;
			$show = $data['shows'][$id] ?? null;
			if (!$show || !gigpress_can_change_show($show) || $row['before'] !== gigpress_bulk_fingerprint($show, $data)) {
				$row['status'] = 'conflict';
				$row['reason'] = 'stale';
			} elseif (!$destination || $destination !== $review['destination']) {
				$row['status'] = 'conflict';
				$row['reason'] = 'destination';
			} elseif (!gigpress_bulk_clocks_match($row, $show, $review['patch'], $data)) {
				$row['status'] = 'conflict';
				$row['reason'] = 'stale_clock';
			} elseif ($row['status'] === 'pending') {
				$changes = gigpress_bulk_reviewed_changes($row, $review['patch']);
				if (gigpress_bulk_write($id, $show, $changes)) {
					$row['status'] = 'changed';
					$row['after'] = gigpress_bulk_fingerprint(array_replace($show, $changes), $data);
					if (!$row['after']) throw new RuntimeException('invalid_result');
				} else {
					$row['status'] = 'failed';
					$row['reason'] = 'write';
				}
			}
		}
		unset($row);
		return $report;
	});
}

function gigpress_bulk_restorable(array $report): array {
	return array_filter($report['rows'], static fn($row) => $row['status'] === 'changed'
		&& (!isset($row['undo']) || $row['undo'] === 'failed'));
}

/** Both the verified result and the restored source relationships must still match. */
function gigpress_bulk_undo(array $record): array|WP_Error {
	$eligible = gigpress_bulk_restorable($record);
	if (!$eligible) return gigpress_bulk_invalid();
	return gigpress_bulk_transaction($record, static function ($record, $report) use ($eligible) {
		$data = gigpress_bulk_snapshot(array_keys($eligible), array(), true, array_column($eligible, 'original'));
		foreach ($eligible as $id => $row) {
			$show = $data['shows'][$id] ?? null;
			if (!$show || !gigpress_can_change_show($show) || $row['after'] !== gigpress_bulk_fingerprint($show, $data)
				|| $row['before'] !== gigpress_bulk_fingerprint(array_replace($show, $row['original']), $data)
				|| !gigpress_bulk_clocks_match($row, array_replace($show, $row['original']), $record['patch'], $data)) {
				$undo = 'conflict';
			} else {
				$undo = gigpress_bulk_write($id, $show, $row['original']) ? 'restored' : 'failed';
			}
			$report['rows'][$id]['undo'] = $undo;
		}
		$report['undo_attempts'] = ($record['undo_attempts'] ?? 0) + 1;
		return $report;
	});
}
