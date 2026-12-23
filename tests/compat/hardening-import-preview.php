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
		return gigpress_csv_confirm_preview();
	};
	try {
		$before = $snapshot(); $_SERVER['REQUEST_METHOD'] = 'POST';
		$invalid = array_replace($base, array('Date' => '2032-02-31'));
		$conflict = array_replace($base, array('Date' => '2032-05-07', 'Address' => 'Different address'));
		$review = gigpress_csv_create_preview(array($base, $base, $invalid, $conflict), false);
		$checks['mixed_review_is_read_only_and_classifies_each_row'] = $snapshot() === $before && array_column($review['items'], 'group') === array('ready', 'duplicate', 'rejected', 'conflict') && $review['accepted_count'] === 1;
		$html = gigpress_csv_render_preview($review);
		$checks['review_escapes_identity_and_explains_skipped_rows'] = strpos($html, '<script>unsafe</script>') === false && strpos($html, '&lt;script&gt;') !== false && strpos($html, 'Row 4') !== false && strpos($html, 'Import 1 ready row') !== false;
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
		$result = $confirm($review); $after = $snapshot();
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
		$submitMapping = function ($step, $action, $extra = array()) {
			$_POST = array('gpaction' => $action, 'review_token' => $step['token'], '_wpnonce' => wp_create_nonce('gigpress-csv-confirm')) + $extra;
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
		$checks['mapped_confirmation_consumes_source'] = get_user_meta($user, $key, true) === '';
		$start = gigpress_csv_start_mapping($source, false);
		$expired = array_replace(get_user_meta($user, $key, true), array('expires' => time() - 1));
		update_user_meta($user, $key, wp_slash($expired));
		$late = $submitMapping($start, 'import-map', $options);
		$checks['mapping_expiry_discards_source'] = !empty($late['file_error']) && get_user_meta($user, $key, true) === '';
		$template = gigpress_csv_export_encode(array());
		$checks['template_available_without_matching_shows'] = str_getcsv(trim($template), ',', '"', '') === gigpress_csv_columns() && substr_count($template, "\r\n") === 1;
	} finally {
		wp_set_current_user($user);
		foreach (array($key, $legacyKey, $otherKey) as $metaKey) delete_user_meta($user, $metaKey);
		$_POST = $_GET = $_REQUEST = array(); $_SERVER['REQUEST_METHOD'] = $method;
	}
	return array('checks' => $checks);
}
