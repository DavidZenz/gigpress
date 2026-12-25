# Roadmap: GigPress

## Milestones

- [ ] **v2.7.0 Public Show Listings and WordPress Integration** — Phases 17–20
- [x] [v2.6.0 Flexible Imports and Calendar Management](milestones/v2.6.0-ROADMAP.md) · Phases 13–16 · Verified and archived December 24, 2026
- [x] [v2.5.0 Calendar Subscriptions, Updates and Releases](milestones/v2.5.0-ROADMAP.md) · Phases 09–12 · Verified and archived December 22, 2026
- [x] [v1.0 Security Follow-up](milestones/v1.0-ROADMAP.md) · Phases 06–08 · Archived December 21, 2026
- [x] [Compatibility and workflow delivery](milestones/archived-20261013-ROADMAP.md) · Phases 01–05 · Completed October 12, 2026

## v2.7.0 Public Show Listings and WordPress Integration

Publish a schedule for groups of artists, tours and venues. Let authors configure the same listing through a builder or a native WordPress block. Let visitors narrow the schedule, share a view and subscribe to the selected entities.

[Requirements](REQUIREMENTS.md) · [Research](research/SUMMARY.md) · [Milestone history](MILESTONES.md) · [Release guide](../docs/releasing.md)

## Phases

- [x] **Phase 17: Multi-selection Show Listings** - Site owners can publish one listing for several artists, tours and venues with accurate date menus and consistent grouping. (completed 2026-12-24)
- [x] **Phase 18: Show Listing Builder** - Site owners can preview a listing and generate a reusable shortcode without looking up IDs. (completed 2026-12-25)
- [x] **Phase 19: Native WordPress Block** - Editors can configure and publish GigPress Shows directly in the WordPress block editor. (completed 2026-12-25)
- [x] **Phase 20: Visitor Experience and Accessibility** - Visitors can narrow and share a published schedule, find calendar links and use the listing on a phone or by keyboard. (completed 2026-12-25)

## Phase Details

### Phase 17: Multi-selection Show Listings

**Goal**: Site owners can publish one listing for several artists, tours and venues with accurate date menus and consistent grouping.
**Depends on**: None
**Requirements**: PUB-03, PUB-04, PUB-05, PUB-06, UPD-07, REL-10
**Success Criteria** (what must be TRUE):
  1. With three artists and 26 shows, selecting the first two excludes the third artist’s show. Combined categories, duplicate IDs and repeated dates produce exactly the expected show IDs. Invalid or unavailable selections never reveal the full schedule.
  2. Standalone and embedded date menus agree with the corresponding listing. A show that started last month and ends tomorrow appears under the correct period and scope. Empty results, legacy date links and date resets work.
  3. Grouped and flat output retain the intended limits, artist and tour labels and event metadata. Existing single-ID shortcodes, legacy aliases, widgets, custom templates and subscription links still work.
  4. On both supported WordPress lines, single-site and network installations update from the verified 2.6.0 ZIP, recover after a failed attempt and preserve profiles, presets, a pending import and both sets of event IDs. Keep the 2.4.5 manual upload test.
  5. Relevant development changes run the Linux browser checks before release dispatch. A failed fixture is visible in CI. The full release suite and explicit deployment approval remain in place.

The [Phase 17 baseline](phases/17-multi-selection-show-listings/17-BASELINE.md) records the verified release, the disposable WordPress comparison and [four approved decisions](phases/17-multi-selection-show-listings/17-CONTEXT.md).

**Canonical refs**: `output/gigpress_shows.php`, `lib/public-input.php`, `lib/calendar-selection.php`, `templates/shows-list-start.php`, `templates/shows-list.php`, `templates/shows-list-footer.php`, `tests/compat/public-layout.php`, `tests/compat/updates/`, `tools/release/baseline.json`, `.github/workflows/compatibility.yml`
**UI hint**: yes
**Plans**: 3 complete

- [x] [17-01](phases/17-multi-selection-show-listings/17-01-PLAN.md) — Complete selections and stable show ordering
- [x] [17-02](phases/17-multi-selection-show-listings/17-02-PLAN.md) — Matching date menus and subscription destinations
- [x] [17-03](phases/17-multi-selection-show-listings/17-03-PLAN.md) — Upgrade continuity and earlier Linux checks

[Phase 17 verification](phases/17-multi-selection-show-listings/17-VERIFICATION.md) covers all five criteria, the four approved decisions and the [125-job rehearsal](phases/17-multi-selection-show-listings/17-RESULTS.json). See the [builder handoff](phases/18-show-listing-builder/18-HANDOFF.md) for what carries forward.

### Phase 18: Show Listing Builder

**Goal**: Site owners can preview a listing and generate a reusable shortcode without looking up IDs.
**Depends on**: Phase 17
**Requirements**: BUILD-01, BUILD-02, BUILD-03, BUILD-04, BUILD-05
**Success Criteria** (what must be TRUE):
  1. An editor finds two artists and two venues by name, changes the search, then removes one selection using only the keyboard.
  2. Every supported scope and display option round-trips through the generated shortcode. Grouped and limited examples distinguish eligible matches from the displayed sample.
  3. Changing inputs refreshes the preview. A delayed or failed request cannot leave obsolete output ready to copy. Empty results and a retry are understandable.
  4. The copied shortcode renders the expected ordered shows on an anonymous page. Native form submission and manual copying work with JavaScript disabled.
  5. A saved configuration reopens after leaving the builder. Renaming, editing or deleting it leaves a previously published listing unchanged. Calendar presets and CSV profiles remain separate.

**Canonical refs**: `admin/calendar-builder.php`, `admin/calendar-presets.php`, `scripts/gigpress-admin.js`, `css/gigpress-admin.css`, `output/gigpress_shows.php`, `tests/compat/calendar-builder.cjs`
**UI hint**: yes
**Plans**: 3 complete

- [x] [18-01](phases/18-show-listing-builder/18-01-PLAN.md) — Shared listing settings and preview
- [x] [18-02](phases/18-show-listing-builder/18-02-PLAN.md) — Accessible Listing Builder and safe copying
- [x] [18-03](phases/18-show-listing-builder/18-03-PLAN.md) — Private presets and publishing verification

[Phase 18 verification](phases/18-show-listing-builder/18-VERIFICATION.md) covers all five criteria, the four approved decisions and the [125-job rehearsal](phases/18-show-listing-builder/18-RESULTS.json). See the [block handoff](phases/19-native-wordpress-block/19-HANDOFF.md) for what carries forward.

### Phase 19: Native WordPress Block

**Goal**: Editors can configure and publish GigPress Shows directly in the WordPress block editor.
**Depends on**: Phase 18
**Requirements**: BLOCK-01, BLOCK-02, BLOCK-03, BLOCK-04
**Success Criteria** (what must be TRUE):
  1. An installed ZIP contains all required metadata and production assets. The block appears in the inserter on both supported WordPress lines.
  2. An editor can add GigPress Shows, select artists, tours and venues by name and change display settings from the sidebar without opening the plugin settings or typing a shortcode.
  3. The preview follows changes to selections, scope, grouping, order and limits. It agrees with the expected show IDs and distinguishes loading, empty and failed states.
  4. A saved post reopens with its settings intact. A rescheduled or cancelled show appears correctly on the published page without saving the post again.
  5. A page containing a block and a shortcode renders both independently. Equivalent settings produce the same shows, ordering and supported template behavior in bundled and customized layouts.

**Canonical refs**: `gigpress.php`, `output/gigpress_shows.php`, `tools/package-release.py`, `tools/release/candidate.py`, `tests/compat/public-layout.php`, `tests/compat/updates/site.php`, `.planning/research/STACK.md`
**UI hint**: yes
**Plans**: 3 complete

- [x] [19-01](phases/19-native-wordpress-block/19-01-PLAN.md) — Dynamic block and shared public renderer
- [x] [19-02](phases/19-native-wordpress-block/19-02-PLAN.md) — Post-scoped lookups and live editing
- [x] [19-03](phases/19-native-wordpress-block/19-03-PLAN.md) — Installed ZIP and publishing verification

[Phase 19 verification](phases/19-native-wordpress-block/19-VERIFICATION.md) covers all five criteria, the four approved decisions and the [127-job rehearsal](phases/19-native-wordpress-block/19-RESULTS.json). See the [visitor experience handoff](phases/20-visitor-experience-and-accessibility/20-HANDOFF.md) for the original discussion topics.

### Phase 20: Visitor Experience and Accessibility

**Goal**: Visitors can narrow and share a published schedule, find calendar links and use the listing on a phone or by keyboard.
**Depends on**: Phase 19
**Requirements**: VISIT-01, VISIT-02, VISIT-03, FEED-08, REL-11
**Success Criteria** (what must be TRUE):
  1. Listings without visitor controls keep their existing behavior. On an enabled listing, choosing filters can only narrow its published scope. A nonmatching combination yields a usable empty state.
  2. A copied URL restores the chosen filters. Reset clears only that listing’s visitor choices. Other listings and unrelated page arguments remain intact.
  3. At 320 CSS pixels and desktop width, long labels, cancelled and sold-out states and subscription actions remain readable and keyboard reachable. Native controls work without JavaScript.
  4. An anonymous calendar download follows the effective entity selection and existing history rules, preserving event IDs and cancellations. Document date differences and record additional client behavior where practical.
  5. Two clean builds match. The full integrated rehearsal covers the previous 125 checks and the new publishing, editor, upgrade and browser scenarios. Keep release qualification, the version bump and explicit deployment approval separate.

**Canonical refs**: `templates/shows-list.php`, `templates/shows-artist-heading.php`, `templates/shows-list-footer.php`, `css/gigpress.css`, `output/ical.php`, `tests/compat/public-filtered-calendar.php`, `tools/release/matrix.py`, `docs/releasing.md`
**UI hint**: yes
**Plans**: 4 complete

- [x] [20-01](phases/20-visitor-experience-and-accessibility/20-01-PLAN.md) — Stable keys and scoped visitor queries
- [x] [20-02](phases/20-visitor-experience-and-accessibility/20-02-PLAN.md) — Builder options and persistent block identities
- [x] [20-03](phases/20-visitor-experience-and-accessibility/20-03-PLAN.md) — Keyboard access and exact calendar subscriptions
- [x] [20-04](phases/20-visitor-experience-and-accessibility/20-04-PLAN.md) — Installed browser coverage and release rehearsal

[Phase 20 verification](phases/20-visitor-experience-and-accessibility/20-VERIFICATION.md) covers all five criteria, the four approved decisions and the [129-job rehearsal](phases/20-visitor-experience-and-accessibility/20-RESULTS.json). The [installed checks](phases/20-visitor-experience-and-accessibility/20-ZIP-ACCEPTANCE.md) include a calendar-client refresh. All 20 requirements are verified. Audit the milestone before archiving it or preparing a release.

## Progress

| Phase | Plans Complete | Status | Completed |
| --- | --- | --- | --- |
| 17. Multi-selection Show Listings | 3/3 | Complete | 2026-12-24 |
| 18. Show Listing Builder | 3/3 | Complete | 2026-12-25 |
| 19. Native WordPress Block | 3/3 | Complete | 2026-12-25 |
| 20. Visitor Experience and Accessibility | 4/4 | Complete | 2026-12-25 |
