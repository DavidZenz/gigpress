<?php
function gigpress_hardening_admin_usability() {
	global $wpdb, $gpo;
	require_once WP_PLUGIN_DIR . '/gigpress/admin/handlers.php';
	$checks = array(); $original = $gpo; $settings = get_option('gigpress_settings'); $user = get_current_user_id();
	$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
	try {
		$gpo = array_replace($settings, array('user_level' => 'edit_posts')); update_option('gigpress_settings', $gpo);
		$ids = array();
		foreach (array('First', 'Second', 'Third') as $index => $name) {
			$wpdb->insert(GIGPRESS_ARTISTS, array('artist_name' => 'Keyboard ' . $name, 'artist_alpha' => 'keyboard ' . $name, 'artist_order' => 10001 + $index));
			$ids[] = (int) $wpdb->insert_id;
		}
		$readOrder = function () use ($wpdb) { return array_map('intval', $wpdb->get_col('SELECT artist_id FROM ' . GIGPRESS_ARTISTS . ' ORDER BY artist_order, artist_alpha')); };
		$before = $readOrder(); $index = array_search($ids[1], $before, true); $expected = $before;
		list($expected[$index - 1], $expected[$index]) = array($expected[$index], $expected[$index - 1]);
		$_SERVER['REQUEST_METHOD'] = 'POST';
		$_POST = array('artist_id' => (string) $ids[1], 'direction' => 'up', '_ajax_nonce' => wp_create_nonce('gigpress-reorder-artists'));
		$result = gigpress_move_artist_rows();
		$checks['native_keyboard_move_persists_exact_order'] = !is_wp_error($result) && $readOrder() === $expected;
		$_POST['direction'] = 'down';
		$checks['reverse_move_restores_exact_order'] = !is_wp_error(gigpress_move_artist_rows()) && $readOrder() === $before;
		$_POST['direction'] = 'up'; $_POST['_ajax_nonce'] = 'invalid';
		$checks['native_move_nonce_denial_has_no_writes'] = is_wp_error(gigpress_move_artist_rows()) && $readOrder() === $before;
		$_POST['_ajax_nonce'] = wp_create_nonce('gigpress-reorder-artists'); $_SERVER['REQUEST_METHOD'] = 'GET';
		$checks['native_move_get_denial_has_no_writes'] = is_wp_error(gigpress_move_artist_rows()) && $readOrder() === $before;
		$_SERVER['REQUEST_METHOD'] = 'POST';
		$subscriber = wp_insert_user(array('user_login' => 'keyboard-denied-' . wp_generate_password(10, false, false), 'user_pass' => wp_generate_password(), 'role' => 'subscriber'));
		wp_set_current_user($subscriber); $_POST['_ajax_nonce'] = wp_create_nonce('gigpress-reorder-artists');
		$checks['native_move_capability_denial_has_no_writes'] = is_wp_error(gigpress_move_artist_rows()) && $readOrder() === $before;
		wp_set_current_user($user); $_POST['_ajax_nonce'] = wp_create_nonce('gigpress-reorder-artists');
		$_POST['artist_id'] = (string) $before[0];
		$checks['native_move_boundary_denial_has_no_writes'] = is_wp_error(gigpress_move_artist_rows()) && $readOrder() === $before;
		$_POST = array(); $_GET = array(); $_SERVER['REQUEST_METHOD'] = 'GET';
		ob_start(); gigpress_artists(); $html = ob_get_clean(); $xpath = gigpress_hardening_dom($html);
		$checks['every_artist_has_native_reorder_buttons_with_names'] = $xpath->query('//form[contains(@class,"gp-artist-move")]')->length === count($before)
			&& $xpath->query('//form[contains(@class,"gp-artist-move")]/button[@aria-label and @name="direction"]')->length === count($before) * 2;
		$checks['reorder_feedback_is_a_live_status'] = $xpath->query('//div[@id="artist-sort-update" and @role="status" and @aria-live="polite"]')->length === 1;
		$checks['native_reorder_uses_guarded_post_route'] = $xpath->query('//form[contains(@class,"gp-artist-move") and @method="post"]/input[@name="action" and @value="gigpress_move_artist"]')->length === count($before);
		$checks['native_reorder_does_not_add_duplicate_nonce_ids'] = $xpath->query('//*[@id="_ajax_nonce"]')->length === 0;
		gigpress_hardening_seed();
		ob_start(); gigpress_admin_shows(); $html = ob_get_clean(); $xpath = gigpress_hardening_dom($html);
		$fields = true;
		foreach (array('artist', 'tour', 'venue') as $field) $fields = $fields && $xpath->query('//fieldset[legend]/label[@for="gp-list-' . $field . '-search"]/following-sibling::input[@id="gp-list-' . $field . '-search"]')->length === 1;
		foreach (array('sort', 'limit') as $field) $fields = $fields && $xpath->query('//div[contains(@class,"gp-filter-field")]/label[@for="gp-list-' . $field . '"]/following-sibling::select[@id="gp-list-' . $field . '"]')->length === 1;
		foreach (array('gp-list-search', 'gp_from', 'gp_through', 'gp-status-active', 'gp-status-cancelled', 'gp-status-soldout') as $id) {
			$fields = $fields && $xpath->query('//label[@for="' . $id . '"]')->length === 1 && $xpath->query('//input[@id="' . $id . '"]')->length === 1;
		}
		$checks['filters_keep_each_label_and_control_together'] = $fields;
		$checks['selection_count_has_status_role'] = $xpath->query('//*[@id="gp-selected-count" and @role="status"]')->length === 1;
		$checks['inclusive_date_range_help'] = $xpath->query('//input[@type="date" and @aria-describedby="gp-date-help"]')->length === 2
			&& $xpath->query('//*[@id="gp-date-help"]')->length === 1;
		$checks['mobile_rows_have_explicit_table_semantics_and_visible_labels'] = $xpath->query('//table[contains(@class,"gp-shows-list") and @role="table"]')->length === 1 && $xpath->query('//tr[contains(@class,"gp-show-row") and @role="row"]/td[@role="cell"]/span[contains(@class,"gp-mobile-label")]')->length > 0;
	} finally { wp_set_current_user($user); update_option('gigpress_settings', $settings); $gpo = $original; $_GET = $_POST = $_REQUEST = array(); $_SERVER['REQUEST_METHOD'] = $method; }
	return array('checks' => $checks);
}
