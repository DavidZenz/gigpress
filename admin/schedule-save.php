<?php
/** Insert just one ready performance. The surrounding transaction holds the site and destination locks. */
function gigpress_schedule_insert(array $shared, array $row): int {
	global $wpdb;
	$fields = array('show_artist_id', 'show_tour_id', 'show_related', 'show_status', 'show_price',
		'show_ages', 'show_tix_phone', 'show_tix_url', 'show_external_url', 'show_notes');
	if (count($shared) !== count($fields) || array_diff_key($shared, array_flip($fields))) throw new RuntimeException('invalid_schedule');
	$show = $shared + array('show_venue_id' => $row['venue'], 'show_date' => $row['date'], 'show_time' => $row['time'],
		'show_multi' => $row['date'] !== $row['end'] ? '1' : '0', 'show_expire' => $row['end']);
	// A replacement wpdb connection cannot own the original transaction and advisory lock.
	$sql = 'INSERT INTO ' . GIGPRESS_SHOWS . ' (' . implode(',', array_keys($show)) . ') SELECT '
		. implode(',', array_fill(0, count($show), '%s')) . ' WHERE IS_USED_LOCK(%s) = CONNECTION_ID()';
	$args = array_values($show);
	$args[] = gigpress_uninstall_lock_name();
	gigpress_permanent_query('SAVEPOINT gigpress_date');
	$written = $wpdb->query($wpdb->prepare($sql, $args));
	$id = $written === 1 && $wpdb->last_error === '' ? (int) $wpdb->insert_id : 0;
	$verified = false;
	if ($id > 0) {
		try {
			$stored = gigpress_bulk_records(GIGPRESS_SHOWS, 'show_id', array($id), true)[$id] ?? array();
			$verified = true;
			foreach ($show as $field => $value) {
				if (($stored[$field] ?? null) !== $value) $verified = false;
			}
		} catch (RuntimeException $error) {
			// A readback failure is recoverable only if we can prove that the insert was rolled back.
		}
	}
	if (!$verified) {
		gigpress_permanent_query('ROLLBACK TO SAVEPOINT gigpress_date');
		if ($id && gigpress_bulk_records(GIGPRESS_SHOWS, 'show_id', array($id), true)) throw new RuntimeException('insert_rollback_failed');
		$id = 0;
	}
	gigpress_permanent_query('RELEASE SAVEPOINT gigpress_date');
	return $id;
}

/** Commit the single-use review and verified outcome with its shows. Never create related entities. */
function gigpress_schedule_confirm(array $record): array|WP_Error {
	$states = array_column($record['rows'], 'state');
	if (!in_array('ready', $states, true) || in_array('invalid', $states, true)) return gigpress_schedule_invalid();
	if ($record['timezone'] !== wp_timezone_string()) {
		return new WP_Error('timezone', __('The site timezone changed. Review the dates and local times again.', 'gigpress'));
	}
	return gigpress_bulk_transaction($record, static function ($review, $report) {
		gigpress_bulk_consume($review);
		unset($report['input'], $report['overrides']);
		gigpress_bulk_save($report, true);
		$data = gigpress_schedule_snapshot($review['shared'], $review['rows'], true);
		$report['rows'] = gigpress_schedule_compare($review['rows'], $data, $review['signature']);
		foreach ($report['rows'] as &$row) {
			if ($row['state'] !== 'ready') continue;
			$id = gigpress_schedule_insert($review['shared'], $row);
			if ($id) {
				$row['state'] = 'saved';
				$row['show_id'] = $id;
				$row['problem'] = __('Saved', 'gigpress');
			} else {
				$row['state'] = 'failed';
				$row['problem'] = __('Could not save this performance.', 'gigpress');
			}
		}
		unset($row);
		return $report;
	});
}
