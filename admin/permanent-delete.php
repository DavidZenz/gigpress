<?php
/* POST-only, single-use reviews. Delete only the exact reviewed IDs, atomically. */
function gigpress_permanent_config(string $kind): array {
	$config = array(
		'trash' => array('page' => 'gigpress-shows', 'groups' => array(
			'shows' => array(GIGPRESS_SHOWS, 'show_id', "show_status = 'deleted'"),
			'tours' => array(GIGPRESS_TOURS, 'tour_id', "tour_status = 'deleted'"))),
		'artist' => array('page' => 'gigpress-artists', 'groups' => array('artists' => array(GIGPRESS_ARTISTS, 'artist_id', ''))),
		'venue' => array('page' => 'gigpress-venues', 'groups' => array('venues' => array(GIGPRESS_VENUES, 'venue_id', ''))));
	return $config[$kind] ?? array();
}

function gigpress_permanent_key(string $kind, ?int $owner = null): string {
	return 'gigpress_permanent_delete_' . hash('sha256', get_current_blog_id() . ':' . ($owner ?? get_current_user_id()) . ':' . $kind . ':' . (string) get_option('gigpress_confirmation_epoch', ''));
}

function gigpress_permanent_rows(string $sql): array {
	global $wpdb;
	$wpdb->last_error = '';
	$rows = $wpdb->get_results($sql, ARRAY_A);
	if ($wpdb->last_error !== '' || !is_array($rows)) throw new RuntimeException('read_failed');
	return $rows;
}

function gigpress_permanent_query(string $sql) {
	global $wpdb;
	$wpdb->last_error = '';
	$result = $wpdb->query($sql);
	if ($result === false || $wpdb->last_error !== '') throw new RuntimeException('write_failed');
	return $result;
}

function gigpress_permanent_raw(string $key): ?string {
	global $wpdb;
	$rows = gigpress_permanent_rows($wpdb->prepare("SELECT option_value FROM {$wpdb->options} WHERE option_name = %s", $key));
	return $rows ? (string) $rows[0]['option_value'] : null;
}

function gigpress_permanent_consume(string $key, string $raw): bool {
	global $wpdb;
	$removed = gigpress_permanent_query($wpdb->prepare("DELETE FROM {$wpdb->options} WHERE option_name = %s AND BINARY option_value = BINARY %s", $key, $raw));
	wp_cache_delete($key, 'options');
	return $removed === 1;
}

function gigpress_permanent_recovery(): array {
	global $wpdb;
	$rows = gigpress_permanent_rows("SELECT option_name, option_value FROM {$wpdb->options} WHERE option_name IN ('gigpress_tour_restore_map', 'gigpress_tour_conversion_journal') ORDER BY option_name");
	$raw = array(); $journal = array();
	foreach ($rows as $row) {
		$value = maybe_unserialize($row['option_value']);
		if (!is_array($value)) throw new RuntimeException('recovery_unavailable');
		$raw[$row['option_name']] = $row['option_value'];
		if ($row['option_name'] === 'gigpress_tour_conversion_journal') $journal = $value;
	}
	return array('hash' => hash('sha256', serialize($raw)), 'journal' => $journal);
}

function gigpress_permanent_snapshot(string $kind, int $target, bool $lock = false): array {
	global $wpdb;
	$config = gigpress_permanent_config($kind);
	$snapshot = array('groups' => array());
	foreach ($config['groups'] as $group => $spec) {
		list($table, $pk, $predicate) = $spec;
		$ids = array(); $sample = array(); $cursor = 0; $hash = hash_init('sha256');
		do {
			$where = $kind === 'trash' ? $predicate : $wpdb->prepare($pk . ' = %d', $target);
			$rows = gigpress_permanent_rows($wpdb->prepare("SELECT * FROM {$table} WHERE {$where} AND {$pk} > %d ORDER BY {$pk} LIMIT 100", $cursor) . ($lock ? ' FOR UPDATE' : ''));
			foreach ($rows as $row) {
				$id = (int) $row[$pk]; $ids[] = $id; $cursor = $id;
				hash_update($hash, serialize($row));
				if ($group === 'shows' && (int) ($row['show_announce_at'] ?? 0) > 0) {
					if (gigpress_effective_publication($row) !== 'published') throw new RuntimeException('pending_announcement');
					$snapshot['released'][$row['show_announcement']] = $id;
				}
				if (count($sample) < 20) {
					if ($group === 'shows') $label = sprintf(__('Show #%1$d — %2$s — artist #%3$d, venue #%4$d', 'gigpress'), $id, $row['show_date'], $row['show_artist_id'], $row['show_venue_id']);
					else $label = '#' . $id . ' — ' . $row[rtrim($group, 's') . '_name'];
					$sample[] = $label;
				}
			}
		} while (count($rows) === 100);
		if ($kind !== 'trash' && count($ids) !== 1) throw new RuntimeException('selection_unavailable');
		$snapshot['groups'][$group] = array('ids' => $ids, 'hash' => hash_final($hash), 'sample' => $sample);
	}
	if ($kind === 'artist' || $kind === 'venue') {
		$column = $kind === 'artist' ? 'show_artist_id' : 'show_venue_id';
		if (gigpress_permanent_rows($wpdb->prepare('SELECT show_id FROM ' . GIGPRESS_SHOWS . ' WHERE ' . $column . ' = %d LIMIT 1', $target) . ($lock ? ' FOR UPDATE' : ''))) throw new RuntimeException('show_dependencies');
	}
	if ($kind === 'trash') {
		foreach (array_chunk($snapshot['groups']['tours']['ids'], 100) as $ids) {
			if (gigpress_permanent_rows('SELECT show_id FROM ' . GIGPRESS_SHOWS . ' WHERE show_tour_id IN (' . implode(',', $ids) . ") AND (show_status IS NULL OR show_status <> 'deleted') LIMIT 1" . ($lock ? ' FOR UPDATE' : ''))) throw new RuntimeException('tour_dependencies');
		}
	}
	$recovery = gigpress_permanent_recovery();
	$selected = array(); foreach ($snapshot['groups'] as $group => $data) $selected[$group] = array_fill_keys($data['ids'], true);
	foreach ($recovery['journal'] as $entry) {
		if (!is_array($entry)) throw new RuntimeException('recovery_unavailable');
		if (!empty($entry['terminal'])) continue;
		if (!is_array($entry['shows'] ?? null)) throw new RuntimeException('recovery_unavailable');
		if (isset($selected['tours'][(int) ($entry['tour_id'] ?? 0)]) || isset($selected['artists'][(int) ($entry['target_artist_id'] ?? 0)])) throw new RuntimeException('pending_recovery');
		foreach ($entry['shows'] as $id => $show_state) {
			if (!is_array($show_state)) throw new RuntimeException('recovery_unavailable');
			if (isset($selected['shows'][(int) $id])) throw new RuntimeException('pending_recovery');
			foreach (array('original', 'intended', 'latest') as $step) {
				$reference = $show_state[$step] ?? null;
				if ($reference !== null && !is_array($reference)) throw new RuntimeException('recovery_unavailable');
				if (is_array($reference) && (isset($selected['artists'][(int) ($reference['artist_id'] ?? 0)]) || isset($selected['tours'][(int) ($reference['tour_id'] ?? 0)]))) throw new RuntimeException('pending_recovery');
			}
		}
	}
	$snapshot['recovery_hash'] = $recovery['hash'];
	return $snapshot;
}

function gigpress_permanent_counts(array $snapshot): array {
	$counts = array();
	foreach ($snapshot['groups'] as $group => $data) $counts[$group] = count($data['ids']);
	return $counts;
}

function gigpress_permanent_valid_snapshot(string $kind, array $snapshot): bool {
	$groups = $snapshot['groups'] ?? null;
	if (!is_array($groups) || array_keys($groups) !== array_keys(gigpress_permanent_config($kind)['groups'])
		|| !is_string($snapshot['recovery_hash'] ?? null) || !preg_match('/\A[a-f0-9]{64}\z/D', $snapshot['recovery_hash'])) return false;
	foreach ($groups as $group) {
		if (!is_array($group) || !is_array($group['ids'] ?? null) || !array_is_list($group['ids']) || count(array_unique($group['ids'], SORT_REGULAR)) !== count($group['ids'])
			|| !is_string($group['hash'] ?? null) || !preg_match('/\A[a-f0-9]{64}\z/D', $group['hash'])
			|| !is_array($group['sample'] ?? null) || count($group['sample']) > 20) return false;
		foreach ($group['ids'] as $id) if (!is_int($id) || $id < 1) return false;
		foreach ($group['sample'] as $text) if (!is_string($text)) return false;
	}
	return true;
}

function gigpress_permanent_count_text(array $counts): string {
	$parts = array();
	foreach ($counts as $group => $count) {
		// Literal calls keep all plural strings discoverable by translation tools.
		if ($group === 'shows') $text = _n('%d show', '%d shows', $count, 'gigpress');
		elseif ($group === 'tours') $text = _n('%d tour', '%d tours', $count, 'gigpress');
		elseif ($group === 'artists') $text = _n('%d artist', '%d artists', $count, 'gigpress');
		else $text = _n('%d venue', '%d venues', $count, 'gigpress');
		$parts[] = sprintf($text, $count);
	}
	return implode(' · ', $parts);
}

function gigpress_permanent_url(string $kind, array $state): string {
	return $kind === 'trash' ? gigpress_list_url($state) : add_query_arg(array('page' => gigpress_permanent_config($kind)['page'], 'gp-page' => $state['gp-page'] ?? 1), admin_url('admin.php'));
}

function gigpress_permanent_notice(string $kind, array $state, string $message, string $status = 'blocked', array $counts = array()): array {
	$class = $status === 'completed' ? 'notice-success' : ($status === 'cancelled' ? 'notice-info' : 'notice-error');
	echo '<div id="gp-permanent-result" tabindex="-1" class="notice inline ' . esc_attr($class) . '" role="' . ($status === 'blocked' || $status === 'unverified' ? 'alert' : 'status') . '"><p>' . esc_html($message) . ' <a href="' . esc_url(gigpress_permanent_url($kind, $state)) . '">' . esc_html__('Return to the list', 'gigpress') . '</a></p></div>';
	return array('status' => $status, 'state' => $state, 'counts' => $counts);
}

function gigpress_permanent_form_fields(string $kind, int $target): void {
	echo '<input type="hidden" name="gpaction" value="permanent-delete" /><input type="hidden" name="delete_kind" value="' . esc_attr($kind) . '" /><input type="hidden" name="delete_target" value="' . esc_attr($target) . '" />';
}

function gigpress_permanent_preview_button(string $kind, int $target = 0, array $state = array()): void {
	echo '<form class="gp-permanent-start" method="post" action="' . esc_url(gigpress_permanent_url($kind, $state)) . '">';
	gigpress_permanent_form_fields($kind, $target);
	if ($kind === 'trash') gigpress_list_state_fields($state);
	echo '<input type="hidden" name="delete_stage" value="preview" /><input type="hidden" name="_wpnonce" value="' . esc_attr(wp_create_nonce('gigpress-permanent-preview-' . $kind)) . '" />';
	echo '<button type="submit" class="button-link delete">' . esc_html($kind === 'trash' ? __('Review permanent deletion', 'gigpress') : __('Permanently delete…', 'gigpress')) . '</button></form>';
}

function gigpress_permanent_preview_markup(array $intent, string $token, bool $ack_missing = false): void {
	$counts = gigpress_permanent_counts($intent['snapshot']); $total = array_sum($counts);
	echo '<div class="wrap gigpress gp-permanent-review" id="gp-permanent-review" tabindex="-1"><h1>' . esc_html__('Review permanent deletion', 'gigpress') . '</h1>';
	if ($ack_missing) echo '<p class="notice notice-error">' . esc_html__('Select the acknowledgment before confirming permanent deletion.', 'gigpress') . '</p>';
	echo '<p><strong>' . esc_html(gigpress_permanent_count_text($counts)) . '</strong> (' . esc_html(sprintf(_n('%d record total', '%d records total', $total, 'gigpress'), $total)) . ')</p>';
	echo '<p>' . esc_html__('These records will be permanently deleted. This cannot be undone in GigPress. WordPress posts and other records will be kept.', 'gigpress') . '</p>';
	if ($intent['kind'] === 'trash') echo '<p>' . esc_html__('This includes all shows and tours currently in trash, regardless of the show-list filters. Shows still in use are kept.', 'gigpress') . '</p>';
	echo '<ul>';
	foreach ($intent['snapshot']['groups'] as $group) foreach ($group['sample'] as $label) echo '<li>' . esc_html($label) . '</li>';
	echo '</ul>';
	if (array_filter($counts, function ($count) { return $count > 20; })) echo '<p>' . esc_html__('Only the first 20 records of each type are listed. The exact total above includes every reviewed record.', 'gigpress') . '</p>';
	echo '<p>' . esc_html__('The review expires in 15 minutes. If records, dependencies or recovery information change, you must review again.', 'gigpress') . '</p>';
	echo '<form method="post" action="' . esc_url(gigpress_permanent_url($intent['kind'], $intent['state'])) . '">';
	gigpress_permanent_form_fields($intent['kind'], $intent['target']);
	echo '<input type="hidden" name="delete_token" value="' . esc_attr($token) . '" /><input type="hidden" name="_wpnonce" value="' . esc_attr(wp_create_nonce('gigpress-permanent-confirm-' . $token)) . '" /><input type="hidden" name="delete_cancel_nonce" value="' . esc_attr(wp_create_nonce('gigpress-permanent-cancel-' . $token)) . '" />';
	echo '<p><label><input type="checkbox" name="delete_ack" value="1" required /> ' . esc_html__('I understand that these records will be permanently deleted and cannot be restored in GigPress.', 'gigpress') . '</label></p>';
	echo '<button class="button button-primary" type="submit" name="delete_stage" value="confirm">' . esc_html(sprintf(_n('Permanently delete %d record', 'Permanently delete %d records', $total, 'gigpress'), $total)) . '</button> ';
	echo '<button class="button" type="submit" name="delete_stage" value="cancel" formnovalidate>' . esc_html__('Cancel', 'gigpress') . '</button></form></div>';
}

function gigpress_permanent_delete(string $kind): array {
	$post = wp_unslash($_POST); $config = gigpress_permanent_config($kind);
	if (!$config) $kind = 'trash';
	$state = $kind === 'trash' ? gigpress_list_state($post) : array('gp-page' => gigpress_list_positive_id($post['gp-page'] ?? null) ?: 1);
	$deny = function (string $message) use ($kind, $state) { return gigpress_permanent_notice($kind, $state, $message); };
	if (!$config || ($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST' || ($post['gpaction'] ?? '') !== 'permanent-delete' || ($post['delete_kind'] ?? '') !== $kind || !in_array($post['delete_stage'] ?? '', array('preview', 'confirm', 'cancel'), true)) return $deny(__('Use the list’s permanent-deletion review form. GET requests and direct deletion links cannot delete records.', 'gigpress'));
	if (!gigpress_can_publish_shows()) return $deny(__('Your account cannot permanently delete GigPress records.', 'gigpress'));
	$stage = $post['delete_stage']; $token = $post['delete_token'] ?? '';
	if (!is_string($token) || ($stage !== 'preview' && !preg_match('/\A[a-f0-9]{40}\z/D', $token))) return $deny(__('This review is invalid, expired or already used. Review the records again.', 'gigpress'));
	$nonce = $stage === 'cancel' ? ($post['delete_cancel_nonce'] ?? '') : ($post['_wpnonce'] ?? '');
	$nonce_action = $stage === 'preview' ? 'gigpress-permanent-preview-' . $kind : 'gigpress-permanent-' . $stage . '-' . $token;
	if (!is_string($nonce) || !wp_verify_nonce($nonce, $nonce_action)) return $deny(__('The security check failed. Open a fresh permanent-deletion review.', 'gigpress'));
	$target = $kind === 'trash' ? (($post['delete_target'] ?? null) === '0' ? 0 : false) : gigpress_list_positive_id($post['delete_target'] ?? null);
	if ($target === false) return $deny(__('The deletion selection is invalid. Review the records again.', 'gigpress'));
	if ($stage !== 'cancel' && !gigpress_require_database_ready()) return $deny(__('Deletion is paused until GigPress data and calendar identities are ready.', 'gigpress'));
	return gigpress_with_data_lock(function () use ($kind, $target, $stage, $post, $state, $token, $deny) {
		global $wpdb;
		if (!gigpress_can_publish_shows()) return $deny(gigpress_publication_denied());
		$previous = $wpdb->suppress_errors(true); $transaction = false; $intent = null; $delete_attempted = false;
		try {
			$key = gigpress_permanent_key($kind);
			if ($stage === 'preview') {
				$snapshot = gigpress_permanent_snapshot($kind, $target);
				if (!array_sum(gigpress_permanent_counts($snapshot))) return $deny(__('There are no records to permanently delete.', 'gigpress'));
				$token = bin2hex(random_bytes(20));
				$intent = array('version' => 1, 'owner' => get_current_user_id(), 'blog' => get_current_blog_id(), 'kind' => $kind, 'target' => $target, 'expires' => time() + 900,
					'token_hash' => hash('sha256', $token), 'snapshot' => $snapshot, 'state' => $state);
				update_option($key, $intent, false);
				$raw = gigpress_permanent_raw($key);
				if ($raw === null || maybe_unserialize($raw) !== $intent) throw new RuntimeException('intent_storage');
				wp_schedule_single_event($intent['expires'] + 1, 'gigpress_permanent_expire', array($key));
				gigpress_permanent_preview_markup($intent, $token);
				return array('status' => 'preview', 'state' => $state, 'counts' => gigpress_permanent_counts($snapshot));
			}
			$raw = gigpress_permanent_raw($key); $intent = $raw === null ? null : maybe_unserialize($raw);
			if (!is_array($intent) || ($intent['version'] ?? 0) !== 1 || ($intent['owner'] ?? 0) !== get_current_user_id() || ($intent['blog'] ?? 0) !== get_current_blog_id()
				|| ($intent['kind'] ?? '') !== $kind || ($intent['target'] ?? null) !== $target || !is_int($intent['expires'] ?? null) || $intent['expires'] <= time()
				|| !is_string($intent['token_hash'] ?? null) || !hash_equals($intent['token_hash'], hash('sha256', $token)) || !is_array($intent['snapshot'] ?? null) || !gigpress_permanent_valid_snapshot($kind, $intent['snapshot']) || !is_array($intent['state'] ?? null)) return $deny(__('This review is invalid, expired or already used. Review the records again.', 'gigpress'));
			$state = $intent['state'];
			if ($stage === 'confirm' && ($post['delete_ack'] ?? '') !== '1') {
				gigpress_permanent_preview_markup($intent, $token, true);
				return array('status' => 'preview', 'state' => $state, 'counts' => gigpress_permanent_counts($intent['snapshot']));
			}
			// Persist consumption BEFORE destructive SQL; rollback/crash cannot re-arm a review.
			if (!gigpress_permanent_consume($key, $raw)) throw new RuntimeException('intent_consumed');
			if ($stage === 'cancel') return gigpress_permanent_notice($kind, $state, __('Cancelled. No records were deleted.', 'gigpress'), 'cancelled');
			$tables = array(GIGPRESS_SHOWS);
			if (!empty($intent['snapshot']['released'])) $tables[] = $wpdb->options;
			foreach (gigpress_permanent_config($kind)['groups'] as $spec) $tables[] = $spec[0];
			foreach (array_unique($tables) as $table) {
				$engine = gigpress_permanent_rows($wpdb->prepare('SHOW TABLE STATUS WHERE Name = %s', $table));
				if (!$engine || strcasecmp($engine[0]['Engine'] ?? '', 'InnoDB') !== 0) throw new RuntimeException('transaction_required');
			}
			gigpress_permanent_query('START TRANSACTION'); $transaction = true;
			$fresh = gigpress_permanent_snapshot($kind, $target, true);
			if ($fresh !== $intent['snapshot']) throw new RuntimeException('selection_changed');
			foreach (gigpress_permanent_config($kind)['groups'] as $group => $spec) {
				list($table, $pk, $predicate) = $spec;
				foreach (array_chunk($fresh['groups'][$group]['ids'], 100) as $ids) {
					$where = $pk . ' IN (' . implode(',', $ids) . ')';
					if ($predicate) $where .= ' AND ' . $predicate;
					if ($kind === 'artist' || $kind === 'venue') $where .= ' AND NOT EXISTS (SELECT 1 FROM ' . GIGPRESS_SHOWS . ' WHERE show_' . $kind . '_id = ' . $table . '.' . $pk . ')';
					$delete_attempted = true;
					if (gigpress_permanent_query('DELETE FROM ' . $table . ' WHERE ' . $where) !== count($ids)) throw new RuntimeException('delete_mismatch');
					if (gigpress_permanent_rows('SELECT ' . $pk . ' FROM ' . $table . ' WHERE ' . $pk . ' IN (' . implode(',', $ids) . ')')) throw new RuntimeException('delete_readback');
				}
			}
			if (!empty($fresh['released'])) gigpress_announcement_forget_removed($fresh['released']);
			gigpress_bulk_forget_shows($fresh['groups']['shows']['ids'] ?? array());
			gigpress_permanent_query('COMMIT'); $transaction = false;
			foreach (gigpress_permanent_config($kind)['groups'] as $group => $spec) {
				foreach (array_chunk($fresh['groups'][$group]['ids'], 100) as $ids) {
					if (gigpress_permanent_rows('SELECT ' . $spec[1] . ' FROM ' . $spec[0] . ' WHERE ' . $spec[1] . ' IN (' . implode(',', $ids) . ')')) throw new RuntimeException('commit_readback');
				}
			}
			// Keep Undo available through rollback. Only forget shows whose removal was verified.
			foreach ($fresh['groups']['shows']['ids'] ?? array() as $id) delete_option(gigpress_show_undo_key($id));
			return gigpress_permanent_notice($kind, $state, sprintf(__('Permanently deleted and verified: %s. These records cannot be restored in GigPress.', 'gigpress'), gigpress_permanent_count_text(gigpress_permanent_counts($fresh))), 'completed', gigpress_permanent_counts($fresh));
		} catch (Throwable $error) {
			$reason = $error->getMessage(); $verified = !$delete_attempted;
			if ($transaction) {
				try {
					gigpress_permanent_query('ROLLBACK'); $transaction = false;
					if ($delete_attempted) $verified = is_array($intent) && gigpress_permanent_snapshot($kind, $target) === $intent['snapshot'];
				} catch (Throwable $rollback_error) { $verified = !$delete_attempted; }
			}
			$messages = array(
				'show_dependencies' => __('This artist or venue still has active or trashed shows. No records were deleted.', 'gigpress'),
				'tour_dependencies' => __('A surviving show still references a trashed tour. Resolve that relationship before permanent deletion.', 'gigpress'),
				'pending_recovery' => __('These records are needed by an unfinished tour conversion. Complete or resolve its recovery before permanent deletion.', 'gigpress'),
				'recovery_unavailable' => __('Recovery information could not be verified. Resolve it before permanent deletion.', 'gigpress'),
				'transaction_required' => __('Permanent deletion requires InnoDB tables for safe rollback. Ask your database administrator to check the GigPress tables.', 'gigpress'),
				'selection_changed' => __('The records or recovery information changed after preview. No records were deleted. Open a fresh review.', 'gigpress'),
				'selection_unavailable' => __('The selected record is no longer available. Open a fresh review.', 'gigpress'));
			$message = $verified ? ($messages[$reason] ?? __('Deletion was not completed. Open a fresh review and retry after resolving the database issue.', 'gigpress'))
				: __('Deletion could not be verified. Some records may have been deleted. Check the current lists and database before starting a fresh review; do not retry this confirmation.', 'gigpress');
			return gigpress_permanent_notice($kind, $state, $message, $verified ? 'blocked' : 'unverified');
		} finally {
			if ($transaction) $wpdb->query('ROLLBACK');
			$wpdb->suppress_errors($previous);
		}
	}, function () use ($deny) { return $deny(__('Another GigPress data change is in progress. Nothing was deleted by this request. Retry from the list.', 'gigpress')); });
}

function gigpress_permanent_expire(string $key): void {
	if (strpos($key, 'gigpress_permanent_delete_') !== 0) return;
	global $wpdb;
	$previous = $wpdb->suppress_errors(true);
	try {
		$raw = gigpress_permanent_raw($key); $intent = $raw === null ? null : maybe_unserialize($raw);
		if (is_array($intent) && is_int($intent['expires'] ?? null) && $intent['expires'] <= time()) gigpress_permanent_consume($key, $raw);
	} catch (Throwable $error) { /* Expiration is also checked synchronously. */ }
	finally { $wpdb->suppress_errors($previous); }
}
