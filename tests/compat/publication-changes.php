<?php
/** Reuse actual review forms. Keep the nonce, owner and targets valid while permission changes. */
function gigpress_publication_change_checks(array $base): array {
	global $wpdb, $gpo;
	require_once __DIR__ . '/administration-list.php';
	require_once __DIR__ . '/upgrade-preservation-crud.php';
	require_once WP_PLUGIN_DIR . '/gigpress/admin/shows.php';
	$checks = array();
	$admin = get_current_user_id();
	$before = array($_GET, $_POST, $_REQUEST, $_FILES, $gpo, $_SERVER['REQUEST_METHOD'] ?? '');
	$settings = get_option('gigpress_settings');
	$gpo = array('user_level' => 'edit_posts') + $settings;
	update_option('gigpress_settings', $gpo);
	$user = wp_insert_user(array('user_login' => 'change-organizer', 'user_pass' => wp_generate_password(), 'role' => 'contributor'));
	$submit = static function ($handler, $args) {
		gigpress_upgrade_preservation_request($handler, $args, array(), $outcome);
		return $outcome;
	};
	$check = static function ($handler, $args) use ($submit) {
		$snapshot = gigpress_administration_entry_snapshot();
		$submit($handler, $args);
		return $snapshot === gigpress_administration_entry_snapshot();
	};
	$trash = static function ($ids) {
		$ids = array_map('strval', $ids);
		$preview = gigpress_administration_list_preview($ids, array());
		return array($preview, gigpress_administration_list_confirmation($preview, $ids, array()));
	};
	$restore = static function (int $id, string $token) {
		$_GET = $_REQUEST = array('show_id' => (string) $id, 'undo_token' => $token, '_wpnonce' => wp_create_nonce('gigpress-action'));
		$_POST = array();
		ob_start();
		try { return gigpress_undo('show'); }
		finally { ob_end_clean(); }
	};
	try {
		wp_set_current_user($user);
		$organizer = wp_get_current_user();
		$data = array('show_artist_id' => 'new', 'show_venue_id' => 'new', 'show_tour_id' => 'new',
			'artist_name' => 'Workspace group', 'venue_name' => 'New studio', 'venue_city' => 'Graz',
			'tour_name' => 'Summer tour', 'show_status' => 'soldout') + $base;
		$draft = gigpress_administration_entry_request($data)['outcome']['show_id'];
		$row = gigpress_trash_row($draft);
		$changes = array(
			'artist' => array('artist_id' => $row['show_artist_id'], 'artist_name' => 'Revised group', 'artist_url' => ''),
			'venue' => array('venue_id' => $row['show_venue_id'], 'venue_name' => 'Revised studio', 'venue_city' => 'Wien', 'venue_country' => 'AT', 'venue_timezone' => ''),
			'tour' => array('tour_id' => $row['show_tour_id'], 'tour_name' => 'Revised tour'),
		);
		foreach ($changes as $kind => $fields) {
			$standalone = array($kind . '_name' => 'Standalone private ' . $kind) + $fields;
			unset($standalone[$kind . '_id']);
			$submit('gigpress_add_' . $kind, $standalone);
			$privateId = $wpdb->get_var($wpdb->prepare("SELECT {$kind}_id FROM " . constant('GIGPRESS_' . strtoupper($kind) . 'S')
				. " WHERE {$kind}_name = %s AND {$kind}_staged = 1", $standalone[$kind . '_name']));
			$checks['publication_standalone_' . $kind] = $privateId && !gigpress_selection_names(array($kind => array((int) $privateId)));
			$submit('gigpress_update_' . $kind, $fields);
			$checks['publication_private_edit_' . $kind] = $wpdb->get_var($wpdb->prepare("SELECT {$kind}_name FROM "
				. constant('GIGPRESS_' . strtoupper($kind) . 'S') . " WHERE {$kind}_id=%d", $fields[$kind . '_id'])) === $fields[$kind . '_name'];
		}
		$checks['publication_protects_public_directory'] = $check('gigpress_update_artist', array('artist_id' => $base['show_artist_id']) + $changes['artist']);
		[$preview, $confirm] = $trash(array($draft));
		$moved = gigpress_administration_list_request($confirm);
		$undo = get_option(gigpress_show_undo_key($draft));
		$checks['publication_trash_draft'] = str_contains($preview['html'], 'Draft') && str_contains($preview['html'], 'Sold Out')
			&& ($moved['outcome']['changed_ids'] ?? null) === array($draft) && gigpress_trash_row($draft)['show_status'] === 'deleted'
			&& ($undo['publication'] ?? null) === 'draft';
		$restore($draft, $confirm['trash_token']);
		$checks['publication_restore_draft'] = gigpress_trash_row($draft) === $row;
		$organizer->add_cap('publish_posts');
		$live = gigpress_administration_entry_request(array('gp_publication' => 'publish', 'gp_entry_ticket' => gigpress_entry_ticket(null),
			'show_artist_id' => $row['show_artist_id'], 'show_venue_id' => $row['show_venue_id'], 'show_tour_id' => $row['show_tour_id'],
			'show_status' => 'cancelled') + $base)['outcome']['show_id'];
		$stored = gigpress_trash_row($live);
		[$preview, $confirm] = $trash(array($live));
		$checks['publication_trash_public_review'] = str_contains($preview['html'], 'Published') && str_contains($preview['html'], 'Cancelled');
		$organizer->remove_cap('publish_posts');
		foreach ($changes as $kind => $fields) {
			$checks['publication_shared_' . $kind] = $check('gigpress_update_' . $kind, array($kind . '_name' => 'Should be refused') + $fields);
		}
		$checks['publication_forbidden_tour_trash'] = $check('gigpress_delete_tour', $changes['tour']);
		$order = array('artist' => array($row['show_artist_id'], (string) $base['show_artist_id']), '_ajax_nonce' => wp_create_nonce('gigpress-reorder-artists'));
		$checks['publication_forbidden_reorder'] = is_wp_error($submit('gigpress_reorder_artist_rows', $order));
		$checks['publication_forbidden_move'] = is_wp_error($submit('gigpress_move_artist_rows',
			array('direction' => 'up', 'artist_id' => $row['show_artist_id']) + $order));
		$list = gigpress_administration_list_request(array(), array('view_show_id' => $live), true, 'GET')['html'];
		$checks['publication_protected_list'] = str_contains($list, 'Published') && !str_contains($list, 'id="gp-select-show-' . $live . '"')
			&& !str_contains($list, 'aria-label="Edit show #' . $live . '"') && !str_contains($list, 'aria-label="Trash show #' . $live . '"');
		[$mixed] = $trash(array($draft, $live));
		$checks['publication_refuses_mixed_trash'] = $mixed['outcome']['status'] === 'blocked';
		gigpress_administration_list_request($confirm);
		$checks['publication_trash_rechecks_access'] = gigpress_trash_row($live) === $stored;
		$organizer->add_cap('publish_posts');
		[, $confirm] = $trash(array($live));
		gigpress_administration_list_request($confirm);
		$organizer->remove_cap('publish_posts');
		$restore($live, $confirm['trash_token']);
		$checks['publication_undo_rechecks_access'] = gigpress_trash_row($live)['show_status'] === 'deleted' && get_option(gigpress_show_undo_key($live)) !== false;
		$organizer->add_cap('publish_posts');
		$restore($live, $confirm['trash_token']);
		$checks['publication_undo_restores_public_cancelled'] = gigpress_trash_row($live) === $stored;
		[, $confirm] = $trash(array($live));
		gigpress_administration_list_request($confirm);
		$key = gigpress_show_undo_key($live);
		$legacy = (array) get_option($key);
		unset($legacy['publication']);
		update_option($key, $legacy, false);
		$restore($live, $confirm['trash_token']);
		$checks['publication_preupgrade_public_undo'] = gigpress_trash_row($live) === $stored && get_option($key) === false;
		[, $confirm] = $trash(array($draft));
		gigpress_administration_list_request($confirm);
		$wpdb->update(GIGPRESS_SHOWS, array('show_publication' => 'published'), array('show_id' => $draft));
		$restore($draft, $confirm['trash_token']);
		$checks['publication_undo_rejects_changed_visibility'] = gigpress_trash_row($draft)['show_status'] === 'deleted';
	} finally {
		wp_set_current_user($admin);
		update_option('gigpress_settings', $settings);
		[$_GET, $_POST, $_REQUEST, $_FILES, $gpo, $_SERVER['REQUEST_METHOD']] = $before;
	}
	return $checks;
}
