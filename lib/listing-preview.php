<?php
/** Build a self-contained show listing from author choices, independent of the current visitor. */
require_once __DIR__ . '/listing-selection.php';

/** The first option in each set is the default when the shortcode omits an attribute. */
function gigpress_listing_choices(): array {
	return array(
		'scope' => array('upcoming', 'past', 'today', 'all'),
		'sort' => array('auto', 'asc', 'desc'),
		'group_artists' => array('yes', 'no'),
		'artist_order' => array('custom', 'alphabetical'),
		'show_menu' => array('off', 'monthly', 'yearly'),
		'show_menu_count' => array('no', 'yes'),
		'menu_sort' => array('desc', 'asc'),
	);
}

function gigpress_listing_defaults(): array {
	return array_map(static fn($choices) => $choices[0], gigpress_listing_choices())
		+ array('limit' => '', 'menu_title' => '');
}

/** Accept native checkboxes or canonical preset values. Never discard an unavailable ID. */
function gigpress_listing_settings($input): array|WP_Error {
	$error = new WP_Error('invalid_listing', __('Check the listing options and update the preview.', 'gigpress'));
	if (!is_array($input)) return $error;
	$settings = gigpress_listing_defaults();
	$entities = array_diff_key($input, $settings);
	foreach (gigpress_listing_choices() as $key => $choices) {
		if (!array_key_exists($key, $input)) continue;
		if (!in_array($input[$key], $choices, true)) return $error;
		$settings[$key] = $input[$key];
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
