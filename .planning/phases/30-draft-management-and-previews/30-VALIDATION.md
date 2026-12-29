---
phase: 30
slug: draft-management-and-previews
status: planned
nyquist_compliant: false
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
