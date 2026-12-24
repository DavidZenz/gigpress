<?php
/** Entity selection shared by show shortcodes, date menus and the upcoming helper. */
require_once __DIR__ . '/calendar-selection.php';

/** Missing shortcode attributes default to false. A supplied invalid list must never become unfiltered. */
function gigpress_listing_filters(array $options): ?array {
	$input = array();
	foreach (array('artist', 'tour', 'venue') as $key) {
		if (array_key_exists($key, $options) && $options[$key] !== false) $input[$key] = $options[$key];
	}
	if (!$input) return array();
	$filters = gigpress_ical_filters($input);
	if ($filters === null) return null;
	try {
		return gigpress_selection_names($filters) === null ? null : $filters;
	} catch (RuntimeException $error) {
		return null;
	}
}

function gigpress_listing_error(): string {
	return '<p class="gigpress-filter-error" role="status">'
		. esc_html__('This show selection is unavailable. Check the selected artists, tours and venues.', 'gigpress') . '</p>';
}

/** A calendar follows the complete entity selection, even when the displayed period is empty. */
function gigpress_listing_subscription(array $filters): string {
	return '<p class="gigpress-subscribe">' . esc_html__('Subscribe', 'gigpress') . ': '
		. '<a class="gigpress-ical" href="' . esc_url(gigpress_ical_filtered_url($filters)) . '">'
		. esc_html__('All dates for this selection', 'gigpress') . '</a></p>';
}

function gigpress_listing_scope($scope): string {
	return gigpress_public_choice($scope, array('upcoming', 'past', 'today', 'all'), 'upcoming');
}

/** The eligible rows before any display period, ordering or limit is applied. */
function gigpress_listing_source(array $filters, string $scope): string {
	global $wpdb;
	$sql = ' FROM ' . GIGPRESS_SHOWS . ' AS s'
		. ' JOIN ' . GIGPRESS_ARTISTS . ' AS a ON a.artist_id = s.show_artist_id'
		. ' JOIN ' . GIGPRESS_VENUES . ' AS v ON v.venue_id = s.show_venue_id'
		. ' LEFT JOIN ' . GIGPRESS_TOURS . ' AS t ON t.tour_id = s.show_tour_id'
		. " WHERE s.show_status != 'deleted' AND ";
	$sql .= match ($scope) {
		'past' => 's.show_expire < %s',
		'today' => 's.show_date <= %s AND s.show_expire >= %s',
		'all' => "s.show_expire != ''",
		default => 's.show_expire >= %s',
	};
	$params = $scope === 'all' ? array() : array(GIGPRESS_NOW);
	if ($scope === 'today') $params[] = GIGPRESS_NOW;
	$sql .= gigpress_ical_filter_sql('s', $filters, $params);
	return $params ? $wpdb->prepare($sql, $params) : $sql;
}
