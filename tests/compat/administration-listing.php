<?php
/** Native builder and access checks on an isolated WordPress site. */
function gigpress_administration_listing_checks(): array {
	$checks = array();
	$old = array($_SERVER['REQUEST_METHOD'], $_POST, get_current_user_id());
	$original = get_option('gigpress_settings');
	$editor = wp_insert_user(array('user_login' => 'listing-editor', 'user_pass' => wp_generate_password(), 'role' => 'editor'));
	if (is_wp_error($editor)) return array('builder_editor_fixture' => false);
	try {
		wp_set_current_user($editor);
		$_SERVER['REQUEST_METHOD'] = 'POST';
		$base = array('gp_listing_nonce' => wp_create_nonce('gigpress-listing-preview'), 'gp_listing_complete' => 'yes');
		$form = $base + array('gp_listing' => gigpress_listing_defaults());
		$checks['builder_editor_access'] = gigpress_listing_allowed() && !current_user_can('manage_options')
			&& (gigpress_listing_request($form)['shortcode'] ?? '') === '[gigpress_shows]';
		$checks['builder_preview_rejects_bad_nonce'] = is_wp_error(gigpress_listing_request(array('gp_listing_nonce' => 'bad') + $form));
		$checks['builder_preview_rejects_partial_form'] = is_wp_error(gigpress_listing_request($base))
			&& is_wp_error(gigpress_listing_request(array('gp_listing' => array('scope' => 'today')) + $base))
			&& is_wp_error(gigpress_listing_request(array('gp_listing_complete' => '') + $form));
		$render = static function ($options) use ($form) {
			$_POST = $form;
			$_POST['gp_listing'] = $options + $form['gp_listing'];
			ob_start();
			gigpress_listing_builder();
			return gigpress_administration_settings_dom(ob_get_clean());
		};
		$page = $render(array('scope' => 'past', 'show_menu' => 'monthly', 'limit' => '3'));
		$checks['builder_native_shortcode'] = $page->query('//textarea[@id="gp-listing-shortcode" and @readonly]')->item(0)->textContent
			=== '[gigpress_shows scope="past" show_menu="monthly" limit="3"]'
			&& $page->query('//select[@id="gp-listing-scope"]/option[@selected and @value="past"]')->length === 1;
		$checks['builder_native_labels'] = $page->query('//fieldset[contains(@class,"gp-listing-filter")]/legend')->length === 3
			&& $page->query('//select[not(@id=//label/@for)]')->length === 0;
		$visitor = $render(array('visitor_filters' => ['venue', 'artist'], 'filter_id' => 'club-2'));
		$checks['builder_visitor_form'] = $visitor->query('//textarea[@id="gp-listing-shortcode"]')->item(0)->textContent
			=== '[gigpress_shows visitor_filters="artist,venue" filter_id="club-2"]'
			&& $visitor->query('//fieldset[@class="gp-listing-visitors"]//input[@checked]')->length === 2
			&& $visitor->query('//input[@id="gp-listing-filter_id" and @value="club-2"]')->length === 1;
		$missing = $render(array('tour' => [99999999]));
		$checks['builder_native_retains_missing'] = $missing->query('//*[@id="gp-listing-tour"]//input[@value="99999999" and @checked]')->length === 1
			&& $missing->query('//*[@id="gp-listing-output" and @hidden]//textarea[not(text())]')->length === 1;
		$excess = $render(array('artist' => range(1, 26)));
		$checks['builder_native_retains_excess'] = $excess->query('//*[@id="gp-listing-artist"]//input[@checked]')->length === 26
			&& $excess->query('//*[@id="gp-listing-output" and @hidden]')->length === 1;
		$checks['builder_preview_read_only'] = get_option('gigpress_settings') === $original;
		$checks += gigpress_listing_preset_checks($form, $old[2]);
		$_SERVER['REQUEST_METHOD'] = 'GET';
		$checks['builder_preview_post_only'] = is_wp_error(gigpress_listing_request($form));
		$_SERVER['REQUEST_METHOD'] = 'POST';
		$restrict = static fn($options) => array('user_level' => 'activate_plugins') + $options;
		add_filter('option_gigpress_settings', $restrict);
		try {
			$checks['builder_rechecks_permission'] = !gigpress_listing_allowed() && is_wp_error(gigpress_listing_request($form));
			$denied = gigpress_listing_preset_action(array('gp_listing_preset_action' => 'save', 'gp_listing_name' => 'Restricted',
				'gp_listing_preset_nonce' => wp_create_nonce(gigpress_listing_presets_key()),
				'gp_listing_reviewed' => gigpress_listing_result($form['gp_listing'])['reviewed']) + $form);
			$checks['builder_preset_rechecks_permission'] = isset($denied['error']) && !gigpress_listing_presets();
		} finally {
			remove_filter('option_gigpress_settings', $restrict);
		}
	} finally {
		[$_SERVER['REQUEST_METHOD'], $_POST, $user] = $old;
		wp_set_current_user($user);
		require_once ABSPATH . 'wp-admin/includes/user.php';
		wp_delete_user($editor);
	}
	return $checks;
}

function gigpress_listing_preset_checks(array $form, int $other): array {
	global $wpdb;
	$user = get_current_user_id();
	$key = gigpress_listing_presets_key();
	$other_key = '_gigpress_listing_presets_' . (get_current_blog_id() + 1);
	$checks = array();
	$wpdb->insert(GIGPRESS_TOURS, array('tour_name' => 'Listing test', 'tour_status' => 'active'));
	$tour = (int) $wpdb->insert_id;
	try {
		foreach (array($other_key, gigpress_calendar_presets_key(), gigpress_csv_profiles_key()) as $separate) {
			update_user_meta($user, $separate, array('untouched'));
		}
		$form['gp_listing']['tour'] = array($tour);
		$form['gp_listing']['limit'] = '4';
		$form['gp_listing']['visitor_filters'] = array('artist', 'date');
		$form['gp_listing']['filter_id'] = 'summer';
		$preview = gigpress_listing_request($form);
		$base = $form + array('gp_listing_reviewed' => $preview['reviewed'], 'gp_listing_name' => 'Summer dates',
			'gp_listing_preset_nonce' => wp_create_nonce($key));
		$change = static fn($action, $extra = array()) => gigpress_listing_preset_action(
			array('gp_listing_preset_action' => $action) + $extra + $base);
		$_SERVER['REQUEST_METHOD'] = 'GET';
		$checks['builder_preset_post_only'] = isset($change('save')['error']) && !gigpress_listing_presets();
		$_SERVER['REQUEST_METHOD'] = 'POST';
		$checks['builder_preset_nonce'] = isset($change('save', ['gp_listing_preset_nonce' => 'bad'])['error'])
			&& isset($change('save', ['gp_listing_reviewed' => 'bad'])['error']) && !gigpress_listing_presets();
		$id = $change('save')['id'] ?? '';
		$saved = gigpress_listing_presets();
		$target = array('gp_listing_preset_id' => $id);
		$checks['builder_preset_settings_only'] = $id !== '' && $saved === array(
			$id => array('name' => 'Summer dates', 'settings' => $preview['settings']));
		$checks['builder_preset_collision'] = isset($change('save', ['gp_listing_name' => 'summer dates'])['error'])
			&& isset($change('save', ['gp_listing_name' => ' '])['error']) && gigpress_listing_presets() === $saved;
		wp_set_current_user($other);
		$checks['builder_preset_user_isolation'] = gigpress_listing_allowed() && !gigpress_listing_presets()
			&& isset($change('open', $target + ['gp_listing_preset_nonce' => wp_create_nonce($key)])['error']);
		wp_set_current_user($user);
		$checks['builder_preset_reopens'] = ($change('open', $target)['settings'] ?? null) === $preview['settings']
			&& $preview['settings']['filter_id'] === 'summer' && $preview['settings']['visitor_filters'] === 'artist,date';
		$new = array('limit' => '5', 'scope' => 'today') + $form['gp_listing'];
		$update = $target + array('gp_listing' => $new);
		$checks['builder_preset_stale'] = isset($change('update', $update)['error']) && gigpress_listing_presets() === $saved;
		$updated = gigpress_listing_result($new);
		$checks['builder_preset_updates'] = isset($change('update', $update + ['gp_listing_reviewed' => $updated['reviewed']])['message'])
			&& ($change('open', $target)['settings'] ?? null) === $updated['settings'];
		$checks['builder_preset_renames'] = isset($change('rename', $target + ['gp_listing_name' => 'Autumn'])['message'])
			&& gigpress_listing_presets() === array($id => array('name' => 'Autumn', 'settings' => $updated['settings']));
		$wpdb->update(GIGPRESS_TOURS, array('tour_status' => 'deleted'), array('tour_id' => $tour));
		$stale = $change('open', $target)['settings'] ?? array();
		$checks['builder_preset_unavailable'] = $stale === $updated['settings'] && is_wp_error(gigpress_listing_result($stale))
			&& isset($change('update', $target)['error']) && gigpress_listing_presets()[$id]['settings'] === $stale;
		$checks['builder_preset_confirm'] = isset($change('delete', $target)['error']) && isset(gigpress_listing_presets()[$id]);
		$checks['builder_preset_deletes'] = isset($change('delete', $target + ['gp_listing_confirm' => 'yes'])['message'])
			&& !metadata_exists('user', $user, $key);
		$checks['builder_preset_other_preferences'] = get_user_meta($user, $other_key, true) === array('untouched')
			&& gigpress_calendar_presets() === array('untouched') && gigpress_csv_profiles() === array('untouched');
	} finally {
		wp_set_current_user($user);
		foreach (array($key, $other_key, gigpress_calendar_presets_key(), gigpress_csv_profiles_key()) as $remove) {
			delete_user_meta($user, $remove);
		}
		$wpdb->delete(GIGPRESS_TOURS, array('tour_id' => $tour));
	}
	return $checks;
}
