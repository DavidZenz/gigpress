# Phase 29 implementation map

| Need | Existing pattern | Extension |
| --- | --- | --- |
| Upgrade | [Schema verification and journal](../../../../admin/db.php) | Run additive publication changes once, verify final defaults, support interrupted 1.7 and prior migrations. |
| Visibility | [Day scope](../../../../lib/public-day.php) and [shared source](../../../../lib/listing-selection.php) | Reuse an alias-aware SQL condition before selection. Scope calendar labels separately. |
| Entry | [Show form](../../../../admin/new.php), [editor validation](../../../../admin/handlers.php) and [clock review](../../../../admin/timezones.php) | Name the submitted action. Resolve authority before dependent writes. Rebuild the screen from persisted state. |
| Private reference data | [Entity names](../../../../lib/calendar-selection.php), [block lookup](../../../../lib/shows-block.php) | Keep independently public names visible. Include newly private names only with a public booking. |
| Writes | [Data lock](../../../../lib/mutation-lock.php), [bulk transaction](../../../../admin/bulk-apply.php), [CSV insertion](../../../../admin/csv.php) | Check live rows, restore prior state, guard alternate entry points and preserve legacy review comparisons. |
| Evidence | [WordPress fixture](../../../../tests/compat/administration-entry.php), [native upgrade](../../../../tests/compat/updates/site.php), [release inventory](../../../../tools/release/matrix.py) | Keep negative cases and matched public controls together. Compare installed identities, rows, links and notices. |
