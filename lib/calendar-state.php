<?php
/** Durable calendar identities/revisions, independent of show storage migrations.
 * Each non-autoloaded option is loaded in page-sized batches. Existing identities
 * are captured before plugin mutations; old subscription URLs never switch IDs.
 */
function gigpress_calendar_state_key(int $id): string { return 'gigpress_calendar_event_' . $id; }

/** Retain at most a page of option metadata while walking a large archive. */
function gigpress_calendar_release_events(array $shows): void {
	foreach ($shows as $show) wp_cache_delete(gigpress_calendar_state_key((int) $show->show_id), 'options');
}

function gigpress_calendar_state_write(string $sql) {
	global $wpdb;
	$previous = $wpdb->suppress_errors(true);
	try { return $wpdb->query($sql); }
	finally { $wpdb->suppress_errors($previous); }
}

function gigpress_calendar_payload(object $show): array {
	global $gpo;
	$data = gigpress_prepare($show, 'ical');
	$plain = $data['plain']; $dates = gigpress_event_dates($show); $details = '';
	if ($data['timed_tickets']) {
		if ($data['sale_notice'] !== '') $details .= $data['sale_notice'] . '. ';
		if ($plain['ticket_url'] !== '') $details .= $plain['ticket_label'] . ': ' . $plain['ticket_url'] . ' ';
	} elseif ($data['status'] === 'soldout' && !empty($show->show_sale_window)) {
		$details .= __('Sold Out', 'gigpress') . '. ';
	}
	foreach (array('tour' => $gpo['tour_label'], 'price' => __('Price', 'gigpress'), 'ticket_phone' => __('Box office', 'gigpress'), 'venue_phone' => __('Venue phone', 'gigpress'), 'notes' => __('Notes', 'gigpress')) as $key => $label) {
		if (!empty($plain[$key])) $details .= $label . ': ' . $plain[$key] . ($key === 'notes' ? ' ' : '. ');
	}
	if (!empty($plain['admittance'])) $details .= $plain['admittance'];
	return array('summary' => $plain['calendar_title'], 'description' => $details, 'location' => $plain['calendar_location'],
		'url' => $data['permalink'], 'start' => $dates['ical_start'], 'end' => $dates['ical_end'], 'untimed' => $dates['untimed'],
		'status' => ($show->show_status ?? '') === 'cancelled' ? 'CANCELLED' : 'CONFIRMED');
}

function gigpress_calendar_fingerprint(array $payload): string {
	$json = wp_json_encode($payload);
	if (!is_string($json)) throw new RuntimeException('GigPress calendar revision could not be encoded.');
	return hash('sha256', $json);
}

function gigpress_calendar_decode_state($raw): array {
	$state = is_string($raw) ? json_decode($raw, true) : null;
	if (!is_array($state) || ($state['version'] ?? null) !== 1 || !is_int($state['sequence'] ?? null) || $state['sequence'] < 0
		|| !preg_match('/\A[0-9]{8}T[0-9]{6}Z\z/D', $state['modified'] ?? '')
		|| !(($state['fingerprint'] ?? null) === null || preg_match('/\A[a-f0-9]{64}\z/D', $state['fingerprint']))) {
		throw new RuntimeException('GigPress calendar revision metadata is invalid.');
	}
	foreach (array('regular_uid', 'all_uid', 'stable_uid') as $key) {
		if (!is_string($state[$key] ?? null) || $state[$key] === '' || strlen($state[$key]) > 2000 || preg_match('/[\r\n\x00]/', $state[$key])) throw new RuntimeException('GigPress calendar identity metadata is invalid.');
	}
	return $state;
}

/** Preserve the exact pre-hardening regular UID, including its historical address. */
function gigpress_calendar_legacy_uid(object $show): string {
	$start = gigpress_time_is_unspecified($show->show_time) ? str_replace('-', '', $show->show_date)
		: str_replace(array('-', ':', ' '), array('', '', 'T'), get_gmt_from_date($show->show_date . ' ' . $show->show_time)) . 'Z';
	return $start . '-' . (int) $show->show_id . '-' . (string) get_bloginfo('admin_email');
}

function gigpress_calendar_lock_name(): string {
	global $wpdb;
	return 'gigpress-calendar-' . substr(hash('sha256', $wpdb->dbname . ':' . $wpdb->prefix), 0, 40);
}

/** Add missing identities atomically; concurrent creators read the winning values. */
function gigpress_calendar_prime_events(array $shows, bool $snapshot_locked = false): void {
	global $wpdb;
	$keys = array();
	foreach ($shows as $show) {
		if ((int) ($show->show_id ?? 0) < 1) throw new RuntimeException('GigPress calendar event has no identity.');
		$keys[] = gigpress_calendar_state_key((int) $show->show_id);
	}
	if (!$keys) return;
	wp_prime_option_caches($keys);
	$values = array(); $created = array();
	foreach ($shows as $show) {
		$key = gigpress_calendar_state_key((int) $show->show_id);
		if (get_option($key, false) !== false) continue;
		$fingerprint = null;
		try { $fingerprint = gigpress_calendar_fingerprint(gigpress_calendar_payload($show)); }
		catch (InvalidArgumentException $error) { /* Preserve identity even for a malformed legacy date; rendering still fails closed. */ }
		$state = array('version' => 1, 'regular_uid' => gigpress_calendar_legacy_uid($show),
			'all_uid' => gigpress_ical_all_uid($show),
			'stable_uid' => wp_generate_uuid4() . '@gigpress.invalid', 'sequence' => 0, 'modified' => gmdate('Ymd\THis\Z'), 'fingerprint' => $fingerprint);
		$raw = wp_json_encode($state);
		if (!is_string($raw)) throw new RuntimeException('GigPress calendar identity could not be encoded.');
		$values[] = $wpdb->prepare('(%s, %s, %s)', $key, $raw, 'off'); $created[] = $key;
	}
	if ($values) {
		// Overlapping multi-row INSERT IGNORE statements can deadlock on the option_name index.
		// The initial snapshot already holds this lock. Later feeds need it only for the insert.
		$lock = gigpress_calendar_lock_name();
		if (!$snapshot_locked && (int) $wpdb->get_var($wpdb->prepare('SELECT GET_LOCK(%s, 2)', $lock)) !== 1) {
			throw new RuntimeException('GigPress calendar identity creation is busy.');
		}
		try {
			$sql = 'INSERT IGNORE INTO ' . $wpdb->options . ' (option_name, option_value, autoload) VALUES ' . implode(',', $values);
			if (gigpress_calendar_state_write($sql) === false) throw new RuntimeException('GigPress calendar identities could not be saved.');
		} finally {
			if (!$snapshot_locked) $wpdb->get_var($wpdb->prepare('SELECT RELEASE_LOCK(%s)', $lock));
		}
		foreach ($created as $key) wp_cache_delete($key, 'options');
		wp_cache_delete('notoptions', 'options');
		wp_prime_option_caches($created);
	}
	foreach ($keys as $key) gigpress_calendar_decode_state(get_option($key, false));
}

/** One-time, restartable snapshot before edits or site timezone/email changes.
 * This preserves current legacy IDs; IDs emitted before installation but no
 * longer derivable from stored data cannot be reconstructed or aliased safely.
 */
function gigpress_calendar_initialize(): bool {
	global $wpdb;
	$marker = get_option('gigpress_calendar_identity_state', false);
	if ($marker === array('version' => 1, 'complete' => true)) return true;
	if ($marker !== false) return false;
	$lock = gigpress_calendar_lock_name();
	// Parallel first subscriptions can reuse the snapshot once its creator releases the lock.
	// Bound the wait so a long migration still fails closed and can be retried.
	if ((int) $wpdb->get_var($wpdb->prepare('SELECT GET_LOCK(%s, 2)', $lock)) !== 1) return false;
	$previous = $wpdb->suppress_errors(true);
	try {
		wp_cache_delete('gigpress_calendar_identity_state', 'options'); wp_cache_delete('notoptions', 'options');
		if (get_option('gigpress_calendar_identity_state', false) === array('version' => 1, 'complete' => true)) return true;
		$cursor = 0;
		do {
			$wpdb->last_error = '';
			$rows = $wpdb->get_results($wpdb->prepare('SELECT s.*, a.*, v.*, t.* FROM ' . GIGPRESS_SHOWS . ' s JOIN ' . GIGPRESS_ARTISTS . ' a ON s.show_artist_id=a.artist_id JOIN ' . GIGPRESS_VENUES . ' v ON s.show_venue_id=v.venue_id LEFT JOIN ' . GIGPRESS_TOURS . ' t ON s.show_tour_id=t.tour_id WHERE s.show_id > %d ORDER BY s.show_id LIMIT 100', $cursor));
			if ($wpdb->last_error !== '' || !is_array($rows)) throw new RuntimeException('GigPress calendar identity snapshot could not be read.');
			gigpress_calendar_prime_events($rows, true);
			gigpress_calendar_release_events($rows);
			if ($rows) $cursor = (int) end($rows)->show_id;
		} while (count($rows) === 100);
		$marker = array('version' => 1, 'complete' => true);
		update_option('gigpress_calendar_identity_state', $marker, false);
		return get_option('gigpress_calendar_identity_state', false) === $marker;
	} catch (Throwable $error) {
		error_log('GigPress calendar identity snapshot unavailable: ' . $error->getMessage());
		return false;
	} finally {
		$wpdb->suppress_errors($previous);
		$wpdb->get_var($wpdb->prepare('SELECT RELEASE_LOCK(%s)', $lock));
	}
}

function gigpress_calendar_preserve_before_option_change($value, $old_value) {
	if (!gigpress_calendar_initialize()) {
		if (function_exists('add_settings_error')) add_settings_error('gigpress_settings', 'calendar-identity-unavailable', __('GigPress could not preserve calendar identities. The previous site value was retained; resolve the database condition and retry.', 'gigpress'));
		return $old_value;
	}
	return $value;
}

/** Compare-and-swap serializes revision numbers without overwriting a concurrent update. */
function gigpress_calendar_revision(object $show, array $payload): array {
	global $wpdb;
	$key = gigpress_calendar_state_key((int) $show->show_id);
	if (get_option($key, false) === false) gigpress_calendar_prime_events(array($show));
	$fingerprint = gigpress_calendar_fingerprint($payload);
	for ($attempt = 0; $attempt < 4; $attempt++) {
		$raw = get_option($key, false); $state = gigpress_calendar_decode_state($raw);
		if ($state['fingerprint'] === $fingerprint) return $state;
		$state['sequence'] += $state['fingerprint'] === null ? 0 : 1;
		$state['modified'] = max($state['modified'], gmdate('Ymd\THis\Z'));
		$state['fingerprint'] = $fingerprint;
		$encoded = wp_json_encode($state);
		if (!is_string($encoded)) throw new RuntimeException('GigPress calendar revision could not be encoded.');
		$written = gigpress_calendar_state_write($wpdb->prepare('UPDATE ' . $wpdb->options . ' SET option_value=%s WHERE option_name=%s AND BINARY option_value=%s', $encoded, $key, $raw));
		wp_cache_delete($key, 'options');
		if ($written === false) throw new RuntimeException('GigPress calendar revision could not be saved.');
		if ($written === 1) return $state;
	}
	throw new RuntimeException('GigPress calendar changed concurrently; retry the feed.');
}
