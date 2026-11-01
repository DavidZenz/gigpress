<?php
/* Additional cases share the established disposable WordPress compatibility runner. */
function gigpress_hardening_case($case) {
	$registry = array('public-inputs' => array('hardening-public.php', 'gigpress_hardening_public'),
		'permissions-dates' => array('hardening-admin.php', 'gigpress_hardening_admin'),
		'csv-conflicts' => array('hardening-csv.php', 'gigpress_hardening_csv'),
		'calendar-errors' => array('hardening-feeds.php', 'gigpress_hardening_feeds'),
		'performance' => array('hardening-performance.php', 'gigpress_hardening_performance'),
		'uninstall' => array('hardening-uninstall.php', 'gigpress_hardening_uninstall'));
	if ($case === 'all') {
		$records = array(); $checks = array();
		foreach (array_keys($registry) as $name) {
			$record = gigpress_hardening_case($name); $records[] = $record;
			foreach ($record['checks'] as $key => $value) $checks[$name . '/' . $key] = $value;
		}
		return array('case' => 'all', 'checks' => $checks, 'cases' => $records);
	}
	if (!isset($registry[$case])) return array('case' => $case, 'checks' => array('known_case' => false));
	list($module, $callback) = $registry[$case];
	require_once __DIR__ . '/' . $module;
	$record = call_user_func($callback);
	$record['case'] = $case;
	return $record;
}

function gigpress_hardening_dom($html) {
	$previous = libxml_use_internal_errors(true);
	$document = new DOMDocument();
	$document->loadHTML('<?xml encoding="UTF-8"><html><body>' . $html . '</body></html>');
	libxml_clear_errors(); libxml_use_internal_errors($previous);
	return new DOMXPath($document);
}

function gigpress_hardening_seed() {
	global $wpdb;
	$wpdb->insert(GIGPRESS_ARTISTS, array('artist_name' => 'Hardening Band', 'artist_alpha' => 'hardening band'));
	$artist = (int) $wpdb->insert_id;
	$wpdb->insert(GIGPRESS_VENUES, array('venue_name' => 'Hardening Hall', 'venue_city' => 'Vienna', 'venue_country' => 'AT'));
	$venue = (int) $wpdb->insert_id; $ids = array();
	foreach (array('2032-09-03', '2032-10-03', '2032-10-04', '2020-01-01') as $date) {
		$wpdb->insert(GIGPRESS_SHOWS, array('show_artist_id' => $artist, 'show_venue_id' => $venue, 'show_date' => $date,
			'show_expire' => $date, 'show_time' => '19:30:00', 'show_status' => 'active', 'show_notes' => 'Hardening fixture'));
		$ids[] = (int) $wpdb->insert_id;
	}
	return array('artist' => $artist, 'venue' => $venue, 'shows' => $ids);
}
