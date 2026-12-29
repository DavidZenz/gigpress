<?php
function gigpress_hardening_import_preview() {
	global $wpdb, $gpo;
	require_once WP_PLUGIN_DIR . '/gigpress/admin/handlers.php';
	$fixture = require __DIR__ . '/fixtures/csv/import-records.php';
	$base = array_replace($fixture['base'], array('Artist' => 'Preview <script>unsafe</script>', 'Venue' => 'Preview Hall', 'Time' => '19:30:11', 'Notes' => 'Literal \\ in notes'));
	$checks = array(); $user = get_current_user_id(); $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
	$key = gigpress_csv_preview_key();
	$legacyKey = GIGPRESS_CSV_LEGACY_PREVIEW_KEY;
	$otherBlog = get_current_blog_id() + 1;
	$otherKey = $legacyKey . '_' . $otherBlog;
	$snapshot = function () use ($wpdb) { $rows = array(); foreach (array(GIGPRESS_SHOWS, GIGPRESS_ARTISTS, GIGPRESS_VENUES, GIGPRESS_TOURS) as $table) $rows[$table] = $wpdb->get_results("SELECT * FROM {$table}", ARRAY_A); return $rows; };
	$confirm = function ($review, $action = 'import-confirm', $nonce = null) {
		$_POST = array('gpaction' => $action, 'review_token' => $review['token'], '_wpnonce' => $nonce ?? wp_create_nonce('gigpress-csv-confirm'));
		$_POST += array('selection_page' => '1', 'selection_end' => '1', 'selected' => array('2'));
		return gigpress_csv_confirm_preview();
	};
	try {
		$before = $snapshot(); $_SERVER['REQUEST_METHOD'] = 'POST';
		$invalid = array_replace($base, array('Date' => '2032-02-31'));
		$conflict = array_replace($base, array('Date' => '2032-05-07', 'Address' => 'Different address'));
		$review = gigpress_csv_create_preview(array($base, $base, $invalid, $conflict), false, 'published');
		$checks['mixed_review_is_read_only_and_classifies_each_row'] = $snapshot() === $before && array_column($review['items'], 'group') === array('ready', 'duplicate', 'rejected', 'conflict') && $review['accepted_count'] === 1;
		$html = gigpress_csv_render_preview($review);
		$checks['review_escapes_identity_and_explains_skipped_rows'] = strpos($html, '<script>unsafe</script>') === false && strpos($html, '&lt;script&gt;') !== false && strpos($html, 'Row 4') !== false && strpos($html, 'Import and publish selected rows') !== false;
		$confirm($review, 'import-confirm', 'bad');
		$checks['invalid_confirmation_nonce_writes_nothing_and_retains_review'] = $snapshot() === $before && is_array(get_user_meta($user, $key, true));
		$_SERVER['REQUEST_METHOD'] = 'GET'; $confirm($review);
		$checks['get_confirmation_writes_nothing'] = $snapshot() === $before;
		$_SERVER['REQUEST_METHOD'] = 'POST';
		$other = wp_insert_user(array('user_login' => 'preview-other-' . wp_generate_password(8, false, false), 'user_pass' => wp_generate_password(), 'role' => 'administrator'));
		wp_set_current_user($other); $confirm($review);
		$checks['another_user_cannot_claim_review'] = $snapshot() === $before;
		wp_set_current_user($user);
		$forged = $review; $forged['token'] = str_repeat('a', 48); $confirm($forged);
		$checks['modified_token_writes_nothing'] = $snapshot() === $before;
		require_once __DIR__ . '/publication-permissions.php';
		$pending = get_user_meta($user, $key, true);
		$denied = gigpress_test_without_publish(static fn() => $confirm($review));
		$checks['publication_import_rechecks_access'] = !empty($denied['file_error']) && $snapshot() === $before && get_user_meta($user, $key, true) === $pending;
		$prepared = gigpress_csv_validate_record($base, 2, false);
		$denied = gigpress_test_without_publish(static fn() => gigpress_csv_persist_record($prepared, false, 'published'));
		$checks['publication_direct_import_blocked'] = $denied['group'] === 'failed' && $snapshot() === $before;
		$result = $confirm($review); $after = $snapshot();
		$checks['publication_import_public'] = $wpdb->get_var('SELECT show_publication FROM ' . GIGPRESS_SHOWS . ' ORDER BY show_id DESC LIMIT 1') === 'published';
		$checks['confirmation_imports_only_ready_row_with_exact_seconds'] = $result['counts']['imported'] === 1 && (int) $wpdb->get_var($wpdb->prepare('SELECT COUNT(*) FROM ' . GIGPRESS_SHOWS . ' WHERE show_time = %s AND show_id = %d', '19:30:11', $result['records']['imported'][0]['show_id'])) === 1;
		$checks['confirmation_preserves_literal_backslashes'] = $wpdb->get_var($wpdb->prepare('SELECT show_notes FROM ' . GIGPRESS_SHOWS . ' WHERE show_id = %d', $result['records']['imported'][0]['show_id'])) === $base['Notes'];
		$replay = $confirm($review);
		$checks['confirmation_is_single_use'] = $snapshot() === $after && !empty($replay['file_error']);
		$duplicate = gigpress_csv_create_preview(array($base), false);
		$checks['existing_duplicate_has_no_commit_token'] = $duplicate['token'] === '' && $duplicate['items'][0]['group'] === 'duplicate';
		$base['Date'] = '2032-06-01'; $review = gigpress_csv_create_preview(array($base), false); $confirm($review, 'import-cancel');
		$checks['cancel_consumes_review_without_show_writes'] = $snapshot() === $after && get_user_meta($user, $key, true) === '';
		$review = gigpress_csv_create_preview(array($base), false); $stored = get_user_meta($user, $key, true); $stored['expires'] = time() - 1; update_user_meta($user, $key, wp_slash($stored)); $confirm($review);
		$checks['expired_review_cannot_commit'] = $snapshot() === $after && get_user_meta($user, $key, true) === '';
		$review = gigpress_csv_create_preview(array($base), false); $stored = get_user_meta($user, $key, true); $stored['timezone'] = 'Different'; update_user_meta($user, $key, wp_slash($stored)); $confirm($review);
		$checks['changed_timezone_requires_new_review'] = $snapshot() === $after;
		$review = gigpress_csv_create_preview(array($base), false);
		$stored = get_user_meta($user, $key, true);
		delete_user_meta($user, $key);
		add_user_meta($user, $legacyKey, wp_slash($stored));
		$confirm($review, 'import-cancel');
		$checks['same_site_legacy_review_can_still_be_consumed'] = get_user_meta($user, $legacyKey, true) === '';
		$foreign = array_replace($stored, array('blog' => $otherBlog, 'expires' => time() - 1));
		add_user_meta($user, $otherKey, wp_slash($foreign));
		add_user_meta($user, $legacyKey, wp_slash($foreign));
		gigpress_csv_create_preview(array($base), false);
		$checks['new_preview_keeps_same_users_other_site_reviews'] = is_array(get_user_meta($user, $key, true))
			&& get_user_meta($user, $otherKey, true) === $foreign && get_user_meta($user, $legacyKey, true) === $foreign;
		$expired = array_replace(get_user_meta($user, $key, true), array('expires' => time() - 1));
		update_user_meta($user, $key, wp_slash($expired));
		gigpress_csv_expire_preview($user);
		$checks['expiry_only_removes_reviews_from_current_site'] = get_user_meta($user, $key, true) === ''
			&& get_user_meta($user, $otherKey, true) === $foreign && get_user_meta($user, $legacyKey, true) === $foreign;
		add_user_meta($user, $key, wp_slash($stored));
		add_user_meta($other, $legacyKey, wp_slash(array_replace($stored, array('user' => $other))));
		$checks['uninstall_cleanup_only_removes_reviews_from_current_site'] = gigpress_csv_purge_previews()
			&& get_user_meta($user, $key, true) === '' && get_user_meta($other, $legacyKey, true) === ''
			&& get_user_meta($user, $otherKey, true) === $foreign && get_user_meta($user, $legacyKey, true) === $foreign
			&& wp_next_scheduled('gigpress_csv_expire_preview', array($user)) === false;
		$review = gigpress_csv_create_preview(array($base), false);
		$wpdb->update(GIGPRESS_VENUES, array('venue_address' => 'Changed after preview'), array('venue_name' => 'Preview Hall'));
		$changed = $snapshot(); $result = $confirm($review);
		$checks['commit_rechecks_current_venue_conflicts_without_writes'] = $result['counts']['conflict'] === 1 && $snapshot() === $changed;
		$lateIssues = gigpress_csv_report_for_user($result['report_token']);
		$checks['report_adds_conflicts_discovered_at_commit'] = $lateIssues[2][1] === 'Conflict' && $lateIssues[2][2] === 'Address'
			&& $result['records']['conflict'][0]['differences']['Address'] === array('Changed after preview', '');
		$submitMapping = function ($step, $action, $extra = array()) {
			$_POST = array('gpaction' => $action, 'review_token' => $step['token'], '_wpnonce' => wp_create_nonce('gigpress-csv-confirm')) + $extra;
			if ($action === 'import-confirm') $_POST += array('selection_page' => '1', 'selection_end' => '1', 'selected' => array('2'));
			return gigpress_csv_confirm_preview();
		};
		$post = wp_insert_post(array('post_title' => 'CSV association', 'post_status' => 'publish'));
		$source = "Date,Band,Town,Venue,Country,Related ID,Time,Notes\n04/05/2036,Promoter's Band,Graz,Studio,AT,$post,00:00,literal \\ value";
		$options = array('date_format' => 'DD/MM/YYYY', 'mapping' => array('Date', 'Artist', 'City', 'Venue', 'Country', 'Related ID', 'Time', 'Notes'));
		$start = gigpress_csv_start_mapping($source, true);
		$early = $confirm($start);
		$checks['mapping_cannot_be_confirmed'] = !empty($early['file_error']) && $snapshot() === $changed;
		wp_set_current_user($other);
		$refused = $submitMapping($start, 'import-map', $options);
		wp_set_current_user($user);
		$checks['mapping_requires_same_user'] = !empty($refused['file_error']) && $snapshot() === $changed;
		$mapped = $submitMapping($start, 'import-map', $options);
		$blocked = $confirm($mapped);
		$checks['ambiguous_date_requires_explicit_confirmation'] = !empty($blocked['errors']) && $snapshot() === $changed;
		$back = $submitMapping($mapped, 'import-back');
		$stale = $submitMapping($mapped, 'import-confirm', array('confirm_dates' => 'y'));
		$checks['back_invalidates_previous_token'] = !empty($stale['file_error']) && $back['custom']['map'] === $options['mapping'] && $snapshot() === $changed;
		$mapped = $submitMapping($back, 'import-map', $options);
		$done = $submitMapping($mapped, 'import-confirm', array('confirm_dates' => 'y'));
		$id = $done['records']['imported'][0]['show_id'] ?? 0;
		$row = $wpdb->get_row($wpdb->prepare('SELECT * FROM ' . GIGPRESS_SHOWS . ' WHERE show_id = %d', $id));
		$checks['mapped_date_midnight_text_and_related_post'] = $post > 0 && $row && (int) $row->show_related === $post
			&& $row->show_date === '2036-05-04' && $row->show_time === '00:00:00' && $row->show_notes === 'literal \\ value';
		$checks['csv_mapped_draft_intent'] = $row && $row->show_publication === 'draft'
			&& array_column(array($start, $mapped, $back, $done), 'publication') === array_fill(0, 4, 'draft');
		$checks['mapped_confirmation_consumes_source'] = get_user_meta($user, $key, true) === '';
		$start = gigpress_csv_start_mapping($source, false);
		$expired = array_replace(get_user_meta($user, $key, true), array('expires' => time() - 1));
		update_user_meta($user, $key, wp_slash($expired));
		$late = $submitMapping($start, 'import-map', $options);
		$checks['mapping_expiry_discards_source'] = !empty($late['file_error']) && get_user_meta($user, $key, true) === '';
		$beforeProfiles = $snapshot();
		$start = gigpress_csv_start_mapping($source, false, 'published');
		$saved = $submitMapping($start, 'profile-save', $options + array('profile_name' => 'Promoter'));
		$profileId = $saved['custom']['profile'];
		$profiles = gigpress_csv_profiles();
		$checks['profile_stores_only_preferences'] = array_keys($profiles[$profileId]) === array('name','layout','map','separator','format')
			&& strpos(serialize($profiles), 'Studio') === false && !isset($profiles[$profileId]['include_related']);
		$submitMapping($saved, 'import-cancel');
		wp_set_current_user($other);
		$checks['profiles_private_to_owner'] = !gigpress_csv_profiles();
		wp_set_current_user($user);
		$second = gigpress_csv_start_mapping(str_replace('Graz', 'Vienna', $source), false);
		$applied = $submitMapping($second, 'profile-apply', array('profile_id' => $profileId));
		$checks['csv_profile_no_elevation'] = ($saved['publication'] ?? '') === 'published' && ($applied['publication'] ?? '') === 'draft'
			&& !isset($profiles[$profileId]['publication']);
		$checks['profile_reused_with_new_show'] = $applied['custom']['map'] === $options['mapping']
			&& $applied['custom']['format'] === 'DD/MM/YYYY' && empty($applied['custom']['changed']);
		$submitMapping($applied, 'import-cancel');
		$reordered = gigpress_csv_start_mapping(str_replace('Band,Town', 'Town,Band', $source), false);
		$repair = $submitMapping($reordered, 'profile-apply', array('profile_id' => $profileId));
		$blocked = $submitMapping($repair, 'import-map', $options);
		$checks['layout_change_requires_manual_review'] = !empty($repair['custom']['changed'])
			&& $repair['custom']['format'] === '' && $repair['custom']['map'][1] === 'City' && !empty($blocked['errors']);
		$updated = $submitMapping($repair, 'profile-update', array('mapping' => $repair['custom']['map'],
			'date_format' => 'DD/MM/YYYY', 'confirm_layout' => 'y'));
		$checks['profile_explicit_update'] = empty($updated['custom']['changed']) && gigpress_csv_profiles()[$profileId]['map'][1] === 'City';
		$submitMapping($updated, 'import-cancel');
		$_POST = array('gpaction' => 'profile-rename', 'profile_id' => $profileId, 'profile_name' => 'Renamed',
			'_wpnonce' => wp_create_nonce('gigpress-csv-profile-' . $profileId));
		gigpress_csv_profile_manage();
		$_POST['gpaction'] = 'profile-delete';
		$blocked = gigpress_csv_profile_manage();
		$checks['rename_and_delete_confirmation'] = !empty($blocked['error']) && gigpress_csv_profiles()[$profileId]['name'] === 'Renamed';
		$_POST['confirm_delete'] = 'y';
		gigpress_csv_profile_manage();
		$checks['profile_removal_leaves_shows_intact'] = !gigpress_csv_profiles() && $snapshot() === $beforeProfiles;
		// Native multi-page selection, with a stale page and incomplete form submissions.
		$series = array();
		for ($i = 1; $i <= 27; $i++) {
			$series[] = array_replace($fixture['base'], array('Venue' => 'Select Hall', 'Artist' => 'Select Band',
				'Date' => sprintf('2039-03-%02d', $i)));
		}
		$series[] = $series[0];
		$series[] = array_replace($series[0], array('Address' => 'Other address'));
		$series[] = $invalid;
		$pick = gigpress_csv_create_preview($series, false);
		$checks['issue_labels_and_prior_values'] = gigpress_csv_outcome_label($pick['items'][27]) === 'Duplicate in file'
			&& strpos($pick['items'][27]['reason'], 'Row 2') !== false
			&& $pick['items'][28]['differences']['Address'] === array('', 'Other address')
			&& $pick['items'][28]['earlier_row'] === 2 && gigpress_csv_outcome_label($pick['items'][29]) === 'Invalid';
		$one = array('selection_page' => '1', 'selection_end' => '1', 'selected' => array('3'));
		$two = array('selection_page' => '2', 'selection_end' => '1', 'selected' => array('27'));
		$bad = $submitMapping($pick, 'import-confirm', array('selection_end' => ''));
		$wrong = $submitMapping($pick, 'import-confirm', $two);
		$checks['truncated_or_wrong_page_does_not_import'] = !empty($bad['file_error']) && !empty($wrong['file_error']) && $snapshot() === $beforeProfiles;
		$next = $submitMapping($pick, 'import-next', $one);
		$stale = $submitMapping($pick, 'import-confirm', $one);
		$invalidChoice = $submitMapping($next, 'import-confirm', array('selected' => array('29')) + $two);
		$checks['old_page_and_ineligible_row_refused'] = !empty($stale['file_error']) && !empty($invalidChoice['file_error'])
			&& $snapshot() === $beforeProfiles;
		$previous = $submitMapping($next, 'import-previous', $two);
		$checks['native_selection_persists_across_pages'] = $previous['page'] === 1 && count($previous['omitted']) === 25
			&& !isset($previous['omitted'][3]) && !isset($previous['omitted'][27]);
		$diagnostics = gigpress_csv_report_for_user($previous['token']);
		$checks['report_scoped_to_problem_rows'] = array_keys($diagnostics) === array(29,30,31)
			&& $diagnostics[30][2] === 'Address' && $diagnostics[31][2] === 'Date'
			&& !str_contains(serialize($diagnostics), 'Other address') && !str_contains(serialize($diagnostics), 'Select Band');
		$chosen = $submitMapping($previous, 'import-confirm', $one);
		$checks['csv_paged_draft_intent'] = array_column(array($pick, $next, $previous, $chosen), 'publication') === array_fill(0, 4, 'draft')
			&& $chosen['counts']['imported'] === 2 && (int) $wpdb->get_var("SELECT COUNT(*) FROM " . GIGPRESS_SHOWS
				. " WHERE show_date BETWEEN '2039-03-01' AND '2039-03-27' AND show_publication = 'draft'") === 2;
		$reportToken = $chosen['report_token'];
		$checks['post_import_report_replaces_consumed_token'] = !gigpress_csv_report_for_user($previous['token'])
			&& gigpress_csv_report_for_user($reportToken) === $diagnostics;
		wp_set_current_user($other);
		$checks['report_owner_only'] = !gigpress_csv_report_for_user($reportToken);
		wp_set_current_user($user);
		$reportKey = gigpress_csv_report_key();
		$savedReports = get_user_meta($user, $reportKey);
		$report = end($savedReports);
		delete_user_meta($user, $reportKey, wp_slash($report));
		$foreignReport = array_replace($report, array('blog' => $otherBlog));
		add_user_meta($user, $reportKey, wp_slash($foreignReport));
		$checks['report_site_only'] = !gigpress_csv_report_for_user($reportToken);
		delete_user_meta($user, $reportKey, wp_slash($foreignReport));
		$expiredReport = array_replace($report, array('expires' => time() - 1));
		add_user_meta($user, $reportKey, wp_slash($expiredReport));
		$checks['report_unavailable_at_expiry'] = !gigpress_csv_report_for_user($reportToken);
		gigpress_csv_expire_preview($user);
		$checks['report_expiration_removes_metadata'] = !in_array($expiredReport, get_user_meta($user, $reportKey), true);
		$checks['only_selected_native_rows_imported'] = array_column($chosen['records']['imported'], 'row') === array(3,27)
			&& count($snapshot()[GIGPRESS_SHOWS]) === count($beforeProfiles[GIGPRESS_SHOWS]) + 2;
		$exists = gigpress_csv_create_preview(array($series[1]), false);
		$checks['existing_show_label_and_link'] = gigpress_csv_outcome_label($exists['items'][0]) === 'Already exists'
			&& str_contains(gigpress_csv_render_preview($exists), 'view_show_id=');
		$old = gigpress_csv_create_preview(array($series[2]), false);
		$oldData = get_user_meta($user, $key, true);
		unset($oldData['publication'], $oldData['omitted'], $oldData['issues'], $oldData['page']);
		update_user_meta($user, $key, wp_slash($oldData));
		$_POST = array('gpaction' => 'import-confirm', 'review_token' => $old['token'], '_wpnonce' => wp_create_nonce('gigpress-csv-confirm'));
		$legacyResult = gigpress_csv_confirm_preview();
		$checks['legacy_pending_review_confirms_without_new_fields'] = $legacyResult['counts']['imported'] === 1
			&& ($legacyResult['publication'] ?? '') === 'draft';
		$private = array('Artist' => 'Draft CSV group', 'Tour' => 'Unannounced leg', 'Venue' => 'Private CSV hall',
			'Date' => '2037-01-03', 'Time' => '09:30:27', 'Show timezone' => 'Asia/Kathmandu') + $fixture['base'];
		$preview = gigpress_csv_create_preview(array($private), false);
		$pending = get_user_meta($user, $key, true);
		$before = $snapshot();
		$checks['csv_private_default'] = ($pending['publication'] ?? '') === 'draft' && ($preview['publication'] ?? '') === 'draft'
			&& str_contains(gigpress_csv_render_preview($preview), 'Import selected rows as drafts');
		$_POST = array('gpaction' => 'import-confirm', 'review_token' => $preview['token'], '_wpnonce' => wp_create_nonce('gigpress-csv-confirm'),
			'selection_page' => '1', 'selection_end' => '1', 'selected' => array('2'), 'import_publication' => 'published');
		$refused = gigpress_csv_confirm_preview();
		$checks['csv_private_mode_locked'] = !empty($refused['file_error']) && $snapshot() === $before && get_user_meta($user, $key, true) === $pending;
		$done = gigpress_test_without_publish(static fn() => $confirm($preview));
		$record = $done['records']['imported'][0] ?? array();
		$stored = $wpdb->get_row($wpdb->prepare('SELECT * FROM ' . GIGPRESS_SHOWS . ' WHERE show_id=%d', $record['show_id'] ?? 0), ARRAY_A);
		$checks['csv_private_manager'] = ($done['publication'] ?? '') === 'draft' && ($stored['show_publication'] ?? '') === 'draft'
			&& $stored['show_time'] === '09:30:27' && $stored['show_timezone'] === 'Asia/Kathmandu';
		$checks['csv_private_names_staged'] = $record && !gigpress_selection_names(array('artist' => array($record['artist_id'])))
			&& !gigpress_selection_names(array('venue' => array($record['venue_id']))) && !gigpress_selection_names(array('tour' => array($record['tour_id'])));
		$after = $snapshot();
		$again = $confirm($preview);
		$duplicate = gigpress_csv_create_preview(array($private), false, 'published');
		$checks['csv_private_replay'] = !empty($again['file_error']) && ($duplicate['items'][0]['group'] ?? '') === 'duplicate' && $snapshot() === $after;
		$checks['csv_private_no_elevation'] = gigpress_test_without_publish(static function () use ($private) {
			$denied = gigpress_csv_create_preview(array($private), false, 'published');
			return !empty($denied['file_error']);
		});
		$template = gigpress_csv_export_encode(array());
		$checks['template_available_without_matching_shows'] = str_getcsv(trim($template), ',', '"', '') === gigpress_csv_columns() && substr_count($template, "\r\n") === 1;
	} finally {
		wp_set_current_user($user);
		foreach (array($key, $legacyKey, $otherKey, gigpress_csv_profiles_key(), gigpress_csv_report_key()) as $metaKey) delete_user_meta($user, $metaKey);
		$_POST = $_GET = $_REQUEST = array(); $_SERVER['REQUEST_METHOD'] = $method;
	}
	return array('checks' => $checks);
}
