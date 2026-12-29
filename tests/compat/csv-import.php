<?php
/* Trusted in-process row contract tests, separate from real HTTP upload evidence. */
function gigpress_csv_import_snapshot() {
	global $wpdb;
	$snapshot = array();
	foreach (array('shows' => GIGPRESS_SHOWS, 'artists' => GIGPRESS_ARTISTS, 'venues' => GIGPRESS_VENUES, 'tours' => GIGPRESS_TOURS) as $name => $table) $snapshot[$name] = $wpdb->get_results('SELECT * FROM ' . $table . ' ORDER BY 1', ARRAY_A);
	$snapshot['related_posts'] = $wpdb->get_results('SELECT ID, post_title, post_status, post_content FROM ' . $wpdb->posts . ' ORDER BY ID', ARRAY_A);
	return $snapshot;
}

function gigpress_csv_import_case($case) {
	global $wpdb, $admin, $gpo;
	require_once WP_PLUGIN_DIR . '/gigpress/admin/csv.php';
	$fixture = require WP_PLUGIN_DIR . '/gigpress/tests/compat/fixtures/csv/import-records.php';
	$checks = array('selected_case' => in_array($case, array('import-rows', 'import-retry', 'upload-guards'), true));
	if ($case === 'import-rows') {
		$checks['new_validation_contracts'] = function_exists('gigpress_csv_validate_upload') && function_exists('gigpress_csv_parse_upload')
			&& function_exists('gigpress_csv_validate_headers') && function_exists('gigpress_csv_validate_record');
		$checks['strict_header_validation'] = function_exists('gigpress_csv_validate_headers')
			&& gigpress_csv_validate_headers($fixture['headers'])['valid'] === true
			&& gigpress_csv_validate_headers(array_merge($fixture['headers'], array('Extra')))['valid'] === false
			&& gigpress_csv_validate_headers(array_reverse($fixture['headers']))['valid'] === false
			&& gigpress_csv_validate_headers(array_merge(array('Date'), array_slice($fixture['headers'], 1, 2), array('Date'), array_slice($fixture['headers'], 4)))['valid'] === false
			&& gigpress_csv_validate_headers(array_merge(array("\xEF\xBB\xBFDate"), array_slice($fixture['headers'], 1)))['valid'] === true;
		$valid = function_exists('gigpress_csv_validate_record') ? gigpress_csv_validate_record($fixture['base'], 2, false) : array();
		$checks['blank_time_end_date_and_exact_literals'] = ($valid['group'] ?? '') === 'prepared'
			&& ($valid['time'] ?? null) === '00:00:01' && ($valid['end_date'] ?? null) === '2032-05-06'
			&& $fixture['base']['Venue phone'] === '+43-1-555-0100' && $fixture['base']['Ticket phone'] === '+00012';
		$blankOptionalUrls = array('Artist URL', 'Venue URL', 'Ticket URL', 'External URL');
		$blankOptionalUrlsPreserved = ($valid['group'] ?? '') === 'prepared';
		foreach ($blankOptionalUrls as $column) $blankOptionalUrlsPreserved = $blankOptionalUrlsPreserved && (($valid['values'][$column] ?? null) === '');
		$checks['blank_optional_urls_are_accepted_and_preserved_blank'] = $blankOptionalUrlsPreserved;
		$invalid = $fixture['base']; $invalid['Date'] = '2032-02-30';
		$checks['invalid_date_is_field_rejection'] = function_exists('gigpress_csv_validate_record')
			&& (($date = gigpress_csv_validate_record($invalid, 3, false))['group'] ?? '') === 'rejected'
			&& ($date['field'] ?? '') === 'Date' && !empty($date['reason']) && !empty($date['next_step']);
		$literalRow = $fixture['base']; $literalRow['Artist'] = $fixture['literals']['artist']; $literalRow['Ticket phone'] = $fixture['literals']['phone']; $literalRow['Notes'] = $fixture['literals']['notes'];
		$encode = function ($value) { $value = (string) $value; return '"' . str_replace('"', '""', $value) . '"'; };
		$raw = implode(',', array_map($encode, $fixture['headers'])) . "\r\n" . implode(',', array_map(function ($key) use ($encode, $literalRow) { return $encode($literalRow[$key]); }, $fixture['headers'])) . "\r\n";
		$path = tempnam(sys_get_temp_dir(), 'gigpress-csv-parser-');
		file_put_contents($path, "\xEF\xBB\xBF" . $raw);
		$parsed = gigpress_csv_parse_upload($path);
		$header = implode(',', $fixture['headers']) . "\r\n";
		$emptyRow = str_repeat(',', count($fixture['headers']) - 1);
		$atRowLimit = $header . str_repeat($emptyRow . "\r\n", GIGPRESS_CSV_MAX_ROWS - 1) . $emptyRow;
		file_put_contents($path, $atRowLimit);
		$checks['upload_accepts_exact_row_limit_without_trailing_newline'] = count(gigpress_csv_parse_upload($path)['records'] ?? array()) === GIGPRESS_CSV_MAX_ROWS;
		file_put_contents($path, $atRowLimit . "\r\n" . $emptyRow);
		$checks['upload_rejects_over_row_limit_without_returning_partial_records'] = gigpress_csv_parse_upload($path) === gigpress_csv_row_limit_error();
		$atByteLimit = $header . $emptyRow . str_repeat('A', GIGPRESS_CSV_MAX_BYTES - strlen($header . $emptyRow));
		file_put_contents($path, $atByteLimit);
		$fullUpload = gigpress_csv_parse_upload($path);
		$checks['upload_accepts_exact_byte_limit'] = strlen($fullUpload['records'][0]['Related URL'] ?? '') === GIGPRESS_CSV_MAX_BYTES - strlen($header . $emptyRow);
		file_put_contents($path, $atByteLimit . 'A');
		$overByteLimit = gigpress_csv_parse_upload($path);
		$checks['upload_rejects_over_byte_limit_without_returning_partial_records'] = !empty($overByteLimit['error']) && !isset($overByteLimit['records']);
		unlink($path);
		$wide = gigpress_csv_decode($header . $emptyRow . str_repeat(',', 80) . "\r\n" . $emptyRow);
		$checks['wide_row_is_rejected_without_losing_next_row'] = ($wide['records'][0]['group'] ?? null) === 'rejected' && ($wide['records'][1]['Date'] ?? null) === '';
		$checks['utf8_bom_and_csv_literals_preserved'] = ($parsed['records'][0]['Artist'] ?? null) === $fixture['literals']['artist']
			&& ($parsed['records'][0]['Ticket phone'] ?? null) === '+00012' && ($parsed['records'][0]['Notes'] ?? null) === $fixture['literals']['notes'];
		$checks['empty_header_only_and_invalid_encoding_are_file_errors'] = gigpress_csv_decode($fixture['raw']['empty'])['error'] !== null
			&& gigpress_csv_decode($fixture['raw']['header_only'])['error'] !== null
			&& gigpress_csv_decode($fixture['raw']['invalid_utf8'])['error'] !== null
			&& gigpress_csv_decode($fixture['raw']['utf16'])['error'] !== null
			&& gigpress_csv_decode($raw . "\xEF\xBB\xBF")['error'] !== null;
		$short = array_slice($fixture['base'], 0, -1);
		$shortResult = gigpress_csv_validate_record($short, 4, false);
		$shortCsv = implode(',', array_map($encode, $fixture['headers'])) . "\r\n" . implode(',', array_map(function ($key) use ($encode, $literalRow) { return $encode($literalRow[$key]); }, array_slice($fixture['headers'], 0, -1))) . "\r\n";
		$shortParsed = gigpress_csv_decode($shortCsv);
		$status = $fixture['base']; $status['Status'] = 'unknown';
		$time = $fixture['base']; $time['Time'] = '24:00:00';
		$related = $fixture['base']; $related['Related ID'] = '-1';
		$checks['short_record_status_time_and_related_rejected'] = ($shortResult['group'] ?? '') === 'rejected'
			&& gigpress_csv_validate_record($status, 5, false)['group'] === 'rejected'
			&& gigpress_csv_validate_record($time, 6, false)['field'] === 'Time'
			&& gigpress_csv_validate_record($related, 7, true)['field'] === 'Related ID'
			&& ($shortParsed['records'][0]['group'] ?? '') === 'rejected' && ($shortParsed['records'][0]['row'] ?? 0) === 2
			&& strpos($shortParsed['records'][0]['identity'] ?? '', $literalRow['Artist']) !== false;
		$checks['record_width_and_utf8_validation'] = is_array($parsed) && count($parsed['records'] ?? array()) === 1;
		/* Values must be rejected before persistence when the schema cannot retain them. */
		foreach (array(GIGPRESS_SHOWS, GIGPRESS_ARTISTS, GIGPRESS_VENUES, GIGPRESS_TOURS) as $table) $wpdb->query('DELETE FROM ' . $table);
		$beforeBoundedValidation = gigpress_csv_import_snapshot();
		$boundedCases = array(
			'country_name' => array('Country', 'Austria'), 'unsupported_country' => array('Country', 'ZZ'),
			'artist' => array('Artist', str_repeat('A', 256)), 'artist_url' => array('Artist URL', str_repeat('u', 256)),
			'venue' => array('Venue', str_repeat('V', 256)), 'address' => array('Address', str_repeat('A', 256)),
			'city' => array('City', str_repeat('C', 256)), 'state' => array('State', str_repeat('S', 256)),
			'postal_code' => array('Postal code', str_repeat('P', 33)), 'venue_phone' => array('Venue phone', str_repeat('1', 256)),
			'venue_url' => array('Venue URL', str_repeat('u', 256)), 'admittance' => array('Admittance', str_repeat('A', 256)),
			'price' => array('Price', str_repeat('P', 256)), 'ticket_url' => array('Ticket URL', str_repeat('u', 256)),
			'ticket_phone' => array('Ticket phone', str_repeat('1', 256)), 'external_url' => array('External URL', str_repeat('u', 256)),
			'artist_url_scheme' => array('Artist URL', 'javascript:alert(1)'),
			'venue_url_relative' => array('Venue URL', 'example.test/venue'),
			'ticket_url_missing_host' => array('Ticket URL', 'https://'),
			'external_url_whitespace' => array('External URL', 'https://example.test/path with space'),
			'tour' => array('Tour', str_repeat('T', 256)), 'status' => array('Status', str_repeat('x', 33)),
			'notes' => array('Notes', str_repeat('N', 65536)),
		);
		$boundedOutcomes = array();
		foreach ($boundedCases as $name => $caseSpec) { $row = $fixture['base']; $row[$caseSpec[0]] = $caseSpec[1]; $boundedOutcomes[$name] = gigpress_csv_import_records(array($row)); }
		$afterBoundedValidation = gigpress_csv_import_snapshot();
		$allBoundedRejected = count($boundedOutcomes) === count($boundedCases) && !array_filter($boundedOutcomes, function ($outcome) {
			return (($outcome['counts']['rejected'] ?? 0) !== 1) || (($outcome['total'] ?? 0) !== 1);
		});
		$checks['schema_bounded_values_rejected_before_all_writes_and_retry_is_clean'] = $allBoundedRejected
			&& $beforeBoundedValidation === $afterBoundedValidation;
		$urlFeedback = array();
		foreach (array('artist_url_scheme' => 'Artist URL', 'venue_url_relative' => 'Venue URL', 'ticket_url_missing_host' => 'Ticket URL', 'external_url_whitespace' => 'External URL') as $name => $column) {
			$detail = $boundedOutcomes[$name]['records']['rejected'][0] ?? array();
			$urlFeedback[$name] = ($detail['field'] ?? '') === $column && !empty($detail['reason']) && !empty($detail['next_step']);
		}
		$checks['invalid_optional_urls_have_column_specific_guidance'] = !in_array(false, $urlFeedback, true);
		foreach (array(GIGPRESS_SHOWS, GIGPRESS_ARTISTS, GIGPRESS_VENUES, GIGPRESS_TOURS) as $table) $wpdb->query('DELETE FROM ' . $table);
		$literalRow['Artist URL'] = 'https://artist.example.test/a?x=1&y=2';
		$literalRow['Venue URL'] = 'https://venue.example.test/hall?label=A%26B';
		$literalRow['Ticket URL'] = 'https://tickets.example.test/show?ref=001';
		$literalRow['External URL'] = 'https://example.test/info#details';
		$literalPrepared = gigpress_csv_validate_record($literalRow, 2, false);
		$beforeInvalid = gigpress_csv_import_snapshot();
		$rejectedPrepared = $literalRow; $rejectedPrepared['Date'] = '2032-02-30';
		$rejected = gigpress_csv_validate_record($rejectedPrepared, 3, false);
		$afterInvalid = gigpress_csv_import_snapshot();
		$first = gigpress_csv_persist_record($literalPrepared);
		$afterFirst = gigpress_csv_import_snapshot();
		$again = gigpress_csv_persist_record($literalPrepared);
		$afterAgain = gigpress_csv_import_snapshot();
		$storedShow = $wpdb->get_row($wpdb->prepare('SELECT * FROM ' . GIGPRESS_SHOWS . ' WHERE show_id = %d', (int) ($first['show_id'] ?? 0)), ARRAY_A);
		$storedArtist = $storedShow ? $wpdb->get_row($wpdb->prepare('SELECT artist_name, artist_url FROM ' . GIGPRESS_ARTISTS . ' WHERE artist_id = %d', $storedShow['show_artist_id']), ARRAY_A) : null;
		$storedVenue = $storedShow ? $wpdb->get_row($wpdb->prepare('SELECT venue_url FROM ' . GIGPRESS_VENUES . ' WHERE venue_id = %d', $storedShow['show_venue_id']), ARRAY_A) : null;
		$accounted = gigpress_csv_import_result(array($first, $again, $rejected));
		$checks['rejected_and_duplicate_snapshots_unchanged'] = ($rejected['group'] ?? '') === 'rejected' && $beforeInvalid === $afterInvalid
			&& ($again['group'] ?? '') === 'duplicate' && $afterFirst === $afterAgain;
		$checks['all_groups_once_and_literal_storage_preserved'] = ($accounted['total'] ?? -1) === 3
			&& ($accounted['counts'] ?? array()) === array('imported' => 1, 'duplicate' => 1, 'conflict' => 0, 'rejected' => 1, 'failed' => 0, 'skipped' => 0)
			&& ($storedArtist['artist_name'] ?? null) === $fixture['literals']['artist']
			&& ($storedShow['show_tix_phone'] ?? null) === '+00012' && ($storedShow['show_notes'] ?? null) === $fixture['literals']['notes']
			&& ($storedArtist['artist_url'] ?? null) === $literalRow['Artist URL']
			&& ($storedVenue['venue_url'] ?? null) === $literalRow['Venue URL']
			&& ($storedShow['show_tix_url'] ?? null) === $literalRow['Ticket URL']
			&& ($storedShow['show_external_url'] ?? null) === $literalRow['External URL'];
		// Decomposed é makes a Unicode normalization change visible to the strict readback.
		$hostileRow = $fixture['base'];
		$hostileRow['Artist'] = "Cafe\u{0301} " . '<img src=x onerror=alert(1)>';
		$hostileRow['Artist URL'] = 'https://artist.example.test/hostile';
		$hostileRow['Date'] = '2032-05-07';
		$hostileRow['Venue'] = 'Hostile Artist Test Hall';
		$hostileImport = gigpress_csv_import_records(array($hostileRow));
		$hostileOutcome = $hostileImport['records']['imported'][0] ?? array();
		$storedHostileArtist = empty($hostileOutcome['artist_id']) ? null : $wpdb->get_var($wpdb->prepare('SELECT artist_name FROM ' . GIGPRESS_ARTISTS . ' WHERE artist_id = %d', (int) $hostileOutcome['artist_id']));
		ob_start(); gigpress_artists(); $artistAdminHtml = ob_get_clean();
		$checks['hostile_artist_import_succeeded'] = ($hostileImport['counts']['imported'] ?? 0) === 1;
		$checks['hostile_artist_name_preserved_byte_for_byte_in_storage'] = $storedHostileArtist === $hostileRow['Artist'];
		$checks['hostile_artist_name_is_escaped_in_admin'] = strpos($artistAdminHtml, esc_html(wptexturize($hostileRow['Artist']))) !== false;
		$checks['hostile_artist_event_handler_is_not_rendered'] = strpos($artistAdminHtml, '<img src=x onerror=alert(1)>') === false;
		require_once __DIR__ . '/csv-timezones.php';
		$checks += gigpress_check_csv_zones($fixture['base']);
	} elseif ($case === 'import-retry') {
		foreach (array(GIGPRESS_SHOWS, GIGPRESS_ARTISTS, GIGPRESS_VENUES, GIGPRESS_TOURS) as $table) $wpdb->query('DELETE FROM ' . $table);
		$lateRow = $fixture['base']; $lateRow['Artist'] = 'Late Failure Band'; $lateRow['Venue'] = 'Late Failure Hall'; $lateRow['Tour'] = 'Late Failure Tour';
		$latePrepared = gigpress_csv_validate_record($lateRow, 2, false);
		$target = 'INSERT INTO `' . GIGPRESS_SHOWS . '`'; $attempted = false;
		$fail = function ($sql) use (&$attempted, $target) { if (!$attempted && stripos($sql, $target) !== false) { $attempted = true; return 'INTENTIONAL IMPORT FAILURE'; } return $sql; };
		$suppressedErrors = $wpdb->suppress_errors(true);
		add_filter('query', $fail, 9999);
		$failed = gigpress_csv_persist_record($latePrepared);
		remove_filter('query', $fail, 9999);
		$wpdb->suppress_errors($suppressedErrors);
		$afterFailure = gigpress_csv_import_snapshot();
		$retry = gigpress_csv_persist_record($latePrepared);
		$afterRetry = gigpress_csv_import_snapshot();
		$repeat = gigpress_csv_persist_record($latePrepared);
		$afterRepeat = gigpress_csv_import_snapshot();
		$checks['csv_retry_stays_private'] = ($afterRetry['shows'][0]['show_publication'] ?? '') === 'draft'
			&& (int) ($afterFailure['artists'][0]['artist_staged'] ?? 0) === 1
			&& (int) ($afterFailure['venues'][0]['venue_staged'] ?? 0) === 1
			&& (int) ($afterFailure['tours'][0]['tour_staged'] ?? 0) === 1
			&& gigpress_csv_persist_record($latePrepared, false, 'published')['group'] === 'duplicate'
			&& gigpress_csv_import_snapshot() === $afterRetry;
		$checks['late_write_failure_was_attempted_and_reported'] = $attempted && ($failed['group'] ?? '') === 'failed'
			&& !empty($failed['identity']) && !empty($failed['reason']) && !empty($failed['next_step']);
		$checks['late_retry_reuses_entities_and_duplicate_is_unchanged'] = count($afterFailure['artists']) === 1
			&& count($afterFailure['venues']) === 1 && count($afterFailure['tours']) === 1 && count($afterFailure['shows']) === 0
			&& ($retry['group'] ?? '') === 'imported' && count($afterRetry['artists']) === 1 && count($afterRetry['venues']) === 1
			&& count($afterRetry['tours']) === 1 && count($afterRetry['shows']) === 1 && ($repeat['group'] ?? '') === 'duplicate' && $afterRepeat === $afterRetry;
		$writeFailures = array();
		foreach (array('artist' => GIGPRESS_ARTISTS, 'tour' => GIGPRESS_TOURS, 'venue' => GIGPRESS_VENUES) as $kind => $table) {
			$testRow = $fixture['base']; $testRow['Artist'] = 'Retry ' . ucfirst($kind) . ' Band'; $testRow['Venue'] = 'Retry ' . ucfirst($kind) . ' Hall'; $testRow['Tour'] = 'Retry ' . ucfirst($kind) . ' Tour';
			$testPrepared = gigpress_csv_validate_record($testRow, 4, false); $seen = false; $needle = 'INSERT INTO `' . $table . '`';
			$failWrite = function ($sql) use (&$seen, $needle) { if (!$seen && stripos($sql, $needle) !== false) { $seen = true; return 'INTENTIONAL ENTITY WRITE FAILURE'; } return $sql; };
			$suppressedErrors = $wpdb->suppress_errors(true); add_filter('query', $failWrite, 9999);
			$failedEntity = gigpress_csv_persist_record($testPrepared);
			remove_filter('query', $failWrite, 9999); $wpdb->suppress_errors($suppressedErrors);
			$retriedEntity = gigpress_csv_persist_record($testPrepared);
			$writeFailures[$kind] = $seen && ($failedEntity['group'] ?? '') === 'failed' && !empty($failedEntity['reason'])
				&& !empty($failedEntity['next_step']) && ($retriedEntity['group'] ?? '') === 'imported';
		}
		$checks['early_artist_tour_and_venue_write_failures_retry_safely'] = !in_array(false, $writeFailures, true);
		$readbackRow = $fixture['base']; $readbackRow['Artist'] = 'Readback Failure Band'; $readbackRow['Venue'] = 'Readback Failure Hall';
		$readbackPrepared = gigpress_csv_validate_record($readbackRow, 3, false); $readbackAttempted = false;
		$readbackTarget = 'SELECT * FROM ' . GIGPRESS_SHOWS . ' WHERE show_id';
		$failReadback = function ($sql) use (&$readbackAttempted, $readbackTarget) { if (!$readbackAttempted && stripos($sql, $readbackTarget) !== false) { $readbackAttempted = true; return 'INTENTIONAL READBACK FAILURE'; } return $sql; };
		$suppressedErrors = $wpdb->suppress_errors(true);
		add_filter('query', $failReadback, 9999);
		$readbackFailure = gigpress_csv_persist_record($readbackPrepared);
		remove_filter('query', $failReadback, 9999);
		$wpdb->suppress_errors($suppressedErrors);
		$readbackRetry = gigpress_csv_persist_record($readbackPrepared);
		$checks['readback_failure_is_failed_then_safe_duplicate_retry'] = $readbackAttempted && ($readbackFailure['group'] ?? '') === 'failed'
			&& ($readbackRetry['group'] ?? '') === 'duplicate';
		$expectedCounts = gigpress_csv_import_result(array($failed, $retry, $repeat, $readbackFailure, $readbackRetry));
		$checks['each_attempt_has_one_terminal_outcome'] = ($expectedCounts['total'] ?? 0) === 5
			&& array_sum($expectedCounts['counts'] ?? array()) === 5 && ($expectedCounts['counts']['failed'] ?? 0) === 2;
	} else {
		global $gpo;
		$temp = tempnam(sys_get_temp_dir(), 'gigpress-fabricated-upload-'); file_put_contents($temp, implode(',', $fixture['headers']));
		$before = gigpress_csv_import_snapshot();
		$_FILES = array('gp_import' => array('name' => 'shows.csv', 'tmp_name' => $temp, 'error' => UPLOAD_ERR_OK, 'size' => filesize($temp)));
		$fake = gigpress_csv_validate_upload($_FILES['gp_import'], array('method' => 'POST', 'action' => 'import'));
		$wrongMethod = gigpress_csv_validate_upload($_FILES['gp_import'], array('method' => 'GET', 'action' => 'import'));
		$wrongAction = gigpress_csv_validate_upload($_FILES['gp_import'], array('method' => 'POST', 'action' => 'delete'));
		$after = gigpress_csv_import_snapshot(); @unlink($temp);
		$checks['fabricated_path_wrong_method_and_action_rejected_without_writes'] = empty($fake['valid']) && empty($wrongMethod['valid']) && empty($wrongAction['valid']) && $before === $after;
	}
	$failed = !$checks['selected_case'] || in_array(false, $checks, true);
	return array('case' => $case, 'status' => $failed ? 'FAIL' : 'PASS', 'checks' => $checks,
		'assertion_count' => count($checks), 'warning_count' => 0, 'fatal_count' => 0, 'plugin_error_count' => 0);
}
