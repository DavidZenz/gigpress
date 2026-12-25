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
		$missing = $render(array('tour' => [99999999]));
		$checks['builder_native_retains_missing'] = $missing->query('//*[@id="gp-listing-tour"]//input[@value="99999999" and @checked]')->length === 1
			&& $missing->query('//*[@id="gp-listing-output" and @hidden]//textarea[not(text())]')->length === 1;
		$excess = $render(array('artist' => range(1, 26)));
		$checks['builder_native_retains_excess'] = $excess->query('//*[@id="gp-listing-artist"]//input[@checked]')->length === 26
			&& $excess->query('//*[@id="gp-listing-output" and @hidden]')->length === 1;
		$checks['builder_preview_read_only'] = get_option('gigpress_settings') === $original;
		$_SERVER['REQUEST_METHOD'] = 'GET';
		$checks['builder_preview_post_only'] = is_wp_error(gigpress_listing_request($form));
		$_SERVER['REQUEST_METHOD'] = 'POST';
		$restrict = static fn($options) => array('user_level' => 'activate_plugins') + $options;
		add_filter('option_gigpress_settings', $restrict);
		try {
			$checks['builder_rechecks_permission'] = !gigpress_listing_allowed() && is_wp_error(gigpress_listing_request($form));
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
