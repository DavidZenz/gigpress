<?php
/** Only called after verifying the Shows POST and resolving explicit checks under the site lock. */
function gigpress_draft_preview(array $state, array $ids): array|WP_Error {
	global $wpdb;
	if (!$ids || !gigpress_can_manage_shows()) return new WP_Error('preview', __('Select at least one draft to preview.', 'gigpress'));
	try {
		$source = gigpress_list_source(gigpress_list_state(array('scope' => 'all', 'gp_visibility' => 'draft')));
		if (!$source) throw new RuntimeException('selection_unavailable');
		[, $artists, $dates] = gigpress_listing_order('all', 'asc', 'custom');
		$rows = gigpress_feed_rows('SELECT *' . $source . $wpdb->prepare(
			' AND s.show_id IN (' . gigpress_ical_placeholders($ids) . ')', $ids) . " ORDER BY $artists, $dates");
	} catch (RuntimeException $error) {
		return new WP_Error('preview', __('The selected drafts could not be loaded. Review the selection and try again.', 'gigpress'));
	}
	// The rows exist only for this request. No preview token or draft data is stored in the list URL.
	return array('kind' => 'draft-preview', 'state' => $state, 'rows' => $rows, 'skipped' => count($ids) - count($rows),
		'session' => wp_create_nonce('gigpress-draft-preview-' . get_current_blog_id()));
}

function gigpress_draft_preview_allowed(array $preview): bool {
	return ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && gigpress_can_manage_shows()
		&& wp_verify_nonce($preview['session'], 'gigpress-draft-preview-' . get_current_blog_id());
}
