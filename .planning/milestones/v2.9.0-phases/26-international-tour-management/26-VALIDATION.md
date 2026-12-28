---
phase: 26
slug: international-tour-management
status: validated
nyquist_compliant: true
wave_0_complete: true
---

# Phase 26 validation

[Ten planned tasks](../../v2.9.0-ROADMAP.md#phase-26-international-tour-management) cover six requirements. All cases below run against synthetic data. The [acceptance guide](../../../../tests/compat/README-international-tours.md) gives the commands and setup.

## Test infrastructure

- The [WordPress runner](../../../../tests/compat/run.sh) exercises entry and list requests, direct row comparisons, failure recovery and file transfer. The [matrix](../../../../tools/release/matrix.py) requires 11 scheduling checks, 14 bulk checks, seven move checks and 18 CSV checks. Each of these 50 named assertions is required to be true in the corresponding scenario.
- [Playwright](../../../../tests/compat/international-tours.cjs) tests active controls, keyboard order, script-free forms, error recovery, downloads and the independent editor. The [UI review](26-UI-REVIEW.md) describes the seven layout widths and accessibility checks.
- [LibreOffice Calc](../../../../tools/release/spreadsheet.py) checks nonempty values, absence of formulas and re-export bytes for both widths. The [release tests](../../../../tools/release/test_release.py) reject incomplete or inconsistent evidence. Both WordPress lines install the [verified rehearsal ZIP](26-ZIP-ACCEPTANCE.md).

## Per-task verification

| Task | Requirement | Observed behavior | Evidence | Result |
| --- | --- | --- | --- | --- |
| 01-01 | DATE-06 | The New York gap is rejected on March 14, 2027. March 28 is valid. Both multi-day boundaries, Lord Howe and manual offsets are checked. | [Entry](../../../../tests/compat/international-tours.php) | Passed |
| 01-02 | DATE-06 | One corrected occurrence can be saved independently. A changed venue is skipped. A failed insert rolls back and retry inserts only the missing show. The 100-show limit remains. | [Scheduling](../../../../tests/compat/multiple-date-scheduling.php) and entry | Passed |
| 02-01 | BULK-06 | Venue-only keeps the saved timezone, explicit copy resolves each destination and site reset saves the empty choice. An earlier six-field form still works. | [List](../../../../tests/compat/international-tours.php) | Passed |
| 02-02 | BULK-06, BULK-07 | Unselected rows stay unchanged. A destination edit or changed site clock blocks stale changes. Undo skips later edits and a retry is limited to failed rows. | [Bulk](../../../../tests/compat/bulk-editing.php) and list | Passed |
| 03-01 | MOVE-03 | Local-day moves preserve IDs, spans, seconds, midnight, unspecified time and relationships across the two regions’ spring and autumn transitions. | [Moves](../../../../tests/compat/international-tours.php) | Passed |
| 03-02 | MOVE-03, BULK-07 | Stale linked groups are skipped together. Independent shows can be restored. Full rows and the 301-show chain are checked. | [Rescheduling](../../../../tests/compat/rescheduling.php) and moves | Passed |
| 04-01 | CSV-13, CSV-14 | Both imports preserve site and named choices. Invalid identifiers, gaps, ambiguous times, repeats, occupied slots and later changes have row outcomes. Venue defaults remain unchanged. | [CSV](../../../../tests/compat/csv-timezones.php) | Passed |
| 04-02 | CSV-13, CSV-14 | The warning uses the filtered count. A stale or missing acknowledgment cannot produce a lossy download. The preserving template appends one column. | CSV and [browser test](../../../../tests/compat/international-tours.cjs) | Passed |
| 05-01 | All six | Native and enhanced submissions work on both installed sites. Restored show previews match six independently expected UTC values and one untimed show. | [Browser test](../../../../tests/compat/international-tours.cjs) | Passed |
| 05-02 | All six | Both re-export digests match. The capacity case imports 5,000 rows. Four update installations and all 129 jobs pass. | [Rehearsal results](26-RESULTS.json) | Passed |

The [offline transition sweep](26-TRANSITIONS.md) checked all 419 timezone names on each of the four PHP runtimes using the packaged helpers, including missing and repeated multi-day ends. The clock validator and review agreed with 568,720 boundary probes, 341,232 invalid ends and 113,744 pairs of timed and date-only spans.

## Feedback loop

The first four plans reproduced the incorrect clock or missing transfer behavior before changing each writer. The browser check then exposed overflow on the CSV upload step and a second-page assumption in its fixture helper. Both were fixed and repeated. An early capacity check timed out while other disposable sites were active. The isolated confirmation completed in 116.732 seconds with the original 180-second timeout. The full matrix repeats it after parallel work finishes. The project’s 39 release-tool tests passed after committing the runtime changes and checking their package contents.

## Manual-only items

None for the six requirements. Screen-reader and external client coverage are outside this test set. Calendar-client qualification remains a Phase 28 deliverable.

## Validation Audit 2026-12-27

| Metric | Count |
| --- | ---: |
| Requirements covered | 6 |
| Tasks with passing evidence | 10 |
| Outstanding coverage gaps | 0 |
| Escalated | 0 |
