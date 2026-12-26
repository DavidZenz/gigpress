---
phase: 21-advanced-show-management
reviewed: "2026-12-26"
depth: standard
files_reviewed: 29
files_reviewed_list:
  - README.md
  - admin/db.php
  - admin/handlers.php
  - admin/listing-builder.php
  - admin/new.php
  - admin/show-list.php
  - admin/show-selection.php
  - admin/shows.php
  - css/gigpress-admin.css
  - docs/releasing.md
  - gigpress.php
  - scripts/gigpress-admin.js
  - scripts/listing-builder.js
  - scripts/listing-filters.js
  - tests/compat/ADMIN-BROWSER.md
  - tests/compat/administration-list.php
  - tests/compat/browser-bootstrap.php
  - tests/compat/calendar-builder.cjs
  - tests/compat/hardening-admin-usability.php
  - tests/compat/hardening-archive-bench.php
  - tests/compat/hardening-uninstall.php
  - tests/compat/listing-builder.cjs
  - tests/compat/show-management.cjs
  - tests/compat/show-management.php
  - tests/compat/updates/browser.cjs
  - tests/compat/visitor-filters.cjs
  - tools/release/baseline.json
  - tools/release/matrix.py
  - tools/release/test_release.py
status: clean
findings:
  critical: 0
  warning: 0
  info: 0
  total: 0
---

# Phase 21 implementation review

The review covers the changes between `ca3f28c` and `d8622aa` against the [four approved decisions](21-CONTEXT.md) and [Shows interface](21-UI-SPEC.md). The changed implementation, release checks and user documentation are listed above.

## Membership and state

[The list query](../../../../admin/show-list.php) builds one set of conditions for the count, page and saved IDs. A malformed filter produces no rows. The name lookup checks all members. A missing or retired member remains removable. Text uses escaped literal matches, the two date comparisons are inclusive, and show ID resolves ties. Edit and Copy construct a local return URL from the same parsed fields.

[Selection updates](../../../../admin/show-selection.php) compare the signed page, user, site, filter set, revision and complete form before merging visible checks. The review query rechecks eligibility. The Trash preview compares its own ordered list and row snapshots before a write. Restoring a show uses the existing per-row status and owner checks. A 301-show test verified a compact confirmation, rejection of a partial submission, two unchecked neighbors and the exact restored database snapshot.

## Corrections verified during review

- A simulated second tab changed the selection between requesting a filter warning and rendering it. The original warning then referred to the newer checks. `9f56e58` binds both confirmation actions to the original revision while the lock is held. The same test now rejects the stale confirmation and retains the newer selection.
- A direct show link now preloads the equivalent exact-number search. Applying a different sort order retains both the show and its check. The browser test exercises this in both submission modes.
- The [interface review](21-UI-REVIEW.md) identified a small Trash target and a low-contrast Sold Out label. The corrected styles have browser assertions. The Trash count now uses the correct singular or plural.
- A rapid WordPress navigation could interrupt an admin page transition. `876a0f5` sets the test administrator’s reduced-motion preference during the existing visitor Undo exercise. Browser errors remain fatal. Both scripts passed together on a fresh fixture.
- The [HTTP regression](../../../../tests/compat/browser-bootstrap.php) sought the old hidden Trash stage. `214ad33` submits the rendered form, its action URL, the actual row or bulk command and the separate confirmation. A stale page nonce stops the preview. Cancel preserves exactly the original checks.
- The previous confirmation could say “1 shows” and report zero failures on a successful change. `12b4fc5` uses translated plurals and reports skipped rows only when present. Four single-show assertions failed before the wording change. The corrected test now restores the snapshot, replays Undo and verifies the count both times.
- The consecutive WordPress setup forms timed out during manual replacement and artist creation. The next builder run recorded “Transition was skipped” as a page error. `d8622aa` chooses reduced motion on the test login pages for upgrades and both builders. It retains the actual button interactions, navigation assertions and error checks. The combined builder test passed. Both upgrade paths passed on both WordPress lines.

## Integration

The shared name picker loads only on Shows and Listing Builder. The [release matrix](../../../../tools/release/matrix.py) runs the new test before the visitor scenario changes the fixture. The report validator checks for boolean success on both WordPress lines. All 33 offline tests passed, including missing and mistyped evidence. See [package acceptance](21-ZIP-ACCEPTANCE.md) and [control verification](21-SECURITY.md).

No unresolved review finding remains.
