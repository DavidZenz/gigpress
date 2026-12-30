<?php
require_once __DIR__ . '/publish-screen.php';

/** A single presentation and snapshot for immediate and scheduled reviews. */
function gigpress_publication_details(int $id, array $data): array {
	$show = $data['shows'][$id] ?? null;
	$before = $show ? gigpress_bulk_fingerprint($show, $data) : '';
	if (!$before) return array('status' => 'conflict', 'reason' => 'missing', 'label' => sprintf(__('Show #%d', 'gigpress'), $id));
	$label = sprintf('#%d · %s · %s · %s', $id, $data['artists'][$show['show_artist_id']]['artist_name'],
		$data['venues'][$show['show_venue_id']]['venue_name'], $data['venues'][$show['show_venue_id']]['venue_city']);
	$dates = $show['show_date'];
	if ($show['show_expire'] !== $dates) $dates .= ' – ' . $show['show_expire'];
	$performance = gigpress_list_statuses()[$show['show_status']];
	$row = compact('label', 'dates', 'performance', 'before');
	$sale = gigpress_sale_decode($show['show_sale_window'] ?? '');
	if ($sale) $row['sale'] = array('window' => $sale, 'performance' => array_intersect_key($show,
		array_flip(array('show_timezone', 'show_date', 'show_expire', 'show_time'))));
	$clock = gigpress_tour_clock($show['show_date'], $show['show_expire'], $show['show_time'], $show['show_timezone']);
	$row += array('clock' => $clock['description'], 'clock_signature' => $clock['signature']);
	if ($clock['problem']) return $row + array('status' => 'conflict', 'reason' => 'clock', 'problem' => $clock['problem']);
	return $row;
}

/** Publishing is a separate forward-only transition, never an editable bulk field. */
function gigpress_publish_row(int $id, array $data, ?array $original = null): array {
	$row = gigpress_publication_details($id, $data);
	if (isset($row['status'])) return $row;
	$show = $data['shows'][$id];
	if (gigpress_effective_publication($show) !== 'draft') {
		return $row + array('status' => 'conflict', 'reason' => match (gigpress_effective_publication($show)) {
			'published' => 'published', 'scheduled' => 'scheduled', default => 'missing',
		});
	}
	if ($original && ($original['before'] !== $row['before'] || $original['clock_signature'] !== $row['clock_signature'])) {
		return $row + array('status' => 'conflict', 'reason' => 'stale');
	}
	return $row + array('status' => 'pending');
}

function gigpress_publish_review(array $state, array $ids, ?array $parent = null): array|WP_Error {
	if (!gigpress_can_publish_shows()) return new WP_Error('publication', gigpress_publication_denied());
	if (!$ids || ($parent && $ids !== gigpress_bulk_failures($parent))) return gigpress_bulk_invalid('publish');
	$data = gigpress_bulk_snapshot($ids, array());
	$rows = array();
	foreach ($ids as $id) $rows[$id] = gigpress_publish_row($id, $data, $parent['rows'][$id] ?? null);
	$record = gigpress_bulk_record('review', compact('ids', 'rows', 'state') + array('channel' => 'publish'));
	if ($parent) {
		$record['parent'] = $parent['token'];
		$record['expires'] = min($record['expires'], $parent['expires']);
	}
	return gigpress_bulk_open($record);
}

function gigpress_publish_dispatch(string $command, array $record): array|WP_Error {
	if (!gigpress_can_publish_shows()) return new WP_Error('publication', gigpress_publication_denied());
	if ($record['stage'] === 'report') {
		if ($command === 'view') return array('kind' => 'bulk', 'record' => $record);
		if ($command === 'retry') return gigpress_publish_review($record['state'], gigpress_bulk_failures($record), $record);
	}
	if ($record['stage'] !== 'review' || $command !== 'confirm' || !in_array('pending', array_column($record['rows'], 'status'), true)) {
		return gigpress_bulk_invalid('publish');
	}
	return gigpress_bulk_transaction($record, static function ($review, $report) {
		if (isset($review['parent'])) {
			$parent = gigpress_bulk_read($review['parent'], true, 'publish');
			if (!$parent || gigpress_bulk_failures($parent) !== $review['ids']) throw new RuntimeException('retry_unavailable');
			$parent['retried'] = $report['token'];
			gigpress_bulk_save($parent);
		}
		gigpress_bulk_consume($review);
		gigpress_bulk_save($report, true);
		$data = gigpress_bulk_snapshot($review['ids'], array(), true);
		foreach ($report['rows'] as $id => &$row) {
			if ($row['status'] !== 'pending') continue;
			$current = gigpress_publish_row($id, $data, $row);
			if ($current['status'] !== 'pending') {
				// Keep the reviewed details. Never substitute a different date from a stale row.
				$row['status'] = 'conflict';
				$row['reason'] = $current['reason'];
				if (isset($current['problem'])) $row['problem'] = $current['problem'];
			} else {
				$row['status'] = gigpress_bulk_write($id, $data['shows'][$id], array('show_publication' => 'published'), true)
					? 'published' : 'failed';
			}
		}
		unset($row);
		return $report;
	});
}
