<?php
/** Site-time shows keep the historical 11:00 UTC rollover, including manual-offset sites. */
function gigpress_public_day(string $zone, int $instant = GIGPRESS_REQUEST_TIME): string {
	if ($zone === '') return gmdate('Y-m-d', $instant - 11 * HOUR_IN_SECONDS);
	return (new DateTimeImmutable('@' . $instant))->setTimezone(new DateTimeZone($zone))->format('Y-m-d');
}

/**
 * At one instant, the supported zones share at most three dates. Group them in PHP
 * so membership works before SQL counts and limits, even without DB timezone data.
 * Use the most common day as the default to keep the exception lists small.
 */
function gigpress_public_day_sql(string $alias = 's', int $instant = GIGPRESS_REQUEST_TIME): string {
	global $wpdb;
	static $cache = array();
	if (isset($cache[$instant][$alias])) return $cache[$instant][$alias];

	$groups = array();
	foreach (array_keys(array('' => '') + gigpress_timezone_choices()) as $zone) {
		$groups[gigpress_public_day($zone, $instant)][] = $zone;
	}
	uasort($groups, static fn($a, $b) => count($a) <=> count($b));
	$default = array_key_last($groups);
	unset($groups[$default]);
	$sql = 'CASE';
	foreach ($groups as $day => $names) {
		$slots = implode(',', array_fill(0, count($names), '%s'));
		$sql .= $wpdb->prepare(" WHEN %i.show_timezone IN ($slots) THEN %s", array_merge(array($alias), $names, array($day)));
	}
	$sql .= $wpdb->prepare(' ELSE %s END', $default);
	return $cache[$instant][$alias] = $sql;
}

/** All public date scopes include the final advertised day. */
function gigpress_public_scope_sql(string $scope, string $alias = 's'): string {
	if (!in_array($alias, array('s', 'past_s'), true)) throw new InvalidArgumentException('Invalid show alias.');
	if ($scope === 'all') return "$alias.show_expire != ''";
	$day = gigpress_public_day_sql($alias);
	return match ($scope) {
		'past' => "$alias.show_expire < $day",
		'today' => "$day BETWEEN $alias.show_date AND $alias.show_expire",
		default => "$alias.show_expire >= $day",
	};
}
