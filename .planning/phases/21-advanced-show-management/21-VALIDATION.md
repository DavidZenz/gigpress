---
phase: 21
slug: advanced-show-management
status: planned
nyquist_compliant: true
wave_0_complete: false
---

# Phase 21 validation

Each plan includes automated checks in the same commit sequence as its behavior. Use the repository's isolated WordPress cells and synthetic fixtures. Compare IDs as well as counts.

| Task | Requirements | Automated evidence |
| --- | --- | --- |
| 01-01 | FIND-01, FIND-02 | Literal matches, exact ID, status combinations, open and inclusive ranges in list-navigation. |
| 01-02 | FIND-03, FIND-04 | Two of three artists, unavailable members, intersected groups, tied pages, reset and direct links. |
| 02-01 | SEL-01 | Native page changes, added and removed rows, sort and limit, owner, stale page and incomplete-form checks. |
| 02-02 | SEL-02, FIND-04 | Review, clear, filter confirmation, row Trash, cancellation and status-preserving Undo. |
| 03-01 | FIND-01 through FIND-04, SEL-02 | Native filter controls and responsive layout with entry and return paths. |
| 03-02 | SEL-01, SEL-02 | Keyboard, dynamic count and JavaScript-disabled form parity. |
| 04-01 | All six | Installed-package browser regression and report validation on WordPress 7.0.9 and 7.1.5. |
| 04-02 | All six | Administration, archive performance, release tests, review and documentation. |

Quick test with `rtk proxy bash tests/compat/run.sh cell --wp 7.1.5 --php 8.3 --scenario administration-workflows --case list-navigation`. Verify navigation, single and bulk cases on both lines before completion. Check ownership and data preservation on rejected operations. A failure must be visible to the runner.
