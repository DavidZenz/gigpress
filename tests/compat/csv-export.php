<?php
/* Export selection and exact-value contracts; fixture expectations stay independent. */
function gigpress_csv_export_case($case) {
	global $wpdb, $admin, $gpo;
	require_once WP_PLUGIN_DIR . '/gigpress/admin/handlers.php';
	require_once WP_PLUGIN_DIR . '/gigpress/admin/csv.php';
	$checks = array('selected_case' => in_array($case, array('export-filters', 'export-literals'), true));
	if ($case === 'export-filters') {
		$checks['shared_export_contracts_available'] = function_exists('gigpress_csv_export_state') && function_exists('gigpress_csv_export_selection');
		if ($checks['shared_export_contracts_available']) {
			$default = gigpress_csv_export_state(array());
			$invalid = gigpress_csv_export_state(array('artist_id' => '1 OR 1=1', 'tour_id' => '-2', 'scope' => 'all'));
			$checks['all_dates_minus_one_default'] = $default === array('artist_id' => -1, 'tour_id' => -1, 'scope' => '-1');
			$checks['invalid_filters_use_safe_defaults'] = $invalid === $default;
			$checks['all_scope_values_are_registered'] = array_map(function ($scope) { return gigpress_csv_export_state(array('scope' => $scope))['scope']; }, array('-1', 'upcoming', 'past')) === array('-1', 'upcoming', 'past');
			$fixture = require WP_PLUGIN_DIR . '/gigpress/tests/compat/fixtures/csv/import-records.php';
			foreach (array(GIGPRESS_SHOWS, GIGPRESS_ARTISTS, GIGPRESS_VENUES, GIGPRESS_TOURS) as $table) $wpdb->query('DELETE FROM ' . $table);
			$past = $fixture['base']; $past['Date'] = date('Y-m-d', strtotime(GIGPRESS_NOW . ' - 2 days')); $past['Artist'] = 'Export Artist A'; $past['Tour'] = 'Export Tour A';
			$soon = $fixture['base']; $soon['Date'] = date('Y-m-d', strtotime(GIGPRESS_NOW . ' + 2 days')); $soon['Artist'] = 'Export Artist A'; $soon['Tour'] = 'Export Tour A';
			$later = $fixture['base']; $later['Date'] = date('Y-m-d', strtotime(GIGPRESS_NOW . ' + 3 days')); $later['Artist'] = 'Export Artist B'; $later['Tour'] = 'Export Tour B';
			$created = array();
			foreach (array($past, $soon, $later) as $index => $row) $created[] = gigpress_csv_persist_record(gigpress_csv_validate_record($row, $index + 2, false), false, 'published');
			$wpdb->update(GIGPRESS_SHOWS, array('show_status' => 'deleted'), array('show_id' => (int) $created[2]['show_id']));
			$private = $wpdb->get_row($wpdb->prepare('SELECT * FROM ' . GIGPRESS_SHOWS . ' WHERE show_id=%d', $created[1]['show_id']), ARRAY_A);
			unset($private['show_id'], $private['show_publication']);
			$private['show_notes'] = 'Private CSV sentinel';
			$private['show_timezone'] = 'Europe/Vienna';
			$insert = $wpdb->insert(GIGPRESS_SHOWS, $private);
			$all = gigpress_csv_export_selection($default);
			$checks['publication_export_excludes_drafts'] = $insert === 1 && gigpress_csv_export_selection($default, false)['count'] === 2
				&& !str_contains(gigpress_csv_export_encode($all['rows']), 'Private CSV sentinel')
				&& !str_contains(wp_json_encode(gigpress_csv_export_selection($default, true, true)), 'Private CSV sentinel');
			$upcoming = gigpress_csv_export_selection(gigpress_csv_export_state(array('scope' => 'upcoming')));
			$pastOnly = gigpress_csv_export_selection(gigpress_csv_export_state(array('scope' => 'past')));
			$artistId = (int) $created[1]['artist_id']; $tourId = (int) $created[1]['tour_id'];
			$filtered = gigpress_csv_export_selection(gigpress_csv_export_state(array('artist_id' => (string) $artistId, 'tour_id' => (string) $tourId, 'scope' => 'upcoming')));
			$emptyState = gigpress_csv_export_state(array('artist_id' => '999999', 'tour_id' => (string) $tourId, 'scope' => 'upcoming'));
			$empty = gigpress_csv_export_selection($emptyState);
			$wpdb->insert(GIGPRESS_SHOWS, array_replace($private, array('show_status' => 'deleted')));
			$summary = gigpress_csv_export_selection($default, false);
			$checks['csv_excluded_drafts'] = ($summary['drafts'] ?? null) === 1 && $summary['count'] === 2
				&& $summary['rows'] === array() && $summary['zoned'] === 0 && gigpress_csv_export_warning($summary) === ''
				&& ($all['zoned'] ?? -1) === 0 && count($all['rows']) === 2;
			$checks['csv_excluded_drafts_filtered'] = (gigpress_csv_export_selection($filtered['state'], false)['drafts'] ?? null) === 1
				&& (gigpress_csv_export_selection($pastOnly['state'], false)['drafts'] ?? null) === 0
				&& (gigpress_csv_export_selection($emptyState, false)['drafts'] ?? null) === 0
				&& (gigpress_csv_export_selection(array('tour_id' => $created[2]['tour_id']), false)['drafts'] ?? null) === 0;
			$checks['scope_count_and_rows_share_predicate'] = $all['count'] === count($all['rows']) && $all['count'] === 2
				&& $upcoming['count'] === count($upcoming['rows']) && $upcoming['count'] === 1
				&& $pastOnly['count'] === count($pastOnly['rows']) && $pastOnly['count'] === 1
				&& $filtered['count'] === count($filtered['rows']) && $filtered['count'] === 1
				&& $empty['count'] === 0 && $empty['rows'] === array() && $empty['state'] === $emptyState;
			$checks['reset_action_alone_restores_defaults'] = gigpress_csv_export_state(array_merge($emptyState, array('reset_filters' => '1'))) === $default;
			wp_set_current_user($admin->ID);
			$_POST = array('_wpnonce' => wp_create_nonce('gigpress-action'), 'artist_id' => '999999', 'tour_id' => (string) $tourId, 'scope' => 'upcoming'); $_REQUEST = $_POST;
			ob_start(); $emptyResult = gigpress_export(); $emptyOutput = ob_get_clean();
			$checks['empty_export_redirects_without_csv_bytes'] = $emptyResult === false && $emptyOutput === '' && !headers_sent();
			$_POST = array('_wpnonce' => 'invalid'); $_REQUEST = $_POST;
			ob_start(); $deniedResult = gigpress_export(); $deniedOutput = ob_get_clean();
			$checks['invalid_nonce_stops_before_export'] = $deniedResult === false && strpos($deniedOutput, 'not authorized') !== false;
			$manager = wp_insert_user(array('user_login' => 'csv-export-manager-' . wp_generate_password(12, false, false), 'user_pass' => wp_generate_password(24), 'role' => 'subscriber'));
			$managerUser = is_wp_error($manager) ? null : new WP_User((int) $manager);
			$configuredCapability = 'gigpress_csv_export_manager';
			if ($managerUser) $managerUser->add_cap($configuredCapability);
			$previousLevel = $gpo['user_level'] ?? null;
			$stored = get_option('gigpress_settings');
			$gpo['user_level'] = $configuredCapability;
			update_option('gigpress_settings', array('user_level' => $configuredCapability) + $stored);
			wp_set_current_user((int) $manager);
			$_POST = array('_wpnonce' => wp_create_nonce('gigpress-action'), 'artist_id' => '-1', 'tour_id' => '-1', 'scope' => '-1'); $_REQUEST = $_POST;
			ob_start(); $managerDownload = gigpress_export(); $managerOutput = ob_get_clean();
			$managerAllowed = $managerUser && current_user_can($configuredCapability) && !current_user_can('manage_options')
				&& gigpress_csv_user_can_manage() && gigpress_csv_export_authorized()
				&& $managerDownload !== false && strpos($managerOutput, '"Date"') !== false;
			$priorAjaxHeader = $_SERVER['HTTP_X_REQUESTED_WITH'] ?? null;
			$_SERVER['HTTP_X_REQUESTED_WITH'] = 'XMLHttpRequest';
			$ajaxDieArgs = array();
			$ajaxStatusCode = null;
			$statusHeaderFilter = function ($header, $code) use (&$ajaxStatusCode) { $ajaxStatusCode = (int) $code; return $header; };
			$doingAjaxFilter = function () { return true; };
			$ajaxDieHandler = function () use (&$ajaxDieArgs) { return function ($message = '', $title = '', $args = array()) use (&$ajaxDieArgs) { $ajaxDieArgs = $args; throw new RuntimeException('Expected JSON response termination.'); }; };
			add_filter('status_header', $statusHeaderFilter, 10, 4);
			add_filter('wp_doing_ajax', $doingAjaxFilter);
			add_filter('wp_die_ajax_handler', $ajaxDieHandler);
			$_POST = array('_ajax_nonce' => wp_create_nonce('gigpress-export-preview'), 'artist_id' => '-1', 'tour_id' => '-1', 'scope' => '-1'); $_REQUEST = $_POST;
			ob_start(); try { gigpress_export_preview(); } catch (Throwable $error) {} $managerPreviewOutput = ob_get_clean();
			$managerPreviewJson = json_decode($managerPreviewOutput, true);
			$managerPreviewStatus = $ajaxStatusCode;
			$checks['csv_excluded_drafts_ajax'] = ($managerPreviewJson['data']['drafts'] ?? null) === 1
				&& ($managerPreviewJson['data']['count'] ?? 0) === 2 && ($managerPreviewJson['data']['warning'] ?? null) === ''
				&& str_contains($managerPreviewJson['data']['excluded'] ?? '', '1 matching draft')
				&& !str_contains($managerPreviewOutput, 'Private CSV sentinel');
			$editorId = wp_insert_user(array('user_login' => 'csv-export-editor-' . wp_generate_password(12, false, false), 'user_pass' => wp_generate_password(24), 'role' => 'editor'));
			$editorId = is_wp_error($editorId) ? 0 : (int) $editorId;
			unset($gpo['user_level']);
			update_option('gigpress_settings', array_diff_key($stored, array('user_level' => true)));
			wp_set_current_user($editorId);
			$editorDefaultAllowed = $editorId > 0 && current_user_can('edit_posts') && !current_user_can('manage_options') && gigpress_csv_user_can_manage();
			$_POST = array('_wpnonce' => wp_create_nonce('gigpress-action'), 'artist_id' => '-1', 'tour_id' => '-1', 'scope' => '-1'); $_REQUEST = $_POST;
			ob_start(); $editorDownload = gigpress_export(); $editorDownloadOutput = ob_get_clean();
			$_POST = array('_ajax_nonce' => wp_create_nonce('gigpress-export-preview'), 'artist_id' => '-1', 'tour_id' => '-1', 'scope' => '-1'); $_REQUEST = $_POST;
			ob_start(); try { gigpress_export_preview(); } catch (Throwable $error) {} $editorPreviewOutput = ob_get_clean();
			$editorPreviewJson = json_decode($editorPreviewOutput, true);
			$editorPreviewStatus = $ajaxStatusCode;
			$priorMethod = $_SERVER['REQUEST_METHOD'] ?? null; $_SERVER['REQUEST_METHOD'] = 'POST';
			$priorFiles = $_FILES ?? array(); $_FILES = array();
			$_POST = array('_wpnonce' => wp_create_nonce('gigpress-action'), 'gpaction' => 'import'); $_REQUEST = $_POST;
			ob_start(); $editorImport = gigpress_csv_import_request(); $editorImportOutput = ob_get_clean();
			if ($priorMethod === null) unset($_SERVER['REQUEST_METHOD']); else $_SERVER['REQUEST_METHOD'] = $priorMethod;
			$_FILES = $priorFiles;
			$editorDownloadPassed = $editorDownload !== false && strpos($editorDownloadOutput, '"Date"') !== false;
			$editorPreviewPassed = ($editorPreviewJson['success'] ?? false) === true && isset($editorPreviewJson['data']['count']) && $editorPreviewStatus === null;
			$editorImportPassed = is_array($editorImport) && strpos($editorImportOutput, 'Import results') !== false
				&& strpos($editorImportOutput, 'not authorized') === false;
			$deniedUser = wp_insert_user(array('user_login' => 'csv-export-denied-' . wp_generate_password(12, false, false), 'user_pass' => wp_generate_password(24), 'role' => 'subscriber'));
			$gpo['user_level'] = $configuredCapability;
			update_option('gigpress_settings', array('user_level' => $configuredCapability) + $stored);
			wp_set_current_user((int) $deniedUser);
			$_POST = array('_wpnonce' => wp_create_nonce('gigpress-action'), 'artist_id' => '-1', 'tour_id' => '-1', 'scope' => '-1'); $_REQUEST = $_POST;
			ob_start(); $deniedDownload = gigpress_export(); $deniedOutput = ob_get_clean();
			$_POST = array('_ajax_nonce' => wp_create_nonce('gigpress-export-preview'), 'artist_id' => '-1', 'tour_id' => '-1', 'scope' => '-1'); $_REQUEST = $_POST;
			ob_start(); try { gigpress_export_preview(); } catch (Throwable $error) {} $deniedPreviewOutput = ob_get_clean();
			$deniedPreviewJson = json_decode($deniedPreviewOutput, true);
			$deniedPreviewStatus = $ajaxStatusCode;
			remove_filter('wp_die_ajax_handler', $ajaxDieHandler);
			remove_filter('wp_doing_ajax', $doingAjaxFilter);
			remove_filter('status_header', $statusHeaderFilter, 10);
			if ($priorAjaxHeader === null) unset($_SERVER['HTTP_X_REQUESTED_WITH']); else $_SERVER['HTTP_X_REQUESTED_WITH'] = $priorAjaxHeader;
			$managerPreviewPassed = ($managerPreviewJson['success'] ?? false) === true && isset($managerPreviewJson['data']['count']) && $managerPreviewStatus === null;
			$deniedExportPassed = !is_wp_error($deniedUser) && !gigpress_csv_user_can_manage() && !gigpress_csv_export_authorized()
				&& $deniedDownload === false && strpos($deniedOutput, 'not authorized') !== false && strpos($deniedOutput, '"Date"') === false;
			$deniedPreviewPassed = ($deniedPreviewJson['success'] ?? true) === false && (int) $deniedPreviewStatus === 403;
			$checks['configured_gigpress_manager_can_download'] = (bool) $managerAllowed;
			$checks['configured_gigpress_manager_can_preview'] = (bool) $managerPreviewPassed;
			$checks['missing_capability_configuration_uses_edit_posts_default'] = (bool) $editorDefaultAllowed;
			$checks['editor_with_missing_capability_setting_can_import_export_and_preview'] = (bool) $editorImportPassed && (bool) $editorDownloadPassed && (bool) $editorPreviewPassed;
			$checks['unconfigured_user_cannot_download'] = (bool) $deniedExportPassed;
			$checks['unconfigured_user_cannot_preview'] = (bool) $deniedPreviewPassed;
			$checks['configured_gigpress_manager_can_preview_and_download_while_denied_user_cannot'] = (bool) $managerAllowed
				&& (bool) $managerPreviewPassed && (bool) $deniedExportPassed && (bool) $deniedPreviewPassed;
			update_option('gigpress_settings', $stored);
			if ($previousLevel === null) unset($gpo['user_level']); else $gpo['user_level'] = $previousLevel;
			wp_set_current_user($admin->ID);
		}
	}
	if ($case === 'export-literals') {
		$fixture = require WP_PLUGIN_DIR . '/gigpress/tests/compat/fixtures/csv/export-literals.php';
		$csv = function_exists('gigpress_csv_export_encode') ? gigpress_csv_export_encode($fixture['rows']) : '';
		$decoded = $csv !== '' ? gigpress_csv_decode($csv) : array();
		$checks['canonical_header_and_literal_round_trip'] = ($decoded['headers'] ?? array()) === gigpress_csv_columns()
			&& count($decoded['records'] ?? array()) === 3
			&& ($decoded['records'][0]['Notes'] ?? null) === $fixture['values']['formula_unicode']
			&& ($decoded['records'][0]['Venue phone'] ?? null) === $fixture['values']['venue_phone']
			&& ($decoded['records'][0]['Ticket phone'] ?? null) === $fixture['values']['ticket_phone'];
		$checks['distinct_optional_time_and_blank_end_date'] = ($decoded['records'][0]['Time'] ?? null) === ''
			&& ($decoded['records'][1]['Time'] ?? null) === '00:00:00'
			&& ($decoded['records'][0]['End date'] ?? null) === '';
		$checks['legacy_status_zero_remains_literal'] = ($decoded['records'][2]['Status'] ?? null) === '0';
		wp_set_current_user($admin->ID); $_POST = array();
		$wpdb->insert(GIGPRESS_ARTISTS, array('artist_name' => 'No Match Artist', 'artist_alpha' => 'No Match Artist'));
		$emptyArtist = (int) $wpdb->insert_id;
		$wpdb->insert(GIGPRESS_TOURS, array('tour_name' => 'No Match Tour', 'tour_status' => 'active'));
		$emptyTour = (int) $wpdb->insert_id;
		$_GET = array('artist_id' => (string) $emptyArtist, 'tour_id' => (string) $emptyTour, 'scope' => 'past', 'export_notice' => 'no_matches');
		ob_start(); gigpress_import_export(); $page = ob_get_clean();
		$importPos = strpos($page, 'gp-csv-import-heading'); $exportPos = strpos($page, 'gp-csv-export-heading');
		$checks['stacked_visible_sections_and_exact_controls'] = $importPos !== false && $exportPos !== false && $importPos < $exportPos
			&& strpos($page, 'Validate and preview CSV') !== false && strpos($page, 'Download CSV') !== false
			&& preg_match('/<input[^>]+name="include_related"[^>]*>/', $page, $checkbox) === 1 && strpos($checkbox[0], 'checked') === false
			&& strpos($page, 'destination site') !== false;
		$checks['native_disclosures_and_bounded_spreadsheet_guidance'] = strpos($page, '<details') !== false && strpos($page, '<summary') !== false
			&& stripos($page, 'Data &gt; From Text/CSV') !== false && strpos($page, 'not universal') !== false;
		$reference = function_exists('gigpress_csv_reference') ? gigpress_csv_reference() : array();
		$referenceColumns = array_map(function ($field) { return $field['column'] ?? null; }, $reference);
		$checks['column_reference_lists_all_formats_and_examples_in_canonical_order'] = $referenceColumns === gigpress_csv_columns() && count($reference) === 23
			&& strpos($page, '<th scope="col">Column</th>') !== false && strpos($page, '<th scope="col">Format</th>') !== false && strpos($page, '<th scope="col">Example</th>') !== false
			&& strpos($page, 'YYYY-MM-DD') !== false && strpos($page, '00:00:00') !== false && strpos($page, 'soldout') !== false
			&& strpos($page, '+43 1 555 0100') !== false && strpos($page, 'CSV quoting preserves commas') !== false;
		$checks['empty_selection_notice_and_artist_retained'] = strpos($page, 'No public shows match these export filters') !== false
			&& preg_match('/<option value="' . $emptyArtist . '"[^>]*selected/', $page) === 1
			&& strpos($page, 'Date scope: Past dates; matching shows: 0. This export omits 0 matching drafts.') !== false;
		$checks['tour_and_scope_retained_with_reset_action'] = preg_match('/<option value="' . $emptyTour . '"[^>]*selected/', $page) === 1
			&& preg_match('/<option value="past"[^>]*selected/', $page) === 1 && strpos($page, 'reset_filters=1') !== false;
		$checks['filter_preview_is_reactive_with_no_js_fallback'] = preg_match('/<form class="gp-csv-export-filters"[^>]*method="get"/', $page) === 1
			&& strpos($page, 'name="page" value="gigpress-import-export"') !== false && strpos($page, 'gp-csv-export-apply') !== false
			&& strpos($page, 'id="gp-export-summary"') !== false && strpos($page, 'aria-live="polite"') !== false
			&& has_action('wp_ajax_gigpress_export_preview', 'gigpress_export_preview') !== false
			&& preg_match('/<form class="gp-csv-download"[^>]*method="post"/', $page) === 1
			&& strpos($page, 'name="artist_id" value="' . $emptyArtist . '"') !== false
			&& strpos($page, 'name="tour_id" value="' . $emptyTour . '"') !== false
			&& strpos($page, 'name="scope" value="past"') !== false && strpos($page, 'Download CSV') !== false
			&& strpos(file_get_contents(WP_PLUGIN_DIR . '/gigpress/scripts/gigpress-admin.js'), 'refreshExportPreview') !== false;
		$checks['status_zero_manual_attention_visible'] = strpos($page, 'Status 0') !== false && strpos($page, 'manual attention') !== false;
		$result = array('counts' => array('imported' => 1, 'duplicate' => 1, 'rejected' => 1, 'failed' => 1, 'skipped' => 1), 'total' => 5,
			'records' => array('imported' => array(array('row' => 1, 'identity' => 'Imported — 2032-05-05 — Hall', 'reason' => 'Saved')),
				'duplicate' => array(array('row' => 2, 'identity' => 'A — 2032-05-06 — Hall', 'reason' => 'Already exists', 'next_step' => 'Review the existing show.')),
				'rejected' => array(array('row' => 3, 'identity' => 'B — 2032-05-07 — Club', 'field' => 'Date', 'reason' => 'Invalid date', 'next_step' => 'Use YYYY-MM-DD.')),
				'failed' => array(array('row' => 4, 'identity' => 'C — 2032-05-08 — Room', 'reason' => 'Database unavailable', 'next_step' => 'Retry after checking the database.')),
				'skipped' => array(array('row' => 5, 'identity' => 'D — 2032-05-09 — Hall', 'reason' => 'Matching show already exists', 'next_step' => 'Correct source CSV and retry.'))));
		$rendered = function_exists('gigpress_csv_render_import_result') ? gigpress_csv_render_import_result($result) : '';
		$checks['result_counts_distinguish_skipped_and_duplicate'] = strpos($rendered, '1 imported') !== false && strpos($rendered, '1 duplicates') !== false
			&& strpos($rendered, '1 rejected') !== false && strpos($rendered, '1 failed') !== false && strpos($rendered, '1 skipped') !== false;
		$checks['row_details_and_recovery_actions'] = strpos($rendered, 'Row 3') !== false && strpos($rendered, 'Date') !== false
			&& strpos($rendered, 'gigpress-shows') !== false && strpos($rendered, 'gp-import-file') !== false && strpos($rendered, 'not overwritten') !== false;
	}
	$failed = !$checks['selected_case'] || !$checks || in_array(false, $checks, true);
	return array('case' => $case, 'status' => $failed ? 'FAIL' : 'PASS', 'checks' => $checks,
		'assertion_count' => count($checks), 'warning_count' => 0, 'fatal_count' => 0, 'plugin_error_count' => 0);
}
