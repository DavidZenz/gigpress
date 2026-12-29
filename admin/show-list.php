<?php
/** Canonical scalar state for the Shows screen, row links and reviewed actions. */
require_once dirname(__DIR__) . '/lib/calendar-selection.php';

const GIGPRESS_LIST_SIZES = array(10, 25, 50, 100, 150, 200, 250, 300);
const GIGPRESS_LIST_GROUPS = array('artist', 'tour', 'venue');

function gigpress_list_positive_id($value) {
	return (is_int($value) || is_string($value)) && preg_match('/\A[1-9][0-9]*\z/', (string) $value)
		&& strlen((string) $value) <= 18 ? (int) $value : false;
}

function gigpress_list_statuses(): array {
	return array('active' => __('Active', 'gigpress'), 'soldout' => __('Sold Out', 'gigpress'), 'cancelled' => __('Cancelled', 'gigpress'));
}

/** Reset filters without changing the saved scope or display preferences. */
function gigpress_list_reset(array $state): array {
	return array('scope' => $state['scope'], 'limit' => $state['limit'], 'artist_id' => -1, 'tour_id' => -1,
		'venue_id' => -1, 'sort' => $state['sort'], 'gp-page' => 1);
}

function gigpress_list_state($request, $persist = false, &$invalid = array()) {
	$user = get_current_user_id();
	$scope = get_user_meta($user, 'gigpress_scope', true);
	$limit = gigpress_list_positive_id(get_user_meta($user, 'gigpress_limit', true));
	$scopes = array('upcoming', 'past', 'all');
	$state = gigpress_list_reset(array(
		'scope' => in_array($scope, $scopes, true) ? $scope : 'upcoming',
		'limit' => in_array($limit, GIGPRESS_LIST_SIZES, true) ? $limit : 25,
		'sort' => 'asc',
	));
	foreach (array('scope' => $scopes, 'sort' => array('asc', 'desc'), 'limit' => GIGPRESS_LIST_SIZES, 'gp-page' => array()) as $key => $allowed) {
		if (!array_key_exists($key, $request)) continue;
		$value = $request[$key];
		if ($key === 'limit' || $key === 'gp-page') $value = gigpress_list_positive_id($value);
		if ($allowed ? in_array($value, $allowed, true) : $value !== false) $state[$key] = $value;
		else $invalid[] = $key;
	}
	if (($request['reset_filters'] ?? '') === '1') {
		$state = gigpress_list_reset($state);
	} elseif (array_key_exists('view_show_id', $request)) {
		$id = gigpress_list_positive_id($request['view_show_id']);
		if ($id) {
			$state['view_show_id'] = $id;
			$state['scope'] = 'all';
			$state['gp-page'] = 1;
		} else $invalid[] = 'view_show_id';
	} else {
		gigpress_list_parse_filters($request, $state, $invalid);
	}
	if ($invalid || (isset($request['gp_invalid']) && ($request['reset_filters'] ?? '') !== '1')) $state['gp_invalid'] = 1;
	if (isset($request['gp_selection']) && ($request['reset_filters'] ?? '') !== '1') {
		$token = $request['gp_selection'];
		if (is_string($token) && preg_match('/\A[A-Za-z0-9]{40}\z/', $token)) {
			$state['gp_selection'] = $token;
			if (in_array($request['gp_review'] ?? null, array(1, '1'), true)) $state['gp_review'] = 1;
			if (isset($state['gp_review'])) $state['gp_origin'] = gigpress_list_positive_id($request['gp_origin'] ?? 1) ?: 1;
		} else $state['gp_invalid'] = 1;
	}
	if ($persist && !isset($state['view_show_id']) && !isset($state['gp_invalid'])) {
		update_user_meta($user, 'gigpress_scope', $state['scope']);
		update_user_meta($user, 'gigpress_limit', $state['limit']);
	}
	return $state;
}

function gigpress_list_parse_filters(array $request, array &$state, array &$invalid): void {
	foreach (GIGPRESS_LIST_GROUPS as $group) {
		$find = 'gp_find_' . $group;
		if (isset($request[$find]) && is_string($request[$find]) && trim($request[$find]) !== '') {
			$state[$find] = wp_html_excerpt(sanitize_text_field($request[$find]), 100);
		}
		$key = $group . '_id';
		if (!array_key_exists($key, $request) || in_array($request[$key], array(-1, '-1'), true)) continue;
		$parsed = gigpress_form_filters(array($group => $request[$key]));
		if (!$parsed) {
			$invalid[] = $key;
			// Keep one extra checked name visible so a native form can correct an oversized group.
			$values = is_string($request[$key]) ? explode(',', $request[$key], GIGPRESS_ICAL_FILTER_LIMIT + 2) : $request[$key];
			if (is_array($values) && array_is_list($values) && count($values) > GIGPRESS_ICAL_FILTER_LIMIT) {
				$visible = array_slice($values, 0, GIGPRESS_ICAL_FILTER_LIMIT + 1);
				if (!array_filter($visible, static fn($value) => !gigpress_list_positive_id($value))) $state[$key] = implode(',', $visible);
			}
			continue;
		}
		$ids = $parsed[$group];
		$state[$key] = count($ids) === 1 ? $ids[0] : implode(',', $ids);
	}
	if (array_key_exists('gp_search', $request)) {
		$text = $request['gp_search'];
		if (!is_string($text) || preg_match('/[\x00-\x1f\x7f]/', $text) || !preg_match('/\A.{0,200}\z/u', $text)) {
			$invalid[] = 'gp_search';
		} elseif (trim($text) !== '') {
			$state['gp_search'] = trim($text);
			if (preg_match('/\A#([0-9]+)\z/', trim($text), $number) && !gigpress_list_positive_id($number[1])) $invalid[] = 'gp_search';
		}
	}
	foreach (array('gp_from', 'gp_through') as $key) {
		if (!array_key_exists($key, $request) || $request[$key] === '') continue;
		if (gigpress_show_calendar_date($request[$key])) $state[$key] = $request[$key];
		else $invalid[] = $key;
	}
	if (isset($state['gp_from'], $state['gp_through']) && $state['gp_from'] > $state['gp_through']) $invalid[] = 'gp_through';
	if (array_key_exists('gp_visibility', $request) && $request['gp_visibility'] !== 'all') {
		if (in_array($request['gp_visibility'], array('draft', 'published'), true)) $state['gp_visibility'] = $request['gp_visibility'];
		else $invalid[] = 'gp_visibility';
	}
	if (array_key_exists('gp_status', $request)) {
		$values = $request['gp_status'];
		if (is_string($values)) $values = explode(',', $values, 4);
		$allowed = array_keys(gigpress_list_statuses());
		if (!is_array($values) || !array_is_list($values) || !$values || count($values) > count($allowed)
			|| array_filter($values, static fn($value) => !in_array($value, $allowed, true))) {
			$invalid[] = 'gp_status';
		} else $state['gp_status'] = implode(',', array_intersect($allowed, $values));
	}
}

function gigpress_list_url($state, $extra = array()) {
	$args = array_merge(array('page' => 'gigpress-shows'), $state, $extra);
	return admin_url('admin.php') . '?' . http_build_query($args, '', '&', PHP_QUERY_RFC3986);
}

function gigpress_list_state_fields($state) {
	foreach ($state as $key => $value) echo '<input type="hidden" name="' . esc_attr($key) . '" value="' . esc_attr($value) . '" />';
}

/** Build count and rows from the same prepared conditions. A bad group never becomes "all". */
function gigpress_list_source(array $state): string {
	global $wpdb;
	$filters = array();
	foreach (GIGPRESS_LIST_GROUPS as $key) {
		if ($state[$key . '_id'] !== -1) $filters[$key] = $state[$key . '_id'];
	}
	if ($filters) {
		$filters = gigpress_ical_filters($filters);
		if (!$filters || gigpress_selection_names($filters) === null) return '';
	}
	$sql = ' FROM ' . GIGPRESS_SHOWS . ' s JOIN ' . GIGPRESS_ARTISTS . ' a ON s.show_artist_id = a.artist_id'
		. ' JOIN ' . GIGPRESS_VENUES . ' v ON s.show_venue_id = v.venue_id LEFT JOIN ' . GIGPRESS_TOURS . ' t ON s.show_tour_id = t.tour_id'
		. " WHERE s.show_status != 'deleted'";
	$params = array();
	if (isset($state['view_show_id'])) { $sql .= ' AND s.show_id = %d'; $params[] = $state['view_show_id']; }
	if ($state['scope'] !== 'all') {
		$sql .= $state['scope'] === 'past' ? ' AND s.show_expire < %s' : ' AND s.show_expire >= %s';
		$params[] = GIGPRESS_NOW;
	}
	if (isset($state['gp_from'])) { $sql .= ' AND s.show_expire >= %s'; $params[] = $state['gp_from']; }
	if (isset($state['gp_through'])) { $sql .= ' AND s.show_date <= %s'; $params[] = $state['gp_through']; }
	if (isset($state['gp_visibility'])) {
		$sql .= ' AND CAST(s.show_publication AS BINARY) = %s';
		$params[] = $state['gp_visibility'];
	}
	if (isset($state['gp_status'])) {
		$values = explode(',', $state['gp_status']);
		$sql .= ' AND s.show_status IN (' . implode(',', array_fill(0, count($values), '%s')) . ')';
		array_push($params, ...$values);
	}
	if (isset($state['gp_search'])) {
		if (preg_match('/\A#([0-9]+)\z/', $state['gp_search'], $number)) {
			$sql .= ' AND s.show_id = %d';
			$params[] = (int) $number[1];
		} else {
			$sql .= ' AND (a.artist_name LIKE %s OR v.venue_name LIKE %s OR v.venue_city LIKE %s OR t.tour_name LIKE %s)';
			$like = '%' . $wpdb->esc_like($state['gp_search']) . '%';
			array_push($params, $like, $like, $like, $like);
		}
	}
	$sql .= gigpress_ical_filter_sql('s', $filters, $params);
	return $params ? $wpdb->prepare($sql, $params) : $sql;
}

function gigpress_list_query(&$state, array $selected = array()) {
	global $wpdb;
	$empty = array('rows' => array(), 'count' => 0, 'total_pages' => 1, 'offset' => 0, 'records_per_page' => $state['limit']);
	try {
		$source = isset($state['gp_invalid']) ? '' : gigpress_list_source($state);
		if ($source === '') {
			$state['gp-page'] = 1;
			return $empty + array('problem' => isset($state['gp_invalid']) ? 'invalid' : 'unavailable');
		}
		// Check only the saved IDs. A deleted or newly ineligible show must not be a hidden target.
		$eligible = array();
		if ($selected) {
			$subset = $source . $wpdb->prepare(' AND s.show_id IN (' . gigpress_ical_placeholders($selected) . ')', $selected);
			$eligible = array_map('intval', array_column(gigpress_feed_rows('SELECT s.show_id' . $subset . ' ORDER BY s.show_id'), 'show_id'));
		}
		if (isset($state['gp_review'])) {
			if (!$eligible) return $empty;
			$source = $subset;
		}
		$count = (int) gigpress_feed_rows('SELECT COUNT(*) AS matches' . $source)[0]->matches;
		$pages = max(1, (int) ceil($count / $state['limit']));
		$state['gp-page'] = min($pages, max(1, $state['gp-page']));
		$offset = ($state['gp-page'] - 1) * $state['limit'];
		$sort = $state['sort'] === 'desc' ? 'DESC' : 'ASC';
		$rows = gigpress_feed_rows('SELECT *' . $source . ' ORDER BY s.show_date ' . $sort . ', s.show_expire ' . $sort
			. ', s.show_time ' . $sort . ', s.show_id ' . $sort . $wpdb->prepare(' LIMIT %d OFFSET %d', $state['limit'], $offset));
		return array('rows' => $rows, 'count' => $count, 'selected' => $eligible, 'total_pages' => $pages, 'offset' => $offset, 'records_per_page' => $state['limit']);
	} catch (RuntimeException $error) {
		return $empty + array('problem' => 'database');
	}
}
