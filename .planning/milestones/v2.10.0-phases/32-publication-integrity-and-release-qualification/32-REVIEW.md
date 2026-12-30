---
phase: 32-publication-integrity-and-release-qualification
reviewed: "2026-12-30T11:14:53Z"
depth: standard
files_reviewed: 26
files_reviewed_list:
  - docs/releasing.md
  - tests/compat/README-calendar-acceptance.md
  - tests/compat/README-publication-tour.md
  - tests/compat/announcement-browser.cjs
  - tests/compat/announcements.cjs
  - tests/compat/browser-bootstrap.php
  - tests/compat/calendar/clients.cjs
  - tests/compat/calendar/reader.py
  - tests/compat/calendar/verify.py
  - tests/compat/calendar/verify_publication.py
  - tests/compat/calendar/verify_reference.py
  - tests/compat/fixtures/announcements.php
  - tests/compat/fixtures/publication-tour.php
  - tests/compat/publication-origin.cjs
  - tests/compat/publication-tour.cjs
  - tests/compat/rescheduling.cjs
  - tests/compat/run.sh
  - tests/compat/tour-calendars.cjs
  - tests/compat/tour-reference.cjs
  - tests/compat/updates/browser.cjs
  - tests/compat/updates/pending.php
  - tests/compat/updates/site.php
  - tools/release/candidate.py
  - tools/release/matrix.py
  - tools/release/test_publication_proof.py
  - tools/release/test_release.py
findings:
  critical: 0
  warning: 0
  info: 0
  total: 0
status: clean
---

# Phase 32 code review

## Narrative Findings (AI reviewer)

Reviewed the changes from `5bfc901` through `5e010ca` across all six plans. No open findings. The phase changes the test harness, release checks and guidance. The candidate contains the same plugin files as the Phase 31 rehearsal.

| Area | Evidence checked |
| --- | --- |
| Who acts | A contributor with the configured management capability and no publishing privilege imports and previews the CSV through WordPress. An independent publisher reviews and postpones the exact selected IDs. The [clock and controls](../../../../tests/compat/fixtures/announcements.php) run only through the owned CLI fixture. |
| When a request sees a show | [The observer](../../../../tests/compat/publication-origin.cjs) reads the body as well as the validator. A feed that spans the deadline must keep its original view. The following GET carries the old tag and runs before any further administration or snapshot. |
| Which performance changed | A route maps each UID to its title, start, end, status, last modification and sequence. A move and a public cancellation each change one revision. [Reader replay](../../../../tests/compat/calendar/verify_publication.py) uses the IANA venue zone independently of the CSV generator's offsets. |
| What survives an update | The original and [second review](../../../../tests/compat/updates/pending.php) have distinct owners. After a rejected ZIP and retry, neither can switch publication intent. Both confirm once. The same stored records, pages and subscription URLs are checked again. |
| What qualifies | [The matrix](../../../../tools/release/matrix.py) validates each installation and the exact ordered history. [Negative cases](../../../../tools/release/test_publication_proof.py) cover stale revisions, changed digests, missing profiles, wrong types, early visibility and identical incorrect observations on both sites. The [workflow summary](../../../../tools/release/candidate.py) distinguishes origin evidence from local client evidence. |

## Corrections checked during implementation

- The older administration result already uses `publication`. The two installed journeys now use `publication_tour`, and the tests select jobs by name.
- A visitor control relative to the machine date could enter the fixed June 2027 archive. The dedicated publication site shares the role and file checks while keeping only fixed dates.
- A count or unordered list of titles could hide a venue swap. The observer now checks each title by UID and compares each public tour-filtered event with the corresponding artist-filtered event.
- The previous four-feed exercise relied on manual inspection of sixteen files. The [Vienna verifier](../../../../tests/compat/calendar/verify_reference.py) checks identities, exact profile membership and revision histories before allowing retention.

## Result

[Installed results](32-RESULTS.json), [client observations](32-CLIENTS.md) and [validation](32-VALIDATION.md) cover the tested revision. The remaining limits are third-party refresh timing and the separate release process. See the [handoff](32-HANDOFF.md).
