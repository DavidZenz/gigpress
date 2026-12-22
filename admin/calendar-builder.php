<?php
/** Read-only calendar previews for the Feeds section. */

/** Count the same eligible rows as the two feeds without rendering or priming events. */
function gigpress_calendar_counts(array $filters, bool $all_dates): array {
	global $wpdb;
	$params = array(GIGPRESS_NOW, GIGPRESS_NOW);
	$sql = "SELECT COUNT(CASE WHEN s.show_expire < %s THEN 1 END) AS past,
		COUNT(CASE WHEN s.show_expire >= %s THEN 1 END) AS upcoming
		FROM " . GIGPRESS_SHOWS . " AS s
		INNER JOIN " . GIGPRESS_ARTISTS . " AS a ON a.artist_id = s.show_artist_id
		INNER JOIN " . GIGPRESS_VENUES . " AS v ON v.venue_id = s.show_venue_id
		WHERE s.show_status != 'deleted'";
	$sql .= gigpress_ical_filter_sql('s', $filters, $params);
	$rows = gigpress_feed_rows($wpdb->prepare($sql, $params));
	if (!isset($rows[0]->past, $rows[0]->upcoming)) throw new RuntimeException('Calendar counts unavailable.');
	$limit = $all_dates ? gigpress_ical_past_limit() : gigpress_ical_upcoming_limit();
	$past = $all_dates ? (int) $rows[0]->past : 0;
	$upcoming = (int) $rows[0]->upcoming;
	if (!$all_dates) $upcoming = min($upcoming, $limit);
	elseif ($limit) $past = min($past, $limit);
	return array('total' => $past + $upcoming, 'past' => $past, 'upcoming' => $upcoming, 'limit' => $limit);
}

/** Resolve one selection for both initial page rendering and live updates. */
function gigpress_calendar_preview_data($input): array|WP_Error {
	if (!is_array($input) || !in_array($input['scope'] ?? null, array('all', 'upcoming'), true)) {
		return new WP_Error('invalid_scope', __('Choose All dates or Upcoming shows.', 'gigpress'));
	}
	$all_dates = $input['scope'] === 'all';
	unset($input['scope']);
	// Only the empty option means “all”. A missing entity must never widen the result.
	$input = array_filter($input, static fn($value) => $value !== '');
	$filters = $input ? gigpress_ical_filters($input) : array();
	if ($filters === null) return new WP_Error('invalid_filters', __('Check your calendar filters and try again.', 'gigpress'));
	try {
		$label = $filters ? gigpress_ical_filter_label($filters) : '';
		if ($label === null) {
			return new WP_Error('unavailable', __('A selected artist, tour or venue is no longer available. Reset the filters and try again.', 'gigpress'));
		}
		$counts = gigpress_calendar_counts($filters, $all_dates);
	} catch (Throwable $error) {
		return new WP_Error('preview_failed', __('The calendar preview is unavailable. Try again.', 'gigpress'));
	}

	$shortcode = '';
	if ($all_dates) {
		$url = $filters ? gigpress_ical_filtered_url($filters) : gigpress_ical_all_url();
		$title = gigpress_ical_all_title($label);
		$shortcode = '[gigpress_ical_all';
		foreach ($filters as $key => $id) $shortcode .= sprintf(' %s="%d"', $key, $id);
		$shortcode .= ']';
	} else {
		$url = add_query_arg(array('feed' => 'gigpress-ical') + $filters, home_url('/'));
		$title = ($label !== '' ? $label : get_bloginfo('name')) . ' — ' . __('Upcoming shows', 'gigpress');
	}

	$total = $counts['total'];
	$summary = sprintf(_n('%s event', '%s events', $total, 'gigpress'), number_format_i18n($total));
	if ($all_dates) {
		/* translators: 1: past event count, 2: ongoing and upcoming event count. */
		$summary .= ' · ' . sprintf(__('%1$s past · %2$s ongoing or upcoming', 'gigpress'),
			number_format_i18n($counts['past']), number_format_i18n($counts['upcoming']));
		$note = $counts['limit']
			? sprintf(__('Past show limit: %s', 'gigpress'), number_format_i18n($counts['limit']))
			: __('All matching past shows included', 'gigpress');
	} else {
		$note = sprintf(__('Upcoming show limit: %s', 'gigpress'), number_format_i18n($counts['limit']));
	}
	return $counts + compact('title', 'summary', 'note', 'url', 'shortcode');
}

function gigpress_calendar_preview(): void {
	if (!current_user_can('manage_options')) wp_send_json_error(null, 403);
	check_ajax_referer('gigpress-calendar-preview', '_ajax_nonce');
	$preview = gigpress_calendar_preview_data(wp_unslash($_POST['gp_calendar'] ?? array()));
	if (is_wp_error($preview)) {
		wp_send_json_error(array('message' => $preview->get_error_message()), $preview->get_error_code() === 'preview_failed' ? 503 : 400);
	}
	wp_send_json_success($preview);
}
