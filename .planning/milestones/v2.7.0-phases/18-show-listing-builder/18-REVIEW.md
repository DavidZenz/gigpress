---
phase: 18-show-listing-builder
reviewed: "2026-12-25"
depth: standard
files_reviewed: 24
files_reviewed_list:
  - README.md
  - admin/calendar-builder.php
  - admin/db.php
  - admin/listing-builder.php
  - admin/listing-presets.php
  - css/gigpress-admin.css
  - docs/releasing.md
  - gigpress.php
  - lib/calendar-selection.php
  - lib/listing-preview.php
  - lib/listing-selection.php
  - output/gigpress_shows.php
  - readme.txt
  - scripts/listing-builder.js
  - tests/compat/ADMIN-BROWSER.md
  - tests/compat/administration-listing.php
  - tests/compat/administration-settings.php
  - tests/compat/browser-bootstrap.php
  - tests/compat/hardening-uninstall.php
  - tests/compat/listing-builder.cjs
  - tests/compat/listing-preview.php
  - tests/compat/public-listings.php
  - tools/release/matrix.py
  - tools/release/test_release.py
status: clean
findings:
  critical: 0
  warning: 0
  info: 0
  total: 0
---

# Phase 18 implementation review

Reviewed the 24 changed project files from 575cdf4 through 9d7b62b against the [approved decisions](18-CONTEXT.md), [interface contract](18-UI-SPEC.md) and Phase 17 behavior. The review found no outstanding implementation defects.

## Selection and rendering

The public parser still receives scalar ID lists. The checkbox adapter accepts native arrays and leaves the calendar form's legacy empty-string behavior in its original caller. The shared source, grouping and sort functions retain public eligibility, deterministic ties and the single-artist case. The generator omits defaults and inactive display choices. A plain default configuration yields `[gigpress_shows]`.

For a grouped limit, the count query adds the smaller of the limit and each artist's eligible shows. With a small limit, each matching artist can contribute at least one row, so the first five matching artists suffice for a five-row sample. With a larger limit the first five ordered rows already satisfy it. The [independent package checks](18-ZIP-ACCEPTANCE.md) compared both paths to expected IDs computed from synthetic records.

## Authoring and storage

Changing options clears the old sample, manual field, copy action and review token before the next request. Aborting a request reduces work. A separate revision check prevents an older result or clipboard completion from changing the current state. Name searches only change visibility. The native form retains selected and unavailable options so the author can correct a selection.

Presets store names and normalized choices. The public renderer reads only the shortcode attributes. Reopening a preset rechecks the selection, and a changed native form requires a new review before saving. Site-specific key cleanup follows the existing opt-in policy. See the [control checks](18-SECURITY.md) and [browser review](18-UI-REVIEW.md).

## Integration

The [release matrix](../../../../tools/release/matrix.py) requires the listing assertions in the public, administration and uninstall workflows and runs the new browser exercise after both existing page tests. The 30 offline release tests passed, including rejection of missing builder evidence. The standalone runtime, browser and spreadsheet fixtures passed. The two readmes distinguish the development feature from the current published version.
