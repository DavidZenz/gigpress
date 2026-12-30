<?php
/** Never reinterpret a displayed site choice after a WordPress timezone change. */
function gigpress_announcement_zones(): array {
	$site = wp_timezone()->getName();
	return array($site => sprintf(__('%s (site timezone)', 'gigpress'), $site)) + gigpress_timezone_choices();
}

/** Find every UTC instant that reads as this wall minute, including non-hour transitions. */
function gigpress_announcement_instants(string $date, string $time, DateTimeZone $zone): array {
	$wall = gigpress_event_datetime($date, $time . ':00', new DateTimeZone('UTC'));
	$second = $wall->getTimestamp();
	$span = 2 * DAY_IN_SECONDS;
	$transitions = $zone->getTransitions($second - $span, $second + $span);
	$offsets = $transitions ? array_unique(array_column($transitions, 'offset')) : array($zone->getOffset($wall));
	$choices = array();
	foreach ($offsets as $offset) {
		$at = $second - $offset;
		$local = $wall->setTimestamp($at)->setTimezone($zone);
		if ($local->format('Y-m-d H:i:s') !== $date . ' ' . $time . ':00') continue;
		$choices[$at] = array('date' => $date, 'time' => $time, 'zone' => $zone->getName(),
			'offset' => $local->format('P'), 'at' => $at);
	}
	ksort($choices, SORT_NUMERIC);
	return $choices;
}

function gigpress_announcement_label(array $clock): string {
	return sprintf('%s %s %s (UTC%s) · %s UTC', $clock['date'], $clock['time'], $clock['zone'],
		$clock['offset'], gmdate('Y-m-d H:i', $clock['at']));
}

/** The occurrence radio must identify a real candidate for the current form, never an arbitrary timestamp. */
function gigpress_announcement_clock(array $input, int $after): array|WP_Error {
	$date = $input['gp_announce_date'] ?? null;
	$time = $input['gp_announce_time'] ?? null;
	$name = $input['gp_announce_zone'] ?? null;
	$choice = $input['gp_occurrence'] ?? '';
	if (!is_string($name) || !isset(gigpress_announcement_zones()[$name])) {
		return new WP_Error('zone', __('Choose an announcement timezone.', 'gigpress'));
	}
	if (!is_string($date) || !is_string($time) || !is_string($choice) || strlen($date) !== 10 || strlen($time) !== 5) {
		return new WP_Error('clock', __('Enter a date and time for the announcement.', 'gigpress'));
	}
	try {
		$choices = gigpress_announcement_instants($date, $time, new DateTimeZone($name));
	} catch (InvalidArgumentException $error) {
		return new WP_Error('clock', __('Check the announcement date and time.', 'gigpress'));
	}
	if (!$choices) return new WP_Error('gap', __('That local time does not exist in this timezone. Choose a different time.', 'gigpress'));
	if (count($choices) > 1 && !isset($choices[$choice])) {
		return new WP_Error('overlap', __('That local time occurs twice. Choose which occurrence to use.', 'gigpress'), $choices);
	}
	$clock = count($choices) === 1 ? reset($choices) : $choices[$choice];
	if ($clock['at'] <= $after) return new WP_Error('early', __('Choose a later announcement time.', 'gigpress'));
	return $clock;
}
