# Phase 26 transition verification

The test used `lib/event-time.php` and `admin/tour-time.php` from the [private rehearsal ZIP](26-ZIP-ACCEPTANCE.md) at `03944da`. Their bytes matched the source files. Each test ran in a read-only container using the [recorded PHP image](26-RESULTS.json), with networking disabled. WordPress provided no test data. The only stubs below supply a manual site offset and untranslated strings.

| PHP | Zone data | Names | Changes | Single dates | Invalid ends | Timed spans | Date-only spans | Mismatches |
| --- | --- | ---: | ---: | ---: | ---: | ---: | ---: | ---: |
| 8.3.38 | 2026.1 | 419 | 28832 | 144160 | 86496 | 28832 | 28832 | 0 |
| 8.4.29 | 2026.6 | 419 | 28304 | 141520 | 84912 | 28304 | 28304 | 0 |
| 8.5.14 | 2026.6 | 419 | 28304 | 141520 | 84912 | 28304 | 28304 | 0 |
| 8.6.1 | 2026.6 | 419 | 28304 | 141520 | 84912 | 28304 | 28304 | 0 |

## Method

The [Phase 25 method](../25-timezone-foundations/25-TRANSITIONS.md) compares local times to the half-open interval derived from the UTC transition and the old and new offsets. The sweep covers 1970 through 2069 and includes 220 half-hour changes and five date-line changes per runtime. Each PHP build uses its installed timezone data. The result tests the application’s interpretation of those rules.

The check repeats all 568,720 original probes. At each change, compare the second before the interval, its start, midpoint, last second and the following second. Each valid instant must display its independently calculated UTC time. Every invalid proposal must have an explanation and no usable signature. Repeat the invalid cases as multi-day end dates. Check a span starting one day before and ending one day after the middle of the change, including the UTC value at **each** boundary. An unspecified time must keep its dates and display no placeholder clock.

## Reproduce

Run this script under PHP CLI in the repository or extracted plugin directory. Use the same runtimes for matching counts.

```php
<?php
require 'lib/event-time.php';
require 'admin/tour-time.php';
function __($message, $domain = '') { return $message; }
const DAY_IN_SECONDS = 86400;
function wp_timezone() { return new DateTimeZone('+05:45'); }
date_default_timezone_set('Pacific/Pago_Pago');
$stats = array('php'=>PHP_VERSION,'tzdb'=>timezone_version_get(),'zones'=>count(DateTimeZone::listIdentifiers()),
    'invalidEnds'=>0,'spans'=>0,'dateOnly'=>0,'transitions'=>0,'probes'=>0,'gaps'=>0,'overlaps'=>0,'valid'=>0,'halfHour'=>0,'dateLine'=>0,'untimed'=>0,'failures'=>array());
$check = function(string $name) use (&$stats) {
    $z = new DateTimeZone($name);
    $prev = null;
    $start = -1; // One second before 1970, to include changes at midnight UTC.
    foreach ($z->getTransitions($start, gmmktime(0,0,0,1,1,2070)) as $change) {
        $offset = $change['offset'];
        if ($prev !== null && $prev !== $offset) {
            $stats['transitions']++;
            $kind = $offset>$prev ? 'gap' : 'overlap';
            if (abs($offset-$prev)===1800) ++$stats['halfHour'];
            if (abs($offset-$prev)===86400) ++$stats['dateLine'];
            $first = $change['ts'] + min($offset,$prev);
            $limit = $change['ts'] + max($offset,$prev);
            foreach ([$first-1, $first, $first+intdiv($limit-$first,2), $limit-1, $limit] as $at) {
                $wall = gmdate('H:i:s',$at);
                $date = gmdate('Y-m-d',$at);
                $expected = $at >= $first && $at < $limit ? $kind : '';
                if ($wall === '00:00:01') { $stats['untimed']++; $expected=''; }
                $actual = gigpress_clock_problem($date,$wall,$z);
                ++$stats['probes'];
                ++$stats[$expected ? $expected.'s' : 'valid'];
                $clock = gigpress_tour_clock($date, $date, $wall, $name);
                $bad = $expected !== '';
                $valid = $actual === $expected && ($clock['problem'] !== '') === $bad
                    && ($clock['signature'] === '') === $bad;
                if (!$bad && $wall !== '00:00:01') {
                    $utc = gmdate('Y-m-d H:i:s', $at - ($at < $first ? $prev : $offset)) . ' UTC';
                    $valid = $valid && str_contains($clock['description'], $utc);
                }
                if (!$valid) $stats['failures'][] = [$name, $date, $wall, 'single', $expected];
                if ($bad) {
                    $before = gmdate('Y-m-d', $at - DAY_IN_SECONDS);
                    $end = gigpress_tour_clock($before, $date, $wall, $name);
                    ++$stats['invalidEnds'];
                    if ($end['signature'] !== '' || !str_contains($end['problem'], $date)) {
                        $stats['failures'][] = [$name,$date,$wall,'invalid end'];
                    }
                }
            }
            $middle = $first + intdiv($limit - $first, 2);
            $startDay = gmdate('Y-m-d', $middle - DAY_IN_SECONDS);
            $endDay = gmdate('Y-m-d', $middle + DAY_IN_SECONDS);
            $span = gigpress_tour_clock($startDay, $endDay, gmdate('H:i:s', $middle), $name);
            $startUTC = gmdate('Y-m-d H:i:s', $middle - DAY_IN_SECONDS - $prev) . ' UTC';
            $endUTC = gmdate('Y-m-d H:i:s', $middle + DAY_IN_SECONDS - $offset) . ' UTC';
            ++$stats['spans'];
            if ($span['problem'] || !str_contains($span['description'], $startUTC)
                || !str_contains($span['description'], $endUTC)) {
                $stats['failures'][] = [$name,$startDay,$endDay,'span'];
            }
            $untimed = gigpress_tour_clock($startDay, $endDay, '00:00:01', $name);
            ++$stats['dateOnly'];
            if ($untimed['problem'] || !str_contains($untimed['description'], 'Time not specified')
                || str_contains($untimed['description'], '00:00:01')) {
                $stats['failures'][] = [$name,$startDay,$endDay,'date only'];
            }
        }
        $prev = $offset;
    }
};
foreach (DateTimeZone::listIdentifiers() as $name) {
    if (!gigpress_timezone_valid($name) || strlen($name)>64) $stats['failures'][] = [$name,'identifier'];
    $check($name);
}
echo json_encode($stats), PHP_EOL;
exit($stats['failures'] ? 1 : 0);
```
