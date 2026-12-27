<?php
/** Check the four public presentations and the author samples without using the display helper for expectations. */
function gigpress_check_public_times(object $sample): array {
	global $gpo;
	$checks = array();
	$show = clone $sample;
	$show->show_date = $show->show_expire = '2027-07-15';
	$show->show_time = '20:00:00';
	$show->venue_timezone = 'Asia/Tokyo';
	$labels = array(
		'Europe/Vienna' => 'Vienna time (UTC+02:00)',
		'Europe/London' => 'London time (UTC+01:00)',
		'America/New_York' => 'New York time (UTC−04:00)',
		'Asia/Kathmandu' => 'Kathmandu time (UTC+05:45)',
		'America/Argentina/Buenos_Aires' => 'Buenos Aires time (UTC−03:00)',
		'UTC' => 'UTC+00:00',
		'' => '',
	);
	foreach ($labels as $zone => $label) {
		$show->show_timezone = $zone;
		$data = gigpress_prepare($show);
		$checks['label_' . str_replace('/', '_', $zone ?: 'site')] = $data['time'] === '20:00:00'
			&& ($data['timezone_label'] ?? null) === $label && ($data['time_with_zone'] ?? '') === trim('20:00:00 ' . $label);
	}
	$show->show_timezone = 'America/New_York';
	$show->show_date = '2027-03-13';
	$show->show_expire = '2027-03-14';
	$span = gigpress_prepare($show);
	$checks['label_both_offsets'] = ($span['timezone_label'] ?? '') === 'New York time (start UTC−05:00, end UTC−04:00)';
	$show->show_time = '00:00:01';
	$untimed = gigpress_prepare($show);
	$checks['label_unknown'] = $untimed['time'] === '' && ($untimed['time_with_zone'] ?? null) === '' && ($untimed['timezone_label'] ?? null) === '';
	$show->show_time = '00:00:00';
	$format = $gpo['time_format'];
	$gpo['time_format'] = 'g:i a';
	$midnight = gigpress_prepare($show);
	$gpo['time_format'] = $format;
	$checks['label_midnight'] = $midnight['time'] === '12:00 am' && ($midnight['time_with_zone'] ?? '') === '12:00 am New York time (UTC−05:00)';

	$rows = array(
		'ny' => array('show_date' => '2032-07-15', 'show_timezone' => 'America/New_York'),
		'unknown' => array('show_date' => '2032-07-16', 'show_timezone' => 'Asia/Tokyo', 'show_time' => '00:00:01'),
		'cancel' => array('show_date' => '2032-07-17', 'show_timezone' => 'Europe/London', 'show_status' => 'cancelled'),
		'legacy' => array('show_date' => '2032-07-18', 'show_timezone' => '', 'show_time' => '13:15:00'),
	);
	return $checks + gigpress_public_zone_fixture($rows, static function ($ids, $artist) {
		$checks = array();
		$list = do_shortcode('[gigpress_shows artist="' . $artist . '"]');
		require_once __DIR__ . '/shows-block.php';
		$block = gigpress_test_shows_block(array('artist' => (string) $artist));
		$sidebar = gigpress_sidebar(array('artist' => $artist));
		$related = gigpress_show_related();
		foreach (compact('list', 'block', 'sidebar', 'related') as $name => $html) {
			$visible = gigpress_hardening_dom($html)->query('//body')->item(0)->textContent;
			$checks['label_view_' . $name] = substr_count($visible, '20:00:00 New York time (UTC−04:00)') === 1
				&& str_contains($visible, 'London time (UTC+01:00)') && !str_contains($visible, 'Tokyo time')
				&& !str_contains($visible, '00:00:01') && str_contains($visible, '13:15:00') === ($name !== 'sidebar');
		}
		foreach (compact('list', 'block', 'related') as $name => $html) {
			$checks['label_cancel_' . $name] = substr_count($html, 'Download cancellation (iCalendar)') === 1
				&& substr_count($html, 'Add to Google Calendar') === 3 && !str_contains($html, 'tickets.example/cancel')
				&& str_contains($html, 'tickets.example/ny');
		}
		$filters = array('artist' => array($artist));
		$listing = gigpress_listing_preview_data($filters);
		$calendar = gigpress_calendar_preview_data($filters + array('scope' => 'upcoming'));
		$checks['label_author_samples'] = !is_wp_error($listing) && !is_wp_error($calendar)
			&& str_contains($listing['sample'][0]['date'], 'New York time (UTC−04:00)')
			&& str_contains($calendar['sample'][0], 'New York time (UTC−04:00)')
			&& !str_contains($calendar['sample'][1], 'Tokyo');
		return $checks;
	});
}
