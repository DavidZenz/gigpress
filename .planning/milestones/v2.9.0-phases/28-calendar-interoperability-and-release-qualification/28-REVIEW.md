---
phase: 28-calendar-interoperability-and-release-qualification
reviewed: "2026-12-28"
depth: standard
files_reviewed: 18
files_reviewed_list:
  - docs/releasing.md
  - tests/compat/README-calendar-acceptance.md
  - tests/compat/calendar/Dockerfile
  - tests/compat/calendar/clients.cjs
  - tests/compat/calendar/reader.py
  - tests/compat/calendar/thunderbird.py
  - tests/compat/calendar/verify.py
  - tests/compat/updates/browser.cjs
  - tests/compat/updates/journey.cjs
  - tests/compat/updates/journey.php
  - tests/compat/updates/run.sh
  - tests/compat/updates/site.php
  - tests/compat/updates/subscriptions.cjs
  - tests/compat/updates/tour-data.cjs
  - tests/compat/updates/transfer.cjs
  - tools/release/matrix.py
  - tools/release/test_calendar_proof.py
  - tools/release/test_release.py
status: clean
findings:
  critical: 0
  warning: 0
  info: 0
  total: 0
---

# Phase 28 implementation review

Reviewed all 18 files changed outside planning between `92082e9` and `2095b8e`. No change to a shipped plugin file, release workflow, credential, version declaration or previous-release pin was needed. The review traced the existing [event state](../../../../lib/calendar-state.php), [calendar body](../../../../output/ical.php), [CSV export](../../../../admin/csv-export.php) and [package verification](../../../../tools/release/candidate.py) as well as the changed fixtures and validator.

## Findings and resolutions

| Observation | Resolution | Verification |
| --- | --- | --- |
| The earlier validator accepted an upgrade record without the tour. | [The matrix](../../../../tools/release/matrix.py) requires exactly one ordered tour per WordPress line, the expected revisions and transfer, and all four routes on both types of installation. | The missing-tour test failed before `e83a98f` and passed afterward. Other cases include counts supplied as booleans or floats and a different CSV on the second line. |
| The initial offline replay indexed the upgrade jobs by name before checking for repeated names. When used alone it accepted six inconsistent fixtures. | [The reader verifier](../../../../tests/compat/calendar/verify.py) checks cardinality, pinned runtimes and both sites against the matrix before reconstructing the displayed rows. | `49ca15b` rejects duplicated jobs, misplaced tour data, changed baselines, incorrect PHP and WordPress versions and incomplete route evidence. [Regression tests](../../../../tools/release/test_calendar_proof.py) also alter individual reader observations. |
| The older all-dates and stable assertions could include a historical UID in a mismatch report. | [The browser driver](../../../../tests/compat/updates/browser.cjs) uses a comparison that reports only the feed name. | The direct route probe accepted all 24 reads and rejected omitted, repeated, swapped and incorrectly revised events. Installed comparisons retain the existing 52-identity check. |

## Other checks

- The [runner](../../../../tests/compat/updates/run.sh) passes only one CSV and the source assertions from the first site to the receiving browser. No database IDs are copied into another site. Re-export comparisons permit tie ordering by local ID. All 24 fields are retained.
- The [observer](../../../../tests/compat/updates/journey.cjs) checks the source IDs and relationships at every stage, including the 26 unselected calendar controls. Fixed offsets at both boundaries independently agree with timezone data in 132 reference rows. Unspecified time, midnight and the equivalent Kathmandu offset are distinct cases.
- The [reader manager](../../../../tests/compat/calendar/clients.cjs) waits for every profile before cleanup. The guest sees only its own loopback endpoint. The desktop check uses the event table's Start header, selects All Events and reads Status. The two installed WordPress lines returned the same observations in the focused runs.
- All 45 offline release tests passed. Six JavaScript and six Python files parsed, the shell runner passed `bash -n` and both PHP fixture files passed lint under PHP 8.3 and 8.6. Local documentation targets resolved. There are no additional shell probes declared by the plans.

No unresolved findings. The exact rehearsal results and final client reports are checked separately in plan 05.
