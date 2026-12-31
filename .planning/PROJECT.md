# GigPress

## What This Is

GigPress helps WordPress site owners manage artists, venues, tours and shows. Organizers can schedule independent performances across timezones, review bulk changes, move dates and transfer schedules by CSV. Shortcodes, the Shows block and bundled templates publish each performance at its advertised local time. Visitors can filter a schedule, share a view and subscribe to the selected artists, tours and venues.

## Core Value

Site owners can manage show information and reliably publish it on their WordPress sites.

## Current State

[GigPress 2.10.0](https://github.com/DavidZenz/gigpress/releases/tag/2.10.0) shipped at `7e1cf94` on December 30, 2026. All 131 checks passed in the [approved run](https://github.com/DavidZenz/gigpress/actions/runs/52808849649). The public ZIP and manifest matched the reviewed files. A publisher can already announce shows together. An active upcoming show with a ticket URL currently offers that link as soon as the show is public.

## Current Milestone: v2.11.0 Ticket Availability and Sales Scheduling

Let a publisher announce a tour on Monday, open a presale on Wednesday and release general admission links on Friday without changing performance times. Ticket providers handle purchases and inventory.

- **33 · Ticket Availability Foundations** — Give an individual show an optional sales window. Preserve existing behavior when no window is set.
- **34 · Presales and Tour-wide Management** — Prepare distinct destinations, preview the selected dates and review or undo batch changes.
- **35 · Public Ticket Experience** — Show accessible availability information and keep unreleased details out of public responses and exports.
- **36 · Ticket Integrity and Release Qualification** — Verify the installed tour, upgrade continuity and candidate on both WordPress lines.

<details>
<summary>Previous milestones</summary>

The [v2.10.0 milestone](milestones/v2.10.0-ROADMAP.md) is verified and archived. The [audit](milestones/v2.10.0-MILESTONE-AUDIT.md) confirmed 23 requirements across 24 plans and 48 tasks. Organizers can prepare, import and preview private shows. Publishers can release checked dates together or schedule a common announcement while keeping the local time of each performance.

The [installed rehearsal](milestones/v2.10.0-phases/32-publication-integrity-and-release-qualification/32-ZIP-ACCEPTANCE.md) passed 131 jobs and four upgrades from 2.9.0. All 30 shows appeared together at the revised deadline. The [calendar checks](milestones/v2.10.0-phases/32-publication-integrity-and-release-qualification/32-CLIENTS.md) covered 464 explicit refreshes. The [release workflow](../docs/releasing.md) validates a new build for separate approval.

[GigPress 2.9.0](https://github.com/DavidZenz/gigpress/releases/tag/2.9.0) was the published baseline at closeout. Its [approved release run](https://github.com/DavidZenz/gigpress/actions/runs/52286577011) passed all 129 jobs at `e43f603`.

The [v2.9.0 milestone](milestones/v2.9.0-ROADMAP.md) is verified and archived. The [audit](milestones/v2.9.0-MILESTONE-AUDIT.md) confirmed 22 requirements across 19 plans and 38 tasks. Organizers can give venues a default timezone, save a performance in a different zone or continue using WordPress site time. Existing schedules retain their original behavior. The same choice follows a show through tour edits, Undo, CSV, public listings and calendar updates.

The [installed rehearsal](milestones/v2.9.0-phases/28-calendar-interoperability-and-release-qualification/28-ZIP-ACCEPTANCE.md) passed 129 jobs and four upgrades from 2.8.0. [khal and Thunderbird](milestones/v2.9.0-phases/28-calendar-interoperability-and-release-qualification/28-CLIENTS.md) agreed on 176 refreshes across two subscriber timezones. The [release workflow](../docs/releasing.md) validates a fresh build of the versioned commit for separate approval.

[GigPress 2.8.0](https://github.com/DavidZenz/gigpress/releases/tag/2.8.0) was the published baseline at closeout. Its [release run](https://github.com/DavidZenz/gigpress/actions/runs/52011791284) passed all 129 jobs at `0046ae9`. Both public downloads matched the reviewed artifacts.

[v2.8.0 Show Management and Tour Scheduling](milestones/v2.8.0-ROADMAP.md) is verified and archived. The [audit](milestones/v2.8.0-MILESTONE-AUDIT.md) passed all 22 requirements across Phases 21–24 with no waivers. Administrators can search for shows, select specific performances across pages, review and undo bulk changes, schedule independent dates and move shows without replacing calendar events.

The [installed exercise](milestones/v2.8.0-phases/24-rescheduling-and-calendar-continuity/24-ZIP-ACCEPTANCE.md) moved three of twelve performances, cancelled one other and marked two sold out. Six controls and every unrelated row stayed unchanged. The [rehearsal](milestones/v2.8.0-phases/24-rescheduling-and-calendar-continuity/24-RESULTS.json) passed all 129 jobs, including four upgrades from 2.7.1. The release followed on December 27, 2026.

[GigPress 2.7.1](https://github.com/DavidZenz/gigpress/releases/tag/2.7.1) was the published upgrade baseline at closeout. The [release workflow](https://github.com/DavidZenz/gigpress/actions/runs/51926487822) passed all 129 jobs at `da34881`, and the public ZIP and manifest matched the reviewed files. Undo now preserves each show's status. Older Trash operations lack the history needed to recover an unknown status.

The [v2.7.0 audit](milestones/v2.7.0-MILESTONE-AUDIT.md) verified all 20 requirements across Phases 17–20 on December 25, 2026. Multi-selection listings, the Listing Builder and the native GigPress Shows block share the public renderer. Visitor controls are optional. The [129-job rehearsal](milestones/v2.7.0-phases/20-visitor-experience-and-accessibility/20-RESULTS.json) and [installed checks](milestones/v2.7.0-phases/20-visitor-experience-and-accessibility/20-ZIP-ACCEPTANCE.md) covered publishing, calendar refresh and upgrade continuity from 2.6.0. The [release workflow](../docs/releasing.md) requires validation and approval of the versioned commit.

[GigPress 2.7.0](https://github.com/DavidZenz/gigpress/releases/tag/2.7.0) shipped at `aba6604` after the [approved run](https://github.com/DavidZenz/gigpress/actions/runs/51848340993) passed all 129 jobs.

The [v2.6.0 audit](milestones/v2.6.0-MILESTONE-AUDIT.md) passed all 20 requirements. The [approved run](https://github.com/DavidZenz/gigpress/actions/runs/51574359016) published [GigPress 2.6.0](https://github.com/DavidZenz/gigpress/releases/tag/2.6.0) on December 24, 2026 at `b23efc7`. All 125 checks passed, including upgrades from 2.5.0. The public ZIP and manifest matched the reviewed files.

- [v2.6.0](milestones/v2.6.0-ROADMAP.md) delivered flexible CSV imports, reusable mappings, selective review, calendar presets and native upgrade verification in Phases 13–16.

The [v2.5.0 milestone](milestones/v2.5.0-MILESTONE-AUDIT.md) closed on December 22, 2026. All 19 requirements passed. On December 23 the [approved run](https://github.com/DavidZenz/gigpress/actions/runs/51136376935) published [GigPress 2.5.0](https://github.com/DavidZenz/gigpress/releases/tag/2.5.0) at `3d6fb67`. Both downloads matched the candidate that passed 125 checks. This is the first published version with the WordPress updater.

- [v2.5.0](milestones/v2.5.0-ROADMAP.md) covered filtered calendars, management, updates and releases in Phases 09–12.
- [v1.0 Security Follow-up](milestones/v1.0-MILESTONE-AUDIT.md) closed with five verified requirements. GigPress 2.4.5 included the [CSV confirmation fix](../docs/audits/2.4.5-validation.json).
- [Compatibility and workflows](milestones/archived-20261013-ROADMAP.md) established the supported runtimes and preservation tests.

</details>

## Requirements

### Validated

- ✓ **TOUR-03, PUB-15, FEED-15, UPD-13 and REL-15** — Both installed tours, all four upgrades and the 131-job rehearsal passed. See [Phase 36 verification](phases/36-ticket-integrity-and-release-qualification/36-VERIFICATION.md).
- ✓ **VISIT-04, VISIT-05, PUB-13, PUB-14, FEED-14 and CSV-17** — Visitors see eligible ticket actions and sale times. Feeds and downloads reflect availability and transfers explain omitted contacts. See [Phase 35 verification](phases/35-public-ticket-experience/35-VERIFICATION.md).

- ✓ **SALE-05, SALE-06 and BULK-09 through BULK-12** — Publishers can preview separate presale and general-sale destinations privately, review changes across a tour, retry failed dates and undo eligible changes. See [Phase 34 verification](phases/34-presales-and-tour-wide-management/34-VERIFICATION.md).

- ✓ **SALE-01 through SALE-04, ZONE-07 and UPD-12** — A single show can store an independent sale window, keep ticket contacts private until eligible, and retain fixed sale times through moves and announcement changes. The [Phase 33 verification](phases/33-ticket-availability-foundations/33-VERIFICATION.md) covers fresh installations, interrupted upgrades, legacy behavior, copies and access checks.

- ✓ Manage shows, artists, venues, and tours through WordPress administration — established product capability
- ✓ Publish show listings and show details in WordPress content — established product capability
- ✓ Provide RSS and iCalendar feeds and CSV import/export — established product capability
- ✓ Support WordPress 7.0 and the 7.1 release line with a stated minimum — Phase 1
- ✓ Support PHP 8.3 and later with a stated minimum; PHP 8.2 remains diagnostic-only — Phase 1
- ✓ **SEC-01**: CSV-imported artist names containing markup render as inert text in the Artists administration table while their stored values remain unchanged and the import/admin paths retain their required capability and nonce checks — Phase 6
- ✓ **SEC-02**: CSV import rejects invalid values in optional Artist URL, Venue URL, Ticket URL, and External URL columns before persistence, reports the affected column, and preserves accepted absolute HTTP(S) values unchanged — Phase 6
- ✓ Reproduce and trace the reported admin-menu warning with a controlled fixture, fix GigPress's equivalent menu-order conflict, and leave the unavailable live callback unclaimed — Phase 1
- ✓ Preserve records, IDs, relationships, settings, and linked content through recognized database upgrades, interruption/retry, and repeat loads — Phase 2, reconstructed fixtures
- ✓ Preserve post-upgrade show create/edit/copy/trash/restore, dependency-safe entity deletion, and ownership-safe tour undo — Phase 2
- ✓ Clear show date/time entry and recoverable validation, retained show-list filtering and selected-only confirmation, and grouped settings preserving stored values — Phase 3, automated evidence plus eight user-reported UAT passes
- ✓ Changed Phase 3 controls support associated labels, keyboard operation and readable feedback — Phase 3 human acceptance
- ✓ Preserve public shortcodes, widgets, related-post displays, RSS/iCalendar output, and theme overrides over populated migrated fixtures — Phase 4, source-bound matrix and accepted UAT
- ✓ Publish readable bundled listings at 320 CSS pixels, with keyboard-usable links without JavaScript and preserved calendar date meanings — Phase 4, accepted browser and Apple Calendar checks
- ✓ Preserve CSV import/export columns, filters, related-post associations, row handling, and migrated-data round trips — Phase 5
- ✓ Provide clear import/export tasks, live export counts, actionable row outcomes, and recoverable tour conversion — Phase 5, accepted browser checks
- ✓ **CAL-01**: Site owners can publish a separate site-wide iCalendar feed and subscription link containing historical and future non-deleted shows while the existing upcoming feed remains unchanged — Phase 7
- ✓ **CAL-02** — The all-dates feed defaults to full history. Its independent cap retains the latest N past shows and every ongoing and future show — Phase 8.
- ✓ **CAL-03** — Stable event IDs survive edits. Sold-out shows stay visible, cancelled shows carry cancellation status, and deleted shows leave the feed. [Apple Calendar 16.0 passed the subscription test](milestones/v1.0-phases/08-archive-selection-and-calendar-semantics/08-UAT.md) — Phase 8.
- ✓ **ICAL-01, ICAL-03, ICAL-04, ICAL-05, ICAL-06** — Publish filtered all-dates calendars and shortcode links with matching history and shared event IDs. [Phase 09 passed all five criteria](milestones/v2.5.0-phases/09-filtered-all-dates-subscriptions/09-VERIFICATION.md).
- ✓ **FEED-01 through FEED-04** — Preview event counts and copy subscription URLs or all-dates shortcodes without saving settings. [Phase 10 passed all four criteria](milestones/v2.5.0-phases/10-calendar-subscription-management/10-VERIFICATION.md).
- ✓ **UPD-01 through UPD-05** — Discover compatible stable releases, verify the ZIP before replacement and preserve manual upgrades and site data. [Phase 11 passed all four criteria](milestones/v2.5.0-phases/11-github-updates-in-wordpress/11-VERIFICATION.md).
- ✓ **REL-01 through REL-05** — Validate a specific commit, build the ZIP twice, verify upgrades and require approval before publishing the reviewed assets. [Phase 12 passed all five criteria](milestones/v2.5.0-phases/12-release-automation-and-compatibility-testing/12-VERIFICATION.md).
- ✓ **REL-06 through REL-09 and UPD-06** — Prepare later releases with one pinned baseline, verify the approved assets and exercise native upgrades from published 2.5.0. [Phase 13 passed all five criteria](milestones/v2.6.0-phases/13-release-workflow-improvements/13-VERIFICATION.md).
- ✓ **CSV-03 through CSV-07** — Import a third-party schedule with custom column mappings and explicit date interpretation while preserving native CSV. [Phase 14 passed all five criteria](milestones/v2.6.0-phases/14-flexible-csv-imports/14-VERIFICATION.md).
- ✓ **CSV-08 through CSV-12** — Save personal mapping profiles, compare conflicts, select eligible shows and download correction reports. [Phase 15 passed all five criteria](milestones/v2.6.0-phases/15-import-profiles-and-conflict-management/15-VERIFICATION.md).
- ✓ **ICAL-07, ICAL-08 and FEED-05 through FEED-07** — Combine artists, tours and venues, save private presets and share matching calendar links and shortcodes. [Phase 16 passed all five criteria](milestones/v2.6.0-phases/16-advanced-calendar-subscriptions/16-VERIFICATION.md).
- ✓ **PUB-03 through PUB-06, UPD-07 and REL-10** — Combine filters in listings and menus, preserve publishing behavior and saved preferences, and run browser checks on Linux during development. [Phase 17 passed all five criteria](milestones/v2.7.0-phases/17-multi-selection-show-listings/17-VERIFICATION.md).
- ✓ **BUILD-01 through BUILD-05** — Select shows by name, preview the public order, copy a standalone shortcode and keep private presets. [Phase 18 passed all five criteria](milestones/v2.7.0-phases/18-show-listing-builder/18-VERIFICATION.md).
- ✓ **BLOCK-01 through BLOCK-04** — Insert and configure GigPress Shows in the WordPress editor. Preview and publish a live schedule alongside classic shortcodes. [Phase 19 passed all five criteria](milestones/v2.7.0-phases/19-native-wordpress-block/19-VERIFICATION.md).
- ✓ **VISIT-01 through VISIT-03, FEED-08 and REL-11** — Publish optional visitor filters, share or reset a single schedule, use the listing by keyboard on narrow screens and subscribe to the chosen artists, tours and venues. [Phase 20 passed all five criteria](milestones/v2.7.0-phases/20-visitor-experience-and-accessibility/20-VERIFICATION.md).
- ✓ [2.7.1 Undo](../admin/handlers.php) — Restore active, cancelled and sold-out shows from the same Trash operation and leave unverified statuses alone. [Installed checks](../tests/compat/visitor-filters.cjs) compare edit forms, public labels and calendar revisions.
- ✓ **FIND-01 through FIND-04, SEL-01 and SEL-02** — Find shows by name, number, overlapping dates, status and groups. Review the exact checked shows across pages. Keep individual actions, reviewed Trash and status-aware Undo available with or without scripts. [Phase 21 passed all five criteria](milestones/v2.8.0-phases/21-advanced-show-management/21-VERIFICATION.md).
- ✓ **BULK-01 through BULK-05** — Review status, tour, venue and ticket changes for each checked show. Protect later edits, retry failed rows and restore verified changes from private history. [Phase 22 passed all five criteria](milestones/v2.8.0-phases/22-bulk-editing/22-VERIFICATION.md).
- ✓ **DATE-01 through DATE-05** — Create up to 100 independent shows from a finite schedule. Review each performance, correct local times, skip conflicts and retry failed dates from private results. [Phase 23 passed all five criteria](milestones/v2.8.0-phases/23-multiple-date-scheduling/23-VERIFICATION.md).
- ✓ **MOVE-01, MOVE-02, PUB-07, FEED-09, UPD-08 and REL-12** — Move exact selections by local calendar days, skip linked conflicts and undo verified changes. Preserve original listings, subscription identities and upgrades. [Phase 24 passed all five criteria](milestones/v2.8.0-phases/24-rescheduling-and-calendar-continuity/24-VERIFICATION.md).
- ✓ **ZONE-01 through ZONE-06** — Save venue defaults and show timezones, preview the local clock and its instant, reject ambiguous proposals and preserve existing site-time schedules. [Phase 25 passed all five criteria](milestones/v2.9.0-phases/25-timezone-foundations/25-VERIFICATION.md).
- ✓ **DATE-06, BULK-06, MOVE-03, BULK-07, CSV-13 and CSV-14** — Review mixed-zone performances, retain local dates and clocks through changes, restore only verified originals and transfer optional timezones alongside the classic CSV. [Phase 26 passed all five criteria](milestones/v2.9.0-phases/26-international-tour-management/26-VERIFICATION.md).
- ✓ **PUB-08, PUB-09, FEED-10, FEED-11, FEED-12 and PUB-10** — Show advertised local times, select each performance through its final day and publish consistent event dates, instants and cancellations on existing URLs. [Phase 27 passed all five criteria](milestones/v2.9.0-phases/27-public-listings-and-calendar-accuracy/27-VERIFICATION.md).
- ✓ **TOUR-01, ICAL-02, UPD-09 and REL-13** — Follow twelve performances through an installed upgrade and transfer, verify the displayed event changes in two subscribed clients and retain the complete rehearsal evidence. [Phase 28 passed all four criteria](milestones/v2.9.0-phases/28-calendar-interoperability-and-release-qualification/28-VERIFICATION.md).
- ✓ **DRAFT-01 through DRAFT-05, PUB-11 and UPD-10** — Save shared drafts, publish individual shows, enforce capabilities, preserve article independence and Undo, exclude private shows from public output and keep existing records intact. [Phase 29 passed all five criteria](milestones/v2.10.0-phases/29-publication-controls/29-VERIFICATION.md).
- ✓ **FIND-05, DRAFT-06, DRAFT-07, BULK-08, CSV-15 and CSV-16** — Filter and copy shows, privately preview selected drafts, publish the reviewed dates once and transfer public schedules without including drafts. [Phase 30 passed all five criteria](milestones/v2.10.0-phases/30-draft-management-and-previews/30-VERIFICATION.md).
- ✓ **ANN-01 through ANN-05** — Review exact dates, resolve ambiguous local times, announce the group on fresh requests and safely postpone or cancel it. [Phase 31 passed all four criteria](milestones/v2.10.0-phases/31-scheduled-announcements/31-VERIFICATION.md).
- ✓ **TOUR-02, PUB-12, FEED-13, UPD-11 and REL-14** — Prepare and release a private tour on both installed WordPress lines. Check calendar refreshes, preserve pending reviews across upgrades and reproduce the installation ZIP. [Phase 32 passed all five criteria](milestones/v2.10.0-phases/32-publication-integrity-and-release-qualification/32-VERIFICATION.md).

### Active

All [23 requirements](REQUIREMENTS.md) are verified. Review the [Phase 36 handoff](phases/36-ticket-integrity-and-release-qualification/36-HANDOFF.md) and audit the milestone before release.

### Out of Scope

- Treating PHP 8.2 as a supported target — the user selected PHP 8.3+ as the minimum.
- Replacing GigPress's show-management purpose or removing its established data and publishing workflows — compatibility work should preserve them.
- Rebuilding public templates in a way that breaks existing theme overrides — current template customization is an established extension point.

## Context

- This is a brownfield WordPress plugin implemented in procedural PHP. The map in `.planning/codebase/` predates the new scheduling workflows. The [milestone audit](milestones/v2.9.0-MILESTONE-AUDIT.md) traces the timezone implementation at `b680234`.
- The existing plugin manages shows, artists, venues, and tours; supports public listings and feeds; and provides CSV import/export.
- The user reported this warning on WordPress 7.1.2 with PHP 8.2: `Warning: Undefined array key "separator-gigpress" in wp-admin/includes/menu.php on line 339`. A controlled fixture now reproduces the exact core warning and identifies its fixture callback; the unavailable live site's callback remains unproven. PHP 8.2 is not part of the support target.
- UX opportunities were identified by reading the existing source. The preferred and conflict-order admin menus were visually checked in disposable WordPress 7.1.2/PHP 8.3 cells; no live-site UI audit was performed.
- A repository-owned OrbStack/Compose compatibility harness now covers supported PHP syntax, WordPress activation, menu ordering, data-preserving lifecycle transitions, and existing admin/public/feed/CSV workflows.
- Phase 2 verifies populated reconstructed database versions 1.0–1.6 and post-upgrade CRUD across the supported matrix. No live backup was tested; public/CSV workflow cells use fresh databases, with migrated-fixture publishing and CSV integration assigned to Phases 4 and 5.

- Phase 3 has 6384 passing administration assertions across six pinned supported cells, 54 authenticated HTTP checks and 39 PHP syntax checks. Eight user-reported passing UAT checkpoints close manual acceptance; the earlier browser record retains its actual observation limits.
- All three [CSV and conversion review follow-ups](CSV-REVIEW-FOLLOWUPS.md) are closed. The [ledger](WINDOWS.md) records 12 fixed entries with no open items or waivers.
- Phase 4 is complete: all 22 UAT checks pass, and canonical verification is passed. The final-source public matrix covers six WordPress/PHP cells, nine cases each and 852 assertions; browser, keyboard and Apple Calendar acceptance remain separate recorded evidence. The user accepted the static privacy assessment on 2026-10-11. The UI review's 17/24 advisory findings remain documented in `04-UI-REVIEW.md`.
- The Phase 5 CSV matrix covered 54 records across six runtime combinations. The [December follow-up](milestones/archived-20261013-phases/05-csv-import-export/05-CSV-ACCEPTANCE.md) completed D-01 with JavaScript disabled and verified a Calc text-import round trip on two sites.
- Phase 01 review findings CR-01 (artist-name output escaping) and WR-01 (optional CSV URL validation) were fixed in commit `47285be`. The review disposition records both as fixed, with a hostile artist-name rendering regression and URL rejection/value-preservation checks in `tests/compat/csv-import.php`; Phase 6 revalidated these checks.
- Phases 7 and 8 added a separate all-dates subscription with an optional history cap and 100-row keyset pagination. The existing upcoming feed continues to use the shared RSS/iCalendar limit.

## Constraints

- **Compatibility**: WordPress 7.0+ and PHP 8.3+ are the minimum support targets — explicitly selected by the user.
- **Compatibility policy**: Keep the minimums clear and track currently supported upstream releases — the user requested up-to-date compatibility.
- **Data integrity**: Existing show and related records must remain usable through the upgrade — the plugin already manages site content and user data.
- **Extension compatibility**: Preserve theme template overrides and existing public display customization where practical — these are established plugin behaviors.
- **Timezones** — Keep existing site-time schedules and venue choices intact unless an organizer explicitly changes them.

## Key Decisions

| Decision | Rationale | Outcome |
|----------|-----------|---------|
| Verify 22 sale observations within each installed publication run. | A saved link can become ineligible after an edit or a clock change. | Phase 36 verified responses, event revisions and contact removal against one candidate. |
| Use the sale timezone and offer a visitor-local clock. Recheck the server at the next transition. | Local conversion must never release a future link. | Phase 35 verified keyboard, script-free, live and failed-refresh behavior. |
| Count restricted contacts by affected show in both CSV previews. | Neither layout preserves a sale restriction. | Phase 35 verified two native imports and one saved mapping. |
| End a presale at general opening by default and allow an earlier end. | Organizers can schedule a gap without overlapping destinations. | Phase 34 verified automatic transitions, gaps and private previews. |
| Support simultaneous openings and the same local time per date. Preserve individual links by default. | Tour dates can span time zones and providers. | Phase 34 verified row comparisons, failure-only retry and Undo on unchanged dates. |
| Keep optional sale instants separate from publication and performance time. | Organizers can announce before selling and move dates without shifting ticket access. | Phase 33 verified inclusive opening, exclusive closing, local time review and fixed instants. |
| Withhold timed contacts from legacy transfers and omit them by default on copies. | Dropping a restriction can expose an immediate purchase link. | Phase 33 verified both CSV layouts and both copy choices. |
| Escape imported artist names at the output sink and validate optional CSV URLs before persistence. | Imported text must remain inert in admin HTML, and malformed or unsupported destinations must not be stored as URLs. | Implemented in commit `47285be`; exact storage, inert rendering, URL validation, and blank-value behavior revalidated in Phase 6. |
| Add a separate all-dates iCalendar feed without changing existing upcoming subscriptions; default to unlimited past history with an independent optional cap that retains all ongoing and future shows. | A label site needs one subscription URL for both historical and future shows, including archives larger than the shared 100-show limit. | Phase 7 completed the separate route, admin URL/title, discovery metadata, and owner-placed shortcode. Phase 8 verified the history cap, bounded retrieval, stable event identity and cancellation status. |
| Set the minimum PHP version to 8.3. | User selected PHP 8.3+ as the support baseline. | Implemented and verified in Phase 1; PHP 8.2 remains diagnostic-only. |
| Set the minimum WordPress version to 7.0. | User selected WordPress 7.0+ and 7.1+. | Implemented and verified in Phase 1 on WordPress 7.0.6 and 7.1.2. |
| Treat the WordPress 7.1.2 / PHP 8.2 warning as an investigation clue, not a PHP 8.2 support commitment. | User clarified that PHP 8.2 is not a target. | Exact warning reproduced in a controlled fixture; the live callback identity is unproven. |
| Include improvement work in all five identified UX areas, behind compatibility. | User selected priorities 1–5. | Sequenced after compatibility; data preservation is Phase 2, administration Phase 3, publishing Phase 4, and CSV Phase 5. |
| Verify and journal each upgrade step, then write and read back the final completion marker. | Interrupted upgrades must resume without duplicating records or changing saved settings intent. | Verified across recognized source versions in Phase 2. |
| Block unsafe metadata and gate all admin mutations on database readiness. | An unproven upgrade state must not accept writes or CSV upload side effects. | Verified bootstrap and handler guards in Phase 2. |
| Count active and trashed dependencies before entity deletion and track tour undo ownership per show. | Deletion and undo must preserve relationships and intervening reassignment. | Verified against upgraded fixtures in Phase 2. |
| Resolve upstream runtime targets and pin one WordPress patch per line for each matrix run. | Compatibility evidence must test consistent versions across PHP branches. | Six supported runtime cells pass in Phase 2; exact versions and image IDs are recorded. |
| Keep raw received correction values separate from normalized writes and reuse completed related-record IDs on retry. | Failed saves must remain correctable without duplicate related records. | Implemented and accepted in Phase 3. |
| Bind trash confirmation to the owner and exact selected IDs, then report verified per-ID outcomes. | Filtering must not expand selection; Cancel must change nothing. | Implemented and accepted in Phase 3. |
| Keep six settings groups immediately visible and preserve protected, unknown, nested and falsey stored values. | Clear settings navigation must retain existing site configuration and semantics. | Implemented and accepted in Phase 3. |
| Apply responsive styling automatically only to the complete bundled template set. | Existing theme owners retain layout control and may explicitly adopt bundled styling. | Implemented and accepted in Phase 4 with complete/mixed override checks. |
| Keep compatible HTML fragments while preparing separate plain values for JSON-LD, RSS and iCalendar. | Each output format needs its own encoding boundary while existing template variables remain usable. | Implemented and verified in Phase 4. |
| Require browser and calendar-client acceptance against the verified final source. | Automated parser checks cannot establish visual readability or actual client behavior. | Explicitly accepted and completed in Phase 4. |
| Accept the static privacy assessment for the public publishing paths. | Inspection finds no new server-side outbound HTTP request or provider; existing Calendar and Maps URLs remain visitor-followed links. | User replied `pass` to Phase 4 UAT test 22 on 2026-10-11; no network-level test claimed. |
| Preserve exact CSV values, including formula-like and leading-plus values, and provide Excel text-import guidance. | Silent value rewriting would break GigPress round trips; spreadsheet-client safety must not be overstated. | D-17 and D-01 passed. LibreOfficeDev Calc preserved all fields when imported as text. Excel and direct opening were outside this test. |
| Keep exported Status `0` unchanged and call out its need for manual attention. | Import/export must preserve source values while making exceptional records understandable. | Implemented and verified in Phase 5. |
| Use one normalized selection for export counts and downloaded rows. | The visible count must describe the exact file a site owner receives. | Implemented and accepted in Phase 5. |
| Require a read-only, owner-bound preview and explicit confirmation for tour conversion. | Destructive conversion needs clear intent, duplicate-safe retry, and preservation of intervening relationship changes. | Implemented and verified with recovery and conflict checks in Phase 5. |
| Process import confirmation before querying export counts and choices. | A confirmed row may introduce an artist or tour and change the export count. | A regression test checks all three on the same response. |
| Derive the all-dates URL and default title at read time. | A domain or site title change must flow through without a settings migration. | Phase 7 verified the selectable URL, optional title override, clipboard fallback and discovery behavior. |
| Keep event identity and cancellation handling specific to the all-dates renderer. | Existing upcoming subscribers rely on their current event format. | Phase 8 verified both routes and measured bounded queries without adding an index. |
| Offer combined calendar filters on a separate public feed. | Existing site-wide links ignore older selector parameters. | Phase 09 verified all seven selections, matching history, shared UIDs and automatic names. |
| Keep previews separate from settings saves. | Administrators can share a calendar without changing its saved title or limits. | Phase 10 verified generated URLs, counts and all-dates shortcodes against public feeds. |
| Use the WordPress updater with matching GitHub ZIP and manifest uploads. | Administrators retain the standard interface, update preferences and manual fallback. | Phase 11 verified installation and recovery with controlled releases. Phase 12 verified the release contract. |
| Require manual approval for the tested artifacts and enable immutable releases. | The maintainer can inspect both files, notes and results before publication. | Phase 12 confirmed the repository settings and rehearsed approval, publication and recovery locally. |
| Pin published assets separately from a deliberately versioned candidate. | Maintainers can rehearse upgrades without changing the shipped version or approving a simulation. | Phase 13 verified the manual bridge, native update, recovery and both download paths. |
| Let importers choose either the original template or a custom mapping with explicit dates. | Users can verify the interpretation before confirming and correct a mapping within the same private review. | Phase 14 verified all three separators, date confirmation, related posts and identical 23-column exports on three sites. |
| Keep named mapping preferences separate from temporary reviews and private reports. | Importers can reuse a layout, check changed columns and retry only the rows they choose. | Phase 15 verified the 5,000-row limit, report expiry, corrected retry and native compatibility. |
| Store normalized selections in public links and shortcodes. Keep saved presets private to each administrator and site. | Subscribers keep their chosen filters when a preset changes or disappears. | Phase 16 verified matching anonymous downloads, stable event IDs and unchanged shared links. |
| Share one selection and date rule between listings and menus. | Visitors should see matching counts, and a bad selection must never expose unrelated shows. | Phase 17 verified exact IDs, per-artist and flat limits, ongoing dates and explicit resets. |
| Link the full multi-selection to an all-dates calendar. | A period or display limit may hide artists and dates from the visible sample. | Phase 17 verified the complete calendar link, single-ID feeds and custom footer behavior. |
| Put Listing Builder beside Shows and share the public ordering rules. | Editors need to see what the page will display without managing site settings. | Phase 18 verified search, selection, grouped and total limits, preview recovery and copying with or without JavaScript. |
| Keep presets private to each user and site. Publish the selected settings in the shortcode. | A saved configuration can change without altering a published page. | Phase 18 verified anonymous output after preset changes and deletion, isolation from other preferences and scoped uninstall. |
| Allow name lookup and preview for editors of the specific post or page. | An author can publish a schedule even when another person manages shows. | Phase 19 verified post permissions, bounded lookups, live previews and separate access to private presets. |
| Save the block’s choices and render live data with the shortcode renderer. | Existing templates and calendar links should work on pages with several listings. | Phase 19 verified independent date menus, owner templates, cancellation and rescheduling without editing the post. |
| Enable visitor controls per listing and save a stable filter ID. | A reader must be able to share or reset one view on a page with several schedules. | Phase 20 verified duplication, reordering, history and independent reset for a mixed block and shortcode page. |
| Use native controls and keep recovery and calendar actions readable. | A narrow screen or disabled scripts should still allow visitors to find a show. | Phase 20 verified keyboard use, long labels, explicit statuses and empty selections at eight widths. |
| Subscribe to the effective artist, tour and venue combination across dates. | A page may show only one month or the next few rows. | Phase 20 verified the history explanation, matching events and a rescheduled cancellation in a calendar client. |
| Match show names literally and reserve a number such as `#123` for exact lookup. | Administrators need to distinguish a particular performance from other dates with the same names. | Phase 21 verified artist, venue, city and tour search, with notes excluded. |
| Combine overlapping dates, scope and status while excluding Trash. | A performance can start before the filter dates and still be running. | Phase 21 verified either date bound, inclusive overlap and correctable invalid ranges. |
| Accept up to 25 names per group, match any choice within a group and require every populated group. | Bad or removed choices must never include unrelated performances. | Phase 21 verified the exact 24 IDs for two artists and narrower intersections with tours and venues. |
| Store exact checked IDs privately and verify each page before merging its checks. | A match count alone cannot identify the intended rows. | Phase 21 verified cross-page review, cancellation, stale submissions, user and site isolation and a 301-show restore. |
| Default all six fields to Keep unchanged and require an explicit choice to set or clear a value. | Different shows can have different prices or contact details. | Phase 22 verified existing destinations, required fields and the distinction between zero, blank and untouched values. |
| Show the differences for each performance and allow 15 minutes to confirm. | Administrators can check their work before saving and return to the same selection if they cancel. | Phase 22 verified correction, cancellation, expiry and keyboard use with scripts disabled. |
| Skip conflicts, report every outcome and review only failures for retry. | A second editor's changes and earlier successes must survive another attempt. | Phase 22 verified changes in two tabs, partial failures, rollback and duplicate submissions. |
| Keep private Undo history for 24 hours per operation, separate from Trash. | Each show needs its own original values, and subsequent edits must survive recovery. | Phase 22 verified mixed statuses, later changes, expiry and independent recovery after a failed restore. |
| Offer Multiple dates from Add a show, with shared details and venue or time changes for individual performances. | A short tour should need one set of ticket and artist details. | Phase 23 verified existing choices, preserved Add and Copy, and created no related records. |
| Support individual dates and finite weekly ranges with exclusions, up to 100 performances. | A precise end and an explicit limit keep the schedule reviewable. | Phase 23 verified the inclusive end, leap days, exclusions, untimed shows and both clock changes. |
| Review exact dates and match artist, venue, date and time again on confirmation. | A valid second time on the same day should remain possible even when another performance is present. | Phase 23 verified repeated entries, existing matches and competing submissions without overwriting a show. |
| Give each saved show an ID and keep private results for 24 hours, with retries for failed dates only. | A partial database failure must preserve earlier successes and subsequent edits. | Phase 23 verified independent edits, replay protection, transaction rollback, expiry and cleanup. |
| Shift the selected IDs earlier or later by whole calendar days. | Moving a show to another date should preserve its local time, duration and existing links. | Phase 24 verified both clock changes, untimed and multi-day shows and exact selection across pages. |
| Move linked slots as one group and protect later work on confirmation and Undo. | An occupied slot is available only if the show using it can move too. | Phase 24 verified independent progress, group rollback, 15-minute reviews and 24-hour private Undo. |
| Retain published pages and refresh the original calendar URLs. | Visitors and subscribers should continue to use existing links. | Phase 24 verified six exact changes on a twelve-date tour and 128 client refreshes across four subscriptions. |
| Qualify the complete milestone on the installed ZIP before deciding on publication. | Site owners need their data to survive both successful and failed updates. | Phase 24 verified four upgrade paths from 2.7.1, two matching builds and all 129 jobs. |
| Offer WordPress site time and named choices, including UTC. | Manual offsets must still work. The date determines the effective offset. | Phase 25 verified native and live previews with keyboard operation. |
| Apply a venue default on Add and keep the saved choice on Edit and Copy. | Later venue changes should leave confirmed bookings intact. | Phase 25 verified venue switches, explicit reapplication and reset to site time. |
| Preserve the advertised local date and clock when the timezone changes. | The time printed on the ticket stays the same even if its UTC date changes. | Phase 25 verified Vienna, London, New York and the linked post instant. |
| Require one possible instant at each proposed timed boundary. | A missing or repeated clock time needs an organizer’s correction. | Phase 25 retained legacy reads, true midnight, seconds, unknown clocks and inclusive end dates. |
| Resolve each scheduled performance from its venue or explicit choice. | An organizer must see the actual local and UTC boundaries before creating a mixed tour. | Phase 26 verified correction, both boundaries, duplicate detection and retry. |
| Keep each saved timezone on a bulk venue edit unless the organizer deliberately changes it. | A destination edit must preserve the advertised clock. | Phase 26 verified venue copy per show, site reset, named choices and guarded Undo. |
| Move both local dates by calendar days and protect dependent rows as a group. | UTC offsets can differ between shows and between the start and end. | Phase 26 verified exact seconds, spans, linked conflicts and restoration after clock changes. |
| Retain the 23 fields and offer an optional Show timezone column. | Existing files need their site-time meaning. Named choices must survive transfer or trigger a clear warning. | Phase 26 verified the two templates, native and custom import, warning and two matching Calc re-exports. |
| Show a readable local timezone and the offset on the performance date. | A visitor should see the clock printed on the ticket wherever they open the listing. | Phase 27 verified all four bundled views, without scripts as well as with them, and preserved owner templates. |
| Use each saved timezone’s local date through the inclusive end. Retain the 11:00 UTC site-time cutoff. | Straddling midnight must give the same answer in totals, filters, pages and calendars. | Phase 27 verified both sides of the date line and archive page boundaries. |
| Derive timed event boundaries independently and keep unknown clocks date-only. | A multi-day performance can end at another UTC offset. | Phase 27 verified both offsets, real midnight, the RSS date anchor and exclusive calendar ends. |
| Preserve existing subscription URLs and IDs. Revise the published event when its contents change. | Subscribers need changes, cancellations and Undo under the same identity. | Phase 27 verified four subscription routes and kept revisions stable through equivalent edits. |
| Compare subscribed events in Los Angeles and Auckland using khal and Thunderbird. | A venue's local time must survive different display timezones, update and Undo. | [The client observations](milestones/v2.9.0-phases/28-calendar-interoperability-and-release-qualification/28-CLIENTS.md) matched 176 refreshes across two WordPress lines with zero duplicate events. |
| Keep milestone qualification separate from publishing. | The rehearsal uses temporary version metadata and the live workflow requires an approved build. | [The exact manifest](milestones/v2.9.0-phases/28-calendar-interoperability-and-release-qualification/28-MANIFEST.json) and [all 129 results](milestones/v2.9.0-phases/28-calendar-interoperability-and-release-qualification/28-RESULTS.json) identify the tested package. |
| Make Save draft the first action and use a separate Publish now button. | A keyboard submission or partial entry should stay private. Existing sites need their current calendars. | Phase 29 verified explicit release, stale form rejection and the upgrade to schema 1.8. |
| Share drafts at the configured GigPress access level. Require permission to publish posts for public writes as well. | Sites may set a stricter role. Imports, shared data and recovery can affect many public dates at once. | [Permission checks](milestones/v2.10.0-phases/29-publication-controls/29-SECURITY.md) covered direct saves, alternate writers, changed roles, retries and Undo. |
| Preserve publication through edits and performance status changes. Remove a public show through Trash. | Calendar subscribers need a cancellation under the original identity. | Phase 29 verified a sold-out date, cancellation, Trash and restoration through the same calendar routes. |
| Create a draft article for a private show. Leave existing posts independent. | Publishing a date should never silently publish another person's article. | [Installed checks](milestones/v2.10.0-phases/29-publication-controls/29-UI-REVIEW.md) confirmed the article stayed private when the show went live. |
| Open a copy as a detached draft. Keep publication separate from performance status. | A copied show needs its own post and calendar decisions. | The [entry checks](../tests/compat/publication-entry.php) verify the original, copy and corrected form. |
| Render the selected drafts for the current site and login only. | Organizers need the real listing structure while dates are private. | [Preview tests](milestones/v2.10.0-phases/30-draft-management-and-previews/30-SECURITY.md) verified isolation across sessions and sites. |
| Confirm the reviewed IDs once. Offer a new review for failed writes only. | A concurrent change must never release a different date. | The [publication checks](../tests/compat/draft-publication.php) verified stale rows, rollback and recovery. |
| Store CSV publication intent on each review. Export public rows only. | Reusing a mapping or correcting a file must never make new dates public implicitly. | [Installed tests](milestones/v2.10.0-phases/30-draft-management-and-previews/30-ZIP-ACCEPTANCE.md) verified private defaults and both file formats. |
| Schedule the checked draft IDs in Shows. Only publishers can manage the pending group. | Adding another performance to a tour must never silently add it to an announcement. | The [browser checks](milestones/v2.10.0-phases/31-scheduled-announcements/31-UI-REVIEW.md) covered three pages, a separate copy and one changed venue. |
| Resolve the chosen local time once and store the UTC instant apart from performance clocks. | Wall times can repeat or disappear when daylight saving changes. | [Time checks](milestones/v2.10.0-phases/31-scheduled-announcements/31-VALIDATION.md) covered missing times, both occurrences, fixed offsets and non-hour transitions. |
| Commit the group and all member deadlines together. Compare one cutoff per fresh request. | A quiet site and a multi-page feed must release the same dates at the same instant. | [Installed tests](milestones/v2.10.0-phases/31-scheduled-announcements/31-ZIP-ACCEPTANCE.md) passed across a page boundary with WP-Cron disabled. |
| Review changes and replace the pending revision on every decision. | A late edit, old confirmation or Undo must never reverse a newer decision. | The [transaction checks](milestones/v2.10.0-phases/31-scheduled-announcements/31-SECURITY.md) covered concurrent updates, cancellation, rollback and a deadline during a write. |
| Carry one imported tour across organizer, publisher and public views. | An isolated save cannot show whether every advertised date survives the handoff. | The [installed journey](milestones/v2.10.0-phases/32-publication-integrity-and-release-qualification/32-ZIP-ACCEPTANCE.md) matched the original IDs and venue clocks through the new deadline. |
| Check the first fresh origin request with WP-Cron disabled. | A page or feed can span the cutoff. | The [anonymous checks](../tests/compat/publication-origin.cjs) verified the old response, the next request, cache headers and a quiet interval. |
| Keep each subscription and profile through edits. | A new import could hide duplicate or stale events. | [khal and Thunderbird](milestones/v2.10.0-phases/32-publication-integrity-and-release-qualification/32-CLIENTS.md) verified the new dates, move and cancellation in Los Angeles and Auckland. |
| Keep the earlier jobs, verify four update paths and reproduce both artifacts. | A rehearsal must preserve existing shows and pending work without authorizing a release. | [All 131 jobs](milestones/v2.10.0-phases/32-publication-integrity-and-release-qualification/32-RESULTS.json) passed. Two outstanding reviews per upgraded site confirmed as private drafts. |

## Evolution

After each phase, move completed and confirmed requirements from Active to Validated, move rejected requirements to Out of Scope with a reason, record new requirements and decisions, and update this project description if the product changes. Review all sections at each milestone.

---
*Last updated on 2026-12-31 after completing Phase 36 of v2.11.0.*
