<?php
/* Synthetic records only; called by the disposable compatibility runner. */
function gigpress_hardening_permanent_delete() {
	global $wpdb, $gpo;
	require_once WP_PLUGIN_DIR . '/gigpress/admin/handlers.php';
	$checks = array(); $settings = get_option('gigpress_settings'); $user = get_current_user_id();
	$oldGet = $_GET; $oldPost = $_POST; $oldRequest = $_REQUEST; $oldMethod = $_SERVER['REQUEST_METHOD'] ?? 'GET';
	$oldRecovery = array(); foreach (array('gigpress_tour_restore_map', 'gigpress_tour_conversion_journal') as $key) $oldRecovery[$key] = get_option($key, false);
	$snapshot = function () use ($wpdb) {
		$result = array();
		foreach (array(GIGPRESS_SHOWS, GIGPRESS_TOURS, GIGPRESS_ARTISTS, GIGPRESS_VENUES) as $table) $result[$table] = $wpdb->get_results('SELECT * FROM ' . $table . ' ORDER BY 1', ARRAY_A);
		$result['recovery'] = gigpress_permanent_recovery()['hash'];
		return $result;
	};
	$seed = function () use ($wpdb) {
		foreach (array(GIGPRESS_SHOWS, GIGPRESS_TOURS, GIGPRESS_ARTISTS, GIGPRESS_VENUES) as $table) $wpdb->query('DELETE FROM ' . $table);
		delete_option('gigpress_tour_conversion_journal'); delete_option('gigpress_tour_restore_map');
		$wpdb->insert(GIGPRESS_ARTISTS, array('artist_name' => 'Delete <script>unsafe</script>', 'artist_alpha' => 'delete')); $artist = (int) $wpdb->insert_id;
		$wpdb->insert(GIGPRESS_VENUES, array('venue_name' => 'Delete Hall', 'venue_city' => 'Vienna', 'venue_country' => 'AT')); $venue = (int) $wpdb->insert_id;
		$wpdb->insert(GIGPRESS_TOURS, array('tour_name' => 'Deleted Tour', 'tour_status' => 'deleted')); $tour = (int) $wpdb->insert_id;
		$ids = array();
		foreach (array('deleted', 'deleted', 'active') as $status) {
			$wpdb->insert(GIGPRESS_SHOWS, array('show_publication' => 'published', 'show_artist_id' => $artist, 'show_venue_id' => $venue, 'show_tour_id' => $status === 'deleted' ? $tour : 0, 'show_date' => '2032-05-06', 'show_expire' => '2032-05-06', 'show_time' => '19:30:11', 'show_status' => $status, 'show_notes' => 'Permanent deletion fixture', 'show_tour_restore' => 1)); $ids[] = (int) $wpdb->insert_id;
		}
		update_option('gigpress_tour_restore_map', array($tour => array($ids[2] => $tour)));
		return array('artist' => $artist, 'venue' => $venue, 'tour' => $tour, 'shows' => $ids);
	};
	$call = function ($kind, array $post, $method = 'POST', array $get = array()) {
		$_SERVER['REQUEST_METHOD'] = $method; $_GET = $get; $_POST = $post; $_REQUEST = array_merge($get, $post);
		ob_start(); $result = gigpress_permanent_delete($kind); $html = ob_get_clean();
		return array('result' => $result, 'html' => $html);
	};
	$preview = function ($kind = 'trash', $target = 0) use ($call) {
		$post = array('gpaction' => 'permanent-delete', 'delete_kind' => $kind, 'delete_target' => (string) $target, 'delete_stage' => 'preview', '_wpnonce' => wp_create_nonce('gigpress-permanent-preview-' . $kind));
		$r = $call($kind, $post); preg_match('/name="delete_token" value="([^"]+)"/', $r['html'], $m);
		$r['post'] = array_merge($post, array('delete_token' => $m[1] ?? '', 'delete_stage' => 'confirm', 'delete_ack' => '1', '_wpnonce' => wp_create_nonce('gigpress-permanent-confirm-' . ($m[1] ?? '')), 'delete_cancel_nonce' => wp_create_nonce('gigpress-permanent-cancel-' . ($m[1] ?? ''))));
		return $r;
	};
	$confirm = function ($review, array $extra = array(), $kind = 'trash') use ($call) { return $call($kind, array_replace($review['post'], $extra)); };
	try {
		$gpo = array_replace($settings, array('user_level' => 'edit_posts')); update_option('gigpress_settings', $gpo);
		$fixture = $seed(); $before = $snapshot();
		foreach (array('trash', 'artist', 'venue') as $kind) {
			$r = $call($kind, array(), 'GET', array('gpaction' => $kind === 'trash' ? 'trash' : 'delete', $kind . '_id' => $fixture[$kind] ?? 0, '_wpnonce' => wp_create_nonce('gigpress-action')));
			$checks['legacy_get_' . $kind . '_never_deletes'] = $r['result']['status'] === 'blocked' && $snapshot() === $before;
		}
		$r = $preview();
		$checks['preview_exact_counts_no_data_writes'] = $r['result']['status'] === 'preview' && $r['result']['counts'] === array('shows' => 2, 'tours' => 1) && $snapshot() === $before;
		$x = gigpress_hardening_dom($r['html']);
		$checks['explicit_counted_confirmation_and_native_ack'] = $x->query('//form[@method="post"]//button[@value="confirm" and contains(.,"Permanently delete 3 records")]')->length === 1
			&& $x->query('//input[@name="delete_ack" and @required]')->length === 1 && $x->query('//button[@value="cancel" and @formnovalidate]')->length === 1;
		$stored = get_option(gigpress_permanent_key('trash'));
		$checks['opaque_user_site_bound_expiring_review'] = $stored['owner'] === $user && $stored['blog'] === get_current_blog_id() && $stored['expires'] > time() && $stored['expires'] <= time() + 900 && !isset($stored['token']) && $stored['token_hash'] === hash('sha256', $r['post']['delete_token']);
		$bad = $confirm($r, array('_wpnonce' => 'invalid'));
		$checks['bad_confirmation_nonce_retains_review_without_writes'] = $bad['result']['status'] === 'blocked' && $snapshot() === $before && get_option(gigpress_permanent_key('trash')) === $stored;
		$noAck = $confirm($r, array('delete_ack' => '0'));
		$checks['confirmation_requires_explicit_ack'] = $noAck['result']['status'] === 'preview' && $snapshot() === $before;
		$checks['confirmation_get_never_deletes'] = $call('trash', $r['post'], 'GET')['result']['status'] === 'blocked' && $snapshot() === $before;
		$checks['tampered_target_rejected'] = $confirm($r, array('delete_target' => '42'))['result']['status'] === 'blocked' && $snapshot() === $before;
		$checks['tampered_kind_rejected'] = $confirm($r, array('delete_kind' => 'artist'))['result']['status'] === 'blocked' && $snapshot() === $before;
		$other = wp_insert_user(array('user_login' => 'permanent-other-' . wp_generate_password(8, false, false), 'user_pass' => wp_generate_password(), 'role' => 'administrator'));
		wp_set_current_user($other); $otherPost = $r['post']; $otherPost['_wpnonce'] = wp_create_nonce('gigpress-permanent-confirm-' . $otherPost['delete_token']);
		$checks['another_authorized_user_cannot_use_review'] = $call('trash', $otherPost)['result']['status'] === 'blocked' && $snapshot() === $before;
		wp_set_current_user($user);
		update_option('gigpress_settings', array_replace($gpo, array('user_level' => 'not_a_capability')));
		$checks['permission_revoked_after_preview_denies_without_writes'] = $confirm($r)['result']['status'] === 'blocked' && $snapshot() === $before;
		update_option('gigpress_settings', $gpo);
		$cancel = $confirm($r, array('delete_stage' => 'cancel', 'delete_ack' => '0'));
		$checks['cancel_consumes_review_without_data_writes'] = $cancel['result']['status'] === 'cancelled' && $snapshot() === $before && get_option(gigpress_permanent_key('trash'), false) === false;
		$checks['cancelled_confirmation_cannot_replay'] = $confirm($r)['result']['status'] === 'blocked' && $snapshot() === $before;
		$r = $preview(); $s = get_option(gigpress_permanent_key('trash')); $s['expires'] = time() - 1; update_option(gigpress_permanent_key('trash'), $s);
		$checks['expired_review_cannot_delete'] = $confirm($r)['result']['status'] === 'blocked' && $snapshot() === $before;
		$r = $preview(); $s = get_option(gigpress_permanent_key('trash')); $s['snapshot'] = array(); update_option(gigpress_permanent_key('trash'), $s);
		$checks['corrupt_stored_review_fails_closed'] = $confirm($r)['result']['status'] === 'blocked' && $snapshot() === $before;
		$old = $preview(); $new = $preview();
		$checks['new_preview_invalidates_old_token'] = $confirm($old)['result']['status'] === 'blocked' && $snapshot() === $before;
		$wpdb->update(GIGPRESS_SHOWS, array('show_notes' => 'Changed after preview'), array('show_id' => $fixture['shows'][0])); $changed = $snapshot();
		$checks['changed_record_rejected_without_deletion'] = $confirm($new)['result']['status'] === 'blocked' && $snapshot() === $changed;
		$fixture = $seed(); $r = $preview(); $wpdb->update(GIGPRESS_SHOWS, array('show_status' => 'deleted'), array('show_id' => $fixture['shows'][2])); $changed = $snapshot();
		$checks['new_trash_requires_new_exact_count_review'] = $confirm($r)['result']['status'] === 'blocked' && $snapshot() === $changed;
		$fixture = $seed(); $r = $preview(); $wpdb->update(GIGPRESS_SHOWS, array('show_status' => 'active'), array('show_id' => $fixture['shows'][0])); $changed = $snapshot();
		$checks['restored_show_invalidates_review'] = $confirm($r)['result']['status'] === 'blocked' && $snapshot() === $changed;
		$fixture = $seed(); $r = $preview(); $oldRow = gigpress_trash_row($fixture['shows'][0]); $wpdb->delete(GIGPRESS_SHOWS, array('show_id' => $fixture['shows'][0])); unset($oldRow['show_id']); $wpdb->insert(GIGPRESS_SHOWS, $oldRow); $changed = $snapshot();
		$checks['same_count_different_ids_rejected'] = $confirm($r)['result']['status'] === 'blocked' && $snapshot() === $changed;
		$fixture = $seed(); $r = $preview(); update_option('gigpress_tour_restore_map', array('changed' => array())); $changed = $snapshot();
		$checks['recovery_map_change_invalidates_review'] = $confirm($r)['result']['status'] === 'blocked' && $snapshot() === $changed;
		$fixture = $seed(); update_option('gigpress_tour_conversion_journal', array('pending' => array('tour_id' => $fixture['tour'], 'terminal' => false, 'shows' => array())));
		$before = $snapshot();
		$checks['unfinished_conversion_blocks_permanent_delete'] = $preview()['result']['status'] === 'blocked' && $snapshot() === $before;
		$fixture = $seed();
		$wpdb->insert(GIGPRESS_ARTISTS, array('artist_name' => 'Recovery original artist', 'artist_alpha' => 'recovery')); $original_artist = (int) $wpdb->insert_id;
		update_option('gigpress_tour_conversion_journal', array('pending' => array('tour_id' => $fixture['tour'], 'terminal' => false, 'shows' => array($fixture['shows'][2] => array('original' => array('artist_id' => $original_artist, 'tour_id' => $fixture['tour']))))));
		$before = $snapshot();
		$checks['unused_original_artist_needed_for_recovery_is_retained'] = $preview('artist', $original_artist)['result']['status'] === 'blocked' && $snapshot() === $before;
		update_option('gigpress_tour_conversion_journal', array('pending' => array('tour_id' => $fixture['tour'], 'terminal' => false, 'shows' => 'corrupt')));
		$before = $snapshot();
		$checks['malformed_conversion_recovery_fails_closed'] = $preview()['result']['status'] === 'blocked' && $snapshot() === $before;
		$fixture = $seed(); $wpdb->update(GIGPRESS_SHOWS, array('show_tour_id' => $fixture['tour']), array('show_id' => $fixture['shows'][2])); $before = $snapshot();
		$checks['surviving_tour_dependency_blocks_purge'] = $preview()['result']['status'] === 'blocked' && $snapshot() === $before;
		foreach (array('artist', 'venue') as $kind) {
			$fixture = $seed(); $before = $snapshot();
			$checks[$kind . '_active_and_trashed_dependencies_retained'] = $preview($kind, $fixture[$kind])['result']['status'] === 'blocked' && $snapshot() === $before;
			$table = $kind === 'artist' ? GIGPRESS_ARTISTS : GIGPRESS_VENUES;
			$data = $kind === 'artist' ? array('artist_name' => '<script>Unused</script>', 'artist_alpha' => 'unused') : array('venue_name' => '<script>Unused</script>', 'venue_city' => 'Vienna', 'venue_country' => 'AT');
			$wpdb->insert($table, $data); $id = (int) $wpdb->insert_id; $r = $preview($kind, $id);
			$checks[$kind . '_preview_escapes_identity'] = strpos($r['html'], '<script>Unused</script>') === false && strpos($r['html'], '&lt;script&gt;Unused&lt;/script&gt;') !== false;
			$wpdb->update(GIGPRESS_SHOWS, array('show_' . $kind . '_id' => $id), array('show_id' => $fixture['shows'][0])); $changed = $snapshot();
			$checks[$kind . '_new_trashed_dependency_rechecked'] = $confirm($r, array(), $kind)['result']['status'] === 'blocked' && $snapshot() === $changed;
			$wpdb->update(GIGPRESS_SHOWS, array('show_' . $kind . '_id' => $fixture[$kind]), array('show_id' => $fixture['shows'][0]));
			$r = $preview($kind, $id); $done = $confirm($r, array(), $kind);
			$checks[$kind . '_explicit_confirmation_deletes_only_unused_target'] = $done['result']['status'] === 'completed' && !$wpdb->get_var($wpdb->prepare('SELECT ' . $kind . '_id FROM ' . $table . ' WHERE ' . $kind . '_id = %d', $id)) && (int) $wpdb->get_var('SELECT COUNT(*) FROM ' . GIGPRESS_SHOWS) === 3;
		}
		$fixture = $seed(); $r = $preview(); $before = $snapshot();
		$otherDb = new wpdb(DB_USER, DB_PASSWORD, DB_NAME, DB_HOST);
		$held = (int) $otherDb->get_var($otherDb->prepare('SELECT GET_LOCK(%s, 0)', gigpress_uninstall_lock_name()));
		$checks['concurrent_operation_rejected_without_consuming_review'] = $held === 1 && $confirm($r)['result']['status'] === 'blocked' && $snapshot() === $before && is_array(get_option(gigpress_permanent_key('trash')));
		$otherDb->get_var($otherDb->prepare('SELECT RELEASE_LOCK(%s)', gigpress_uninstall_lock_name())); $otherDb->close();
		$wpdb->query('ALTER TABLE ' . GIGPRESS_TOURS . ' ENGINE=MyISAM');
		$blocked = $confirm($r);
		$checks['nontransactional_target_rejected_without_data_writes'] = $blocked['result']['status'] === 'blocked' && strpos($blocked['html'], 'InnoDB') !== false && $snapshot() === $before;
		$wpdb->query('ALTER TABLE ' . GIGPRESS_TOURS . ' ENGINE=InnoDB');
		foreach (array('second_delete', 'delete_readback', 'commit_failure', 'commit_ack_lost', 'post_commit_readback') as $point) {
			$fixture = $seed(); $r = $preview(); $before = $snapshot(); $armed = true; $committed = false;
			$fault = function ($sql) use ($point, &$armed, &$committed, $wpdb) {
				$match = $point === 'second_delete' && strpos($sql, 'DELETE FROM ' . GIGPRESS_TOURS . ' WHERE tour_id IN') === 0;
				$match = $match || $point === 'delete_readback' && strpos($sql, 'SELECT show_id FROM ' . GIGPRESS_SHOWS . ' WHERE show_id IN') === 0;
				$match = $match || in_array($point, array('commit_failure', 'commit_ack_lost'), true) && $sql === 'COMMIT';
				if ($point === 'post_commit_readback' && $sql === 'COMMIT') $committed = true;
				$match = $match || $point === 'post_commit_readback' && $committed && strpos($sql, 'SELECT show_id FROM ' . GIGPRESS_SHOWS . ' WHERE show_id IN') === 0;
				if ($armed && $match) {
					$armed = false;
					if ($point === 'commit_ack_lost') $wpdb->query('COMMIT');
					return 'SELECT * FROM gigpress_missing_permanent_delete_fault';
				}
				return $sql;
			};
			add_filter('query', $fault); $result = $confirm($r); remove_filter('query', $fault);
			$unknown = in_array($point, array('commit_ack_lost', 'post_commit_readback'), true);
			$checks['fault_' . $point . '_truthful_atomic_outcome'] = !$armed && ($unknown ? $result['result']['status'] === 'unverified' && strpos($result['html'], 'Some records may have been deleted') !== false : $result['result']['status'] === 'blocked' && $snapshot() === $before);
			$checks['fault_' . $point . '_review_cannot_replay'] = $confirm($r)['result']['status'] === 'blocked';
		}
		$fixture = $seed();
		// Emptying Trash must remove an obsolete membership record without withdrawing a surviving date.
		[$remove, $alsoRemove, $survive] = $fixture['shows'];
		$revision = str_replace('-', '', wp_generate_uuid4());
		$groupKey = gigpress_announcement_key($revision);
		$stamp = GIGPRESS_REQUEST_TIME - 60;
		$group = array('version' => 1, 'site' => get_current_blog_id(), 'revision' => $revision,
			'ids' => array($remove, $survive), 'clock' => array('at' => $stamp, 'date' => gmdate('Y-m-d', $stamp),
				'time' => gmdate('H:i', $stamp), 'zone' => 'UTC', 'offset' => '+00:00'));
		add_option($groupKey, json_encode($group), '', false);
		foreach ($group['ids'] as $member) {
			$wpdb->update(GIGPRESS_SHOWS, array('show_publication' => 'scheduled', 'show_announcement' => $revision,
				'show_announce_at' => $stamp), array('show_id' => $member));
		}
		$unrelated = gigpress_announcement_key(str_replace('-', '', wp_generate_uuid4()));
		add_option($unrelated, 'keep', '', false);
		$r = $preview();
		$fail = static fn($sql) => $sql === 'COMMIT' ? 'SELECT * FROM gigpress_missing_purge_commit' : $sql;
		add_filter('query', $fail);
		try { $failed = $confirm($r); }
		finally { remove_filter('query', $fail); }
		$checks['announcement_purge_rollback'] = $failed['result']['status'] === 'blocked'
			&& gigpress_bulk_raw($groupKey) === json_encode($group) && gigpress_trash_row($remove);
		$r = $preview(); $before = $snapshot(); $post = wp_insert_post(array('post_title' => 'Survives permanent purge', 'post_status' => 'publish')); update_option('unrelated_permanent_delete_option', 'keep');
		$otherDb = new wpdb(DB_USER, DB_PASSWORD, DB_NAME, DB_HOST); $otherDb->set_prefix($wpdb->prefix);
		$raceArmed = true; $racingImport = null; $racingSave = null;
		$race = function ($sql) use (&$raceArmed, &$racingImport, &$racingSave, $otherDb) {
			if ($raceArmed && strpos($sql, 'DELETE FROM ' . GIGPRESS_SHOWS . ' WHERE show_id IN') === 0) {
				$raceArmed = false; $main = $GLOBALS['wpdb']; $posted = $_POST;
				$GLOBALS['wpdb'] = $otherDb;
				try {
					$racingImport = gigpress_csv_persist_record(array('group' => 'prepared', 'row' => 2, 'identity' => 'Concurrent import'));
					$_POST = array('show_date' => '2032-05-06', 'artist_name' => 'Concurrent entry kept');
					$racingSave = gigpress_show_save('add');
				} finally { $GLOBALS['wpdb'] = $main; $_POST = $posted; }
			}
			return $sql;
		};
		add_filter('query', $race);
		$onlyDeleted = gigpress_bulk_record('report', array('complete' => true, 'ids' => array($remove)));
		$partial = gigpress_bulk_record('report', array('complete' => true, 'ids' => array($alsoRemove, $survive),
			'rows' => array($alsoRemove => array('label' => 'Remove private data'), $survive => array('label' => 'Keep original data'))));
		$pending = gigpress_bulk_record('review', array('ids' => $partial['ids'], 'rows' => $partial['rows']));
		$dates = gigpress_bulk_record('report', array('channel' => 'dates', 'complete' => true, 'rows' => array(
			array('show_id' => $remove, 'state' => 'saved', 'label' => 'Removed'), array('show_id' => $survive, 'state' => 'saved', 'label' => 'Retained'),
			array('state' => 'failed', 'date' => '2034-01-23'))));
		$gone = gigpress_bulk_record('report', array('channel' => 'dates', 'complete' => true, 'rows' => array(array('show_id' => $alsoRemove, 'state' => 'saved'))));
		$linked = array('channel' => 'move', 'ids' => array($alsoRemove, $survive), 'rows' => array(
			$alsoRemove => array('group' => 1, 'label' => 'Remove private data', 'status' => 'changed'),
			$survive => array('group' => 1, 'label' => 'Retained', 'status' => 'changed')));
		$move = gigpress_bulk_record('report', array('complete' => true) + $linked);
		$linked['rows'][$survive]['status'] = $linked['rows'][$alsoRemove]['status'] = 'pending';
		$moveReview = gigpress_bulk_record('review', $linked);
		$match = gigpress_bulk_record('review', array('channel' => 'move', 'ids' => array($survive), 'rows' => array(
			$survive => array('group' => 1, 'label' => 'Survivor', 'status' => 'conflict', 'reason' => 'occupied', 'match' => $remove))));
		foreach (array($onlyDeleted, $partial, $pending, $dates, $gone, $move, $moveReview, $match) as $record) gigpress_bulk_save($record, true);
		$undoKey = gigpress_show_undo_key($fixture['shows'][0]);
		add_option($undoKey, 'undo fixture', '', false);
		$done = $confirm($r);
		remove_filter('query', $race); $otherDb->close();
		$remaining = gigpress_bulk_read($partial['token']);
		$recheck = gigpress_bulk_read($pending['token']);
		$retained = gigpress_bulk_read($dates['token'], false, 'dates');
		$checks['dates_purge_preserves_survivors'] = !gigpress_bulk_read($gone['token'], false, 'dates')
			&& ($retained['rows'] ?? array()) === array_slice($dates['rows'], 1) && !str_contains(json_encode($retained), 'Removed');
		$moveLeft = gigpress_bulk_read($move['token'], false, 'move');
		$reviewLeft = gigpress_bulk_read($moveReview['token'], false, 'move');
		$matchLeft = gigpress_bulk_read($match['token'], false, 'move');
		$checks['move_purge_protects_linked_dates'] = $moveLeft['ids'] === array($survive)
			&& ($moveLeft['rows'][$survive]['undo'] ?? '') === 'conflict'
			&& ($reviewLeft['rows'][$survive]['status'] ?? '') === 'conflict'
			&& !str_contains(json_encode(array($moveLeft, $reviewLeft)), 'Remove private data')
			&& !isset($matchLeft['rows'][$survive]['match']) && ($matchLeft['rows'][$survive]['reason'] ?? '') === 'removed';
		$checks['bulk_purge_removes_only_deleted_history'] = !gigpress_bulk_read($onlyDeleted['token']) && $remaining['ids'] === array($survive)
			&& $remaining['rows'] === array($survive => $partial['rows'][$survive]) && $recheck['rows'][$alsoRemove]['status'] === 'conflict'
			&& !str_contains(json_encode($recheck), 'Remove private data');
		$checks['announcement_purge_membership'] = gigpress_bulk_raw($groupKey) === null && get_option($groupKey) === false
			&& gigpress_bulk_raw($unrelated) === 'keep' && gigpress_effective_publication(gigpress_trash_row($survive) ?? array()) === 'published';
		delete_option($unrelated);
		$checks['purge_forgets_deleted_show_status'] = get_option($undoKey) === false;
		$checks['concurrent_csv_cannot_create_new_dependencies_during_delete'] = !$raceArmed && ($racingImport['group'] ?? '') === 'failed' && strpos($racingImport['reason'] ?? '', 'Another GigPress data change') !== false;
		$checks['concurrent_entry_keeps_values_and_rejects_without_writes'] = ($racingSave['status'] ?? '') === 'blocked' && ($racingSave['raw_state']['artist_name'] ?? '') === 'Concurrent entry kept';
		$checks['confirmed_purge_exact_counts_and_survivors'] = $done['result']['status'] === 'completed' && $done['result']['counts'] === array('shows' => 2, 'tours' => 1)
			&& $wpdb->get_col('SELECT show_id FROM ' . GIGPRESS_SHOWS) === array((string) $fixture['shows'][2])
			&& (int) $wpdb->get_var('SELECT COUNT(*) FROM ' . GIGPRESS_TOURS) === 0 && (int) $wpdb->get_var('SELECT COUNT(*) FROM ' . GIGPRESS_ARTISTS) === 1 && (int) $wpdb->get_var('SELECT COUNT(*) FROM ' . GIGPRESS_VENUES) === 1;
		$checks['unrelated_posts_options_and_recovery_records_preserved'] = get_post_status($post) === 'publish' && get_option('unrelated_permanent_delete_option') === 'keep' && $before['recovery'] === gigpress_permanent_recovery()['hash'];
		$checks['successful_confirmation_is_single_use'] = $confirm($r)['result']['status'] === 'blocked';
		$fixture = $seed(); $r = $preview(); gigpress_confirmation_epoch_rotate(); $before = $snapshot();
		$checks['reinstall_epoch_invalidates_old_reviews'] = $confirm($r)['result']['status'] === 'blocked' && $snapshot() === $before;
		$_GET = $_POST = $_REQUEST = array(); $_SERVER['REQUEST_METHOD'] = 'GET';
		ob_start(); gigpress_admin_shows(); $html = ob_get_clean(); $x = gigpress_hardening_dom($html);
		$checks['trash_entry_is_post_review_without_nested_forms_or_get_purge'] = $x->query('//form[contains(@class,"gp-permanent-start") and @method="post"]/input[@name="delete_kind" and @value="trash"]')->length === 1 && $x->query('//form//form')->length === 0 && strpos($html, 'gpaction=trash') === false;
	} finally {
		wp_set_current_user($user); update_option('gigpress_settings', $settings); $gpo = $settings;
		$wpdb->query('ALTER TABLE ' . GIGPRESS_TOURS . ' ENGINE=InnoDB');
		foreach ($oldRecovery as $key => $value) { if ($value === false) delete_option($key); else update_option($key, $value); }
		$_GET = $oldGet; $_POST = $oldPost; $_REQUEST = $oldRequest; $_SERVER['REQUEST_METHOD'] = $oldMethod;
	}
	return array('checks' => $checks);
}
