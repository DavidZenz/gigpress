<?php
/* Shared, request-scoped export selection and exact UTF-8 CSV response. */

function gigpress_csv_export_state(array $request): array {
	$read = function ($key) use ($request) {
		if (!isset($request[$key]) || !is_scalar($request[$key])) return '';
		$value = (string) $request[$key];
		return function_exists('wp_unslash') ? wp_unslash($value) : $value;
	};
	if ($read('reset_filters') === '1') return array('artist_id' => -1, 'tour_id' => -1, 'scope' => '-1');
	$normalizeId = function ($value) {
		if ($value === '-1') return -1;
		if (!preg_match('/\A[1-9][0-9]*\z/', $value) || strlen($value) > 18) return -1;
		return (int) $value;
	};
	$scope = $read('scope');
	if (!in_array($scope, array('-1', 'upcoming', 'past'), true)) $scope = '-1';
	return array('artist_id' => $normalizeId($read('artist_id')), 'tour_id' => $normalizeId($read('tour_id')), 'scope' => $scope);
}

function gigpress_csv_export_predicate(array $state): array {
	global $wpdb;
	$state = gigpress_csv_export_state($state);
	$where = array();
	$params = array();
	if ($state['scope'] === 'upcoming') { $where[] = 's.show_expire >= %s'; $params[] = GIGPRESS_NOW; }
	if ($state['scope'] === 'past') { $where[] = 's.show_expire < %s'; $params[] = GIGPRESS_NOW; }
	if ($state['artist_id'] !== -1) { $where[] = 's.show_artist_id = %d'; $params[] = $state['artist_id']; }
	if ($state['tour_id'] !== -1) { $where[] = 's.show_tour_id = %d'; $params[] = $state['tour_id']; }
	$from = ' FROM ' . GIGPRESS_SHOWS . ' AS s JOIN ' . GIGPRESS_ARTISTS . ' AS a ON s.show_artist_id = a.artist_id JOIN ' . GIGPRESS_VENUES . ' AS v ON s.show_venue_id = v.venue_id LEFT JOIN ' . GIGPRESS_TOURS . ' AS t ON s.show_tour_id = t.tour_id';
	// Both queries use the same joins and filters. Only the aggregate can see draft rows.
	$filters = $where ? ' AND ' . implode(' AND ', $where) : '';
	return array('state' => $state, 'from' => $from, 'params' => $params,
		'where' => ' WHERE ' . gigpress_public_show_sql() . $filters,
		'count_where' => " WHERE s.show_status != 'deleted'" . $filters);
}

function gigpress_csv_export_selection(array $state, bool $include_rows = true, bool $with_zones = false): array {
	global $wpdb;
	$query = gigpress_csv_export_predicate($state);
	$failure = array('state' => $query['state'], 'count' => 0, 'zoned' => 0, 'restricted' => 0, 'drafts' => 0, 'scheduled' => 0, 'rows' => array(),
		'error' => __('The export selection could not be read. Reload the page and try again.', 'gigpress'));
	if (!$include_rows) {
		$public = gigpress_public_show_sql();
		$draft = gigpress_publication_sql('s', 'draft');
		$scheduled = gigpress_publication_sql('s', 'scheduled');
		$sql = "SELECT COUNT(CASE WHEN $public THEN 1 END) AS total,
			COUNT(CASE WHEN $public AND s.show_timezone <> '' THEN 1 END) AS zoned,
			COUNT(CASE WHEN $public AND (s.show_presale_url <> '' OR
				(s.show_sale_window <> '' AND (s.show_tix_url <> '' OR s.show_tix_phone <> ''))) THEN 1 END) AS restricted,
			COUNT(CASE WHEN $draft THEN 1 END) AS drafts,
			COUNT(CASE WHEN $scheduled THEN 1 END) AS scheduled"
			. $query['from'] . $query['count_where'];
		$counts = $wpdb->get_row($query['params'] ? $wpdb->prepare($sql, $query['params']) : $sql, ARRAY_A);
		if ($wpdb->last_error !== '' || !$counts) return $failure;
		return array('state' => $query['state'], 'count' => (int) $counts['total'], 'zoned' => (int) $counts['zoned'],
			'restricted' => (int) $counts['restricted'], 'drafts' => (int) $counts['drafts'], 'scheduled' => (int) $counts['scheduled'], 'rows' => array(), 'error' => null);
	}
	// Neither interchange format can carry a sale window. Never export its contacts as unrestricted.
	$rowsSql = "SELECT s.show_date AS `Date`, s.show_time AS `Time`, s.show_expire AS `End date`, a.artist_name AS `Artist`, a.artist_url AS `Artist URL`, v.venue_name AS `Venue`, v.venue_address AS `Address`, v.venue_city AS `City`, v.venue_state AS `State`, v.venue_postal_code AS `Postal code`, v.venue_country AS `Country`, v.venue_phone AS `Venue phone`, v.venue_url AS `Venue URL`, s.show_ages AS `Admittance`, s.show_price AS `Price`, CASE WHEN s.show_sale_window = '' AND s.show_presale_url = '' THEN s.show_tix_url ELSE '' END AS `Ticket URL`, CASE WHEN s.show_sale_window = '' AND s.show_presale_url = '' THEN s.show_tix_phone ELSE '' END AS `Ticket phone`, s.show_external_url AS `External URL`, s.show_notes AS `Notes`, t.tour_name AS `Tour`, s.show_status AS `Status`, s.show_related AS `Related ID`, s.show_timezone AS `Show timezone`" . $query['from'] . $query['where'] . ' ORDER BY s.show_date DESC, s.show_time DESC, s.show_id DESC';
	$rows = $wpdb->get_results($query['params'] ? $wpdb->prepare($rowsSql, $query['params']) : $rowsSql, ARRAY_A);
	if ($wpdb->last_error !== '' || !is_array($rows)) return $failure;
	// Count the exact rows about to be sent. A separate count can become stale before the download.
	$zoned = 0;
	$rows = array_map(function ($row) use ($with_zones, &$zoned) {
		$timezone = $row['Show timezone'];
		unset($row['Show timezone']);
		if ($timezone !== '') $zoned++;
		$row['Time'] = gigpress_time_is_unspecified($row['Time'] ?? null) ? '' : (string) ($row['Time'] ?? '');
		$row['End date'] = (string) ($row['Date'] ?? '') === (string) ($row['End date'] ?? '') ? '' : (string) ($row['End date'] ?? '');
		$row['Status'] = (string) ($row['Status'] ?? '');
		$row['Related ID'] = (string) ($row['Related ID'] ?? '');
		$row['Related URL'] = !empty($row['Related ID']) ? gigpress_related_link((int) $row['Related ID'], 'url') : '';
		if ($with_zones) $row['Show timezone'] = $timezone === '' ? 'site' : $timezone;
		return $row;
	}, $rows);
	return compact('rows', 'zoned', 'with_zones') + array('state' => $query['state'], 'count' => count($rows), 'error' => null);
}

function gigpress_csv_export_encode(array $rows, bool $with_zones = false): string {
	$lines = array();
	$encode = function (array $values) {
		return implode(',', array_map(function ($value) { return '"' . str_replace('"', '""', (string) $value) . '"'; }, $values));
	};
	$columns = gigpress_csv_columns($with_zones);
	$lines[] = $encode($columns);
	foreach ($rows as $record) {
		$values = array();
		foreach ($columns as $column) $values[] = array_key_exists($column, $record) && is_scalar($record[$column]) ? (string) $record[$column] : '';
		$lines[] = $encode($values);
	}
	return implode("\r\n", $lines) . "\r\n";
}

function gigpress_csv_export_authorized(): bool {
	$nonce = isset($_POST['_wpnonce']) && is_scalar($_POST['_wpnonce']) ? (string) wp_unslash($_POST['_wpnonce']) : '';
	return gigpress_csv_user_can_manage() && $nonce !== '' && wp_verify_nonce($nonce, 'gigpress-action') !== false;
}

function gigpress_csv_user_can_manage(): bool {
	return gigpress_can_manage_shows();
}

/** Bind a lossy download to the user, site, filters and counts displayed in the warning. */
function gigpress_csv_loss_action(array $selection): string {
	return 'gigpress-csv-loss-' . hash('sha256', serialize(array(get_current_blog_id(), $selection['state'], $selection['count'], $selection['zoned'])));
}

function gigpress_csv_loss_token(array $selection): string {
	return empty($selection['zoned']) ? '' : wp_create_nonce(gigpress_csv_loss_action($selection));
}

function gigpress_csv_export_warning(array $selection): string {
	$count = $selection['zoned'] ?? 0;
	return !$count ? '' : sprintf(_n(
		'The 23-column CSV will drop the named timezone from %d show. Reimporting will use the destination site time.',
		'The 23-column CSV will drop named timezones from %d shows. Reimporting will use the destination site time.',
		$count, 'gigpress'), $count);
}

function gigpress_csv_download_allowed(array $selection): bool {
	if (!empty($selection['with_zones']) || empty($selection['zoned'])) return true;
	$token = $_POST['confirm_loss'] ?? null;
	return is_string($token) && wp_verify_nonce(wp_unslash($token), gigpress_csv_loss_action($selection)) !== false;
}

function gigpress_csv_export_exclusions(int $drafts, int $scheduled = 0, int $restricted = 0): string {
	$message = sprintf(_n('This export omits %d matching draft.', 'This export omits %d matching drafts.', $drafts, 'gigpress'), $drafts);
	if ($scheduled) $message .= ' ' . sprintf(_n('It also omits %d scheduled show.', 'It also omits %d scheduled shows.', $scheduled, 'gigpress'), $scheduled);
	if ($restricted) $message .= ' ' . sprintf(_n(
		'Both CSV formats omit restricted ticket links and phone numbers for %d show. The show itself is included.',
		'Both CSV formats omit restricted ticket links and phone numbers for %d shows. The shows themselves are included.',
		$restricted, 'gigpress'), $restricted);
	return $message;
}

function gigpress_export_preview() {
	if (!gigpress_csv_user_can_manage()) wp_send_json_error(array('message' => __('You are not authorized to preview exports.', 'gigpress')), 403);
	check_ajax_referer('gigpress-export-preview', '_ajax_nonce');
	$selection = gigpress_csv_export_selection(gigpress_csv_export_state($_POST), false);
	if (!empty($selection['error'])) wp_send_json_error(array('message' => (string) $selection['error']), 500);
	wp_send_json_success(array('count' => (int) $selection['count'], 'warning' => gigpress_csv_export_warning($selection),
		'drafts' => $selection['drafts'], 'excluded' => gigpress_csv_export_exclusions($selection['drafts'], $selection['scheduled'], $selection['restricted']),
		'lossToken' => gigpress_csv_loss_token($selection)));
}

function gigpress_csv_emit_download(array $selection): void {
	if (!gigpress_csv_export_authorized() || !gigpress_csv_download_allowed($selection) || !empty($selection['error']) || empty($selection['count']) || empty($selection['rows'])) return;
	$csv = gigpress_csv_export_encode($selection['rows'], !empty($selection['with_zones']));
	if (!headers_sent()) {
		header('Content-Type: text/csv; charset=UTF-8');
		header('Content-Disposition: attachment; filename="gigpress-export-' . gmdate('Y-m-d') . '.csv"');
	}
	echo $csv;
}
