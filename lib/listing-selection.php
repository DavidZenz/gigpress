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

/** Use identical defaults and tie breakers for published rows and a bounded author preview. */
function gigpress_listing_order(string $scope, $sort, string $artist_order): array {
	$sort = gigpress_public_sort($sort, in_array($scope, array('past', 'all'), true) ? 'DESC' : 'ASC');
	$artist_sort = ($artist_order === 'custom' ? 'a.artist_order ASC, ' : '') . 'a.artist_alpha ASC, a.artist_id ASC';
	$show_order = "s.show_date $sort, s.show_expire $sort, s.show_time $sort, s.show_id $sort";
	return array($sort, $artist_sort, $show_order);
}

/** A single selected artist has the same limit and ordering as a flat listing. */
function gigpress_listing_grouped(string $mode, array $filters): bool {
	return $mode === 'yes' && count($filters['artist'] ?? array()) !== 1;
}

/** A publisher or menu period always refers to the start of the show. */
function gigpress_listing_period_sql(array $period): string {
	global $wpdb;
	return $period['from'] === null ? ''
		: $wpdb->prepare(' AND s.show_date BETWEEN %s AND %s', $period['from'], $period['to']);
}

/** Count by start date from the same constrained source used by the listing. */
function gigpress_listing_period_options(string $source, bool $monthly, $order, bool $counts, array $narrowed = array()): array {
	global $wpdb;
	$sort = gigpress_public_sort($order, 'DESC');
	$count = 'COUNT(*)';
	if ($counts && $narrowed) {
		// Keep every published month selectable, including after a zero-match combination.
		$params = array();
		$condition = gigpress_ical_filter_sql('s', $narrowed, $params);
		$count = $wpdb->prepare("SUM(CASE WHEN 1 = 1 $condition THEN 1 ELSE 0 END)", $params);
	}
	$dates = gigpress_feed_rows('SELECT YEAR(s.show_date) AS year, ' . ($monthly ? 'MONTH(s.show_date) AS month, ' : '')
		. $count . ' AS shows' . $source . ' GROUP BY YEAR(s.show_date)'
		. ($monthly ? ', MONTH(s.show_date)' : '') . ' ORDER BY MIN(s.show_date) ' . $sort);
	$options = array();
	foreach ($dates as $date) {
		$value = sprintf('%04d', (int) $date->year) . ($monthly ? sprintf('-%02d', (int) $date->month) : '');
		$options[$value] = gigpress_listing_period_label($value, $counts ? (int) $date->shows : null);
	}
	return $options;
}

function gigpress_listing_period_label(string $value, ?int $count): string {
	global $wp_locale;
	$label = strlen($value) === 7 ? $wp_locale->get_month((int) substr($value, 5)) . ' ' . substr($value, 0, 4) : $value;
	return $count === null ? $label : $label . ' (' . $count . ')';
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
