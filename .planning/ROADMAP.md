# Roadmap: GigPress

## Milestones

- [ ] **v2.6.0 Flexible Imports and Calendar Management** — Phases 13–16
- [x] [v2.5.0 Calendar Subscriptions, Updates and Releases](milestones/v2.5.0-ROADMAP.md) · Phases 09–12 · Verified and archived December 22, 2026
- [x] [v1.0 Security Follow-up](milestones/v1.0-ROADMAP.md) · Phases 06–08 · Archived December 21, 2026
- [x] [Compatibility and workflow delivery](milestones/archived-20261013-ROADMAP.md) · Phases 01–05 · Completed October 12, 2026

## v2.6.0 Flexible Imports and Calendar Management

Prepare a repeatable upgrade from the [published 2.5.0 release](https://github.com/DavidZenz/gigpress/releases/tag/2.5.0). Let site owners import promoter files, review selected rows and share calendars covering groups of artists, venues and tours.

[Requirements](REQUIREMENTS.md) · [Research](research/SUMMARY.md) · [Milestone history](MILESTONES.md) · [Release guide](../docs/releasing.md)

## Phases

- [x] **Phase 13: Release Workflow Improvements** - Maintainers can prepare, test and approve the next release without rewriting version-specific checks. (completed 2026-12-23)
- [x] **Phase 14: Flexible CSV Imports** - Site owners can preview and import a third-party schedule without rearranging it into the GigPress template. (completed 2026-12-23)
- [x] **Phase 15: Import Profiles and Conflict Management** - Site owners can reuse mappings, resolve problems and import only the ready rows they choose. (completed 2026-12-24)
- [x] **Phase 16: Advanced Calendar Subscriptions** - Site owners can build and reuse multi-selection calendars and share matching subscription URLs and shortcodes. (completed 2026-12-24)

## Phase Details

### Phase 13: Release Workflow Improvements

**Goal**: Maintainers can prepare, test and approve the next release without rewriting version-specific checks.
**Depends on**: None
**Requirements**: REL-06, REL-07, REL-08, REL-09, UPD-06
**Success Criteria** (what must be TRUE):
  1. Two different version transitions can be rehearsed with the same test logic. A mismatch in source metadata, package, baseline or reported target stops validation with a useful reason.
  2. Each of the 125 existing checks remains covered. Missing, stale, failed or duplicate results prevent publication. Two independent builds still produce identical ZIPs and manifests.
  3. The README leads to the current stable ZIP, distinguishes it from source archives and explains the first manual upgrade from 2.4.5.
  4. A maintainer can identify the pending environment, verify the run and review status, and follow the CLI approval and recovery guide. Offline tests keep publication blocked on a changed commit or withheld review and verify both approved downloads.
  5. On both WordPress lines and both site modes, the published baseline rejects a corrupt update, retries with the candidate bytes and retains activation, data, settings, associations, pending CSV reviews and both UID sets. An isolated rehearsal is clearly distinguished from release evidence.

[Phase 13 verification](phases/13-release-workflow-improvements/13-VERIFICATION.md) covers the four [decisions](phases/13-release-workflow-improvements/13-CONTEXT.md) and 125 passing rehearsal jobs.

**Canonical refs**: `docs/releasing.md`, `README.md`, `.github/workflows/release.yml`, `tools/release/candidate.py`, `tools/release/matrix.py`, `tools/release/publish.py`, `tests/compat/updates/`, `tests/compat/updates/browser.cjs`, `.planning/research/ARCHITECTURE.md`
**Plans**: 3 complete

**Wave 1**
- [x] 13-01-PLAN.md

**Wave 2**
- [x] 13-02-PLAN.md

**Wave 3**
- [x] 13-03-PLAN.md

### Phase 14: Flexible CSV Imports

**Goal**: Site owners can preview and import a third-party schedule without rearranging it into the GigPress template.
**Depends on**: Phase 13
**Requirements**: CSV-03, CSV-04, CSV-05, CSV-06, CSV-07
**Success Criteria** (what must be TRUE):
  1. Equivalent comma, semicolon and tab examples preserve quotes, embedded line breaks, leading zeros and UTF-8 text. Oversized or malformed inputs produce recoverable errors.
  2. A reordered promoter file with extra columns maps the five required fields. Missing, colliding or ambiguous mappings require correction.
  3. The owner can verify the interpretation of a day/month example. An impossible date is rejected. Blank times remain distinct from midnight.
  4. Preview changes no show data. Confirming equivalent mapped and native examples produces the same records, including optional related posts when requested.
  5. The original template and export still round-trip. Row, byte and upload limits, permission checks and the JavaScript-disabled path continue to work.

[Phase 14 verification](phases/14-flexible-csv-imports/14-VERIFICATION.md) covers the four [decisions](phases/14-flexible-csv-imports/14-CONTEXT.md), 23 targeted checks and the three-site export comparison.

**Canonical refs**: `admin/csv.php`, `admin/csv-mapping.php`, `admin/csv-custom.php`, `admin/csv-custom-view.php`, `admin/import-export.php`, `admin/csv-preview.php`, `admin/csv-export.php`, `tests/compat/release-csv.cjs`, `.planning/research/ARCHITECTURE.md`
**UI hint**: yes
**Plans**: 3 complete

**Wave 1**
- [x] 14-01-PLAN.md

**Wave 2**
- [x] 14-02-PLAN.md

**Wave 3**
- [x] 14-03-PLAN.md

### Phase 15: Import Profiles and Conflict Management

**Goal**: Site owners can reuse mappings, resolve problems and import only the ready rows they choose.
**Depends on**: Phase 14
**Requirements**: CSV-08, CSV-09, CSV-10, CSV-11, CSV-12
**Success Criteria** (what must be TRUE):
  1. Reuse a named profile on a second compatible upload. A changed header requires review. Renaming or deleting the profile leaves shows and unrelated profiles intact.
  2. An upload containing duplicates, conflicting venue data, invalid fields and ready rows shows distinct outcomes and retains original row numbers.
  3. At the 5,000-row limit, selecting none, some or all eligible rows has exactly the intended effect, including with JavaScript disabled.
  4. An expired, replaced, wrong-site or wrong-owner review cannot import records. A newly conflicting row is rechecked at confirmation and existing shows are preserved.
  5. A report identifies the affected rows, reasons and next steps. Reimporting corrected rows does not duplicate successful records or alter the native export.

[Phase 15 verification](phases/15-import-profiles-and-conflict-management/15-VERIFICATION.md) covers the four [decisions](phases/15-import-profiles-and-conflict-management/15-CONTEXT.md), 25 targeted checks and 5,000-row browser acceptance.

**Canonical refs**: `admin/csv-preview.php`, `admin/csv-profiles.php`, `admin/csv-selection.php`, `admin/csv-report.php`, `admin/import-export.php`, `admin/csv.php`, `lib/mutation-lock.php`, `tests/compat/release-csv.cjs`, `.planning/research/ARCHITECTURE.md`
**UI hint**: yes
**Plans**: 3 complete

**Wave 1**
- [x] 15-01-PLAN.md

**Wave 2**
- [x] 15-02-PLAN.md

**Wave 3**
- [x] 15-03-PLAN.md

### Phase 16: Advanced Calendar Subscriptions

**Goal**: Site owners can build and reuse multi-selection calendars and share matching subscription URLs and shortcodes.
**Depends on**: Phases 13, 14 and 15 for integrated release verification
**Requirements**: ICAL-07, ICAL-08, FEED-05, FEED-06, FEED-07
**Success Criteria** (what must be TRUE):
  1. A multi-artist, multi-venue tour example returns the intended shows exactly once. An invalid selection never broadens to the full feed. A valid empty match remains empty.
  2. Across history caps and page boundaries, matching ongoing and future shows remain visible. Legacy and single-ID URLs retain membership, identifiers and cancellation semantics.
  3. A named preset survives reopening settings. Its documented behavior for earlier links holds through rename, edit and removal.
  4. The preview count, generated URL, rendered shortcode and anonymous feed agree. Keyboard and JavaScript-disabled flows remain usable.
  5. The integrated candidate covers the new CSV and calendar regressions and passes the Phase 13 release checks without publishing during rehearsal.

**Canonical refs**: `lib/calendar-selection.php`, `admin/calendar-builder.php`, `output/ical.php`, `gigpress.php`, `tests/compat/calendar-builder.cjs`, `tests/compat/public-feeds.php`, `.planning/research/ARCHITECTURE.md`
**UI hint**: yes
**Plans**: 3/3 plans complete

**Wave 1**
- [x] 16-01-PLAN.md

**Wave 2**
- [x] 16-02-PLAN.md

**Wave 3**
- [x] 16-03-PLAN.md

[Phase 16 verification](phases/16-advanced-calendar-subscriptions/16-VERIFICATION.md) covers the four decisions and all five requirements. The [integrated rehearsal](phases/16-advanced-calendar-subscriptions/16-RESULTS.json) passed all 125 jobs against published 2.5.0.

## Progress

| Phase | Plans Complete | Status | Completed |
| --- | --- | --- | --- |
| 13. Release Workflow Improvements | 3/3 | Complete | 2026-12-23 |
| 14. Flexible CSV Imports | 3/3 | Complete | 2026-12-23 |
| 15. Import Profiles and Conflict Management | 3/3 | Complete | 2026-12-24 |
| 16. Advanced Calendar Subscriptions | 3/3 | Complete | 2026-12-24 |
