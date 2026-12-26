---
phase: 23
slug: multiple-date-scheduling
status: planned
nyquist_compliant: false
wave_0_complete: false
---

# Phase 23 validation

Use the [entry-create case](../../../tests/compat/administration-entry.php) for fast feedback with isolated WordPress data. Include failure injection before claiming successful recovery. The [full rehearsal](../../../docs/releasing.md) must verify the installed ZIP and named test evidence on the supported matrix.

| Task | Coverage | Observable result |
| --- | --- | --- |
| 01-01 | DATE-01, DATE-03 | Individual dates from one form appear in order. Cancel leaves complete snapshots intact. |
| 01-02 | DATE-02, DATE-03 | Exactly 12 Fridays after an exclusion, 100-date limit, invalid dates and empty schedules correctable. |
| 02-01 | DATE-01, DATE-04 | Venue and time overrides update only one row, preserving distinct times and multi-day spans. |
| 02-02 | DATE-03, DATE-04 | Repeated and existing matches identified. Expiry, isolation, edit and replay checks protect reviews. |
| 03-01 | DATE-04, DATE-05 | Recheck after a competing insert. Persist independent IDs and verified private results atomically. |
| 03-02 | DATE-05 | Retry a failed subset once. Verify partial failures, later edits, deletion and cleanup. |
| 04-01 | DATE-01 through DATE-05 | Installed keyboard and no-script tests exercise real forms, edit links and counts. |
| 04-02 | DATE-01 through DATE-05 | Negative evidence tests and full rehearsal pass on clean source, with existing workflows preserved. |
