# Integration points

| Existing code | Reuse in Phase 24 |
| --- | --- |
| [Shows](../../../../admin/shows.php) and [list submission](../../../../admin/show-selection.php) | Use the checked set and return to the same filtered state. |
| [Bulk commands](../../../../admin/bulk-edit.php), [storage](../../../../admin/bulk-store.php) and [history](../../../../admin/bulk-screen.php) | Isolate the operation by channel and action. Preserve native forms, expiry and recovery after selection expiry. |
| [Bulk snapshots](../../../../admin/bulk-fields.php) and [transaction](../../../../admin/bulk-apply.php) | Compare complete source signatures, write only two date columns and verify under the same lock. |
| [Scheduler](../../../../admin/schedule-dates.php) and [event time](../../../../lib/event-time.php) | Reuse strict local time checks. Match every occupant of a proposed slot, including other selected shows. |
| [Calendar state](../../../../lib/calendar-state.php) and [feed](../../../../output/ical.php) | Preserve legacy and stable UIDs. Keep the calendar revision tied to the emitted payload. |
| [Installed tour](../../../../tests/compat/multiple-date-scheduling.cjs) and [visitor tests](../../../../tests/compat/visitor-filters.cjs) | Use browser-created shows on a disposable installed site. Check native forms and anonymous output. |
| [Upgrade snapshot](../../../../tests/compat/updates/site.php) and [saved preferences](../../../../tests/compat/updates/preferences.php) | Compare before failure, after failure and on success, including listing config and live page output. |
| [Release tests](../../../../tools/release/test_release.py) and [matrix](../../../../tools/release/matrix.py) | Keep all existing jobs, extend the evidence required from each applicable job, and reject missing or malformed proof. |
