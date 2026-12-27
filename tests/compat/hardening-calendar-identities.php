<?php
function gigpress_hardening_calendar_identities() {
	global $wpdb, $gpo;
	require_once __DIR__ . '/hardening-feeds.php';
	require_once __DIR__ . '/public-feeds.php';
	require_once __DIR__ . '/public-zone-revisions.php';
	$original = $gpo; $settings = get_option('gigpress_settings');
	$oldEmail = get_option('admin_email'); $oldZone = get_option('timezone_string'); $oldHome = get_option('home');
	$checks = array(); $examples = array();
	$fixture = gigpress_hardening_seed(); $id = $fixture['shows'][0];
	$parse = function ($response, $uid = null, $start = null) {
		$parsed = gigpress_public_feeds_parse_ical($response['body']);
		foreach ($parsed['events'] as $event) {
			if (($uid !== null && ($event['UID']['decoded'] ?? '') === $uid) || ($start !== null && ($event['DTSTART;VALUE=DATE-TIME']['value'] ?? '') === $start)) return $event;
		}
		return array();
	};
	try {
		update_option('timezone_string', 'UTC');
		$gpo = array_replace($gpo, array('rss_limit' => 10000, 'ical_all_past_limit' => ''));
		update_option('gigpress_settings', array_replace($settings, $gpo));
		$checks += gigpress_check_zone_revisions($fixture['venue']);
		$checks += gigpress_check_zone_pages($fixture['artist']);
		delete_option('gigpress_calendar_identity_state');
		foreach ($fixture['shows'] as $showId) delete_option(gigpress_calendar_state_key($showId));
		$expectedLegacy = '20320903T193000Z-' . $id . '-' . $oldEmail;
		$expectedAll = 'show-' . $id . '@' . strtolower((string) wp_parse_url(home_url('/'), PHP_URL_HOST));
		$checks['pre_edit_snapshot_completed'] = gigpress_calendar_initialize();
		// Simulate a show added after the snapshot while another request owns the creation lock.
		$lock = gigpress_calendar_lock_name();
		$other = new wpdb(DB_USER, DB_PASSWORD, DB_NAME, DB_HOST);
		try {
			$held = (int) $other->get_var($other->prepare('SELECT GET_LOCK(%s, 0)', $lock));
			$existing = gigpress_hardening_feed_http('gigpress-ical-stable');
			$checks['existing_identities_do_not_wait_for_creation_lock'] = $held === 1 && $existing['status'] === 200;
			$key = gigpress_calendar_state_key($fixture['shows'][1]);
			delete_option($key);
			$busy = gigpress_hardening_feed_http('gigpress-ical-stable');
			$checks['busy_identity_creation_fails_without_partial_feed_or_write'] = $busy['status'] === 503
				&& !str_contains($busy['body'], 'BEGIN:VCALENDAR') && str_contains($busy['headers']['cache-control'] ?? '', 'no-store')
				&& $wpdb->get_var($wpdb->prepare("SELECT option_value FROM $wpdb->options WHERE option_name=%s", $key)) === null;
		} finally {
			$other->get_var($other->prepare('SELECT RELEASE_LOCK(%s)', $lock));
			$other->close();
		}
		$reads = gigpress_public_feeds_http(array_fill(0, 5, 'http://127.0.0.1/?feed=gigpress-ical-stable'));
		$saved = gigpress_calendar_decode_state($wpdb->get_var($wpdb->prepare("SELECT option_value FROM $wpdb->options WHERE option_name=%s", $key)));
		$match = count($reads) === 5;
		foreach ($reads as $read) {
			$event = $parse($read, $saved['stable_uid']);
			$match = $match && $read['status'] === 200 && ($event['DTSTART;VALUE=DATE-TIME']['value'] ?? '') === '20321003T193000Z';
		}
		$checks['parallel_reads_share_one_saved_identity_after_contention'] = $match;
		$wpdb->update(GIGPRESS_SHOWS, array('show_date' => '2032-09-04', 'show_expire' => '2032-09-04', 'show_time' => '19:30:11'), array('show_id' => $id));
		$legacy = gigpress_hardening_feed_http('gigpress-ical', array(), 'GET', '&show_id=' . $id);
		$event = $parse($legacy, $expectedLegacy);
		$checks['move_before_first_new_feed_preserves_original_uid'] = $legacy['status'] === 200 && ($event['UID']['decoded'] ?? '') === $expectedLegacy && ($event['DTSTART;VALUE=DATE-TIME']['value'] ?? '') === '20320904T193011Z';
		$checks['first_move_advances_sequence'] = ($event['SEQUENCE']['value'] ?? '') === '1';
		$checks['revision_metadata_is_utc_and_consistent'] = preg_match('/\A[0-9]{8}T[0-9]{6}Z\z/D', $event['LAST-MODIFIED']['value'] ?? '') === 1 && ($event['DTSTAMP']['value'] ?? null) === ($event['LAST-MODIFIED']['value'] ?? null);
		$stableResponse = gigpress_hardening_feed_http('gigpress-ical-stable');
		$stable = $parse($stableResponse, null, '20320904T193011Z'); $stableUid = $stable['UID']['decoded'] ?? '';
		$checks['separate_stable_feed_has_nonpersonal_uuid'] = $stableResponse['status'] === 200 && preg_match('/\A[0-9a-f]{8}-(?:[0-9a-f]{4}-){3}[0-9a-f]{12}@gigpress\.invalid\z/D', $stableUid) === 1 && strpos($stableUid, $oldEmail) === false && $stableUid !== $expectedLegacy;
		$checks['stable_feed_includes_past_membership_for_lifecycle'] = substr_count($stableResponse['body'], 'BEGIN:VEVENT') >= 4;
		$allResponse = gigpress_hardening_feed_http('gigpress-ical-all');
		$checks['all_dates_existing_uid_is_preserved'] = ($parse($allResponse, $expectedAll)['UID']['decoded'] ?? '') === $expectedAll;
		$repeat = gigpress_hardening_feed_http('gigpress-ical', array(), 'GET', '&show_id=' . $id);
		$checks['unchanged_feed_is_byte_stable'] = $legacy['body'] === $repeat['body'];
		$conditional = gigpress_hardening_feed_http('gigpress-ical-stable', array('If-None-Match: ' . ($stableResponse['headers']['etag'] ?? '')));
		$checks['stable_feed_conditional_request_is_304'] = $conditional['status'] === 304 && $conditional['body'] === '';
		$head = gigpress_hardening_feed_http('gigpress-ical-stable', array(), 'HEAD');
		$checks['stable_feed_head_works'] = $head['status'] === 200 && $head['body'] === '' && ($head['headers']['etag'] ?? null) === ($stableResponse['headers']['etag'] ?? null);
		$sequence = (int) ($event['SEQUENCE']['value'] ?? -1);
		foreach (array('cancelled' => 'CANCELLED', 'active' => 'CONFIRMED') as $status => $expectedStatus) {
			$wpdb->update(GIGPRESS_SHOWS, array('show_status' => $status), array('show_id' => $id));
			$response = gigpress_hardening_feed_http('gigpress-ical', array(), 'GET', '&show_id=' . $id); $changed = $parse($response, $expectedLegacy);
			$checks[$status . '_keeps_uid_and_emits_status'] = $response['status'] === 200 && ($changed['STATUS']['value'] ?? '') === $expectedStatus && ($changed['UID']['decoded'] ?? '') === $expectedLegacy;
			$checks[$status . '_advances_sequence_once'] = (int) ($changed['SEQUENCE']['value'] ?? -1) === ++$sequence;
			$stableChanged = $parse(gigpress_hardening_feed_http('gigpress-ical-stable'), $stableUid);
			$checks[$status . '_stable_feed_shares_revision'] = ($stableChanged['STATUS']['value'] ?? '') === $expectedStatus && ($stableChanged['SEQUENCE']['value'] ?? null) === ($changed['SEQUENCE']['value'] ?? null);
		}
		update_option('admin_email', 'changed-calendar-admin@example.test');
		update_option('timezone_string', 'Europe/Vienna');
		update_option('home', 'http://calendar-moved.example.test');
		$afterSettings = $parse(gigpress_hardening_feed_http('gigpress-ical', array(), 'GET', '&show_id=' . $id), $expectedLegacy);
		$checks['email_timezone_domain_changes_do_not_change_legacy_uid'] = ($afterSettings['UID']['decoded'] ?? '') === $expectedLegacy && ($afterSettings['DTSTART;VALUE=DATE-TIME']['value'] ?? '') === '20320904T173011Z';
		$checks['domain_change_does_not_change_stable_uid'] = ($parse(gigpress_hardening_feed_http('gigpress-ical-stable'), $stableUid)['UID']['decoded'] ?? '') === $stableUid;
		$checks['domain_change_does_not_change_all_dates_uid'] = ($parse(gigpress_hardening_feed_http('gigpress-ical-all'), $expectedAll)['UID']['decoded'] ?? '') === $expectedAll;
		$before = $wpdb->get_row($wpdb->prepare('SELECT * FROM ' . GIGPRESS_SHOWS . ' WHERE show_id=%d', $id), ARRAY_A);
		$metaKey = gigpress_calendar_state_key($id);
		// HTTP requests update a separate WordPress process; read independently of this process's option cache.
		$validMetadata = $wpdb->get_var($wpdb->prepare('SELECT option_value FROM ' . $wpdb->options . ' WHERE option_name=%s', $metaKey));
		update_option($metaKey, '{invalid', false);
		$failed = gigpress_hardening_feed_http('gigpress-ical', array(), 'GET', '&show_id=' . $id);
		$checks['corrupt_identity_metadata_fails_atomically_without_replacement'] = $failed['status'] === 503 && strpos($failed['body'], 'BEGIN:VCALENDAR') === false && !isset($failed['headers']['etag']) && get_option($metaKey) === '{invalid';
		update_option($metaKey, $validMetadata, false);
		$repaired = $parse(gigpress_hardening_feed_http('gigpress-ical', array(), 'GET', '&show_id=' . $id), $expectedLegacy);
		$checks['metadata_repair_restores_same_uid_and_sequence'] = ($repaired['UID']['decoded'] ?? '') === $expectedLegacy && ($repaired['SEQUENCE']['value'] ?? null) === ($afterSettings['SEQUENCE']['value'] ?? null);
		$directory = WP_CONTENT_DIR . '/mu-plugins'; wp_mkdir_p($directory);
		$faultPath = $directory . '/gigpress-calendar-state-fault.php'; $faultToken = wp_generate_password(32, false, false);
		file_put_contents($faultPath, '<?php if (($_GET["compat_calendar_state_fault"] ?? "") === ' . var_export($faultToken, true) . ') add_filter("query", function($sql) { if (str_starts_with($sql, "UPDATE ") && str_contains($sql, "gigpress_calendar_event_") && str_contains($sql, " SET option_value=")) return "UPDATE gigpress_missing_calendar_metadata SET invalid=1"; return $sql; });');
		try {
			$wpdb->update(GIGPRESS_SHOWS, array('show_notes' => 'Revision failure fixture'), array('show_id' => $id));
			$failedWrite = gigpress_hardening_feed_http('gigpress-ical', array(), 'GET', '&show_id=' . $id . '&compat_calendar_state_fault=' . $faultToken);
			$checks['revision_write_failure_is_atomic_noncacheable_503'] = $failedWrite['status'] === 503 && strpos($failedWrite['body'], 'BEGIN:VCALENDAR') === false && !isset($failedWrite['headers']['etag']) && str_contains($failedWrite['headers']['cache-control'] ?? '', 'no-store');
			$retry = $parse(gigpress_hardening_feed_http('gigpress-ical', array(), 'GET', '&show_id=' . $id), $expectedLegacy);
			$checks['retry_after_write_failure_advances_revision_once'] = ($retry['UID']['decoded'] ?? '') === $expectedLegacy && (int) ($retry['SEQUENCE']['value'] ?? -1) === (int) $repaired['SEQUENCE']['value'] + 1;
		} finally { unlink($faultPath); $wpdb->update(GIGPRESS_SHOWS, array('show_notes' => $before['show_notes']), array('show_id' => $id)); }
		$checks['feed_metadata_does_not_mutate_show_data'] = $before === $wpdb->get_row($wpdb->prepare('SELECT * FROM ' . GIGPRESS_SHOWS . ' WHERE show_id=%d', $id), ARRAY_A);
		$examples = array('regular_before' => $legacy['body'], 'stable_before' => $stableResponse['body'], 'regular_after' => gigpress_hardening_feed_http('gigpress-ical', array(), 'GET', '&show_id=' . $id)['body']);
	} finally {
		update_option('home', $oldHome); update_option('admin_email', $oldEmail); update_option('timezone_string', $oldZone);
		update_option('gigpress_settings', $settings); $gpo = $original;
	}
	return array('checks' => $checks, 'examples' => $examples);
}
