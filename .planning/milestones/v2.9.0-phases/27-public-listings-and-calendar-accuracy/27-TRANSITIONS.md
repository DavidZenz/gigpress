# Phase 27 time and date checks

The [rehearsal package](27-ZIP-ACCEPTANCE.md) at `7721422` supplied [the clock resolver](../../../../lib/event-time.php) and [the public date rule](../../../../lib/public-day.php). Both were byte-identical to their source files. Each check used the corresponding [pinned image](27-RESULTS.json) with no network, a read-only mount and the PHP default timezone set to Pago Pago.

## Results

| PHP | Zone data | Names | Local day probes | Site cutoffs | Changes | Timed events | Date-only events | Mismatches |
| --- | --- | ---: | ---: | ---: | ---: | ---: | ---: | ---: |
| 8.3.38 | 2026.1 | 419 | 105768 | 7306 | 2604 | 52884 | 52884 | 0 |
| 8.4.29 | 2026.6 | 419 | 105518 | 7306 | 2479 | 52759 | 52759 | 0 |
| 8.5.14 | 2026.6 | 419 | 105518 | 7306 | 2479 | 52759 | 52759 | 0 |
| 8.6.1 | 2026.6 | 419 | 105518 | 7306 | 2479 | 52759 | 52759 | 0 |

For 2027 through 2036, check the second before and at the start of every month in each zone. Use the same two probes at every offset transition. Derive the expected local date from the UTC instant and offset. For shows on site time, check both sides of 11:00 UTC every day, including leap days.

For each monthly sample, compare the visible label and exported UTC values at 20:00:17. At each change, compare a span from the preceding local day through the following day. Resolve the start and end against the two known offsets. Repeat every event without a clock and check the inclusive structured dates, exclusive calendar end and empty zone label. Counts depend on the rules shipped with each PHP build.

The [MariaDB checks](../../../../tests/compat/public-days.php) exercise the production SQL independently, including simultaneous dates, the year boundary and the moment New York reaches midnight. The [HTTP tests](../../../../tests/compat/public-calendar-times.php) cover the visible links and serialized outputs. The CLI comparison uses the image’s timezone rules and makes no prediction about future legislation.

## Organizer recheck

The [Phase 26 script](../26-international-tour-management/26-TRANSITIONS.md#reproduce) also ran against the extracted ZIP. It uses the same event helper and [tour validation](../../../../admin/tour-time.php) to check existing times, new gaps and overlaps, both ends of a span and unspecified times over 1970–2069.

| PHP | Changes | Invalid ends | Timed spans | Date-only spans | Mismatches |
| --- | ---: | ---: | ---: | ---: | ---: |
| 8.3.38 | 28832 | 86496 | 28832 | 28832 | 0 |
| 8.4.29 | 28304 | 84912 | 28304 | 28304 | 0 |
| 8.5.14 | 28304 | 84912 | 28304 | 28304 | 0 |
| 8.6.1 | 28304 | 84912 | 28304 | 28304 | 0 |

## Reproduce

Run the following PHP CLI script at the root of a source checkout or inside the extracted `gigpress` directory. The script exits on its first mismatch. It stubs the WordPress translation call so comparisons use English labels.

```php
<?php
require 'lib/event-time.php';
require 'lib/public-day.php';
const HOUR_IN_SECONDS = 3600;
const DAY_IN_SECONDS = 86400;
const GIGPRESS_REQUEST_TIME = 0;
function __($message, $domain = '') { return $message; }
date_default_timezone_set('Pacific/Pago_Pago');
$stats = array('php' => PHP_VERSION, 'tzdb' => timezone_version_get(), 'zones' => 0,
    'day_probes' => 0, 'cutoffs' => 0, 'clocks' => 0, 'changes' => 0, 'date_only' => 0);
$from = strtotime('2027-01-01 UTC');
$until = strtotime('2037-01-01 UTC');
function check_value($actual, $expected, $case) {
    if ($actual !== $expected) throw new RuntimeException($case . ' ' . json_encode([$actual, $expected]));
}
function label_offset($seconds) {
    $sign = $seconds < 0 ? '−' : '+';
    return sprintf('UTC%s%02d:%02d', $sign, intdiv(abs($seconds), 3600), abs($seconds) % 3600 / 60);
}
function check_boundary($name, $stamp, $offset) {
    global $stats;
    $day = gmdate('Y-m-d', $stamp + $offset);
    check_value(gigpress_public_day($name, $stamp), $day, "$name $stamp");
    $stats['day_probes']++;
}
function check_show($name, $first, $last, $before, $after) {
    global $stats;
    $row = (object) ['show_timezone' => $name, 'show_date' => $first, 'show_expire' => $last, 'show_time' => '20:00:17'];
    $dates = gigpress_event_dates($row);
    $expected = static fn($day, $offset) => gmdate('Ymd\THis\Z', strtotime("$day 20:00:17 UTC") - $offset);
    $start = $expected($first, $before);
    $end = $expected($last, $after);
    $a = label_offset($before);
    $b = label_offset($after);
    $offsets = $a === $b ? $a : "start $a, end $b";
    $label = $name === 'UTC' ? $a : str_replace('_', ' ', basename($name)) . " time ($offsets)";
    $case = "$name $first $last";
    check_value(gigpress_public_timezone_label($row, $dates), $label, $case);
    check_value([$dates['google_start'], $dates['google_end']], [$start, $end], $case);
    check_value([$dates['ical_start'], $dates['ical_end']], [$start, $first === $last ? '' : $end], $case);
    $stats['clocks']++;
    $row->show_time = '00:00:01';
    $dates = gigpress_event_dates($row);
    check_value(gigpress_public_timezone_label($row, $dates), '', $case);
    check_value([$dates['iso_start'], $dates['iso_end']], [$first, $last], $case);
    check_value($dates['ical_end'], gmdate('Ymd', strtotime("$last UTC") + DAY_IN_SECONDS), $case);
    $stats['date_only']++;
}
for ($d = $from; $d < $until; $d += DAY_IN_SECONDS) {
    foreach ([-1, 0] as $shift) {
        check_value(gigpress_public_day('', $d + 39600 + $shift), gmdate('Y-m-d', $d + $shift), "site $d");
        $stats['cutoffs']++;
    }
}
foreach (DateTimeZone::listIdentifiers() as $name) {
    $zone = new DateTimeZone($name);
    $stats['zones']++;
    for ($year = 2027; $year <= 2036; $year++) for ($month = 1; $month <= 12; $month++) {
        $day = sprintf('%04d-%02d-01', $year, $month);
        $midnight = (new DateTimeImmutable("$day 00:00:00", $zone))->getTimestamp();
        foreach ([$midnight - 1, $midnight] as $stamp) {
            check_boundary($name, $stamp, $zone->getOffset(new DateTimeImmutable("@$stamp")));
        }
        $offset = $zone->getOffset(new DateTimeImmutable("$day 20:00:17", $zone));
        check_show($name, $day, $day, $offset, $offset);
    }
    $ticks = $zone->getTransitions($from, $until);
    $previous = array_shift($ticks)['offset'];
    foreach ($ticks as $tick) {
        $at = $tick['ts'];
        $next = $tick['offset'];
        if ($previous === $next) continue;
        check_boundary($name, $at - 1, $previous);
        check_boundary($name, $at, $next);
        $first = gmdate('Y-m-d', $at + $previous - DAY_IN_SECONDS);
        $last = gmdate('Y-m-d', $at + $next + DAY_IN_SECONDS);
        check_show($name, $first, $last, $previous, $next);
        $stats['changes']++;
        $previous = $next;
    }
}
echo json_encode($stats), PHP_EOL;
```
