<?php
/** Shared by the opt-in all-dates feed and its shortcode. */
require_once __DIR__ . '/public-input.php';

/** Return normalized IDs in URL order. Never discard an invalid part of a selection. */
function gigpress_ical_filters(array $input): ?array {
	$filters = array();
	foreach (array('artist', 'tour', 'venue') as $key) {
		if (!array_key_exists($key, $input)) continue;
		$value = $input[$key];
		if (!is_string($value) && !is_int($value)) return null;
		$id = gigpress_public_id($value);
		if (!$id) return null;
		$filters[$key] = $id;
	}
	return $filters && count($filters) === count($input) ? $filters : null;
}

/** PHP collapses repeated keys in $_GET. Reject ambiguous selections before reading IDs. */
function gigpress_ical_request_filters(): ?array {
	$input = $_GET;
	unset($input['feed']);
	$seen = array();
	foreach (explode('&', $_SERVER['QUERY_STRING'] ?? '') as $part) {
		if ($part === '') continue;
		$key = urldecode(explode('=', $part, 2)[0]);
		if (isset($seen[$key]) || ($key !== 'feed' && !array_key_exists($key, $input))) return null;
		$seen[$key] = true;
	}
	return gigpress_ical_filters($input);
}

/** Resolve independently of shows, so a valid empty calendar still has a name. */
function gigpress_ical_filter_label(array $filters): ?string {
	global $wpdb;
	$queries = array(
		'artist' => 'SELECT artist_name AS name FROM ' . GIGPRESS_ARTISTS . ' WHERE artist_id = %d',
		'tour' => 'SELECT tour_name AS name FROM ' . GIGPRESS_TOURS . " WHERE tour_id = %d AND tour_status = 'active'",
		'venue' => 'SELECT venue_name AS name FROM ' . GIGPRESS_VENUES . ' WHERE venue_id = %d',
	);
	$names = array();
	foreach ($filters as $key => $id) {
		$rows = gigpress_feed_rows($wpdb->prepare($queries[$key], $id));
		if (!$rows) return null;
		$names[$key] = (string) $rows[0]->name;
	}
	$venue = $names['venue'] ?? null;
	unset($names['venue']);
	$label = implode(' — ', $names);
	if ($venue === null) return $label;
	if ($label === '') return $venue;
	/* translators: 1: Artist or tour, 2: venue. */
	return sprintf(__('%1$s at %2$s', 'gigpress'), $label, $venue);
}
