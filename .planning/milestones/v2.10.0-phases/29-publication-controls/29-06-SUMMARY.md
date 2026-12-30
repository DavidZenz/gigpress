---
phase: 29-publication-controls
plan: "06"
subsystem: publication
tags: [wordpress, shows, publication]
provides: ["Prove the installed workflows and document the change"]
key-files:
  modified: [admin/settings.php, README.md, tests/compat/ADMIN-BROWSER.md, tests/compat/browser-bootstrap.php, tests/compat/updates/browser.cjs, tests/compat/publication.cjs, tools/release/matrix.py, tools/release/test_release.py, admin/entry-publication.php, admin/handlers.php, gigpress.php, admin/bulk-apply.php, tests/compat/publication-entry.php, admin/artists.php, admin/venues.php, admin/shows.php, css/gigpress-admin.css, tests/compat/show-management.cjs, tests/compat/fixtures/public-clocks.php, admin/new.php, admin/tours.php, admin/schedule-screen.php, tests/compat/publication-output.php, docs/public-template-adoption.md, .planning/milestones/v2.10.0-phases/29-publication-controls/29-RESULTS.json, .planning/milestones/v2.10.0-phases/29-publication-controls/29-ZIP-ACCEPTANCE.md]
requirements-completed: [DRAFT-01, DRAFT-02, DRAFT-03, DRAFT-04, DRAFT-05, PUB-11, UPD-10]
completed: 2026-12-29
---

# Phase 29 plan 06 · Prove the installed workflows and document the change

The installed [browser workflow](../../../../tests/compat/publication.cjs) now exercises publication on both WordPress lines with and without scripts. Four [native upgrades](../../../../tests/compat/updates/browser.cjs) check that the new actions work on existing installations. The [release validator](../../../../tools/release/matrix.py) requires this evidence. Updated the [organizer guide](../../../../README.md#save-a-draft-and-publish-a-show), the access setting and [theme guidance](../../../../docs/public-template-adoption.md#keep-drafts-out-of-custom-templates).

Implementation commits — `6493a79`, `05f6e74`, `cb53170`, `22a71a0`, `8a3ea49`, `f8b80d0`.

## Verification

[Both builds](29-ZIP-ACCEPTANCE.md) matched byte for byte at `8a3ea49`. All 129 [jobs](29-RESULTS.json) and 45 release-tool tests passed. The supported WordPress lines retained the original calendar identities in single-site and network upgrades. The 23- and 24-field spreadsheet re-exports were identical to the inputs and contained zero formulas. The expanded [editor checks](29-UI-REVIEW.md) covered 180 layout combinations and 12 axe scans. WordPress 7.0 core produced the known PHP 8.6 deprecations. No GigPress diagnostic failed.

## Deviations from plan

Early browser runs identified a shared status marker and a fixture that assumed new rows were public. Follow-up tests caught a public time-preview error, stale linked directory data, a permission change during post creation, unauthorized cleanup of a public association and contributor directory loading. Directory helpers now default to public names even for custom themes. [The review](29-REVIEW.md) describes the fixes. Only the private snapshots used 2.10.0 metadata. No release was dispatched.

## Self-Check: PASSED
