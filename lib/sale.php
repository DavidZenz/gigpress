<?php
/** An empty string is the only unscheduled value. A damaged window never grants access. */
function gigpress_sale_zone_valid(string $zone): bool {
	return $zone !== '' && (gigpress_timezone_valid($zone)
		|| preg_match('/\A[+-](?:(?:0[0-9]|1[0-3]):[0-5][0-9]|14:00)\z/', $zone));
}

function gigpress_sale_decode(string $value): ?array {
	$sale = json_decode($value, true, 3);
	if (!is_array($sale) || count($sale) !== 3 || !isset($sale['zone'])
		|| !array_key_exists('start', $sale) || !array_key_exists('end', $sale)
		|| !is_string($sale['zone']) || !gigpress_sale_zone_valid($sale['zone'])) return null;
	foreach (array('start', 'end') as $key) {
		$at = $sale[$key];
		if ($at !== null && (!is_int($at) || $at < -30610224000 || $at > 253402300799)) return null;
	}
	if ($sale['start'] === null && $sale['end'] === null) return null;
	if (isset($sale['start'], $sale['end']) && $sale['start'] >= $sale['end']) return null;
	return $sale;
}

function gigpress_sale_local(int $at, string $zone): DateTimeImmutable {
	return (new DateTimeImmutable('@' . $at))->setTimezone(new DateTimeZone($zone));
}

function gigpress_sale_label(int $at, string $zone): string {
	$local = gigpress_sale_local($at, $zone);
	return sprintf(__('%1$s %2$s (UTC%3$s)', 'gigpress'), $local->format('Y-m-d H:i'), $zone, $local->format('P'));
}

/** Evaluate all boundary checks with one request instant, without modifying the stored show. */
function gigpress_sale_state(object $show, int $at = GIGPRESS_REQUEST_TIME): string {
	$value = $show->show_sale_window ?? '';
	if ($value === '') return 'legacy';
	$sale = gigpress_sale_decode($value);
	if (!$sale || gigpress_effective_publication((array) $show, $at) !== 'published'
		|| $show->show_status !== 'active' || $show->show_expire < gigpress_public_day($show->show_timezone, $at)) return 'unavailable';
	if (isset($sale['start']) && $at < $sale['start']) return 'before';
	if (isset($sale['end']) && $at >= $sale['end']) return 'ended';
	return 'open';
}

/** Keep original rows for saves. Also protect the raw row available in theme template scope. */
function gigpress_sale_public_row(object $show): object {
	if (in_array(gigpress_sale_state($show), array('legacy', 'open'), true)) return $show;
	$public = clone $show;
	$public->show_tix_url = $public->show_tix_phone = '';
	return $public;
}

function gigpress_sale_notice(object $show): string {
	$state = gigpress_sale_state($show);
	if ($state === 'ended') return __('Ticket sales ended', 'gigpress');
	if ($state !== 'before') return '';
	$sale = gigpress_sale_decode($show->show_sale_window);
	return sprintf(__('Tickets on sale %s', 'gigpress'), gigpress_sale_label($sale['start'], $sale['zone']));
}

/** Inform the reviewer without moving a ticket instant or changing publication. */
function gigpress_sale_conflict(array $sale, array $fields, int $announcement = 0): string {
	if (!$sale) return '';
	if ($announcement && isset($sale['end']) && $sale['end'] <= $announcement) {
		return __('Sales will already be closed when this show is announced. Check the ticket schedule.', 'gigpress');
	}
	if (isset($sale['start']) && gigpress_public_day($fields['show_timezone'], $sale['start']) > $fields['show_expire']) {
		return __('Sales open after the last performance day. Check the ticket schedule.', 'gigpress');
	}
	if (isset($sale['start'], $fields['show_time'], $fields['show_date']) && !gigpress_time_is_unspecified($fields['show_time'])) {
		$zone = gigpress_event_timezone((object) $fields);
		$opens = gigpress_sale_local($sale['start'], $zone->getName());
		if ($opens->format('Y-m-d H:i:s') > $fields['show_date'] . ' ' . $fields['show_time']) {
			return __('Sales open after the performance starts. Check the ticket schedule.', 'gigpress');
		}
	}
	if ($announcement && isset($sale['start']) && $sale['start'] < $announcement) {
		return __('Sales start before this announcement. The ticket link stays private until the show is public.', 'gigpress');
	}
	return '';
}
