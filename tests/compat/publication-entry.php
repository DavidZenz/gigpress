<?php
/** Submit actual editor forms under changing WordPress accounts and settings. */
function gigpress_publication_entry_checks(array $base): array {
	global $wpdb, $gpo;
	$admin = get_current_user_id();
	$settings = get_option('gigpress_settings');
	$old = array($gpo, $_GET, $_POST, $_REQUEST);
	$checks = array();
	$gpo = array_replace($settings, array('user_level' => 'edit_posts'));
	update_option('gigpress_settings', $gpo);
	$read = static fn($id) => $wpdb->get_row($wpdb->prepare('SELECT * FROM ' . GIGPRESS_SHOWS . ' WHERE show_id=%d', $id), ARRAY_A);
	$open = static fn($id = 0) => gigpress_administration_entry_request(array(), true,
		$id ? array('gpaction' => 'edit', 'show_id' => $id) : array())['html'];
	$ticket = static function ($html) {
		preg_match('/name="gp_entry_ticket" value="([^"]+)"/', $html, $match);
		return $match[1] ?? '';
	};
	$blocked = static function ($input) {
		$before = gigpress_administration_entry_snapshot();
		$result = gigpress_administration_entry_request($input)['outcome'];
		return in_array($result['status'], array('invalid', 'blocked'), true) && $before === gigpress_administration_entry_snapshot();
	};
	$register = static fn($role) => wp_insert_user(array('user_login' => 'publication-' . $role,
		'user_pass' => wp_generate_password(), 'role' => $role));
	$author = $register('author');
	$contributor = $register('contributor');
	$subscriber = $register('subscriber');
	try {
		$editor = $open();
		$checks['publication_primary_action'] = preg_match('/<button type="submit" class="button button-primary" name="gp_publication" value="draft"/', $editor)
			&& substr_count($editor, '>Save draft</button>') === 2 && substr_count($editor, '>Publish now</button>') === 2;
		$make = array('show_related' => 'new', 'show_related_title' => 'Private article by organizer', 'show_related_date' => 'show',
			'show_artist_id' => 'new', 'show_venue_id' => 'new', 'show_tour_id' => 'new', 'artist_name' => 'Private group',
			'venue_name' => 'Private stage', 'venue_city' => 'Graz', 'tour_name' => 'Private tour', 'show_status' => 'soldout',
			'gp_hh' => '18', 'gp_min' => '15', 'gp_sec' => '20') + $base;
		$implicit = gigpress_administration_entry_request(array('show_related' => 'new', 'show_related_date' => 'show') + $base)['outcome'];
		$row = $read($implicit['show_id'] ?? 0);
		$checks['publication_default_private'] = ($row['show_publication'] ?? '') === 'draft' && get_post_status($row['show_related']) === 'draft'
			&& !wp_next_scheduled('publish_future_post', array((int) $row['show_related']));
		$publish = array('gp_publication' => 'publish', 'gp_entry_ticket' => $ticket($editor));
		$checks['publication_missing_ticket'] = $blocked(array('gp_publication' => 'publish') + $make);
		$checks['publication_rejects_fields'] = $blocked(array('show_publication' => 'published') + $make)
			&& $blocked(array('gp_publication' => array('publish')) + $make) && $blocked(array('gp_publication' => 'update') + $make);
		wp_set_current_user($subscriber);
		$checks['publication_no_access'] = $blocked($make) && $blocked($publish + $make);
		wp_set_current_user($contributor);
		$form = $open();
		$checks['publication_contributor_actions'] = str_contains($form, 'Save draft') && !str_contains($form, '>Publish now</button>');
		$checks['publication_cannot_force_live'] = $blocked(array('gp_entry_ticket' => $ticket($form)) + $publish + $make);
		$draft = gigpress_administration_entry_request(array('gp_entry_ticket' => $ticket($form), 'gp_publication' => 'draft') + $make);
		$id = $draft['outcome']['show_id'] ?? 0;
		$row = $read($id);
		$checks['publication_private_created'] = $id && $row['show_publication'] === 'draft' && $row['show_status'] === 'soldout'
			&& $row['show_time'] === '18:15:20' && str_contains($draft['html'], 'Draft saved');
		if (!$row) return $checks;
		$story = (int) $row['show_related'];
		$checks['publication_private_article'] = get_post_status($story) === 'draft' && !wp_next_scheduled('publish_future_post', array($story));
		$checks['publication_private_labels'] = !gigpress_selection_names(array('artist' => array($row['show_artist_id'])))
			&& !gigpress_selection_names(array('venue' => array($row['show_venue_id']))) && !gigpress_selection_names(array('tour' => array($row['show_tour_id'])));
		$edit = array('gpaction' => 'update', 'show_id' => $id, 'show_notes' => 'Edited in private', 'show_related' => $story,
			'show_artist_id' => $row['show_artist_id'], 'show_venue_id' => $row['show_venue_id'], 'show_tour_id' => $row['show_tour_id']) + $make;
		$revise = array('gp_entry_ticket' => $ticket($open($id)), 'gp_publication' => 'draft') + $edit;
		$checks['publication_refuses_escalation'] = $blocked(array('gp_publication' => 'publish') + $revise);
		wp_set_current_user($author);
		$form = $open($id);
		$checks['publication_no_private_title'] = !str_contains($form, 'Private article by organizer') && str_contains($form, 'Keep linked post');
		$release = array('gp_entry_ticket' => $ticket($form)) + $publish + $edit;
		wp_set_current_user($contributor);
		$revised = gigpress_administration_entry_request($revise)['outcome'];
		$checks['publication_edit_draft'] = ($revised['show_id'] ?? null) === $id && $read($id)['show_notes'] === 'Edited in private'
			&& $read($id)['show_publication'] === 'draft';
		wp_set_current_user($author);
		$checks['publication_rejects_stale_review'] = $blocked($release);
		$release['gp_entry_ticket'] = $ticket($open($id));
		update_option('gigpress_settings', array('user_level' => 'manage_options') + $gpo);
		$checks['publication_rechecks_management'] = $blocked($release);
		update_option('gigpress_settings', $gpo);
		$user = wp_get_current_user();
		$user->add_cap('publish_posts', false);
		$checks['publication_rechecks_publish'] = $blocked($release);
		$user->remove_cap('publish_posts');
		$checks['publication_invalid_save'] = $blocked(array('show_date' => '2030-02-31') + $release);
		$live = gigpress_administration_entry_request($release);
		$row = $read($id);
		$checks['publication_same_id'] = ($live['outcome']['status'] ?? '') === 'saved' && $live['outcome']['show_id'] === $id
			&& $row['show_publication'] === 'published' && $row['show_status'] === 'soldout' && $row['show_time'] === '18:15:20'
			&& str_contains($live['html'], 'Show published') && get_post_status($story) === 'draft' && (int) $row['show_related'] === $story;
		$checks['publication_rejects_repeated_release'] = $blocked($release);
		$form = $open($id);
		$checks['publication_live_actions'] = substr_count($form, '>Update public show</button>') === 2 && !str_contains($form, '>Save draft</button>');
		$update = array('gp_entry_ticket' => $ticket($form), 'gp_publication' => 'update', 'show_status' => 'cancelled') + $edit;
		$checks['publication_no_downgrade'] = $blocked(array('gp_publication' => 'draft') + $update) && $blocked($edit);
		$result = gigpress_administration_entry_request($update)['outcome'];
		$checks['publication_cancel_keeps_live'] = $result['status'] === 'saved' && $read($id)['show_status'] === 'cancelled'
			&& $read($id)['show_publication'] === 'published' && get_post_status($story) === 'draft';
		wp_set_current_user($contributor);
		$checks['publication_cannot_edit_live'] = $blocked($update) && !str_contains($open($id), 'id="show_form"');
		wp_set_current_user($admin);
		foreach (array('show' => 'future', 'now' => 'publish') as $timing => $expected) {
			$direct = array('gp_entry_ticket' => $ticket($open()), 'show_related_date' => $timing, 'show_related' => 'new') + $publish + $base;
			$added = gigpress_administration_entry_request($direct)['outcome'];
			$row = $read($added['show_id'] ?? 0);
			$checks['publication_explicit_post_' . $timing] = ($row['show_publication'] ?? '') === 'published' && get_post_status($row['show_related']) === $expected
				&& ($timing !== 'show' || (get_post($row['show_related'])->post_date === $base['show_date'] . ' 00:00:01'
					&& wp_next_scheduled('publish_future_post', array((int) $row['show_related']))));
			$checks['publication_rejects_duplicate_' . $timing] = $blocked($direct);
		}
		$user = new WP_User($subscriber);
		$user->add_cap('organize_shows');
		update_option('gigpress_settings', array('user_level' => 'organize_shows') + $gpo);
		wp_set_current_user($subscriber);
		$checks['publication_custom_manager'] = gigpress_administration_entry_request($base)['outcome']['status'] === 'saved'
			&& $blocked(array('gp_entry_ticket' => $ticket($open())) + $publish + $base);
		wp_get_current_user()->add_cap('publish_posts');
		$added = gigpress_administration_entry_request(array('gp_entry_ticket' => $ticket($open())) + $publish + $base)['outcome'];
		$checks['publication_custom_publisher'] = $added['status'] === 'saved' && $read($added['show_id'])['show_publication'] === 'published';
	} finally {
		wp_set_current_user($admin);
		update_option('gigpress_settings', $settings);
		[$gpo, $_GET, $_POST, $_REQUEST] = $old;
	}
	return $checks;
}
