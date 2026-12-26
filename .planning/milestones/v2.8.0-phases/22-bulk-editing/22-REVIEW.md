---
phase: 22-bulk-editing
reviewed: "2026-12-26"
depth: standard
files_reviewed: 21
files_reviewed_list:
  - README.md
  - admin/bulk-apply.php
  - admin/bulk-edit.php
  - admin/bulk-fields.php
  - admin/bulk-screen.php
  - admin/bulk-store.php
  - admin/db.php
  - admin/handlers.php
  - admin/permanent-delete.php
  - admin/show-selection.php
  - admin/shows.php
  - css/gigpress-admin.css
  - gigpress.php
  - tests/compat/ADMIN-BROWSER.md
  - tests/compat/administration-list.php
  - tests/compat/bulk-editing.cjs
  - tests/compat/bulk-editing.php
  - tests/compat/hardening-permanent-delete.php
  - tests/compat/hardening-uninstall.php
  - tools/release/matrix.py
  - tools/release/test_release.py
status: clean
findings:
  critical: 0
  warning: 0
  info: 0
  total: 0
---

# Phase 22 implementation review

Reviewed the 21 changed implementation, documentation and test files from `a33bf5a` through `0b55b27` against [D-01 through D-04](22-CONTEXT.md). The [roadmap](../../v2.8.0-ROADMAP.md#phase-22-bulk-editing) requires a precise selection, review before mutation, conflict handling and safe recovery.

## From selection to review

The [list handler](../../../../admin/show-selection.php) revalidates the signed page and merges its checks with the eligible off-page IDs. The new action saves these checks under the site lock. An empty set and out-of-page input fail before the editor opens. Confirmation can only address the roster captured in its own server record.

[Field validation](../../../../admin/bulk-fields.php) recognizes six columns and requires an explicit mode for each. Price zero is a value. An already empty ticket field may contain a database null and remains untouched when cleared. Only a selected existing venue and active tour are eligible destinations. The preview retains requested values and identity labels. Full before and after fingerprints protect edits outside the requested columns without storing a second copy of show notes or post content.

## Confirm, retry and restore

[Transactions](../../../../admin/bulk-apply.php) ensure that a review claim, its reserved inverse, all verified changes and its final report commit together. The original connection must still hold the data lock to update a show. Each write has its own savepoint. Both reading back an edit and verifying any rollback matter. The server refuses to mark a show as changed after a missed or unverifiable write.

The [retry](../../../../admin/bulk-edit.php) uses only unresolved failures, the original field choices and unchanged destinations. A cancelled retry keeps its parent available. The next confirmation claims the parent in its own transaction so two open reviews cannot both succeed. An Undo compares the current show to the saved outcome, then checks the proposed restoration against the original relationships. Only failed restores stay eligible after an attempt.

## Corrections verified during review

- Real keyboard and no-script tests exposed an overly specific HTML spacing assertion. Testing selected DOM options fixed it without relaxing the six defaults. Type-ahead and Tab exercise accessible native controls.
- `edecfa6` removed a legacy 180-pixel constraint on venue and tour display. It also distinguishes a restored value from the earlier change in results. The [browser regression](../../../../tests/compat/bulk-editing.cjs) covers both and a second tab editing a different field during review.
- The [fault tests](../../../../tests/compat/bulk-editing.php) reproduced a transient read error that aborted the whole edit. `ca671cc` rolls that row back and continues only after verifying the original. A persistent failure still aborts the transaction, including the claim. Both cases passed on PHP 8.6.1.
- `0b55b27` verifies that the linked WordPress post, start time and three calendar identifiers survive cancellation and Undo. The revision changes once per distinct published state.

## Integration and limits

The [store](../../../../admin/bulk-store.php) uses site options with autoload disabled. It enforces expiry before access. [Permanent deletion](../../../../admin/permanent-delete.php) removes saved details for the deleted IDs and [opt-in uninstall](../../../../admin/db.php) removes the owned options and scheduled callbacks. Default retention is unchanged. The edit path preserves the table schema and introduces no public request endpoint.

The [installed rehearsal](22-ZIP-ACCEPTANCE.md) and [validation](22-VALIDATION.md) cover the complete release inventory. The safety checks require InnoDB. The 301-show case establishes that the request size stays small as the selection crosses pages. It does not establish an unlimited batch size. A later change is detected by the stored values and relationships. There is no independent event log for edits outside GigPress that subsequently reproduce an identical record.
