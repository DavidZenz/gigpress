# Phase 25 transition verification

The installed test ZIP at `11b9ca6` agreed with an independent interval calculation for 568,720 probes over 113,744 offset changes across the four PHP runtimes. The sweep used all 419 identifiers returned by each PHP runtime. The [editor](../../../../admin/timezones.php) uses [this validator](../../../../lib/event-time.php) for each date before saving. The [focused tests](../../../../tests/compat/timezones.php) also assert exact UTC strings, manual site offsets and preservation of historical reads.

| PHP | Zone data | Offset changes | Probes | Gaps | Overlaps | Valid | Mismatches |
| --- | --- | ---: | ---: | ---: | ---: | ---: | ---: |
| 8.3.38 | 2026.1 | 28832 | 144160 | 43293 | 43203 | 57664 | 0 |
| 8.4.29 | 2026.6 | 28304 | 141520 | 42504 | 42408 | 56608 | 0 |
| 8.5.14 | 2026.6 | 28304 | 141520 | 42504 | 42408 | 56608 | 0 |
| 8.6.1 | 2026.6 | 28304 | 141520 | 42504 | 42408 | 56608 | 0 |

## Method

The sweep covers transitions from January 1, 1970 through December 31, 2069 UTC. It includes the 2027 and 2040 examples. Each runtime tested 220 half-hour changes and five shifts of an entire day, including Kwajalein in 1993 and Apia in 2011. Different PHP builds carry different timezone databases. The check compares a calendar proposal with the rules installed on its runtime.

For each change, map its UTC timestamp into wall-clock seconds using the old and new offsets. The interval between those readings is missing when the offset increases and repeated when it decreases. Check the second before the interval, its first second, midpoint, last second and the first valid second afterwards. Use an unrelated PHP default and WordPress offset to detect accidental fallback. This calculates expected values from the same runtime’s transition table independently of the plugin’s local-time parser. It does not certify external timezone data.

## Reproduce

Run the following PHP script from the repository root using a supported CLI version, or in one of the offline [pinned images](25-RESULTS.json). It reads no site data.

```php
<?php
require 'lib/event-time.php';
// Independent wall-clock interval oracle. The implementation uses instant round trips.
const DAY_IN_SECONDS = 86400;
function wp_timezone() { return new DateTimeZone('+05:45'); }
date_default_timezone_set('Pacific/Pago_Pago');
$stats = array('php'=>PHP_VERSION,'tzdb'=>timezone_version_get(),'zones'=>count(DateTimeZone::listIdentifiers()),
    'transitions'=>0,'probes'=>0,'gaps'=>0,'overlaps'=>0,'valid'=>0,'halfHour'=>0,'dateLine'=>0,'untimed'=>0,'failures'=>array());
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
                if ($actual !== $expected) $stats['failures'][] = [$name,$date,$wall,$expected,$actual];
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
