<?php
/** Insert just one ready performance. The surrounding transaction holds the site and destination locks. */
function gigpress_schedule_insert(array $shared, array $row): int {
	global $wpdb;
	if (!gigpress_can_publish_shows()) throw new RuntimeException('publication_denied');
	$fields = array('show_artist_id', 'show_tour_id', 'show_related', 'show_status', 'show_price',
		'show_ages', 'show_tix_phone', 'show_tix_url', 'show_external_url', 'show_notes');
	if (count($shared) !== count($fields) || array_diff_key($shared, array_flip($fields))) throw new RuntimeException('invalid_schedule');
	$show = $shared + array('show_publication' => 'published', 'show_venue_id' => $row['venue'], 'show_date' => $row['date'], 'show_time' => $row['time'],
		'show_timezone' => $row['timezone'] ?? '',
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
	if (!gigpress_can_publish_shows()) return new WP_Error('publication', gigpress_publication_denied());
	$states = array_column($record['rows'], 'state');
	if (!in_array('ready', $states, true) || in_array('invalid', $states, true)) return gigpress_schedule_invalid();
	if ($record['timezone'] !== wp_timezone_string() && !array_filter(array_column($record['rows'], 'timezone'), 'strlen')) {
		return new WP_Error('timezone', __('The site timezone changed. Review the dates and local times again.', 'gigpress'));
	}
	return gigpress_bulk_transaction($record, static function ($review, $report) {
		if (isset($review['parent'])) gigpress_schedule_claim_retry($review, $report['token']);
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
		return gigpress_schedule_compact_report($report);
	});
}

function gigpress_schedule_failures(array $report): array {
	if (!empty($report['retried'])) return array();
	return array_values(array_filter($report['rows'], static fn($row) => $row['state'] === 'failed'));
}

/** Once a retry is no longer possible, history needs only the artist label and row outcomes. */
function gigpress_schedule_compact_report(array $report): array {
	if (!gigpress_schedule_failures($report)) {
		unset($report['shared'], $report['signature'], $report['timezone']);
		$report['names'] = array('artist' => $report['names']['artist']);
	}
	return $report;
}

/** Only failed occurrences from this report can enter a second review. */
function gigpress_schedule_retry(array $report): array|WP_Error {
	if (!gigpress_can_publish_shows()) return new WP_Error('publication', gigpress_publication_denied());
	$rows = gigpress_schedule_failures($report);
	if (!$rows || ($report['timezone'] !== wp_timezone_string() && !array_filter(array_column($rows, 'timezone'), 'strlen'))) return gigpress_schedule_invalid();
	foreach ($rows as &$row) {
		$row['state'] = 'ready';
		$row['problem'] = '';
	}
	unset($row);
	$data = gigpress_schedule_snapshot($report['shared'], $rows);
	$rows = gigpress_schedule_compare($rows, $data, $report['signature']);
	$details = array_intersect_key($report, array_flip(array('shared', 'signature', 'timezone', 'names')));
	return gigpress_schedule_open('review', $details + array('rows' => $rows, 'parent' => $report['token']), array(), $report['expires']);
}

function gigpress_schedule_claim_retry(array $review, string $next): void {
	$parent = gigpress_bulk_read($review['parent'], true, 'dates');
	if (!$parent || $parent['stage'] !== 'report' || ($parent['shared'] ?? null) !== $review['shared']
		|| array_column(gigpress_schedule_failures($parent), 'key') !== array_column($review['rows'], 'key')) {
		throw new RuntimeException('retry_unavailable');
	}
	$parent['retried'] = $next;
	gigpress_bulk_save(gigpress_schedule_compact_report($parent));
}

/** Load summaries one report at a time. Never expose a token through a URL. */
function gigpress_schedule_history(): array {
	global $wpdb;
	if (!gigpress_listing_allowed()) return array();
	$prefix = gigpress_bulk_prefix('dates');
	$names = gigpress_permanent_rows($wpdb->prepare("SELECT option_name FROM {$wpdb->options} WHERE option_name LIKE %s ORDER BY option_id DESC",
		$wpdb->esc_like($prefix . 'report_') . '%'));
	$history = array();
	foreach ($names as $item) {
		$token = substr($item['option_name'], strlen($prefix));
		$report = gigpress_bulk_read($token, false, 'dates');
		if (!$report || empty($report['rows'])) continue;
		$history[$token] = array('token' => $token, 'created' => $report['created'], 'expires' => $report['expires'],
			'artist' => $report['names']['artist'], 'date' => $report['rows'][0]['date'], 'counts' => gigpress_schedule_totals($report));
	}
	return $history;
}
