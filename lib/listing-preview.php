<?php
/** Build a self-contained show listing from author choices, independent of the current visitor. */
require_once __DIR__ . '/visitor-filters.php';

/** The first option in each set is the default when the shortcode omits an attribute. */
function gigpress_listing_choices(): array {
	return array(
		'scope' => array('upcoming' => __('Upcoming', 'gigpress'), 'past' => __('Past', 'gigpress'),
			'today' => __('Today', 'gigpress'), 'all' => __('All dates', 'gigpress')),
		'sort' => array('auto' => __('Automatic', 'gigpress'), 'asc' => __('Oldest first', 'gigpress'), 'desc' => __('Newest first', 'gigpress')),
		'group_artists' => array('yes' => __('Group by artist', 'gigpress'), 'no' => __('One list', 'gigpress')),
		'artist_order' => array('custom' => __('Custom order', 'gigpress'), 'alphabetical' => __('Alphabetical', 'gigpress')),
		'show_menu' => array('off' => __('Off', 'gigpress'), 'monthly' => __('Monthly', 'gigpress'), 'yearly' => __('Yearly', 'gigpress')),
		'show_menu_count' => array('no' => __('No', 'gigpress'), 'yes' => __('Yes', 'gigpress')),
		'menu_sort' => array('desc' => __('Newest first', 'gigpress'), 'asc' => __('Oldest first', 'gigpress')),
	);
}

function gigpress_listing_defaults(): array {
	return array_map('array_key_first', gigpress_listing_choices())
		+ array('limit' => '', 'menu_title' => '', 'visitor_filters' => '', 'filter_id' => '');
}

/** Accept native checkboxes or canonical preset values. Never discard an unavailable ID. */
function gigpress_listing_settings($input): array|WP_Error {
	$error = new WP_Error('invalid_listing', __('Check the listing options and update the preview.', 'gigpress'));
	if (!is_array($input)) return $error;
	$settings = gigpress_listing_defaults();
	$entities = array_diff_key($input, $settings);
	foreach (gigpress_listing_choices() as $key => $choices) {
		if (!array_key_exists($key, $input)) continue;
		if (!is_string($input[$key]) || !isset($choices[$input[$key]])) return $error;
		$settings[$key] = $input[$key];
	}
	$fields = gigpress_visitor_fields(array_key_exists('visitor_filters', $input) ? $input['visitor_filters'] : '');
	if ($fields === null) return $error;
	if ($fields) {
		if (!gigpress_visitor_id_valid($input['filter_id'] ?? null)) {
			return new WP_Error('invalid_filter_id', __('Start the filter ID with a lowercase letter. Use up to 40 lowercase letters, numbers or hyphens.', 'gigpress'));
		}
		$settings['visitor_filters'] = implode(',', $fields);
		$settings['filter_id'] = $input['filter_id'];
		if (!in_array('date', $fields, true)) $settings['show_menu'] = 'off';
		elseif ($settings['show_menu'] === 'off') $settings['show_menu'] = 'monthly';
	}
	if (array_key_exists('limit', $input) && $input['limit'] !== '') {
		$limit = $input['limit'];
		if ((!is_string($limit) && !is_int($limit)) || !gigpress_public_id($limit)) {
			return new WP_Error('invalid_limit', __('Enter a positive whole number or leave the show limit blank.', 'gigpress'));
		}
		$settings['limit'] = (string) $limit;
	}
	if (array_key_exists('menu_title', $input) && $settings['show_menu'] !== 'off') {
		// The label must survive a round trip through WordPress shortcode parsing.
		$title = $input['menu_title'];
		if (!is_string($title) || preg_match('/\A[^\x00-\x1f"<>\\\\\[\]]{0,100}\z/u', $title) !== 1 || trim($title) === '0') {
			return new WP_Error('invalid_title', __('Use a short date menu label without quotes, brackets, markup or backslashes.', 'gigpress'));
		}
		$settings['menu_title'] = trim($title);
	}
	if (!$entities) return $settings;
	$invalid = new WP_Error('invalid_selection', sprintf(
		__('Choose up to %d valid items in each group.', 'gigpress'), GIGPRESS_ICAL_FILTER_LIMIT));
	$filters = gigpress_form_filters($entities);
	if (!$filters) return $invalid;
	if (gigpress_selection_names($filters) === null) {
		return new WP_Error('unavailable', __('Remove the unavailable artist, tour or venue and update the preview.', 'gigpress'));
	}
	return gigpress_ical_filter_values($filters) + $settings;
}

/** Only serialize the validated settings. Inactive controls and unrestricted groups are omitted. */
function gigpress_listing_shortcode(array $settings): string {
	$attributes = array_diff_assoc($settings, gigpress_listing_defaults());
	if ($settings['group_artists'] === 'no') unset($attributes['artist_order']);
	if ($settings['show_menu'] === 'off') unset($attributes['menu_sort'], $attributes['show_menu_count']);
	$text = '[gigpress_shows';
	foreach ($attributes as $key => $value) $text .= sprintf(' %s="%s"', $key, $value);
	return $text . ']';
}

/** Count all matches in SQL, applying grouped limits before summing the displayed rows. */
function gigpress_listing_counts(string $source, bool $grouped, int $limit): array {
	global $wpdb;
	if ($grouped && $limit) {
		$sum = $wpdb->prepare('COALESCE(SUM(LEAST(shows, %d)), 0)', $limit);
		$sql = "SELECT COALESCE(SUM(shows), 0) AS total, $sum AS displayed
			FROM (SELECT COUNT(*) AS shows $source GROUP BY s.show_artist_id) AS by_artist";
	} else {
		$sql = 'SELECT COUNT(*) AS total' . $source;
	}
	$row = gigpress_feed_rows($sql)[0] ?? null;
	if (!isset($row->total)) throw new RuntimeException('Listing counts unavailable.');
	$total = (int) $row->total;
	$displayed = $limit ? ($grouped ? (int) $row->displayed : min($total, $limit)) : $total;
	return array($total, $displayed);
}

/** For small per-artist limits, only the first five matching artists can contribute. */
function gigpress_listing_sample(string $source, array $settings, bool $grouped, int $size): array {
	global $wpdb;
	if (!$size) return array();
	[, $artist_sort, $show_order] = gigpress_listing_order($settings['scope'], $settings['sort'], $settings['artist_order']);
	$sql = 'SELECT s.show_id, s.show_date, s.show_expire, s.show_time, s.show_status,
		a.artist_name, v.venue_name, v.venue_city' . $source;
	$limit = (int) $settings['limit'];
	if (!$grouped || !$limit || $limit >= $size) {
		$order = $grouped ? "$artist_sort, $show_order" : $show_order;
		return gigpress_feed_rows($sql . " ORDER BY $order" . $wpdb->prepare(' LIMIT %d', $size));
	}
	$artists = gigpress_feed_rows('SELECT DISTINCT a.artist_id, a.artist_order, a.artist_alpha' . $source
		. " ORDER BY $artist_sort" . $wpdb->prepare(' LIMIT %d', $size));
	$sample = array();
	foreach ($artists as $artist) {
		$pick = $wpdb->prepare(" AND s.show_artist_id = %d ORDER BY $show_order LIMIT %d",
			$artist->artist_id, min($size - count($sample), $limit));
		array_push($sample, ...gigpress_feed_rows($sql . $pick));
		if (count($sample) === $size) break;
	}
	return $sample;
}

/** Plain text for both server-rendered fields and live updates. Keep IDs for preview parity. */
function gigpress_listing_sample_item(object $row): array {
	$date = mysql2date(get_option('date_format'), $row->show_date);
	if ($row->show_expire > $row->show_date) $date .= ' – ' . mysql2date(get_option('date_format'), $row->show_expire);
	if ($row->show_time !== '00:00:01') $date .= ' ' . mysql2date(get_option('time_format'), $row->show_date . ' ' . $row->show_time);
	$status = match ($row->show_status) {
		'cancelled' => __('Cancelled', 'gigpress'),
		'soldout' => __('Sold Out', 'gigpress'),
		default => '',
	};
	$venue = gigpress_calendar_plain_text($row->venue_name);
	if ($row->venue_city !== '') $venue .= ' · ' . gigpress_calendar_plain_text($row->venue_city);
	return array('id' => (int) $row->show_id, 'date' => $date, 'artist' => gigpress_calendar_plain_text($row->artist_name),
		'venue' => $venue, 'status' => $status);
}

/** Deliberately independent of the public URL, templates, feed state and private preferences. */
function gigpress_listing_preview_data($input): array|WP_Error {
	try {
		$settings = gigpress_listing_settings($input);
		if (is_wp_error($settings)) return $settings;
		$filters = gigpress_form_filters(array_diff_key($settings, gigpress_listing_defaults()));
		$source = gigpress_listing_source($filters, $settings['scope']);
		$grouped = gigpress_listing_grouped($settings['group_artists'], $filters);
		[$total, $displayed] = gigpress_listing_counts($source, $grouped, (int) $settings['limit']);
		$size = min(5, $displayed);
		$rows = gigpress_listing_sample($source, $settings, $grouped, $size);
		if (count($rows) !== $size) throw new RuntimeException('Incomplete listing sample.');
		$sample = array_map('gigpress_listing_sample_item', $rows);
		$shortcode = gigpress_listing_shortcode($settings);
		return compact('settings', 'total', 'displayed', 'sample', 'shortcode');
	} catch (Throwable $error) {
		return new WP_Error('preview_failed', __('Could not load the listing. Update the preview to try again.', 'gigpress'));
	}
}
