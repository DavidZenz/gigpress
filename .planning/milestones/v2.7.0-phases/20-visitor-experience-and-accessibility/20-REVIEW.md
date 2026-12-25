---
phase: 20-visitor-experience-and-accessibility
reviewed: "2026-12-25"
depth: standard
files_reviewed: 30
files_reviewed_list:
  - README.md
  - admin/listing-builder.php
  - blocks/shows/editor.js
  - css/gigpress-admin.css
  - css/gigpress.css
  - docs/public-template-adoption.md
  - docs/releasing.md
  - lib/listing-preview.php
  - lib/listing-selection.php
  - lib/public-input.php
  - lib/visitor-filters.php
  - output/gigpress_shows.php
  - scripts/listing-builder.js
  - templates/shows-artist-heading.php
  - templates/shows-list-empty.php
  - templates/shows-list-footer.php
  - templates/shows-tour-heading.php
  - tests/compat/PUBLIC-BROWSER.md
  - tests/compat/administration-listing.php
  - tests/compat/browser-bootstrap.php
  - tests/compat/listing-builder.cjs
  - tests/compat/listing-preview.php
  - tests/compat/public-layout.php
  - tests/compat/public-listings.php
  - tests/compat/run.sh
  - tests/compat/shows-block.cjs
  - tests/compat/visitor-filters.cjs
  - tests/compat/visitor-filters.php
  - tools/release/matrix.py
  - tools/release/test_release.py
status: clean
findings:
  critical: 0
  warning: 0
  info: 0
---

# Phase 20 implementation review

Reviewed the 30 changed implementation, test and documentation files between 7e8ab8b and 08ddb03. The review followed each setting from author input to public output, a shared URL and an anonymous calendar request. The [validation notes](20-VALIDATION.md) record the retests. No findings remain open.

## Selection and dates

The [visitor selection](../../../../lib/visitor-filters.php) builds options from the publisher’s entity, scope and fixed period predicates before applying a display limit. Each chosen ID has to be in its field’s options. The resulting predicates keep every unmodified publisher group. Invalid inputs return a recoverable form without rows, structured data or a subscription. A valid intersection can have zero rows.

An initial date query removed the remaining dates when the chosen names had no shows together. The [period query](../../../../lib/listing-selection.php) now groups by the publisher’s dates and conditionally counts the visitors’ matches. The browser could choose a new artist, tour, venue and date in one submission from a zero-count month. A fixed publisher month still constrains a visitor’s year choice.

## Independent links

The [block editor](../../../../blocks/shows/editor.js) saves a key when the first filter is enabled. Its duplicate acquires its own key. The [builder](../../../../admin/listing-builder.php) suggests an editable key and explains reuse. For verbatim copies of the same shortcode, the public renderer appends a suffix in rendering order. Assign distinct IDs when those copies must retain their identities through a reorder.

A test with repeated page arguments showed that rebuilding from PHP’s parsed parameters alone renamed a dotted field and silently cleared a sibling’s invalid duplicate. Commit 08ddb03 preserves the original pairs on Apply and Reset while excluding action credentials and the current listing’s controls. The [regression test](../../../../tests/compat/visitor-filters.cjs) checks both directions, including nested fields and literal entity text. Existing date menus still use their original parameters.

## Public templates and subscription

The [public renderer](../../../../output/gigpress_shows.php) reuses the publisher’s template lookup. Opted-in bundled headings suppress partial calendar links. The empty and populated templates use the same normalized fields and calendar history note. The [template checks](../../../../tests/compat/public-layout.php) cover partial and full overrides. Screen reader semantics for a bundled tour label were corrected after inspecting the accessibility tree. See the [interface review](20-UI-REVIEW.md).

## Release coverage

The [matrix](../../../../tools/release/matrix.py) requires separate installed block and visitor jobs on both WordPress lines. The two jobs for each feature must identify the runtime and both asset digests. The [negative tests](../../../../tools/release/test_release.py) reject missing or changed visitor evidence, a failed browser and a partial diagnostic run. A second pair of builds agreed with both rehearsal builds. Each of the 124 installed files matched its source and manifest. The [installed checks](20-ZIP-ACCEPTANCE.md) also compare unfiltered and opted-in renderings with independently calculated results.
