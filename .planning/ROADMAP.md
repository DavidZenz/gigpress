# Roadmap: GigPress

## Milestones

- [ ] **v2.5.0 Calendar Subscriptions, Updates and Releases** — Phases 09–12
- [x] [v1.0 Security Follow-up](milestones/v1.0-ROADMAP.md) · Phases 06–08 · Archived December 21, 2026
- [x] [Compatibility and workflow delivery](milestones/archived-20261013-ROADMAP.md) · Phases 01–05 · Completed October 12, 2026

## v2.5.0 Calendar Subscriptions, Updates and Releases

GigPress 2.5.0 adds selective calendar subscriptions, a way to preview them in settings and a WordPress update path for this fork. The release workflow verifies the installation ZIP before publication. Phases 09–12 are complete. The milestone audit is next.

[Requirements](REQUIREMENTS.md) · [Research](research/SUMMARY.md) · [Previous milestones](MILESTONES.md)

## Phases

- [x] **Phase 9: Filtered All-Dates Subscriptions** - Site owners can publish all-dates calendars for a particular artist, tour or venue while existing subscriptions continue to work. (completed 2026-12-21)
- [x] **Phase 10: Calendar Subscription Management** - Administrators can generate, check and copy a calendar subscription link in GigPress settings. (completed 2026-12-22)
- [x] **Phase 11: GitHub Updates in WordPress** - Administrators can discover and install verified GitHub release ZIPs from WordPress. (completed 2026-12-22)
- [x] **Phase 12: Release Automation and Compatibility Testing** - Maintainers can validate a candidate, approve it and publish the exact ZIP that passed the checks. (completed 2026-12-22)

## Phase Details

### Phase 9: Filtered All-Dates Subscriptions

**Goal**: Site owners can publish all-dates calendars for a particular artist, tour or venue while existing subscriptions continue to work.
**Depends on**: None
**Requirements**: ICAL-01, ICAL-03, ICAL-04, ICAL-05, ICAL-06
**Success Criteria** (what must be TRUE):
  1. Anonymous requests for an artist, tour and venue each return exactly the matching shows. A valid selection with no shows does not turn into a site-wide calendar.
  2. With a cap of two, an artist still gets that artist’s two most recently ended shows when other artists played more recently. All matching ongoing and future shows remain. With unlimited history, page boundaries introduce no missing or repeated events.
  3. Edits, cancellation and reinstatement keep the same event identity. Sold-out shows remain, cancelled shows carry calendar cancellation status and deleted shows disappear.
  4. A placed shortcode links to the requested calendar with default or custom text. No link appears automatically in a theme or default footer.
  5. Existing upcoming, site-wide all-dates and opt-in UUID subscriptions preserve URLs, membership, limits and identifiers. The old all-dates URL continues to ignore legacy selectors.

The [Phase 09 baseline](phases/09-filtered-all-dates-subscriptions/09-BASELINE.md) records existing calendar behavior on 2.4.5. The [verification report](phases/09-filtered-all-dates-subscriptions/09-VERIFICATION.md) covers all five criteria.

**Canonical refs**: `lib/calendar-selection.php`, `output/ical.php`, `gigpress.php`, `lib/feed-response.php`, `lib/calendar-state.php`, `docs/calendar-identity-migration.md`, `tests/compat/public-feeds.php`, `.planning/research/ARCHITECTURE.md`
**Plans**: 2/2 plans complete

**Wave 1**
- [x] 09-01-PLAN.md — Serve filtered calendars with matching history and shared event IDs

**Wave 2** *(depends on Wave 1)*
- [x] 09-02-PLAN.md — Publish filtered shortcode links and check compatibility

Both plans preserve existing calendar routes and opt-in event identities.

### Phase 10: Calendar Subscription Management

**Goal**: Administrators can generate, check and copy a calendar subscription link in GigPress settings.
**Depends on**: Phase 9
**Requirements**: FEED-01, FEED-02, FEED-03, FEED-04
**Success Criteria** (what must be TRUE):
  1. In Feeds settings, an administrator can distinguish upcoming and all-dates calendars and combine optional artist, tour and venue selections, search longer lists and reset filters. All dates is the default.
  2. The displayed count matches an anonymous download of that URL on unchanged data, including an empty result and a capped archive. Previewing a selection leaves stored settings unchanged.
  3. The final URL can be copied by keyboard or pointer. If copying fails, the URL remains selectable with visible, accessible feedback. Verify narrow screens, long names and rapid selection changes.
  4. All dates offers a selectable shortcode with the same filters as the URL. Rendering it produces the same target. Upcoming shows offers only the URL.

**Canonical refs**: `admin/settings.php`, `admin/calendar-builder.php`, `scripts/gigpress-admin.js`, `tests/compat/administration-calendar.php`, `tests/compat/calendar-builder.cjs`, `.planning/research/FEATURES.md`
**UI hint**: yes
**Plans**: 2/2 plans complete

**Wave 1**
- [x] 10-01-PLAN.md — Build the read-only subscription preview and native settings controls

**Wave 2** *(depends on Wave 1)*
- [x] 10-02-PLAN.md — Add live previews, search, sharing and browser acceptance

The [verification report](phases/10-calendar-subscription-management/10-VERIFICATION.md) covers all four criteria. The [browser report](phases/10-calendar-subscription-management/10-UI-REVIEW.md) includes desktop and mobile screenshots.

### Phase 11: GitHub Updates in WordPress

**Goal**: Administrators can discover and install verified GitHub release ZIPs from WordPress.
**Depends on**: Phase 10
**Requirements**: UPD-01, UPD-02, UPD-03, UPD-04, UPD-05
**Success Criteria** (what must be TRUE):
  1. An active installation offers a newer compatible stable release from this repository in WordPress. An old release, prerelease or a different plugin sharing the hostname cannot trigger an offer.
  2. An authorized administrator can install a verified ZIP from the Plugins screen. A missing or mismatched asset stops replacement and explains the failure.
  3. A successful update preserves activation, data, settings, relationships, pending CSV reviews and existing event IDs.
  4. On isolated sites, the documented manual upgrade from 2.4.5 works and the resulting plugin can detect and install a controlled newer fixture. Manual ZIP installation remains available when GitHub is unreachable.

The [verification report](phases/11-github-updates-in-wordpress/11-VERIFICATION.md) covers all five requirements. The [browser checks](phases/11-github-updates-in-wordpress/11-BROWSER.md) exercised both installation paths on single-site and multisite.

**Canonical refs**: `gigpress.php`, `lib/updates.php`, `lib/update-package.php`, `tools/package-release.py`, `README.md`, `docs/audits/2.4.5-package-manifest.json`, `.planning/research/ARCHITECTURE.md`
**Plans**: 3/3 plans complete

**Wave 1**
- [x] 11-01-PLAN.md — Discover compatible stable releases

**Wave 2**
- [x] 11-02-PLAN.md — Verify the installation and present release details

**Wave 3**
- [x] 11-03-PLAN.md — Prove the manual and native upgrade paths

### Phase 12: Release Automation and Compatibility Testing

**Goal**: Maintainers can validate a candidate, approve it and publish the exact ZIP that passed the checks.
**Depends on**: Phases 9, 10 and 11
**Requirements**: REL-01, REL-02, REL-03, REL-04, REL-05
**Success Criteria** (what must be TRUE):
  1. One release run reports the complete expected compatibility inventory for the candidate commit. The 2.4.5 validation report provides the baseline. Include the new regressions from Phases 09–11. A failing or absent result blocks publication.
  2. Two clean builds of the same candidate produce byte-identical installation ZIPs, a matching manifest and an independently checked SHA-256 digest.
  3. A disposable WordPress site upgrades from the previous release using the candidate ZIP and verifies retained data and calendar identities.
  4. The maintainer can inspect generated notes, version, commit, test results and ZIP checksum. A withheld approval or changed candidate leaves the release unpublished.
  5. An approved run verifies the tag target, publishes the tested asset and downloads it to compare bytes. Demonstrate the release flow in a controlled rehearsal before a live release.

The [Phase 12 verification](phases/12-release-automation-and-compatibility-testing/12-VERIFICATION.md) covers 125 passing jobs and the controlled publication rehearsal. [Release instructions](../docs/releasing.md) cover the separate hosted workflow.

**Canonical refs**: `.github/workflows/compatibility.yml`, `tests/compat/run.sh`, `tools/package-release.py`, `docs/audits/2.4.5-validation.json`, `.planning/research/PITFALLS.md`
**Plans**: 4/4 plans complete

- [x] 12-01-PLAN.md — Run the full inventory against pinned runtimes
- [x] 12-02-PLAN.md — Build twice and upgrade from the previous release
- [x] 12-03-PLAN.md — Require a human review of the tested commit
- [x] 12-04-PLAN.md — Publish only the approved pair and rehearse failures

## Progress

| Phase | Plans Complete | Status | Completed |
| --- | --- | --- | --- |
| 9. Filtered All-Dates Subscriptions | 2/2 | Complete | 2026-12-21 |
| 10. Calendar Subscription Management | 2/2 | Complete | 2026-12-22 |
| 11. GitHub Updates in WordPress | 3/3 | Complete | 2026-12-22 |
| 12. Release Automation and Compatibility Testing | 4/4 | Complete | 2026-12-22 |
