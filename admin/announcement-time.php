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
