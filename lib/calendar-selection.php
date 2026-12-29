<?php
/** Selection rules for all-dates calendars and public show listings. */
require_once __DIR__ . '/public-input.php';

const GIGPRESS_ICAL_FILTER_LIMIT = 25;

/** Public links and shortcodes use one scalar per key. Never drop a bad list member. */
function gigpress_ical_filters(array $input): ?array {
	$filters = array();
	foreach (array('artist', 'tour', 'venue') as $key) {
		if (!array_key_exists($key, $input)) continue;
		$value = $input[$key];
		if (!is_string($value) && !is_int($value)) return null;
		$parts = explode(',', (string) $value, GIGPRESS_ICAL_FILTER_LIMIT + 1);
		if (count($parts) > GIGPRESS_ICAL_FILTER_LIMIT) return null;
		$ids = array();
		foreach ($parts as $part) {
			$id = gigpress_public_id($part);
			if (!$id) return null;
			$ids[$id] = $id;
		}
		sort($ids, SORT_REGULAR);
		$filters[$key] = $ids;
	}
	return $filters && count($filters) === count($input) ? $filters : null;
}

/** Native forms send checkbox arrays. Presets send canonical strings. Reject partial groups. */
function gigpress_form_filters(array $input): ?array {
	foreach ($input as $key => $value) {
		if (!is_array($value)) continue;
		if (!$value || !array_is_list($value) || count($value) > GIGPRESS_ICAL_FILTER_LIMIT) return null;
		foreach ($value as $member) {
			if ((!is_string($member) && !is_int($member)) || !gigpress_public_id($member)) return null;
		}
		$input[$key] = implode(',', $value);
	}
	return $input ? gigpress_ical_filters($input) : array();
}

/** Use the same decimal lists for links, saved selections and shortcode attributes. */
function gigpress_ical_filter_values(array $filters): array {
	return array_map(static fn(array $ids) => implode(',', $ids), $filters);
}

function gigpress_ical_placeholders(array $ids): string {
	return implode(',', array_fill(0, count($ids), '%d'));
}

/** Use identical membership predicates for calendar history, show listings and date counts. */
function gigpress_ical_filter_sql(string $alias, array $filters, array &$params): string {
	$sql = '';
	foreach (array('artist', 'tour', 'venue') as $key) {
		if (!isset($filters[$key])) continue;
		$slots = gigpress_ical_placeholders($filters[$key]);
		$sql .= " AND $alias.show_{$key}_id IN ($slots)";
		array_push($params, ...$filters[$key]);
	}
	return $sql;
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

/** Resolve every selected entity independently of whether it has any shows. */
function gigpress_selection_names(array $filters): ?array {
	global $wpdb;
	$tables = array('artist' => GIGPRESS_ARTISTS, 'tour' => GIGPRESS_TOURS, 'venue' => GIGPRESS_VENUES);
	$names = array();
	foreach ($tables as $key => $table) {
		if (!isset($filters[$key])) continue;
		$ids = $filters[$key];
		$slots = gigpress_ical_placeholders($ids);
		$sql = "SELECT {$key}_name AS name FROM $table AS directory WHERE {$key}_id IN ($slots) AND " . gigpress_public_entity_sql($key);
		if ($key === 'tour') $sql .= " AND tour_status = 'active'";
		$rows = gigpress_feed_rows($wpdb->prepare($sql . " ORDER BY {$key}_id", $ids));
		if (count($rows) !== count($ids)) return null;
		$names[$key] = implode(', ', array_column($rows, 'name'));
	}
	return $names;
}

function gigpress_ical_filter_label(array $filters): ?string {
	$names = gigpress_selection_names($filters);
	if ($names === null) return null;
	$venue = $names['venue'] ?? null;
	unset($names['venue']);
	$label = implode(' — ', $names);
	if ($venue === null) return $label;
	if ($label === '') return $venue;
	/* translators: 1: Artist or tour, 2: venue. */
	return sprintf(__('%1$s at %2$s', 'gigpress'), $label, $venue);
}
