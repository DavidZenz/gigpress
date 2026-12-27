<?php
/** The historical TIME value reserved for an event whose clock time is unknown. */
function gigpress_time_is_unspecified($time): bool {
	return $time === '00:00:01';
}

/** Parse a stored calendar date without applying the PHP/server timezone. */
function gigpress_event_date(string $date): DateTimeImmutable {
	$value = DateTimeImmutable::createFromFormat('!Y-m-d', $date, new DateTimeZone('UTC'));
	$errors = DateTimeImmutable::getLastErrors();
	if (!$value || ($errors && ($errors['warning_count'] || $errors['error_count'])) || $value->format('Y-m-d') !== $date) {
		throw new InvalidArgumentException('GigPress event has an invalid calendar date.');
	}
	return $value;
}

/** The site fallback may be a fixed offset. Explicit choices must be named zones. */
function gigpress_timezone_choices(): array {
	static $choices;
	if (!isset($choices)) {
		$names = DateTimeZone::listIdentifiers();
		$choices = array_combine($names, str_replace('_', ' ', $names));
	}
	return $choices;
}

function gigpress_timezone_valid(string $zone): bool {
	return $zone === '' || isset(gigpress_timezone_choices()[$zone]);
}

/** A saved show never follows later changes to its venue. */
function gigpress_event_timezone(object $show): DateTimeZone {
	$name = $show->show_timezone ?? '';
	if ($name === '') return wp_timezone();
	if (!is_string($name) || !gigpress_timezone_valid($name)) {
		throw new InvalidArgumentException('GigPress event has an invalid timezone.');
	}
	return new DateTimeZone($name);
}

/** Parse an existing clock strictly while retaining PHP's historical overlap choice. */
function gigpress_event_datetime(string $date, string $time, ?DateTimeZone $zone = null): DateTimeImmutable {
	if (!preg_match('/\A(?:[01][0-9]|2[0-3]):[0-5][0-9]:[0-5][0-9]\z/D', $time)) {
		throw new InvalidArgumentException('GigPress event has an invalid clock time.');
	}
	gigpress_event_date($date);
	$value = DateTimeImmutable::createFromFormat('!Y-m-d H:i:s', $date . ' ' . $time, $zone ?? wp_timezone());
	$errors = DateTimeImmutable::getLastErrors();
	if (!$value || ($errors && ($errors['warning_count'] || $errors['error_count'])) || $value->format('Y-m-d H:i:s') !== $date . ' ' . $time) {
		throw new InvalidArgumentException('GigPress event time does not exist in the selected timezone.');
	}
	return $value;
}

/** New proposals need exactly one instant. Check actual offsets, including non-hour changes. */
function gigpress_clock_problem(string $date, string $time, DateTimeZone $zone): string {
	if (gigpress_time_is_unspecified($time)) return '';
	try {
		$local = gigpress_event_datetime($date, $time, $zone);
	} catch (InvalidArgumentException $error) {
		return 'gap';
	}
	$instant = $local->getTimestamp();
	// Pass an explicit end for dates beyond 2038. Manual WordPress offsets have no transitions.
	$changes = $zone->getTransitions($instant - DAY_IN_SECONDS, $instant + DAY_IN_SECONDS);
	foreach ($changes ?: array() as $change) {
		$delta = $local->getOffset() - $change['offset'];
		if ($delta && $local->setTimestamp($instant + $delta)->format('Y-m-d H:i:s') === $date . ' ' . $time) {
			return 'overlap';
		}
	}
	return '';
}

/** Shared typed event boundaries. Stored end dates are inclusive calendar dates.
 * Timed events have no invented duration: a same-day event omits iCalendar DTEND;
 * the Google template represents that unknown duration with equal clock stamps.
 */
function gigpress_event_dates(object $show): array {
	$date = gigpress_event_date((string) $show->show_date);
	$last = gigpress_event_date((string) $show->show_expire);
	if ($last < $date) throw new InvalidArgumentException('GigPress event ends before it starts.');
	$untimed = gigpress_time_is_unspecified($show->show_time);
	$utc = new DateTimeZone('UTC');
	$zone = gigpress_event_timezone($show);
	$start = $untimed ? null : gigpress_event_datetime($show->show_date, $show->show_time, $zone);
	$end = !$untimed && $last > $date ? gigpress_event_datetime($show->show_expire, $show->show_time, $zone) : $start;
	$icalStart = $untimed ? $date->format('Ymd') : $start->setTimezone($utc)->format('Ymd\THis\Z');
	$icalEnd = $untimed ? $last->modify('+1 day')->format('Ymd') : ($last > $date ? $end->setTimezone($utc)->format('Ymd\THis\Z') : '');
	return array('untimed' => $untimed, 'local_start' => $start, 'local_end' => $end,
		'ical_start' => $icalStart, 'ical_end' => $icalEnd,
		'google_start' => $icalStart, 'google_end' => $icalEnd !== '' ? $icalEnd : $icalStart,
		'iso_start' => $untimed ? $date->format('Y-m-d') : $start->format('Y-m-d\TH:i:sP'),
		'iso_end' => $untimed ? $last->format('Y-m-d') : $end->format('Y-m-d\TH:i:sP'));
}
