<?php
require_once __DIR__ . '/draft-preview.php';

/** A selection belongs to a single list, owner and site. No show data is stored here. */
function gigpress_list_selection_key(string $token): string {
	$epoch = (string) get_option('gigpress_confirmation_epoch', '');
	return 'gigpress_show_selection_' . get_current_blog_id() . '_' . substr(hash('sha256', $epoch), 0, 16) . '_' . $token;
}

/** Paging, sort, display size and searching within a name picker do not change membership. */
function gigpress_list_criteria(array $state): array {
	$criteria = array_intersect_key($state, array_flip(array('scope', 'artist_id', 'tour_id', 'venue_id', 'gp_search',
		'gp_from', 'gp_through', 'gp_status', 'gp_visibility', 'view_show_id', 'gp_invalid')));
	// A direct show link appears as the equivalent exact-number search in the form.
	if (isset($criteria['view_show_id'])) {
		$criteria['gp_search'] = '#' . $criteria['view_show_id'];
		unset($criteria['view_show_id']);
	}
	ksort($criteria);
	return $criteria;
}

function gigpress_list_page(array &$state): array {
	$record = array('ids' => array(), 'revision' => '');
	if (isset($state['gp_selection'])) {
		$record = get_transient(gigpress_list_selection_key($state['gp_selection']));
		if (!is_array($record) || !gigpress_listing_allowed() || ($record['owner'] ?? 0) !== get_current_user_id()
			|| ($record['site'] ?? 0) !== get_current_blog_id() || ($record['expires'] ?? 0) <= time()
			|| ($record['criteria'] ?? null) !== gigpress_list_criteria($state) || !is_array($record['ids'] ?? null)
			|| !is_string($record['revision'] ?? null)) {
			return array('problem' => 'expired', 'selected' => array(), 'revision' => '', 'removed' => 0,
				'rows' => array(), 'count' => 0, 'total_pages' => 1, 'offset' => 0, 'records_per_page' => $state['limit']);
		}
	}
	$page = gigpress_list_query($state, $record['ids']) + array('selected' => array());
	$page['revision'] = $record['revision'];
	$page['removed'] = count($record['ids']) - count($page['selected']);
	return $page;
}

function gigpress_list_page_action(array $state, array $page): string {
	// Bind the form to the actual ordered rows. Reject stale pages rather than guessing which boxes were unchecked.
	return 'gigpress-list-' . hash('sha256', wp_json_encode(array(get_current_blog_id(), $state, $page['revision'],
		$page['selected'], array_column($page['rows'], 'show_id'))));
}

function gigpress_list_change_action(array $state, array $target, string $revision): string {
	return 'gigpress-change-filters-' . hash('sha256', wp_json_encode(array(get_current_blog_id(), $state, $target, $revision)));
}

function gigpress_list_store(array &$state, array $page, array $ids): bool {
	if (!$ids) {
		if (isset($state['gp_selection']) && !delete_transient(gigpress_list_selection_key($state['gp_selection']))) return false;
		if (isset($state['gp_review'])) $state['gp-page'] = $state['gp_origin'] ?? 1;
		unset($state['gp_selection'], $state['gp_review'], $state['gp_origin']);
		return true;
	}
	if (!$page['removed'] && $ids === $page['selected']) return true;
	$token = $state['gp_selection'] ?? wp_generate_password(40, false, false);
	$record = array('owner' => get_current_user_id(), 'site' => get_current_blog_id(), 'criteria' => gigpress_list_criteria($state),
		'ids' => $ids, 'revision' => wp_generate_uuid4(), 'expires' => time() + 2 * HOUR_IN_SECONDS);
	$key = gigpress_list_selection_key($token);
	if (!set_transient($key, $record, 2 * HOUR_IN_SECONDS) || get_transient($key) !== $record) return false;
	$state['gp_selection'] = $token;
	return true;
}

/** Read the page and update the selection under the same per-site lock as show mutations. */
function gigpress_list_submit(array $state, array $post) {
	$invalid = new WP_Error('invalid', __('This selection could not be verified. Check the list and try again.', 'gigpress'));
	if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST' || !gigpress_listing_allowed()
		|| ($post['gp_complete'] ?? '') !== '1' || !is_string($post['gp_action'] ?? '')
		|| !is_string($post['gp_page_nonce'] ?? '')) return $invalid;
	return gigpress_with_data_lock(static function () use ($state, $post, $invalid) {
		$page = gigpress_list_page($state);
		if (in_array($page['problem'] ?? '', array('database', 'expired'), true)
			|| !wp_verify_nonce($post['gp_page_nonce'], gigpress_list_page_action($state, $page))) {
			return new WP_Error('stale', __('The list or selection changed. Review the current page and select your shows again.', 'gigpress'));
		}
		$command = $post['gp_action'];
		if (in_array($command, array('publish-drafts', 'schedule-announcement'), true) && !gigpress_can_publish_shows()) return new WP_Error('publication', gigpress_publication_denied());
		if (isset($page['problem']) && !in_array($command, array('reset', 'apply', 'clear'), true)) return $invalid;
		$storage = new WP_Error('storage', __('Your selection could not be saved. Check your choices before continuing.', 'gigpress'));
		if ($command === 'confirm-filter') {
			$target = gigpress_list_state($post);
			if (isset($target['gp_selection']) || !is_string($post['gp_change_nonce'] ?? null)
				|| !wp_verify_nonce($post['gp_change_nonce'], gigpress_list_change_action($state, $target, $page['revision']))) return $invalid;
			if (!gigpress_list_store($state, $page, array())) return $storage;
			return array('kind' => 'navigate', 'state' => $target);
		}

		$shown = array_map('intval', array_column($page['rows'], 'show_id'));
		$checked = gigpress_trash_selection($post);
		$editable = array();
		foreach ($page['rows'] as $row) {
			if (gigpress_can_change_show((array) $row)) $editable[] = (int) $row->show_id;
		}
		if ($checked === false || array_diff($checked, $shown)) return $invalid;
		if (array_diff($checked, $editable)) return new WP_Error('publication', gigpress_publication_denied());
		if ($command === 'select-page') $checked = $editable;
		if ($command === 'clear-page') $checked = array();
		$ids = array_merge(array_diff($page['selected'], $shown), $checked);
		sort($ids, SORT_NUMERIC);
		if ($command === 'clear') $ids = array();
		if (in_array($command, array('review', 'bulk', 'move', 'preview-drafts', 'publish-drafts', 'schedule-announcement'), true) && !$ids) return new WP_Error('empty', __('Check at least one show to review your selection.', 'gigpress'));

		$target = $state; // Carry existing state through display-only changes.
		if ($command === 'apply') {
			$target = gigpress_list_state($post);
			unset($target['gp_selection'], $target['gp_review'], $target['gp_origin']);
			$target['gp-page'] = 1;
		} elseif ($command === 'reset') {
			$target = gigpress_list_reset($state);
		} elseif (preg_match('/\Ascope-(all|past|upcoming)\z/', $command, $parts)) {
			$target['scope'] = $parts[1];
			$target['gp-page'] = 1;
			unset($target['view_show_id'], $target['gp_selection'], $target['gp_review'], $target['gp_origin']);
		} elseif (preg_match('/\Apage-([1-9][0-9]*)\z/', $command, $parts)) {
			if ((int) $parts[1] > $page['total_pages']) return $invalid;
			$target['gp-page'] = (int) $parts[1];
		} elseif ($command === 'review') {
			$target['gp_origin'] = $state['gp-page'];
			$target['gp-page'] = 1;
			$target['gp_review'] = 1;
		} elseif ($command === 'back') {
			$target['gp-page'] = $state['gp_origin'] ?? 1;
			unset($target['gp_review'], $target['gp_origin']);
		} elseif (!in_array($command, array('clear', 'select-page', 'clear-page', 'save', 'trash', 'bulk', 'move', 'preview-drafts', 'publish-drafts', 'schedule-announcement'), true)) return $invalid;

		if ($command === 'trash') {
			if (!is_string($post['_wpnonce'] ?? null) || !wp_verify_nonce($post['_wpnonce'], 'gigpress-action')) return $invalid;
			$targets = isset($post['trash_single_id']) ? gigpress_trash_selection($post, true) : $ids;
			if (!$targets || (isset($post['trash_single_id']) && array_diff($targets, $shown))) {
				return new WP_Error('empty', __('Select at least one show to move to Trash.', 'gigpress'));
			}
		}
		if (!gigpress_list_store($state, $page, $ids)) return $storage;
		if ($command === 'schedule-announcement') return gigpress_bulk_start($state, $ids, 'announce');
		if ($command === 'publish-drafts') return gigpress_bulk_start($state, $ids, 'publish');
		if ($command === 'preview-drafts') return gigpress_draft_preview($state, $ids);
		if ($command === 'bulk' || $command === 'move') return gigpress_bulk_start($state, $ids, $command === 'move' ? 'move' : 'edit');
		if ($command === 'trash') return array('kind' => 'trash', 'state' => $state, 'ids' => $targets);
		if ($ids && gigpress_list_criteria($state) !== gigpress_list_criteria($target)) {
			// Bind the warning to the checks counted under this lock, even if a second tab saves before rendering.
			$current = gigpress_list_page($state);
			if (isset($current['problem']) || $current['selected'] !== $ids) return $invalid;
			return array('kind' => 'warning', 'state' => $state, 'target' => $target, 'count' => count($ids),
				'page_action' => gigpress_list_page_action($state, $current),
				'change_action' => gigpress_list_change_action($state, $target, $current['revision']));
		}
		if ($ids) $target['gp_selection'] = $state['gp_selection'];
		else {
			if (isset($target['gp_review'])) $target['gp-page'] = $target['gp_origin'] ?? 1;
			unset($target['gp_selection'], $target['gp_review'], $target['gp_origin']);
		}
		return array('kind' => 'navigate', 'state' => $target);
	}, static fn() => new WP_Error('busy', __('Another show change is in progress. Try again.', 'gigpress')));
}
