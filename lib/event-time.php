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

/** Site-local event time, including seconds and the offset on the event's date. */
function gigpress_event_datetime(string $date, string $time): DateTimeImmutable {
	if (!preg_match('/\A(?:[01][0-9]|2[0-3]):[0-5][0-9]:[0-5][0-9]\z/D', $time)) {
		throw new InvalidArgumentException('GigPress event has an invalid clock time.');
	}
	gigpress_event_date($date);
	$value = DateTimeImmutable::createFromFormat('!Y-m-d H:i:s', $date . ' ' . $time, wp_timezone());
	$errors = DateTimeImmutable::getLastErrors();
	if (!$value || ($errors && ($errors['warning_count'] || $errors['error_count'])) || $value->format('Y-m-d H:i:s') !== $date . ' ' . $time) {
		throw new InvalidArgumentException('GigPress event time does not exist in the site timezone.');
	}
	return $value;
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
	$start = $untimed ? null : gigpress_event_datetime($show->show_date, $show->show_time);
	$end = $untimed ? null : gigpress_event_datetime($show->show_expire, $show->show_time);
	$icalStart = $untimed ? $date->format('Ymd') : $start->setTimezone($utc)->format('Ymd\THis\Z');
	$icalEnd = $untimed ? $last->modify('+1 day')->format('Ymd') : ($last > $date ? $end->setTimezone($utc)->format('Ymd\THis\Z') : '');
	return array('untimed' => $untimed, 'local_start' => $start, 'local_end' => $end,
		'ical_start' => $icalStart, 'ical_end' => $icalEnd,
		'google_start' => $icalStart, 'google_end' => $icalEnd !== '' ? $icalEnd : $icalStart,
		'iso_start' => $untimed ? $date->format('Y-m-d') : $start->format('Y-m-d\TH:i:sP'),
		'iso_end' => $untimed ? $last->format('Y-m-d') : $end->format('Y-m-d\TH:i:sP'));
}
