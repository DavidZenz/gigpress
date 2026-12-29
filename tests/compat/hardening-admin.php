<?php
function gigpress_hardening_admin() {
	global $wpdb, $gpo;
	require_once __DIR__ . '/administration-entry.php';
	require_once WP_PLUGIN_DIR . '/gigpress/admin/handlers.php';
	require_once WP_PLUGIN_DIR . '/gigpress/admin/new.php';
	$admin = get_current_user_id(); $settings = get_option('gigpress_settings'); $original = $gpo;
	$base = gigpress_administration_entry_base(); $checks = array();
	$gpo = array_replace($settings, array('user_level' => 'edit_posts')); update_option('gigpress_settings', $gpo);
	$otherPost = wp_insert_post(array('post_title' => 'Administrator-owned post', 'post_status' => 'publish', 'post_author' => $admin));
	try {
		foreach (array('administrator', 'editor', 'author', 'contributor') as $role) {
			$userId = wp_insert_user(array('user_login' => 'hardening-' . $role, 'user_pass' => wp_generate_password(), 'role' => $role));
			wp_set_current_user($userId);
			$input = array_merge($base, array('show_related' => 'new', 'show_related_title' => 'Related post by ' . $role, 'show_related_date' => 'now'));
			if ($role !== 'contributor') $input += array('gp_publication' => 'publish', 'gp_entry_ticket' => gigpress_entry_ticket(null));
			$result = gigpress_administration_entry_request($input)['outcome'];
			$related = $wpdb->get_var($wpdb->prepare('SELECT show_related FROM ' . GIGPRESS_SHOWS . ' WHERE show_id = %d', $result['show_id'] ?? 0));
			$checks[$role . '_can_save_show'] = $result['status'] === 'saved';
			$checks[$role . '_appropriate_post_status'] = $related > 0 && get_post_status($related) === ($role === 'contributor' ? 'draft' : 'publish');
			$checks[$role . '_owns_created_post'] = $related > 0 && (int) get_post_field('post_author', $related) === (int) $userId;
			$own = array_merge($base, array('show_related' => (string) $related));
			$checks[$role . '_can_associate_own_post'] = !isset(gigpress_show_validate($own, 'add')['show_related']);
			$foreign = array_merge($base, array('show_related' => (string) $otherPost));
			$errors = gigpress_show_validate($foreign, 'add');
			$checks[$role . '_association_matches_edit_capability'] = isset($errors['show_related']) === !current_user_can('edit_post', $otherPost);
			if ($role === 'contributor') {
				$html = gigpress_administration_entry_request(array(), true)['html'];
				$checks['contributor_draft_explained'] = strpos($html, 'saved as drafts') !== false;
			}
		}
		$subscriber = wp_insert_user(array('user_login' => 'hardening-subscriber', 'user_pass' => wp_generate_password(), 'role' => 'subscriber'));
		wp_set_current_user($subscriber);
		$before = gigpress_administration_entry_snapshot();
		$denied = gigpress_administration_entry_request($base)['outcome'];
		$checks['subscriber_denied_without_writes'] = $denied['status'] === 'blocked' && $before === gigpress_administration_entry_snapshot();
		// Grant only the configured GigPress boundary; WordPress post creation remains separate.
		update_option('gigpress_settings', array_replace($settings, array('user_level' => 'read')));
		$before = gigpress_administration_entry_snapshot();
		// Use a fresh request rather than trusting which fields the UI offers.
		$denied = gigpress_administration_entry_request(array_merge($base, array('show_related' => 'new')))['outcome'];
		$checks['post_creation_denied_independently_of_gigpress_management'] = $denied['status'] === 'invalid'
			&& isset($denied['field_errors']['show_related']) && $before === gigpress_administration_entry_snapshot();
		wp_set_current_user($admin); update_option('gigpress_settings', $gpo);
		$before = gigpress_administration_entry_snapshot();
		$bad = gigpress_administration_entry_request(array_merge($base, array('show_multi' => '1', 'show_end_date' => '2032-05-05')), true);
		$checks['inverted_dates_rejected_before_writes'] = $bad['outcome']['status'] === 'invalid' && isset($bad['outcome']['field_errors']['show_end_date']) && $before === gigpress_administration_entry_snapshot();
		$checks['inverted_dates_have_linked_feedback'] = strpos($bad['html'], 'href="#show_end_date"') !== false && strpos($bad['html'], 'on or after') !== false;
		foreach (array('2032-05-06', '2032-05-08') as $end) {
			$valid = gigpress_administration_entry_request(array_merge($base, array('show_multi' => '1', 'show_end_date' => $end)))['outcome'];
			$checks['valid_range_' . $end] = $valid['status'] === 'saved';
		}
	} finally {
		wp_set_current_user($admin); update_option('gigpress_settings', $settings); $gpo = $original;
	}
	require_once __DIR__ . '/publication-changes.php';
	$checks += gigpress_publication_change_checks($base);
	return array('checks' => $checks);
}
