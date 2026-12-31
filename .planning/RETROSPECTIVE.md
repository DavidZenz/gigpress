# Project retrospective

## v2.9.0 International Touring and Timezone Support

Four phases, 19 plans and 38 tasks covered local time entry, international tours, publication and subscribed calendars. The [audit](milestones/v2.9.0-MILESTONE-AUDIT.md) verified all 22 requirements.

### What worked

- One saved show timezone kept the editor, CSV, tour changes and publication consistent. Testing the two ends of each performance separately exposed errors that a single UTC offset would hide.
- Testing site-time schedules alongside named zones protected existing installations. The [upgrade comparisons](milestones/v2.9.0-phases/28-calendar-interoperability-and-release-qualification/28-ZIP-ACCEPTANCE.md#upgrade-and-tour) followed the same records through a rejected package and a successful retry.
- Comparing the two subscribed [calendar clients](milestones/v2.9.0-phases/28-calendar-interoperability-and-release-qualification/28-CLIENTS.md) with an independent expectation for each stage checked the event times a subscriber actually sees. Unchanged reads also checked for unnecessary revisions and duplicates.

### What to carry forward

- Keep manual offsets, midnight, unspecified times, folds, clock gaps and half-hour transitions in the test inventory. Recheck both the first and last day when paging through a mixed-zone archive.
- Retain the client versions and refresh method with the results. An explicit refresh cannot establish when a client will poll on its own.
- Count the tasks in the plans and compare them with the validation tables. The archive generator still reports zero tasks for these summaries. Verify every relocated evidence link and keep the raw reports byte-identical.
- Keep the two WordPress 7.0 core deprecations under PHP 8.6 visible. Recheck them when the runtime pins change.

## v2.8.0 Show Management and Tour Scheduling

Four phases, 16 plans and 32 tasks covered finding shows, reviewing edits, scheduling independent performances and moving dates. The [audit](milestones/v2.8.0-MILESTONE-AUDIT.md) confirmed all 22 requirements.

### What worked

- Keeping a list of selected show IDs separate from the current search let the tests distinguish checked shows from other matches across pages. The [installed tour](milestones/v2.8.0-phases/24-rescheduling-and-calendar-continuity/24-ZIP-ACCEPTANCE.md) verified the six untouched performances alongside the six that changed.
- Repeating the move after Undo and refreshing 16 isolated calendar profiles exposed changes in identity or revision that a single feed snapshot could miss.
- Carrying a pending CSV review, published listings and theme overrides through a failed upgrade and a retry tested the site an administrator would see after recovery.

### What to carry forward

- Check local dates against calendar output at both ends of the supported range, including the end of year 9999. Keep linked conflicts and later edits in the Undo fixtures.
- Retain the release baseline and run the complete workflow on the final versioned commit. A rehearsal uses temporary metadata and cannot establish the exact bytes for publication.
- Count tasks from the plan lists and verify all evidence paths after archiving. The archive generator reported zero tasks even though each of the 16 plans recorded two.

## v2.7.0 Public Show Listings and WordPress Integration

Four phases, 13 plans and 26 tasks covered multi-selection listings, the Listing Builder, a native block and visitor controls. The [audit](milestones/v2.7.0-MILESTONE-AUDIT.md) verified all 20 requirements.

### What worked

- Comparing the builder, block and shortcode with independently computed show IDs caught differences that counts alone could hide. The [installed checks](milestones/v2.7.0-phases/20-visitor-experience-and-accessibility/20-ZIP-ACCEPTANCE.md) covered 2,736 combinations across both WordPress lines.
- Opening a saved URL in a second signed-out browser after duplicating and reordering blocks tested which listing a visitor actually sees.
- Refreshing the same subscription twice after moving and cancelling a show checked that the client removed the old date and retained one cancelled event.

### What to carry forward

- Keep the installed-package tests on both supported WordPress lines. Run Linux browser fixtures before release qualification and retain the full upgrade and spreadsheet checks.
- Recheck earlier phase reports when shared files change. Verify archived paths, fingerprints and raw reports after moving them. The archive tool counted zero tasks here, while the 13 plans each recorded two.

## v2.6.0 Flexible Imports and Calendar Management

Four phases, 12 plans and 24 tasks covered native updates, custom imports, selective confirmation and calendar presets. The [audit](milestones/v2.6.0-MILESTONE-AUDIT.md) verified all 20 requirements.

### What worked

- Comparing the exact installed bytes and pending reviews caught more than checking WordPress version strings alone could establish.
- Keeping the 5,000-row import separate preserved an independent comparison of three CSV exports.
- Downloading an old link after editing and deleting its preset demonstrated what existing subscribers would receive.

### What slowed us down

Docker storage pressure interrupted an extraction. The integrated rehearsal also needed an OrbStack restart. Check available storage before long runs and retain per-job evidence for diagnosing interruptions. Refresh shared phase evidence after changing the matrix.

## v2.5.0 Calendar Subscriptions, Updates and Releases

Four phases, eleven plans and 22 tasks delivered filtered calendars, a subscription builder, GitHub updates and the release workflow. The [audit](milestones/v2.5.0-MILESTONE-AUDIT.md) recorded five passing end-to-end flows.

### What worked

- Comparing previews with anonymous downloads verified that displayed counts match public output.
- Checking the installed files and both sets of UIDs in disposable sites provided upgrade evidence for the actual candidate.
- One named inventory accounts for 101 historical jobs and 24 additional checks, including the spreadsheet round trip.

### Lessons

Run browser tests after parallel WordPress jobs. During development two login timeouts affected the 7.1.5 fixture. Keep client settings, core diagnostics and the precise tested revision in evidence. Compare generated archive counts with plan task lists before closeout.

## v1.0 Security Follow-up

Completed December 21, 2026. Three phases covered seven plans and 13 tasks. The plans recorded 80 minutes of execution time. That figure excludes later verification and release work.

### What worked

- Checking an imported artist by the returned ID established that the exact source characters reached the database and that the table displayed them as text.
- Comparing the same subscription before and after the history cap changed tested selection, ordering and stable identity together. The original upcoming feed provided an independent comparison.
- Comparing downloads from two installations verified the complete Calc round trip. Inspecting the workbooks also established how Calc interpreted formula-like text.

### What slowed us down

- Fetching a new page after CSV confirmation hid an obsolete count and filter list. Inspecting the confirmation response itself caught the problem.
- The active roadmap still included an older delivery. This confused milestone discovery. The archive tool also counted 10 tasks, while plan entries and execution records agreed on 13.

### Lessons for future work

1. Test the first response after a write as well as a fresh read. Keep the confirmation assertion in the HTTP suite.
2. Keep earlier phase lists in their own roadmap archives. Compare plans, summaries and requirement evidence before archiving, then check links and verification fingerprints in their final locations.
3. Record client versions and import settings alongside observations. The spreadsheet and calendar tests establish behavior for the tested workflows only.

## Cross-milestone trends

| Delivery | Phases | Plans | Verification approach |
| --- | --- | --- | --- |
| Compatibility and workflows | 01–05 | 23 | Upgrade fixtures, browser acceptance and publishing checks |
| Security Follow-up | 06–08 | 7 | Runtime matrix, real browser and spreadsheet exercises, and subscription checks across phases |
| Calendar subscriptions, updates and releases | 09–12 | 11 | Calendar parity, installed-file checks, a 125-job inventory and controlled publication |
| Flexible imports and calendar management | 13–16 | 12 | Four native upgrades, three matching CSV transfers, a 5,000-row import and anonymous calendar checks |
| Public listings and WordPress integration | 17–20 | 13 | Shared previews, installed blocks, independent filtered links, calendar refresh and 129 rehearsal jobs |
| Show management and tour scheduling | 21–24 | 16 | Exact selections, independent dates, Undo, upgrade recovery and repeated calendar refreshes |
| International touring and timezone support | 25–28 | 19 | Local-day and offset checks, both CSV widths, four installed upgrades and two subscribed calendar clients |

## v2.10.0 Show Drafts and Scheduled Announcements · December 30, 2026

A single tour made gaps between private preparation, scheduling and public output observable. Testing the superseded deadline with WP-Cron disabled showed that a quiet site could still announce all 30 dates on time. Keeping the original calendar stores through edits exposed identity changes a new subscription could hide.

The upgrade exercise carried reviews from two different plugin versions through a rejected ZIP and retry. Keep those owners and the original review choices in future upgrade fixtures. Check release reports against independent expected clocks and membership as well as against each other. Two sites can agree on the same error.

All 23 requirements passed. Future qualification should keep fresh origin responses distinct from external cache behavior and client polling. The [audit](milestones/v2.10.0-MILESTONE-AUDIT.md) links to the retained checks.

## v2.11.0 Ticket Availability and Sales Scheduling · December 31, 2026

A unique destination per performance caught wrong-show risks that tour counts alone would miss. Reusing the subscription state from announcement through sale close allowed the same test to check identity and content. Testing legacy and private records separately kept the previous upgrade comparisons intact.

The first rehearsal failed in a JSON parser. The original input was unavailable. The same pinned job passed in isolation and the complete three-worker run passed without changing the assertions. Future runner diagnostics should retain a sanitized failure sample. See the [audit](milestones/v2.11.0-MILESTONE-AUDIT.md).
