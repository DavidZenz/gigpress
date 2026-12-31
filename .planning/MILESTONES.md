# GigPress milestones

## v2.11.0 Ticket Availability and Sales Scheduling (2026-12-31)

**Verified and archived** · 4 phases · 24 plans · 48 tasks · 23 of 23 requirements satisfied

- Announce a show independently of opening and closing general ticket sales.
- Preview a presale with a separate URL and choose an automatic handoff or a gap.
- Review a tour in venue time or at one shared instant. Retry failed changes and protect later edits during Undo.
- Keep ticket availability consistent across public views, structured offers, calendars and RSS. Explain omitted contacts before CSV export.
- Verify 30 dates on both WordPress lines and preserve existing data through four native upgrade paths.

55 commits after the 2.10.0 release through `541eddd` from December 30–31. Outside planning, 76 files changed with 2,248 additions and 110 deletions. The rehearsal passed all 131 jobs. Publication requires a separate build and approval.

[Roadmap](milestones/v2.11.0-ROADMAP.md) · [Requirements](milestones/v2.11.0-REQUIREMENTS.md) · [Audit](milestones/v2.11.0-MILESTONE-AUDIT.md) · [Phase records](milestones/v2.11.0-phases/)

---

## v2.10.0 Show Drafts and Scheduled Announcements (2026-12-30)

**Verified and archived** · 4 phases · 24 plans · 48 tasks · 23 of 23 requirements satisfied

- Save and restore shows independently of their performance status and linked posts.
- Copy, import, filter and privately preview dates before releasing a reviewed selection.
- Schedule, change, postpone or cancel a shared announcement without moving performance clocks.
- Verify a 30-date tour, four upgrades, two spreadsheet formats and existing calendar subscriptions in a 131-job rehearsal.

The implementation and phase evidence span 138 commits after the 2.9.0 release through `63fae4a` from December 28–30. Outside planning, 137 files changed with 6,019 additions and 469 deletions. The release requires a separate build and approval.

[Roadmap](milestones/v2.10.0-ROADMAP.md) · [Requirements](milestones/v2.10.0-REQUIREMENTS.md) · [Audit](milestones/v2.10.0-MILESTONE-AUDIT.md) · [Phase records](milestones/v2.10.0-phases/)

---

## v2.9.0 International Touring and Timezone Support (2026-12-28)

**Verified and archived** · 4 phases · 19 plans · 38 tasks · 22 of 22 requirements satisfied

- Added optional venue timezones and a saved choice for each performance. Existing shows continue to follow WordPress site time. Organizers can preview the result and correct skipped or repeated local times before saving.
- Kept local clocks, dates, relationships and IDs through scheduling, bulk edits, date moves and Undo. Added a 24-column CSV for timezone transfer and preserved the original 23-column format.
- Published advertised times and offsets in the bundled listings. Event-day selection now follows each named timezone. Calendar downloads, Google links, RSS and structured data use the same event dates.
- Followed twelve performances through eleven stages on both WordPress lines. Two subscribed clients in two display zones matched 176 refreshes and 2,112 displayed events.
- Tested four single-site and network upgrades from 2.8.0. All 129 jobs passed on a [reproducible rehearsal package](milestones/v2.9.0-phases/28-calendar-interoperability-and-release-qualification/28-ZIP-ACCEPTANCE.md).

The implementation spans 117 commits from `4c8aa8d` through `b680234` on December 27–28. Outside planning, 107 files changed with 4,956 insertions and 444 deletions. The audit found no gaps or overrides. The published baseline at closeout was 2.8.0.

[GigPress 2.9.0](https://github.com/DavidZenz/gigpress/releases/tag/2.9.0) shipped on December 28, 2026 at `e43f603`. The [approved release run](https://github.com/DavidZenz/gigpress/actions/runs/52286577011) passed all 129 jobs. Both public downloads matched the reviewed ZIP and manifest.

[Audit](milestones/v2.9.0-MILESTONE-AUDIT.md) · [Roadmap](milestones/v2.9.0-ROADMAP.md) · [Requirements](milestones/v2.9.0-REQUIREMENTS.md) · [Phase reports](milestones/v2.9.0-phases/) · [Research](milestones/v2.9.0-research/SUMMARY.md) · [Results](milestones/v2.9.0-phases/28-calendar-interoperability-and-release-qualification/28-RESULTS.json)

---

## v2.8.0 Show Management and Tour Scheduling (2026-12-26)

**Verified and archived** · 4 phases · 16 plans · 32 tasks · 22 of 22 requirements satisfied

- Added text, date, status, artist, tour and venue filters to Shows. Administrators can select specific performances across pages and review the exact list.
- Added reviewed bulk edits for status, tour, venue and ticket details, with per-show results, retry and Undo.
- Added scheduling for up to 100 independent dates, with a review of local times and conflicts before saving.
- Added rescheduling by local calendar days. Moves and Undo preserve each show's identity on existing pages and in calendar subscriptions.
- Tested the installed package through four upgrades from 2.7.1, a twelve-date tour and 128 calendar refreshes. The [rehearsal](milestones/v2.8.0-phases/24-rescheduling-and-calendar-continuity/24-ZIP-ACCEPTANCE.md) passed all 129 jobs.

The implementation spans 102 commits from `59f3443` through `b75d5b0` on December 26. Outside planning, 58 files changed with 6,429 insertions and 336 deletions. The [compatibility run](https://github.com/DavidZenz/gigpress/actions/runs/52009140321) passed all ten jobs. The audit found no gaps or overrides. The published baseline at closeout was 2.7.1.

[GigPress 2.8.0](https://github.com/DavidZenz/gigpress/releases/tag/2.8.0) shipped on December 27, 2026 at `0046ae9`. The [release run](https://github.com/DavidZenz/gigpress/actions/runs/52011791284) passed all 129 jobs. Both public downloads matched the reviewed ZIP and manifest.

[Audit](milestones/v2.8.0-MILESTONE-AUDIT.md) · [Roadmap](milestones/v2.8.0-ROADMAP.md) · [Requirements](milestones/v2.8.0-REQUIREMENTS.md) · [Phase reports](milestones/v2.8.0-phases/) · [Research](milestones/v2.8.0-research/SUMMARY.md) · [Results](milestones/v2.8.0-phases/24-rescheduling-and-calendar-continuity/24-RESULTS.json)

---

## v2.7.0 Public Show Listings and WordPress Integration (2026-12-25)

**Verified and archived** · 4 phases · 13 plans · 26 tasks · 20 of 20 requirements satisfied

- Published schedules for multiple artists, tours and venues with matching date menus and calendar links.
- Added a Listing Builder with name search, previews, copyable shortcodes and private presets.
- Added the native GigPress Shows block. Editors can preview a schedule and publish live show information alongside classic shortcodes.
- Added optional visitor filters, shareable views, independent reset and keyboard access with JavaScript disabled.
- Exercised upgrades from 2.6.0 and added Linux browser checks for the editor and public listings.

The implementation spans 78 commits from `77c4978` through `197c9c9` on December 24–25. Outside planning, 54 files changed with 4,445 insertions and 297 deletions. The [compatibility run](https://github.com/DavidZenz/gigpress/actions/runs/51840922497) passed all ten jobs. The audit found no gaps or overrides. The published baseline at closeout was 2.6.0. Publication requires a separate review of the versioned candidate.

[GigPress 2.7.0](https://github.com/DavidZenz/gigpress/releases/tag/2.7.0) shipped at `aba6604` after the [release run](https://github.com/DavidZenz/gigpress/actions/runs/51848340993) passed all 129 checks. [GigPress 2.7.1](https://github.com/DavidZenz/gigpress/releases/tag/2.7.1) followed at `da34881` on December 26. The [patch run](https://github.com/DavidZenz/gigpress/actions/runs/51926487822) passed all 129 checks. Both public downloads matched the reviewed ZIP and manifest. Undo now restores each show's original status, including cancelled and sold out.

[Audit](milestones/v2.7.0-MILESTONE-AUDIT.md) · [Roadmap](milestones/v2.7.0-ROADMAP.md) · [Requirements](milestones/v2.7.0-REQUIREMENTS.md) · [Phase reports](milestones/v2.7.0-phases/) · [Research](milestones/v2.7.0-research/SUMMARY.md) · [Results](milestones/v2.7.0-phases/20-visitor-experience-and-accessibility/20-RESULTS.json)

---

## v2.6.0 Flexible Imports and Calendar Management (2026-12-24)

**Verified and archived** · 4 phases · 12 plans · 24 tasks · 20 of 20 requirements satisfied

- Verified native updates from published 2.5.0 on single-site and network installations with a reusable release baseline.
- Added custom schedule mapping, explicit date formats and reusable private profiles alongside native CSV.
- Added conflict comparisons, selective import and downloadable problem reports.
- Added multi-selection calendars and private presets that keep previously shared URLs stable.

The implementation spans 62 commits from `7a98ee7` through `1684d33` on December 23–24. Outside planning, 50 files changed with 3,004 insertions and 363 deletions. The audit found no gaps or overrides. The release workflow requires separate approval. At closeout the public plugin was 2.5.0.

On December 24 the [approved run](https://github.com/DavidZenz/gigpress/actions/runs/51574359016) published [GigPress 2.6.0](https://github.com/DavidZenz/gigpress/releases/tag/2.6.0) at `b23efc7`. The [first run](https://github.com/DavidZenz/gigpress/actions/runs/51569497822) stopped on the calendar preset confirmation click. A test-only keyboard fix preserved both package digests. The fresh run passed all 125 jobs, including four WordPress upgrades from 2.5.0. Both public downloads matched the reviewed ZIP and manifest byte for byte.

[Audit](milestones/v2.6.0-MILESTONE-AUDIT.md) · [Roadmap](milestones/v2.6.0-ROADMAP.md) · [Requirements](milestones/v2.6.0-REQUIREMENTS.md) · [Phase reports](milestones/v2.6.0-phases/) · [Research](milestones/v2.6.0-research/SUMMARY.md) · [Results](milestones/v2.6.0-phases/16-advanced-calendar-subscriptions/16-RESULTS.json)

---

## v2.5.0 Calendar Subscriptions, Updates and Releases (2026-12-22)

**Verified and archived** · 4 phases · 11 plans · 22 tasks · 19 of 19 requirements satisfied

- Added all-dates subscriptions by artist, tour and venue, keeping existing calendar identities and URLs.
- Added counts, a preview and keyboard-accessible URL and shortcode copying in Feeds settings.
- Connected WordPress updates to verified GitHub assets with manual installation and recovery paths.
- Automated 125 candidate checks, two clean builds and four real ZIP upgrades. Rehearsed release approval and publication using a simulated GitHub transport.

The verified implementation spans 49 commits from `eaf52dd` through `3d09911` on December 21–22, 2026. Outside planning, 41 files changed, with 3,134 insertions and 131 deletions. The audit found no gaps or verification overrides. At closeout the public plugin was 2.4.5.

On December 23 the [approved workflow](https://github.com/DavidZenz/gigpress/actions/runs/51136376935) published [2.5.0](https://github.com/DavidZenz/gigpress/releases/tag/2.5.0) at `3d6fb67` after four CI follow-ups. All 125 checks passed. Both public downloads matched the reviewed ZIP and manifest byte for byte.

[Audit](milestones/v2.5.0-MILESTONE-AUDIT.md) · [Roadmap](milestones/v2.5.0-ROADMAP.md) · [Requirements](milestones/v2.5.0-REQUIREMENTS.md) · [Phase reports](milestones/v2.5.0-phases/) · [Research](milestones/v2.5.0-research/SUMMARY.md) · [Results](milestones/v2.5.0-phases/12-release-automation-and-compatibility-testing/12-RESULTS.json)

## v1.0 Security Follow-up (2026-12-21)

**Verified and archived** · 3 phases · 7 plans · 13 tasks · 5 of 5 requirements satisfied

Planning version v1.0 covers October 13 through December 21, 2026. At closeout the published plugin was GigPress 2.4.4. The CSV confirmation fix in `7ea36c5` is included in GigPress 2.4.5.

- Verified literal storage and safe admin display of imported artist names. Validated optional URLs before saving each row.
- Closed the JavaScript-disabled CSV acceptance check and verified a spreadsheet round trip with Calc. Import confirmation now reports the new count, artist and tour immediately.
- Added a public all-dates subscription with its own title, copyable URL, discovery metadata and shortcode. Existing upcoming subscriptions retained their behavior.
- Added an independent past-history cap with bounded retrieval and stable event identities. Verified cancellations in the feed and in Apple Calendar.

All 36 milestone jobs passed. The [ledger](WINDOWS.md) has 12 resolved entries and no open or waived work. The closeout classification is `verified_closeout` with zero verification overrides. No unresolved milestone issues carried forward.

The 94 commits from `3de5896` through `7ea36c5` include 63 files changed in the plugin, assets, tools and tests, with 4,195 insertions and 489 deletions. The plan task lists and recorded task counts agree on 13 tasks.

[Audit](milestones/v1.0-MILESTONE-AUDIT.md) · [Roadmap](milestones/v1.0-ROADMAP.md) · [Requirements](milestones/v1.0-REQUIREMENTS.md) · [Phase reports](milestones/v1.0-phases/) · [Validation results](../docs/audits/v1.0-milestone-validation.json)

## Compatibility and workflow delivery (2026-10-12)

The [earlier roadmap](milestones/archived-20261013-ROADMAP.md) covers Phases 01–05 and 23 plans. The [CSV follow-up](milestones/archived-20261013-phases/05-csv-import-export/05-CSV-ACCEPTANCE.md) completes the previously waived check.
