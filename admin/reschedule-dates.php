<?php
require_once __DIR__ . '/schedule-dates.php';

/** The CSV duplicate rule includes seconds, the unspecified sentinel, and every status except Trash. */
function gigpress_move_slot(array $show, string $date): string {
	return implode('|', array($show['show_artist_id'], $show['show_venue_id'], $date, $show['show_time']));
}

/** Return every occupant, even when the first matching show is itself moving. */
function gigpress_move_occupants(array $slots, bool $lock): array {
	global $wpdb;
	$matches = array();
	foreach (array_chunk($slots, 100) as $chunk) {
		$values = array();
		foreach ($chunk as $tuple) array_push($values, ...$tuple);
		$sql = 'SELECT show_id, show_artist_id, show_venue_id, show_date, show_time FROM ' . GIGPRESS_SHOWS
			. " WHERE show_status != 'deleted' AND (show_artist_id, show_venue_id, show_date, show_time) IN ("
			. implode(',', array_fill(0, count($chunk), '(%d,%d,%s,%s)')) . ') ORDER BY show_id';
		foreach (gigpress_permanent_rows($wpdb->prepare($sql, $values) . ($lock ? ' FOR UPDATE' : '')) as $show) {
			$matches[gigpress_move_slot($show, $show['show_date'])][] = (int) $show['show_id'];
		}
	}
	return $matches;
}

/** Validate the saved and proposed clocks with the same timezone, including both ends of a span. */
function gigpress_move_clocks(array $row, array $show): array {
	$timezone = $show['show_timezone'] ?? '';
	$clock = static fn($dates) => gigpress_tour_clock($dates['show_date'], $dates['show_expire'], $show['show_time'], $timezone);
	$original = $clock($row['original']);
	$target = $clock($row['target']);
	$label = static fn($value) => $value['description'] . ($value['problem'] && !gigpress_time_is_unspecified($show['show_time']) ? ' · ' . $show['show_time'] : '');
	$details = array('timezone' => $timezone, 'original_clock' => $label($original), 'target_clock' => $label($target));
	foreach (array($original, $target) as $boundary) {
		if ($boundary['problem']) return $details + array('reason' => $boundary['reason'], 'problem' => $boundary['problem']);
	}
	$details['clock_signature'] = hash('sha256', $original['signature'] . $target['signature']);
	return $details;
}

function gigpress_move_proposal(int $id, int $offset, array $data): array {
	$show = $data['shows'][$id] ?? null;
	$before = $show ? gigpress_bulk_fingerprint($show, $data) : '';
	if (!$before) return array('label' => sprintf(__('Show #%d', 'gigpress'), $id), 'reason' => 'missing');

	$label = sprintf('#%d · %s · %s', $id, $data['artists'][$show['show_artist_id']]['artist_name'],
		$data['venues'][$show['show_venue_id']]['venue_name']);
	$time = $show['show_time'];
	$original = array('show_date' => $show['show_date'], 'show_expire' => $show['show_expire']);
	$row = compact('before', 'label', 'original', 'time');
	if (!is_string($time) || $original['show_expire'] < $original['show_date']) return $row + array('reason' => 'range');
	$target = array();
	foreach ($original as $column => $date) {
		if (!is_string($date) || !gigpress_schedule_date($date)) return $row + array('reason' => 'range');
		// Calendar arithmetic in UTC keeps the offset independent of the site's changing UTC offset.
		$new = gigpress_event_date($date)->modify("$offset days")->format('Y-m-d');
		if (!gigpress_schedule_date($new)) return $row + array('reason' => 'range');
		$target[$column] = $new;
	}
	$row['target'] = $target;
	$sale = gigpress_sale_decode($show['show_sale_window'] ?? '');
	if ($sale) {
		$row['sale_message'] = gigpress_sale_conflict($sale, $target + $show) ?: __('Ticket sale times will stay fixed.', 'gigpress');
	}
	return $row + gigpress_move_clocks($row, $show);
}

/** Connect selected occupants and proposals before deciding whether any one date can move.
 * Keep the original groups in the private review, including a member that later changes or disappears.
 */
function gigpress_move_proposals(array $ids, int $offset, array $data): array {
	$rows = $first = $links = $targets = array();
	foreach ($ids as $id) {
		$rows[$id] = gigpress_move_proposal($id, $offset, $data);
		$show = $data['shows'][$id] ?? null;
		if (!$show) continue;
		foreach (array('original', 'target') as $side) {
			$date = $side === 'original' ? $show['show_date'] : ($rows[$id]['target']['show_date'] ?? null);
			if (!$date) continue;
			$key = gigpress_move_slot($show, $date);
			if (isset($first[$key])) {
				$links[$first[$key]][] = $id;
				$links[$id][] = $first[$key];
			} else $first[$key] = $id;
			if ($side === 'target') {
				if (isset($targets[$key])) {
					$rows[$id]['reason'] ??= 'duplicate';
					$rows[$targets[$key]]['reason'] ??= 'duplicate';
				}
				$targets[$key] = $id;
			}
		}
	}

	$group = 0;
	foreach ($ids as $id) {
		if (isset($rows[$id]['group'])) continue;
		$stack = array($id);
		$group++;
		while ($stack) {
			$member = array_pop($stack);
			if (isset($rows[$member]['group'])) continue;
			$rows[$member]['group'] = $group;
			$rows[$member]['linked'] = !empty($links[$member]);
			foreach ($links[$member] ?? array() as $other) $stack[] = $other;
		}
	}
	$problems = gigpress_move_conflicts($rows, $data, false, false);
	foreach ($rows as $id => &$row) {
		$row['status'] = isset($problems[$id]) ? 'conflict' : 'pending';
		$row += $problems[$id] ?? array();
	}
	unset($row);
	return $rows;
}

/** A slot may be occupied only by a member of this same verified group leaving it. */
function gigpress_move_conflicts(array $rows, array $data, bool $undo, bool $lock): array {
	$slots = $keys = $problems = $blocked = array();
	foreach ($rows as $id => $row) {
		if (isset($row['reason'])) {
			$problems[$id] = array('reason' => $row['reason']);
			continue;
		}
		$show = $data['shows'][$id] ?? null;
		$dates = $row[$undo ? 'original' : 'target'];
		if (!$show || $row[$undo ? 'after' : 'before'] !== gigpress_bulk_fingerprint($show, $data)
			|| ($undo && $row['before'] !== gigpress_bulk_fingerprint(array_replace($show, $dates), $data))) {
			$problems[$id] = array('reason' => 'stale');
			continue;
		}
		if ($lock) {
			$clocks = gigpress_move_clocks($row, $show);
			if (isset($clocks['reason'])) {
				$problems[$id] = array_intersect_key($clocks, array_flip(array('reason', 'problem')));
				continue;
			}
			if (isset($row['clock_signature']) && $row['clock_signature'] !== $clocks['clock_signature']) {
				$problems[$id] = array('reason' => 'stale_clock');
				continue;
			}
		}
		$key = $keys[$id] = gigpress_move_slot($show, $dates['show_date']);
		$slots[$key] = array($show['show_artist_id'], $show['show_venue_id'], $dates['show_date'], $show['show_time']);
	}
	$matches = gigpress_move_occupants($slots, $lock);
	foreach ($keys as $id => $key) {
		foreach ($matches[$key] ?? array() as $match) {
			if (isset($rows[$match]) && $rows[$match]['group'] === $rows[$id]['group']) continue;
			$problems[$id] = array('reason' => 'occupied', 'match' => $match);
			break;
		}
	}
	foreach ($problems as $id => $problem) $blocked[$rows[$id]['group']] = true;
	foreach ($rows as $id => $row) {
		if (isset($blocked[$row['group']])) $problems[$id] ??= array('reason' => 'linked');
	}
	return $problems;
}
