# GigPress milestones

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
