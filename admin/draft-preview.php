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

/** Keep template layout and typography, without sending the browser to third-party resources. */
function gigpress_draft_preview_listing(array $rows): string {
	$gpo = $GLOBALS['gpo'];
	$gpo['display_subscriptions'] = false;
	$gigpress_private_preview = true;
	$group_artists = 'yes';
	$grouped = true;
	$scope = 'all';
	$artist = $tour = $venue = $listing_multi = false;
	$instance = $visitor = null;
	$groups = array();
	foreach ($rows as $show) $groups[$show->artist_id][] = $show;
	$total_artists = count($groups);
	[$gigpress_list_start_template, $gigpress_list_body_template, $gigpress_list_end_template, $gigpress_bundled_layout] = gigpress_listing_templates();
	ob_start();
	try {
		foreach ($groups as $shows) {
			$artist_group = $shows[0];
			include dirname(__DIR__) . '/output/listing-group.php';
		}
		$markup = ob_get_contents();
	} finally { ob_end_clean(); }
	$elements = array('table', 'thead', 'tbody', 'tfoot', 'caption', 'tr', 'th', 'td', 'div', 'p', 'span', 'a', 'time',
		'h2', 'h3', 'h4', 'h5', 'h6', 'ul', 'ol', 'li', 'br', 'em', 'strong', 'i', 'b', 'small', 'del', 's', 'abbr');
	$allowed = array_fill_keys($elements, array('class' => true));
	$allowed['th'] += array('scope' => true, 'colspan' => true);
	$allowed['td']['colspan'] = true;
	$allowed['tr']['data-show-id'] = true;
	return wp_kses($markup, $allowed);
}

function gigpress_draft_preview_screen(array $preview): void {
	if (!gigpress_draft_preview_allowed($preview)) {
		echo '<div class="notice notice-error" role="alert"><p>' . esc_html__('This private preview is unavailable. Reopen Shows and check your access.', 'gigpress') . '</p></div>';
		return;
	}
	$count = count($preview['rows']);
	?>
	<div class="wrap gigpress gp-draft-preview">
		<h1><?php esc_html_e('Private preview', 'gigpress'); ?></h1>
		<p><a href="<?php echo esc_url(gigpress_list_url($preview['state'])); ?>"><?php esc_html_e('Back to Shows', 'gigpress'); ?></a></p>
		<p role="status"><?php
			echo $count ? esc_html(sprintf(_n('%s selected draft', '%s selected drafts', $count, 'gigpress'), number_format_i18n($count)))
				: esc_html__('No selected drafts are available. Select drafts in Shows and try again.', 'gigpress');
			$skipped = $preview['skipped'];
			if ($skipped) echo ' · ' . esc_html(sprintf(_n('%s selected show skipped', '%s selected shows skipped', $skipped, 'gigpress'), number_format_i18n($skipped)));
		?></p>
		<?php if ($count) : ?>
			<p><?php esc_html_e('Only you can see this preview. Links and subscriptions are disabled. Visitors still see the published schedule.', 'gigpress'); ?></p>
			<?php echo gigpress_draft_preview_listing($preview['rows']); ?>
		<?php endif; ?>
	</div>
	<?php
}
