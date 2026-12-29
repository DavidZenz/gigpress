<?php
/** The initial archive snapshot can predate these shows. Capture their original UIDs under the site lock. */
function gigpress_move_prime(array $ids): void {
	foreach (array_chunk(array_map('intval', $ids), 100) as $chunk) {
		$sql = 'SELECT s.*, a.*, v.*, t.* FROM ' . GIGPRESS_SHOWS . ' s'
			. ' JOIN ' . GIGPRESS_ARTISTS . ' a ON s.show_artist_id = a.artist_id'
			. ' JOIN ' . GIGPRESS_VENUES . ' v ON s.show_venue_id = v.venue_id'
			. ' LEFT JOIN ' . GIGPRESS_TOURS . ' t ON s.show_tour_id = t.tour_id'
			. ' WHERE ' . gigpress_public_show_sql() . ' AND s.show_id IN (' . implode(',', $chunk) . ') ORDER BY s.show_id';
		$shows = array_map(static fn($show) => (object) $show, gigpress_permanent_rows($sql));
		try { gigpress_calendar_prime_events($shows); }
		finally { gigpress_calendar_release_events($shows); }
	}
}

/** Save a connected group as one unit. Compare every column before releasing its savepoint. */
function gigpress_move_write_group(array $shows, array $dates): bool {
	global $wpdb;
	foreach ($shows as $show) {
		if (!gigpress_can_change_show($show)) throw new RuntimeException('publication_denied');
	}
	$expected = $shows;
	$sql = 'UPDATE ' . GIGPRESS_SHOWS . ' SET `show_date` = %s, `show_expire` = %s'
		. ' WHERE `show_id` = %d AND IS_USED_LOCK(%s) = CONNECTION_ID()';
	gigpress_permanent_query('SAVEPOINT gigpress_move_group');
	$ok = true;
	foreach ($dates as $id => $pair) {
		$written = $wpdb->query($wpdb->prepare($sql, $pair['show_date'], $pair['show_expire'], $id, gigpress_uninstall_lock_name()));
		if ($written !== 1 || $wpdb->last_error !== '') {
			$ok = false;
			break;
		}
		$expected[$id] = array_replace($shows[$id], $pair);
	}
	$read = static fn() => gigpress_bulk_records(GIGPRESS_SHOWS, 'show_id', array_keys($shows), true);
	try { $ok = $ok && $read() === $expected; }
	catch (RuntimeException $error) { $ok = false; }
	if (!$ok) {
		gigpress_permanent_query('ROLLBACK TO SAVEPOINT gigpress_move_group');
		if ($read() !== $shows) throw new RuntimeException('move_rollback_failed');
	}
	gigpress_permanent_query('RELEASE SAVEPOINT gigpress_move_group');
	return $ok;
}

/** Confirmation and Undo use the same groups and inverse checks, with no browser-supplied dates. */
function gigpress_move_apply(array $record): array|WP_Error {
	$undo = $record['stage'] === 'report';
	$eligible = $undo ? gigpress_bulk_restorable($record)
		: array_filter($record['rows'], static fn($row) => $row['status'] === 'pending');
	if (!$eligible) return gigpress_bulk_invalid('move');
	if ($record['timezone'] !== wp_timezone_string() && !array_filter(array_column($eligible, 'timezone'), 'strlen')) {
		return new WP_Error('timezone', __('The site timezone changed. Review the dates and local times again.', 'gigpress'));
	}

	return gigpress_bulk_transaction($record, static function ($source, $report) use ($eligible, $undo) {
		if ($undo) {
			$report['undo_attempts'] = ($source['undo_attempts'] ?? 0) + 1;
		} else {
			gigpress_bulk_consume($source);
			gigpress_bulk_save($report, true);
		}
		$data = gigpress_bulk_snapshot(array_keys($eligible), array(), true);
		$problems = gigpress_move_conflicts($eligible, $data, $undo, true);
		$groups = array();
		foreach ($eligible as $id => $row) {
			if (isset($problems[$id])) {
				if ($undo) {
					$report['rows'][$id]['undo'] = 'conflict';
					$report['rows'][$id]['undo_problem'] = $problems[$id];
				} else {
					$report['rows'][$id]['status'] = 'conflict';
					$report['rows'][$id] += $problems[$id];
				}
				continue;
			}
			$groups[$row['group']][$id] = $row[$undo ? 'original' : 'target'];
		}
		foreach ($groups as $dates) {
			$shows = array();
			foreach ($dates as $id => $pair) $shows[$id] = $data['shows'][$id];
			ksort($shows, SORT_NUMERIC);
			$ok = gigpress_move_write_group($shows, $dates);
			foreach ($dates as $id => $pair) {
				if ($undo) {
					$report['rows'][$id]['undo'] = $ok ? 'restored' : 'failed';
				} elseif ($ok) {
					$report['rows'][$id]['status'] = 'changed';
					$report['rows'][$id]['after'] = gigpress_bulk_fingerprint(array_replace($shows[$id], $pair), $data);
				} else {
					$report['rows'][$id]['status'] = 'failed';
					$report['rows'][$id]['reason'] = 'write';
				}
			}
		}
		return $report;
	}, static fn() => gigpress_move_prime(array_keys($eligible)));
}
