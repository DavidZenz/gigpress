<?php
/** Shared by scheduling, bulk editing, date moves and CSV review. */
function gigpress_tour_zone_choices(): array {
	return array(
		'venue' => __('Copy the venue default', 'gigpress'),
		'' => sprintf(__('WordPress site time (%s)', 'gigpress'), wp_timezone_string()),
	) + gigpress_timezone_choices();
}

/** Resolve the copy instruction against a venue from the current batch, never against a browser value. */
function gigpress_tour_zone(string $choice, ?array $venue): string {
	return $choice === 'venue' ? ($venue['venue_timezone'] ?? '') : $choice;
}

/** Validate both local boundaries. The signature contains only clock facts, independent of translations. */
function gigpress_tour_clock(string $date, string $end, string $time, string $timezone): array {
	$invalid = static fn($problem, $label = '', $reason = 'clock') =>
		array('problem' => $problem, 'description' => $label, 'signature' => '', 'reason' => $reason);
	if (!gigpress_timezone_valid($timezone)) return $invalid(__('Choose a valid show timezone.', 'gigpress'));
	$zone = gigpress_event_timezone((object) array('show_timezone' => $timezone));
	$name = $zone->getName();
	$label = $timezone === '' ? sprintf(__('WordPress site time (%s)', 'gigpress'), $name) : $name;
	$range = __('Choose dates that keep the full calendar event within four-digit years.', 'gigpress');
	if ($date < '1000-01-01' || $end < $date) return $invalid($range, $label, 'range');
	foreach (array_unique(array($date, $end)) as $day) {
		$problem = gigpress_clock_problem($day, $time, $zone);
		if ($problem) {
			$message = $problem === 'overlap'
				? __('This time occurs twice on %1$s in %2$s. Choose another time.', 'gigpress')
				: __('This time does not exist on %1$s in %2$s. Choose another time.', 'gigpress');
			return $invalid(sprintf($message, $day, $name), $label);
		}
	}
	try {
		$dates = gigpress_event_dates((object) array('show_date' => $date, 'show_expire' => $end, 'show_time' => $time, 'show_timezone' => $timezone));
	} catch (InvalidArgumentException $error) {
		return $invalid($range, $label, 'range');
	}
	$length = $dates['untimed'] ? 8 : 16;
	if (strlen($dates['ical_start']) !== $length || strlen($dates['google_end']) !== $length) return $invalid($range, $label, 'range');
	$signature = hash('sha256', serialize(array($timezone, $name, $date, $end, $time, $dates['ical_start'], $dates['ical_end'])));
	$description = $label;
	if ($dates['untimed']) {
		$description .= ' · ' . __('Time not specified', 'gigpress');
	} else {
		$utc = new DateTimeZone('UTC');
		foreach ($date === $end ? array('local_start') : array('local_start', 'local_end') as $key) {
			$local = $dates[$key];
			$description .= "\n" . sprintf(__('Local %1$s (UTC%2$s)', 'gigpress'), $local->format('Y-m-d H:i:s'), $local->format('P'));
			$description .= "\n" . sprintf(__('→ %s UTC', 'gigpress'), $local->setTimezone($utc)->format('Y-m-d H:i:s'));
		}
	}
	return compact('signature', 'description') + array('problem' => '');
}
