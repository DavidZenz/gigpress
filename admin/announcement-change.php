<?php
/** The publisher can change one performance without changing the group's clock or membership. */
function gigpress_announcement_review_change(array $record, array $post, array $group): array|WP_Error {
	$patch = gigpress_bulk_patch($post['gp_modes'] ?? null, $post['gp_values'] ?? null);
	$form = array('kind' => 'bulk', 'record' => $record, 'input' => $post);
	if (is_wp_error($patch)) return $form + array('error' => $patch);
	$data = gigpress_bulk_snapshot($group['ids'], $patch);
	$rows = gigpress_announcement_rows($group, $data, $record['rows']);
	$destination = gigpress_bulk_destination($patch, $data);
	if (!$destination) return $form + array('error' => new WP_Error('destination', __('Choose an existing venue and an active tour.', 'gigpress')));
	$id = $record['target'];
	$comparison = gigpress_bulk_comparison(array($id), $patch, $data)[$id];
	if ($comparison['status'] !== 'pending') {
		return $form + array('error' => new WP_Error('change', $comparison['problem'] ?? __('Choose a change to this scheduled show.', 'gigpress')));
	}
	$review = gigpress_bulk_record('review', compact('patch', 'rows', 'comparison', 'destination') + $record);
	return gigpress_bulk_open($review, $record);
}

/** Recheck both the original and the proposed venue, tour and local clock under the group lock. */
function gigpress_announcement_apply_change(array $review, array &$data): void {
	$id = $review['target'];
	$row = $review['comparison'];
	$patch = $review['patch'];
	$show = $data['shows'][$id] ?? null;
	if (!$show || !in_array($id, $review['members'], true) || $review['clock'] !== $review['group']['clock']
		|| $review['destination'] !== gigpress_bulk_destination($patch, $data)
		|| !gigpress_bulk_clocks_match($row, $show, $patch, $data)) throw new UnexpectedValueException('stale_change');
	$changes = array_intersect_key($patch, $row['original']);
	if (isset($changes['show_timezone'])) $changes['show_timezone'] = $row['timezone'];
	if (!gigpress_bulk_write($id, $show, $changes, false, $review['group']['revision'])) throw new RuntimeException('performance_write');
	$data['shows'][$id] = array_replace($show, $changes);
}
