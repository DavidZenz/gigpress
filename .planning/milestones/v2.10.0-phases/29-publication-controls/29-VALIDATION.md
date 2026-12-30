---
phase: 29
slug: publication-controls
status: validated
nyquist_compliant: true
wave_0_complete: true
---

# Phase 29 validation

The current Docker and browser runners provide test infrastructure. Use disposable sites and throwaway users. Each change needs a targeted test and a failing case that would detect the old behavior. Repeat the complete release rehearsal on the final implementation revision.

| Plan | Requirements | Fast check | Acceptance |
| --- | --- | --- | --- |
| 29-01 | UPD-10, DRAFT-01 | Upgrade preservation and interrupted bootstrap | Legacy rows remain eligible, new rows start private, invalid schema blocks and retries preserve data. |
| 29-02 | PUB-11, DRAFT-04 | Public publishing and hardening | A unique private marker cannot affect any listing, label, count, history cap, link, direct ID or calendar. |
| 29-03 | DRAFT-01 through DRAFT-04 | Administration entry and browser | Test role changes, default submit, explicit publish, linked posts, stale forms, invalid time and repeat submit. |
| 29-04 | DRAFT-03, DRAFT-05 | Show management, upgrade CRUD and hardening | Mixed selections, shared edits, role loss and authorized restores preserve status and visibility. |
| 29-05 | DRAFT-03, PUB-11 | CSV, multiple dates, bulk editing and moves | Only authorized public writes succeed. Exports cannot silently publish a draft. |
| 29-06 | All seven | Browser, native upgrade, complete rehearsal | Both WordPress lines, PHP 8.3–8.6, no-script use, narrow layouts, package comparison and documented results. |

## Feedback loop

Start with WordPress 7.1.5 and PHP 8.3 using the pinned images and archives. Repeat boundary tests on WordPress 7.0.9 and PHP 8.6. Inspect screenshots, actual HTTP responses, database state and release reports. Track failures to resolution and retain only sanitized evidence. Release approval is separate.

## Planning check

All six plans passed structure validation. The decision check found all four approved choices. The milestone-wide comparison left the sixteen requirements assigned to Phases 30–32 for later work. The seven [Phase 29 requirements](../../v2.10.0-REQUIREMENTS.md#publication-controls) are covered.

## Final evidence

The [final implementation summary](29-06-SUMMARY.md) records the package checks. The [compatibility report](29-RESULTS.json) ties the final package to `8a3ea49`. The [installed checks](29-ZIP-ACCEPTANCE.md), [security verification](29-SECURITY.md) and [interface review](29-UI-REVIEW.md) cover the criteria below.

| Plan | Regression case | Passing evidence |
| --- | --- | --- |
| 29-01 | A stopped upgrade could change visibility on retry. A fresh schema could retain the wrong default. | [Migration tests](../../../../tests/compat/upgrade-preservation-migrations.php) cover the 1.7 schema, interruption after adding the column and after changing the default, and recovery without rewriting saved rows. |
| 29-02 | The first public response tests detected 16 differences. A separate custom theme test found private names in all three no-argument directory calls. | [Public output](../../../../tests/compat/publication-output.php) tests 26 publication cases, including empty public artists, direct IDs, limits, controls and four directory regressions. |
| 29-03 | A second submit, shared venue change or WordPress callback during article creation could invalidate the editor's decision. | [Entry controls](../../../../tests/compat/publication-entry.php) verify a fresh submit can succeed and stale or unauthorized writes cannot. A failed show write leaves a private article that the retry can reuse. |
| 29-04 | A shared label change or Undo after a permission change could affect a live show. | [Change tests](../../../../tests/compat/publication-changes.php) check private names, mixed selections, protected public names, restoring each previous status, old Undo records and changed visibility. |
| 29-05 | Import, conversion, batch scheduling, edit or move could commit after publication access changed. | [Review and recovery](../../../../tests/compat/publication-bulk.php), [conversion](../../../../tests/compat/csv-conversion.php), [scheduling](../../../../tests/compat/multiple-date-scheduling.php) and [import checks](../../../../tests/compat/hardening-import-preview.php) cover those attempts and legitimate writes. |
| 29-06 | The initial installed runs found a collision between visibility and performance labels. A public clock fixture relied on the old default. | [Shows](../../../../tests/compat/show-management.cjs), [public clocks](../../../../tests/compat/public-timezones.cjs) and [publication](../../../../tests/compat/publication.cjs) passed on both WordPress lines. Four [installation workflows](../../../../tests/compat/updates/browser.cjs) also exercised publication. |

All 129 jobs and 45 release-tool tests passed. All six plans have summaries. The [phase report](29-VERIFICATION.md) maps all seven requirements to the five success criteria. The [handoff](29-HANDOFF.md) separates future workflows and release qualification from this result.
