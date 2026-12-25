---
phase: 20-visitor-experience-and-accessibility
plan: "03"
subsystem: publishing
tags: [wordpress, listings, accessibility, calendar]
provides: ["Accessible controls and calendar membership"]
key-files:
  modified: [css/gigpress.css, lib/listing-selection.php, lib/visitor-filters.php, output/gigpress_shows.php, templates/shows-list-empty.php, templates/shows-list-footer.php, templates/shows-artist-heading.php, templates/shows-tour-heading.php, tests/compat/visitor-filters.php, tests/compat/visitor-filters.cjs, tests/compat/public-layout.php, tests/compat/browser-bootstrap.php, tests/compat/run.sh]
requirements-completed: []
completed: 2026-12-25
---

# Phase 20 plan 03 · Accessible controls and calendar membership

Commits ea804fa and b8d8393 implement D-03 and D-04. The accessible filter form exposes full selected names, explicit actions and an empty result message. A wide artist column now retains space when the venue name is long. A bundled tour section is a label instead of an extra column heading. A zero-result combination keeps all eligible dates available so every choice can be changed in one submission.

The ten public cases on WordPress 7.1.5 and PHP 8.3 passed 326 assertions including 99 main layout and 18 template override checks. Chromium exercised a real author, a signed-out reader, a second reader opening the shared URL, keyboard navigation, history, Reset and eight widths between 320 and 1280 pixels. Repeated calendar requests returned the 24 expected events including two past shows and an ongoing show. Another download retained show 26’s UID after cancellation and rescheduling.

An independent ICAL.js 2.2.1 parser read the active, cancelled and empty calendars. The first axe-core scan left a tour header unresolved. After correcting that row, all 18 applicable checks passed with no incomplete results at three widths. The browser’s accessibility tree showed the expected date, city, venue and country headers and the tour as a label. The combined installed-ZIP exercise and final validation follow in plan 04.
