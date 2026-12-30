---
phase: 30
slug: draft-management-and-previews
status: validated
nyquist_compliant: true
wave_0_complete: true
---

# Phase 30 validation

Use the existing disposable WordPress cells and Chromium runners. Run focused server checks for each change and the complete isolated candidate after the last source change. Record checks on installed files, including the upgrade baseline and spreadsheet round trips.

| Plan | Requirements | Fast check | Acceptance |
| --- | --- | --- | --- |
| 30-01 | FIND-05, DRAFT-07 | Administration list and entry | Publication and performance intersect. A copy stays private, independent and detached through validation. |
| 30-02 | DRAFT-06 | List and visitor | Only selected drafts appear. Session, site and capability checks reject other requests. Public output stays unchanged. |
| 30-03 | BULK-08 | Bulk administration | Exact count and dates, changed-row protection, expiry, cancellation, one use, rollback, private history and failed-only retry. |
| 30-04 | CSV-15 | Native, custom and hardening | A contributor can import drafts. Public intent needs a publisher at review and write. Profiles and correction cannot escalate. |
| 30-05 | CSV-16 | Export filters and spreadsheet | Counts respect scope and Trash. The 23- and 24-column files contain only published shows. |
| 30-06 | All six | Release-tool tests and full rehearsal | Both WordPress lines, PHP 8.3–8.6, installed browser flows, keyboard, small screens and all upgrade paths. |

## Edge coverage

The generic probe detected CSV replay and concurrency. Check a stale token after changing selection, overlapping imports and a changed database before download. Four domain-specific inputs needed explicit coverage. Check expired membership, a different login or site, a tampered copy and a stale publication snapshot. Never infer success from a missing result or expose a real credential in evidence.

## Verification results

All six plans passed. The [installed results](30-ZIP-ACCEPTANCE.md) record the source revision, exact packages and all 129 jobs. The [interface review](30-UI-REVIEW.md) covers the scripted and native forms. The [security review](30-SECURITY.md) records permission, ownership and replay checks.

| Plan | Regression checks and outcomes |
| --- | --- |
| [30-01](30-01-SUMMARY.md) | Filters and copies failed the new checks before implementation. The list and entry tests then passed, including validation and a fresh identity. |
| [30-02](30-02-SUMMARY.md) | Only the selected, eligible drafts appeared in a private response. A second login for the same account, a publisher, a visitor, a different site and an ordinary GET could not replay it. |
| [30-03](30-03-SUMMARY.md) | All 28 named publication checks passed. The concurrent edit stayed private. The transaction, individual write failure, failed-only retry and expiry tests passed. |
| [30-04](30-04-SUMMARY.md) | Draft default, explicit public import, mapping, pagination, profile reuse and authority changes passed. The oldest pending review imported once as a draft. |
| [30-05](30-05-SUMMARY.md) | Protected counts and both public exports passed. The filtered 50,000-show exercise used a single count query. The two spreadsheet formats round-tripped without changed bytes. |
| [30-06](30-06-SUMMARY.md) | All 45 release tests and the full rehearsal passed after the fixture, contention, narrow-layout and keyboard corrections. The four installed upgrades kept the original subscriptions. |

The compatibility validator requires 56 named draft management checks in addition to the prior publication checks. The [raw evidence](30-RESULTS.json) records the verified counts. No requirement was deferred or waived.
