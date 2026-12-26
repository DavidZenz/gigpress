---
phase: 22-bulk-editing
verified: "2026-12-26T18:20:03Z"
status: passed
score: 5/5 must-haves verified
covered_files:
  - .github/workflows/compatibility.yml
  - .github/workflows/release.yml
  - .planning/phases/22-bulk-editing/22-01-PLAN.md
  - .planning/phases/22-bulk-editing/22-01-SUMMARY.md
  - .planning/phases/22-bulk-editing/22-02-PLAN.md
  - .planning/phases/22-bulk-editing/22-02-SUMMARY.md
  - .planning/phases/22-bulk-editing/22-03-PLAN.md
  - .planning/phases/22-bulk-editing/22-03-SUMMARY.md
  - .planning/phases/22-bulk-editing/22-04-PLAN.md
  - .planning/phases/22-bulk-editing/22-04-SUMMARY.md
  - .planning/phases/22-bulk-editing/22-CONTEXT.md
  - .planning/phases/22-bulk-editing/22-DISCUSSION-LOG.md
  - .planning/phases/22-bulk-editing/22-HANDOFF.md
  - .planning/phases/22-bulk-editing/22-PATTERNS.md
  - .planning/phases/22-bulk-editing/22-RESEARCH.md
  - .planning/phases/22-bulk-editing/22-RESULTS.json
  - .planning/phases/22-bulk-editing/22-REVIEW.md
  - .planning/phases/22-bulk-editing/22-SECURITY.md
  - .planning/phases/22-bulk-editing/22-UI-REVIEW.md
  - .planning/phases/22-bulk-editing/22-UI-SPEC.md
  - .planning/phases/22-bulk-editing/22-VALIDATION.md
  - .planning/phases/22-bulk-editing/22-ZIP-ACCEPTANCE.md
  - README.md
  - admin/bulk-apply.php
  - admin/bulk-edit.php
  - admin/bulk-fields.php
  - admin/bulk-screen.php
  - admin/bulk-store.php
  - admin/db.php
  - admin/handlers.php
  - admin/listing-builder.php
  - admin/new.php
  - admin/permanent-delete.php
  - admin/show-list.php
  - admin/show-selection.php
  - admin/shows.php
  - css/gigpress-admin.css
  - docs/releasing.md
  - gigpress.php
  - lib/calendar-state.php
  - lib/mutation-lock.php
  - tests/compat/ADMIN-BROWSER.md
  - tests/compat/administration-list.php
  - tests/compat/bulk-editing.cjs
  - tests/compat/bulk-editing.php
  - tests/compat/hardening-archive-bench.php
  - tests/compat/hardening-permanent-delete.php
  - tests/compat/hardening-uninstall.php
  - tests/compat/hardening.php
  - tests/compat/probe.php
  - tests/compat/run.sh
  - tests/compat/show-management.cjs
  - tests/compat/show-management.php
  - tests/compat/updates/browser.cjs
  - tests/compat/visitor-filters.cjs
  - tools/package-release.py
  - tools/release/baseline.json
  - tools/release/candidate.py
  - tools/release/matrix.py
  - tools/release/release.py
  - tools/release/spreadsheet.py
  - tools/release/test_release.py
covered_digest: "v2:sha256:51c59a6164c328e47ddfe36fa4065759be51aac6a5390550299f2e95c379d304"
behavior_unverified: 0
overrides_applied: 0
decision_coverage:
  honored: 4
  total: 4
  not_honored: []
human_verification: []
---

# Phase 22 verification

**Passed** · 5/5 [roadmap criteria](../../ROADMAP.md#phase-22-bulk-editing) · 5/5 [requirements](../../REQUIREMENTS.md#bulk-editing) · 4/4 [decisions](22-CONTEXT.md)

| Criterion | Requirements and decisions | Evidence |
| --- | --- | --- |
| 1. Change only requested fields on checked shows | BULK-01 · D-01 | The [list](../../../admin/show-selection.php) merges visible and off-page checks. [Field tests](../../../tests/compat/bulk-editing.php) verify six Keep defaults, explicit Set and Clear, required venue and status, zero price, empty strings and nulls. Full snapshots cover the two unchecked neighbors of a 301-show selection. |
| 2. Review and cancel safely | BULK-02 · D-02 | The [native forms](../../../admin/bulk-screen.php) identify the performance and compare current and proposed values. Validation, correction, expiry and cancellation leave show data, settings, posts and related records unchanged. Cancel restores filters and selection. |
| 3. Protect later changes | BULK-03 · D-03 | [Confirmation](../../../admin/bulk-apply.php) rechecks authorization, expiry, site, owner, destination and show state. The [two-tab test](../../../tests/compat/bulk-editing.cjs) preserves a competing price change. A repeated submission cannot claim the same edit. |
| 4. Report and retry per show | BULK-04 · D-03 | [Failure tests](../../../tests/compat/bulk-editing.php) verify changed, unchanged, conflicting and failed rows, rollback on report failure, isolation of a read error and exactly one claim on the failed subset. A new confirmation rechecks that subset before writing. |
| 5. Restore only verified results | BULK-05 · D-04 | [Private history](../../../admin/bulk-store.php) remains usable for 24 hours independently of list caching. Undo checks both the saved result and original relationships. Cases cover mixed statuses, later edits, unavailable venues, failed restoration, replay, independent Trash Undo, [purge](../../../tests/compat/hardening-permanent-delete.php) and [uninstall](../../../tests/compat/hardening-uninstall.php). |

## Integration and limits

All four plans and eight tasks passed. The [code review](22-REVIEW.md), [control review](22-SECURITY.md), [interface review](22-UI-REVIEW.md) and [validation](22-VALIDATION.md) have no open blocker. At `0b55b27` all 35 offline release tests and [129 compatibility jobs](22-RESULTS.json) passed. The [installed ZIP exercise](22-ZIP-ACCEPTANCE.md) uses the verified 2.7.1 baseline. The shared [Phase 21 verification](../21-advanced-show-management/21-VERIFICATION.md) was rechecked after the list changes.

Bulk writes require InnoDB. Expiration is immediate even when scheduled cleanup runs later. Browser evidence covers Chromium and automated accessibility checks. Neither the published version nor the public release changed. [Multiple-date scheduling](../23-multiple-date-scheduling/23-HANDOFF.md) is next.

## Rechecked with Phase 23

On December 26 the shared files were rechecked against `3769115` in the [Phase 23 rehearsal](../23-multiple-date-scheduling/23-ZIP-ACCEPTANCE.md). The [129-job report](../23-multiple-date-scheduling/23-RESULTS.json) passed on both installed WordPress lines. The original findings and evidence above describe the earlier build.

- All nine administration jobs reported the 48 required bulk checks. All 16 full hardening jobs reported the two bulk uninstall checks and the permanent-deletion check. The [detailed reruns](../23-multiple-date-scheduling/23-VALIDATION.md#results) passed all 257 list-bulk checks and 320 hardening checks.
- [Edit history](../../../admin/bulk-store.php) and scheduling history use distinct namespaces. Confirmation and Undo retained their verified transaction, retry and expiry behavior. The [installed bulk check](../../../tests/compat/bulk-editing.cjs) passed with both script modes on WordPress 7.0.9 and 7.1.5 before the visitor and [scheduling checks](../../../tests/compat/multiple-date-scheduling.cjs) ran.
