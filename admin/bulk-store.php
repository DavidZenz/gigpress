<?php
/** Private, non-autoloaded site options. Read from the database, including inside the edit transaction. */
function gigpress_bulk_prefix(string $channel = 'edit'): string {
	if (!in_array($channel, array('edit', 'dates', 'move', 'publish', 'announce'), true)) throw new InvalidArgumentException('invalid_channel');
	$scope = array(get_current_blog_id(), get_current_user_id(), (string) get_option('gigpress_confirmation_epoch', ''));
	return 'gigpress_bulk_' . $channel . '_' . hash('sha256', serialize($scope)) . '_';
}

function gigpress_bulk_record(string $stage, array $data): array {
	$created = time();
	return array(
		'version' => 1, 'stage' => $stage, 'token' => $stage . '_' . wp_generate_password(40, false, false),
		'owner' => get_current_user_id(), 'site' => get_current_blog_id(), 'created' => $created,
		'expires' => $created + ($stage === 'report' ? DAY_IN_SECONDS : 15 * MINUTE_IN_SECONDS),
	) + $data;
}

function gigpress_bulk_raw(string $key, bool $lock = false): ?string {
	global $wpdb;
	$sql = $wpdb->prepare("SELECT option_value FROM {$wpdb->options} WHERE option_name = %s", $key);
	$rows = gigpress_permanent_rows($sql . ($lock ? ' FOR UPDATE' : ''));
	return $rows[0]['option_value'] ?? null;
}

function gigpress_bulk_read(string $token, bool $lock = false, string $channel = 'edit'): array {
	if ((in_array($channel, array('publish', 'announce'), true) && !gigpress_can_publish_shows()) || !gigpress_listing_allowed() || !preg_match('/\A(draft|review|report)_[a-zA-Z0-9]{40}\z/', $token, $parts)) return array();
	$raw = gigpress_bulk_raw(gigpress_bulk_prefix($channel) . $token, $lock);
	if ($raw === null) return array();
	$record = json_decode($raw, true, 32, JSON_THROW_ON_ERROR);
	if (isset($record['patch']['tickets']) && !gigpress_can_publish_shows()) return array();
	if (($record['version'] ?? 0) !== 1 || ($record['channel'] ?? 'edit') !== $channel || ($record['site'] ?? 0) !== get_current_blog_id()
		|| ($record['owner'] ?? 0) !== get_current_user_id() || ($record['token'] ?? '') !== $token
		|| ($parts[1] === 'report' && ($record['complete'] ?? false) !== true)
		|| ($record['stage'] ?? '') !== $parts[1] || !is_int($record['expires'] ?? null) || $record['expires'] <= time()) return array();
	return $record;
}

function gigpress_bulk_schedule(array $record): void {
	$key = gigpress_bulk_prefix($record['channel'] ?? 'edit') . $record['token'];
	if (!wp_schedule_single_event($record['expires'], 'gigpress_bulk_expire', array($key))) throw new RuntimeException('schedule_failed');
}

function gigpress_bulk_save(array $record, bool $create = false): void {
	global $wpdb;
	$key = gigpress_bulk_prefix($record['channel'] ?? 'edit') . $record['token'];
	$value = json_encode($record, JSON_THROW_ON_ERROR);
	$written = $create
		? $wpdb->insert($wpdb->options, array('option_name' => $key, 'option_value' => $value, 'autoload' => 'no'))
		: $wpdb->update($wpdb->options, array('option_value' => $value), array('option_name' => $key));
	if ($written !== 1 || gigpress_bulk_raw($key) !== $value) throw new RuntimeException('storage_failed');
	wp_cache_delete($key, 'options');
}

function gigpress_bulk_consume(array $record): void {
	if (!gigpress_permanent_consume(gigpress_bulk_prefix($record['channel'] ?? 'edit') . $record['token'], json_encode($record, JSON_THROW_ON_ERROR))) {
		throw new RuntimeException('already_consumed');
	}
}

function gigpress_bulk_expire(string $key): void {
	if (!preg_match('/\Agigpress_bulk_(edit|dates|move|publish|announce)_[0-9a-f]{64}_(draft|review|report)_[a-zA-Z0-9]{40}\z/', $key)) return;
	global $wpdb;
	$previous = $wpdb->suppress_errors(true);
	try {
		$raw = gigpress_bulk_raw($key);
		if ($raw === null) return;
		$record = json_decode($raw, true);
		if (($record['expires'] ?? 0) <= time()) gigpress_permanent_consume($key, $raw);
	} catch (Throwable $error) {
		// Expiry is enforced synchronously even if cleanup has to be retried.
		wp_schedule_single_event(time() + HOUR_IN_SECONDS, 'gigpress_bulk_expire', array($key));
	} finally { $wpdb->suppress_errors($previous); }
}

/** Collect small summaries for this owner only. Load one report at a time, newest first. */
function gigpress_bulk_history(bool $move = false): array {
	return gigpress_bulk_history_records($move ? 'move' : 'edit');
}

function gigpress_bulk_history_records(string $channel): array {
	global $wpdb;
	if (!in_array($channel, array('edit', 'move', 'publish'), true) || !gigpress_listing_allowed()
		|| ($channel === 'publish' && !gigpress_can_publish_shows())) return array();
	$prefix = gigpress_bulk_prefix($channel);
	$names = gigpress_permanent_rows($wpdb->prepare("SELECT option_name FROM {$wpdb->options} WHERE option_name LIKE %s ORDER BY option_id DESC",
		$wpdb->esc_like($prefix . 'report_') . '%'));
	$history = array();
	foreach ($names as $item) {
		$token = substr($item['option_name'], strlen($prefix));
		$record = gigpress_bulk_read($token, false, $channel);
		if (!$record) continue;
		if ($channel === 'publish') {
			$fields = $record['rows'][$record['ids'][0]]['dates'] ?? '';
		} elseif ($channel === 'move') {
			$days = abs($record['offset']);
			$format = $record['offset'] < 0 ? _n('%s day earlier', '%s days earlier', $days, 'gigpress')
				: _n('%s day later', '%s days later', $days, 'gigpress');
			$fields = sprintf($format, number_format_i18n($days));
		} else {
			$fields = wp_sprintf_l('%l', array_values(array_intersect_key(gigpress_bulk_review_labels(), $record['patch'])));
		}
		$history[$token] = array('channel' => $channel, 'fields' => $fields, 'token' => $token, 'created' => $record['created'], 'expires' => $record['expires'],
			'first' => $record['rows'][$record['ids'][0]]['label'], 'counts' => array_count_values(array_column($record['rows'], 'status')),
			'undo' => array_count_values(array_column($record['rows'], 'undo')));
	}
	return $history;
}

/** Strip only references to permanently removed shows. Keep failed dates eligible for retry. */
function gigpress_bulk_prune_dates(array $record, array $removed): array {
	if (empty($record['rows'])) return $record;
	foreach ($record['rows'] as $index => $row) {
		if (isset($row['show_id'], $removed[$row['show_id']])) {
			unset($record['rows'][$index]);
		} elseif (isset($row['match'], $removed[$row['match']])) {
			// A previously skipped collision must remain skipped even if the linked show is gone.
			unset($record['rows'][$index]['match']);
			$record['rows'][$index]['problem'] = __('The matching show was removed.', 'gigpress');
		}
	}
	$record['rows'] = array_values($record['rows']);
	return $record['rows'] ? $record : array();
}

/** Forget deleted matches and prevent a surviving part of a linked move from running alone. */
function gigpress_bulk_prune_moves(array $record, array $removed): array {
	if (empty($record['rows'])) return $record;
	$broken = array();
	foreach (array_intersect_key($record['rows'], $removed) as $row) {
		if (isset($row['group'])) $broken[$row['group']] = true;
	}
	foreach ($record['rows'] as $id => &$row) {
		if (isset($removed[$id])) continue;
		if (isset($row['match'], $removed[$row['match']])) {
			unset($row['match']);
			$row['reason'] = 'removed';
		}
		if (isset($row['undo_problem']['match'], $removed[$row['undo_problem']['match']])) {
			$row['undo_problem'] = array('reason' => 'removed');
		}
		if (!isset($row['group'], $broken[$row['group']])) continue;
		if ($row['status'] === 'pending') {
			$row['status'] = 'conflict';
			$row['reason'] = 'linked';
		} elseif ($row['status'] === 'changed' && (!isset($row['undo']) || $row['undo'] === 'failed')) {
			$row['undo'] = 'conflict';
			$row['undo_problem'] = array('reason' => 'linked');
		}
	}
	unset($row);
	return $record;
}

/** Called inside permanent removal. Drop only the deleted shows' private details across all owners. */
function gigpress_bulk_forget_shows(array $ids): void {
	global $wpdb;
	if (!$ids) return;
	$removed = array_fill_keys($ids, true);
	$names = gigpress_permanent_rows($wpdb->prepare("SELECT option_name FROM {$wpdb->options} WHERE option_name LIKE %s OR option_name LIKE %s OR option_name LIKE %s OR option_name LIKE %s OR option_name LIKE %s",
		$wpdb->esc_like('gigpress_bulk_edit_') . '%', $wpdb->esc_like('gigpress_bulk_dates_') . '%', $wpdb->esc_like('gigpress_bulk_move_') . '%',
		$wpdb->esc_like('gigpress_bulk_publish_') . '%', $wpdb->esc_like('gigpress_bulk_announce_') . '%'));
	foreach ($names as $item) {
		$key = $item['option_name'];
		$raw = gigpress_bulk_raw($key, true);
		if ($raw === null) continue;
		$record = json_decode($raw, true);
		if (isset($record['patch']['tickets']) && !gigpress_can_publish_shows()) return array();
	if (($record['version'] ?? 0) !== 1 || ($record['site'] ?? 0) !== get_current_blog_id()) continue;
		if (($record['channel'] ?? '') === 'announce') {
			// An announcement is indivisible. A surviving subset must not inherit its decision.
			if (!array_intersect($record['ids'] ?? array(), $ids)) continue;
			$record = array();
		} elseif (($record['channel'] ?? '') === 'dates') {
			$record = gigpress_bulk_prune_dates($record, $removed);
		} else {
			$move = ($record['channel'] ?? '') === 'move';
			if ($move) $record = gigpress_bulk_prune_moves($record, $removed);
			$deleted = array_intersect($record['ids'] ?? array(), $ids);
			if (!$deleted && !$move) continue;
			if (count($deleted) === count($record['ids'] ?? array())) {
				$record = array();
			} elseif ($record['stage'] === 'review') {
				// A pending confirmation still owes an outcome for every reviewed ID.
				foreach ($deleted as $id) $record['rows'][$id] = array('label' => sprintf(__('Show #%d', 'gigpress'), $id),
					'status' => 'conflict', 'reason' => 'missing');
			} else {
				$record['ids'] = array_values(array_diff($record['ids'], $deleted));
				foreach ($deleted as $id) unset($record['rows'][$id]);
			}
		}
		if (!$record) {
			if (!gigpress_permanent_consume($key, $raw)) throw new RuntimeException('history_cleanup_failed');
			continue;
		}
		$value = json_encode($record, JSON_THROW_ON_ERROR);
		if ($value === $raw) continue;
		if ($wpdb->update($wpdb->options, array('option_value' => $value), array('option_name' => $key)) !== 1
			|| gigpress_bulk_raw($key) !== $value) throw new RuntimeException('history_cleanup_failed');
		wp_cache_delete($key, 'options');
	}
}
