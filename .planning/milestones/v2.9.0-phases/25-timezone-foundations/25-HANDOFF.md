# Phase 25 handoff · International Tour Management

[The next six requirements](../../v2.9.0-REQUIREMENTS.md#international-tour-management) cover tour entry, edits, moves, Undo and CSV. This handoff records what Phase 25 established. Product choices about mixed tours and transfer formats remain open.

## What to preserve

- Empty `show_timezone` means WordPress site time, even at a venue with a named default. An old object without that property has the same meaning. The site clock can be a manual offset. A named choice including `UTC` stays on the show. Read it with [`gigpress_event_timezone()`](../../../../lib/event-time.php).
- Empty `venue_timezone` means the venue has no named default. In the [single-show form](../../../../admin/timezones.php), `venue` is an instruction to copy the current default into the show. It is never a stored identifier. A later venue switch or default change leaves the saved choice intact unless the organizer asks to apply the default.
- Store the advertised calendar dates and the exact local clock. `00:00:00` is midnight. Only `00:00:01` is unspecified. The last stored date is inclusive. [`gigpress_event_dates()`](../../../../lib/event-time.php) resolves each timed boundary independently and advances the final untimed date for calendar output. Keep date arithmetic independent of elapsed UTC hours.
- Validate a named choice with `gigpress_timezone_valid()`. Reject missing or repeated instants at **both** proposed boundaries with `gigpress_clock_problem()` after validating syntax. An old clock can be read or retained on an unrelated edit. A copied or moved performance is a new proposal. [Test cases](../../../../tests/compat/timezones.php) include one-hour and half-hour transitions and 2040.

## Integration points

| Requirement | Starting point | First regression to exercise |
| --- | --- | --- |
| DATE-06 | [Scheduling](../../../../admin/schedule-dates.php) validates shared details with [`gigpress_show_details_errors()`](../../../../admin/handlers.php). Its own clock check still uses site time. | Review 20:00 on July 15 in Vienna, London and New York. Change a default after review. Keep duplicate detection, checked rows and retry independent. |
| BULK-06 | [Bulk comparisons](../../../../admin/bulk-fields.php) and [confirmation](../../../../admin/bulk-apply.php) check both the original row and destination. | A venue switch must account for the original show choice. Recheck the resolved result under the data lock before writing. |
| MOVE-03 | [Moves](../../../../admin/reschedule-dates.php) validate both dates with the site clock. | Move a span over different US and European clock-change weekends. Check both endpoints in the saved zone, including a manual-offset site and a half-hour transition. |
| BULK-07 | [Undo](../../../../admin/bulk-apply.php) and [move recovery](../../../../admin/reschedule-apply.php) recheck the committed result. | Restore empty and named choices independently. An intervening timezone or venue edit must remain protected. |
| CSV-13, CSV-14 | [Input](../../../../admin/csv.php), [mapped review](../../../../admin/csv-mapping.php) and [export](../../../../admin/csv-export.php) still support the existing 23 fields. | Keep old mappings and site-time interpretation. A 23-column export cannot carry a named show choice. Review that loss before download and test the new transfer format through [a spreadsheet](../../../../tools/release/spreadsheet.py). |

## Upgrade and verification

The [1.7 migration](../../../../admin/db.php) adds two empty fields. Comparisons for review and Undo omit only the new empty fields. A named choice remains part of the comparison. [The installed upgrade fixture](../../../../tests/compat/updates/preferences.php) compares the original 2.8.0 values for 26 shows, a destination and a scheduled venue with the upgraded site. Keep these tests when changing the review data structure.

[Phase 25 verification](25-VERIFICATION.md) covers individual entry and upgrades. Phase 27 owns public labels, selection around midnight, feeds and structured data. Phase 28 owns the full international tour, real client refresh and release qualification. Keep [the published baseline](../../../../tools/release/baseline.json) and runtime version at 2.8.0 during development.
