# Roadmap: GigPress

## Milestones

- ✅ Previous compatibility and workflow delivery — Phases 1-5 (completed 2026-10-12)
- ✅ **v1.0 Security Follow-up** — Phases 6-8 complete (2026-12-21)

## Overview

The completed compatibility and workflow work remains recorded below. The v1.0 Security Follow-up validates the two CSV protections already applied to the final source, then adds a distinct all-dates iCalendar subscription without changing established upcoming subscriptions. The new subscription first becomes a stable public route with a clear link and independent contract; it then gains its optional past-history cap and durable event semantics for real calendar subscribers.

## Phases

- [x] **Phase 1: Compatibility Baseline and Menu Diagnosis** - Establish supported runtime metadata and warning-free core workflows. (completed 2026-10-04)
- [x] **Phase 2: Data and Upgrade Preservation** - Keep existing records, relationships, settings, and CRUD behavior usable through updates. (completed 2026-10-04)
- [x] **Phase 3: Administration Workflows** - Improve show entry, show-list management, and settings while keeping established behavior. (completed 2026-10-05)
- [x] **Phase 4: Public Publishing** - Make default show listings responsive and preserve public output and theme override contracts. (completed 2026-10-11)
- [x] **Phase 5: CSV Import/Export** - Improve task clarity and outcome feedback while preserving CSV behavior and protecting mutations. (completed 2026-10-12)
- [x] **Phase 6: CSV Import Security Revalidation** - Confirm the two fixed CSV security boundaries through the real import and administration paths. (completed 2026-10-14)
- [x] **Phase 7: All-Dates Subscription Contract** - Publish a separate site-wide iCalendar route and link while preserving the legacy upcoming feed. (completed 2026-10-14)
- [x] **Phase 8: Archive Selection and Calendar Semantics** - Give the all-dates feed its independent history policy and correct stable event behavior. (completed 2026-12-21)

## Phase Details

### Phase 1: Compatibility Baseline and Menu Diagnosis

**Goal**: Site owners can run GigPress on the selected WordPress and PHP support matrix, and the admin-menu warning is traced and resolved.
**Mode:** mvp
**Depends on**: Nothing (first phase)
**Requirements**: COMP-01, COMP-02, COMP-03, COMP-04
**Success Criteria** (what must be TRUE):
  1. A controlled late-menu fixture reproduces the exact `separator-gigpress` key and the diagnostic identifies that fixture callback; GigPress's own equivalent late `separator-gp` mutation is corrected and this checkout's admin menu is warning-free on the supported WordPress/PHP matrix. The unavailable live site's callback identity is recorded as unprovable from repository evidence and is not inferred from the fixture.
  2. Site owners can activate GigPress and complete its existing administration, public-display, feed, and CSV workflows on WordPress 7.0 and the latest 7.1 release with PHP 8.3 and every newer PHP branch still supported upstream at validation time, without PHP warnings or fatal errors.
  3. Plugin metadata and readme declare WordPress 7.0 and PHP 8.3 minimums; the tested-up-to value names only a WordPress release that has passed compatibility checks.
  4. On an already-active site below PHP 8.3, GigPress remains active but loads no normal modules, hooks, functions, or workflows; only a persistent plugin-manager compatibility notice is registered, and normal behavior resumes automatically without that notice on PHP 8.3+.

**Plans**: 5/5 plans complete

Plans:
**Wave 1**
- [x] 01-01-PLAN.md — Remove PHP 8 parser blockers, then build the OrbStack-backed activation tracer, matrix runner, workflow probes, controlled runtime-floor fixture, and reusable real-plugin assertions.

**Wave 2** *(blocked on Wave 1 completion)*
- [x] 01-02-PLAN.md — Reproduce and attribute the exact warning key in a controlled fixture, then document the repository-evidence boundary.
- [x] 01-03-PLAN.md — Declare the WordPress 7.0/PHP 8.3 support floor and implement the active-but-inert runtime contract on Plan 01-01's parser-safe baseline.

**Wave 3** *(blocked on Wave 2 completion)*
- [x] 01-04-PLAN.md — Replace late menu mutation with pure ordering and standard-order fallback.

**Wave 4** *(blocked on Wave 3 completion)*
- [x] 01-05-PLAN.md — Run the full compatibility matrix and publish evidence-backed metadata.

**UI hint**: yes
**Research flags**: Reproduce the reported WordPress 7.1.2/PHP 8.2 warning as diagnostic context, inspect the final menu arrays and active ordering callbacks, verify the active-but-inert below-floor guard, and run the supported WordPress/PHP matrix through OrbStack's Docker-compatible Compose runtime. PHP 8.2 is not a support target and host PHP is not required.

### Phase 2: Data and Upgrade Preservation

**Goal**: As a site owner, I want to update GigPress while preserving existing records, relationships, settings, and show-management workflows, so that I can upgrade without data loss or disrupting routine show management.
**Mode:** mvp
**Depends on**: Phase 1
**Requirements**: DATA-01, DATA-02
**Success Criteria** (what must be TRUE):
  1. After updating GigPress, existing show, artist, venue, and tour records, their IDs and relationships, and saved settings remain present and usable without data loss.
  2. Site owners can create, edit, copy, trash, and restore shows and continue managing their artist, venue, and tour relationships using the existing data model.

**Plans**: 4/4 plans complete

Plans:
**Wave 1**
- [x] 02-01-PLAN.md — Establish a safe representative 1.4-to-1.6 upgrade with retry and failure gating

**Wave 2** *(blocked on Wave 1 completion)*
- [x] 02-02-PLAN.md — Preserve the remaining 1.0–1.5 upgrade paths and the 1.6 steady state
- [x] 02-03-PLAN.md — Preserve show lifecycle behavior and protect artist, venue, and tour relationships

**Wave 3** *(blocked on Wave 2 completion)*
- [x] 02-04-PLAN.md — Aggregate preservation checks across supported WordPress and PHP versions

**Research flags**: Inventory historical schema versions and upgrade branches; verify representative existing databases, settings, statuses, IDs, relationships, and linked records. Keep schema changes out of scope unless evidence requires a separately versioned migration.

### Phase 3: Administration Workflows

**Goal**: As a site owner, I want to enter show dates and times, manage show lists, and find settings with clearer guidance, so that I can complete routine show administration while preserving established behavior.
**Mode:** mvp
**Depends on**: Phase 2
**Requirements**: ADMIN-01, ADMIN-02, ADMIN-03, UX-01
**Success Criteria** (what must be TRUE):
  1. Site owners can distinguish show date, optional time, multi-day, and expiration fields; invalid values receive field-specific text feedback and remain available for correction.
  2. Site owners can filter shows by scope, artist, tour, venue, sort, and page size; filter choices stay visible through filtering and pagination, bulk actions affect only selected shows, and the result is reported.
  3. Site owners can find settings in clear groups with contextual help, while existing option keys, saved values, and setting meanings remain usable.
  4. Changed administration controls have associated labels and semantic table headings where applicable, work by keyboard, and provide text-based success and error feedback.

**Plans**: 4/4 plans complete in 3 waves
**Wave 1**
- [x] 03-01-PLAN.md — Show entry, correction, and safe retry with administration harness support.

**Wave 2** *(blocked on Wave 1 completion)*
- [x] 03-02-PLAN.md — Six settings sections and protected option saves.
- [x] 03-03-PLAN.md — Retained list navigation and confirmed selected trash actions.

**Wave 3** *(blocked on Wave 2 completion)*
- [x] 03-04-PLAN.md — Disposable browser fixture and supported runtime evidence.

**UI hint**: yes

### Phase 4: Public Publishing

**Goal**: As a site owner, I want to publish readable show listings while existing public displays, feeds, and theme customizations continue to work, so that visitors can find upcoming shows without breaking the site's existing integrations.
**Mode:** mvp
**Depends on**: Phase 2
**Requirements**: PUB-01, PUB-02
**Success Criteria** (what must be TRUE):
  1. Existing shortcodes, widgets, related-post displays, RSS feeds, and iCalendar feeds continue to work with their established output contracts after the update.
  2. The bundled show listing is readable at a 320 CSS-pixel viewport without page-level horizontal scrolling, with existing show details and links available.
  3. Child-theme, parent-theme, and `wp-content/gigpress-templates` overrides continue to resolve with their existing filenames, variables, and CSS hooks.

**Plans**: 5/5 plans complete

Plans:
**Wave 1**
- [x] 04-01-PLAN.md — Migrated publishing tracer and recognized data states

**Wave 2** *(blocked on Wave 1 completion)*
- [x] 04-02-PLAN.md — Bundled responsive layout and template override isolation

**Wave 3** *(blocked on Wave 2 completion)*
- [x] 04-03-PLAN.md — HTML and JSON-LD destination encoding

**Wave 4** *(blocked on Wave 3 completion)*
- [x] 04-04-PLAN.md — RSS/iCalendar serialization and supported matrix evidence

**Wave 5** *(blocked on Wave 4 completion)*
- [x] 04-05-PLAN.md — Final source evidence refresh and browser acceptance checkpoint

**UI hint**: yes
**Research flags**: Verify real theme override layouts and resolver order; check RSS XML and iCalendar output against representative and hostile values, including punctuation and newlines, without applying HTML escaping to machine-readable formats. Exercise these surfaces on populated migrated Phase 02 fixtures; the Phase 02 full-workflow cells used fresh databases.

### Phase 5: CSV Import/Export

Required inherited review fixes: [CSV review follow-ups](CSV-REVIEW-FOLLOWUPS.md) (CR-04, CR-05, CR-07).

**Goal**: Site owners can understand import/export tasks and their results while CSV exchanges retain established behavior and unsafe mutations are rejected.
**Mode:** mvp
**Depends on**: Phases 2 and 3
**Requirements**: CSV-01, CSV-02
**Success Criteria** (what must be TRUE):
  1. Site owners can import and export using the existing GigPress columns, supported filters, related-post option, and row-handling behavior.
  2. Import and export screens clearly label each task and report actionable results, including imported, duplicate, skipped, or rejected row counts and applicable reasons.
  3. Invalid inputs on changed administration and import/export paths are rejected with text feedback; unauthorized or nonce-invalid mutations do not change records, and output is safely encoded for its destination.

**Plans**: 5/5 plans complete in 4 waves

Plans:
**Wave 1**
- [x] 05-01-PLAN.md — Establish a populated migrated CSV tracer, shared contracts and recognized-version round trips.

**Wave 2** *(blocked on Wave 1 completion)*
- [x] 05-02-PLAN.md — Complete import validation, real upload protection, truthful results and safe retries.

**Wave 3** *(blocked on Wave 2 completion)*
- [x] 05-03-PLAN.md — Deliver matching export counts/filters and the stacked Import/Export screen with exact-value guidance.
- [x] 05-04-PLAN.md — Confirm and verify tour conversion with recoverable, conflict-aware retries.

**Wave 4** *(blocked on Wave 3 completion)*
- [x] 05-05-PLAN.md — Produce final-source compatibility evidence and owned browser acceptance fixtures.

**UI hint**: yes
**Research flags**: Use representative CSV fixtures to verify duplicate/invalid rows, partial failures, row counts and reasons, spreadsheet safety, and import/export round trips while retaining current column and filter behavior. Run import/export on populated migrated Phase 02 fixtures to complete the deferred migration integration check.

### Phase 6: CSV Import Security Revalidation

**Goal**: Site owners can import CSV data safely while retaining literal artist names and accepted URL values.
**Depends on**: Phase 5 (completed)
**Requirements**: SEC-01, SEC-02
**Success Criteria** (what must be TRUE):
  1. An authorized administrator can import an artist name containing markup and later see the exact stored characters as inert text in the Artists administration table.
  2. A CSV row with a malformed or unsupported nonblank Artist URL, Venue URL, Ticket URL, or External URL is rejected before it changes show or related records, and the site owner is told which column caused the rejection.
  3. Blank optional URL fields remain valid, and an accepted absolute HTTP(S) URL keeps its exact stored value through the existing CSV import and administration paths.
  4. CSV import and the affected administration actions retain their established capability and nonce protections.

**Plans**: 1/1 plans complete

Plans:
- [x] 06-01-PLAN.md — Close exact hostile-name storage and explicit blank-URL acceptance evidence in the owned CSV workflow harness.

### Phase 7: All-Dates Subscription Contract

**Goal**: Site owners can publish and share a distinct all-dates iCalendar subscription while current upcoming subscriptions keep their established behavior.
**Depends on**: Phase 5 (completed)
**Requirements**: CAL-01
**Success Criteria** (what must be TRUE):
  1. A site owner can use a stable, public, site-wide all-dates iCalendar URL containing every non-deleted historical, ongoing, and future show.
  2. GigPress settings show a selectable all-dates feed URL with a Copy button and a separate calendar-title control. The title defaults to the current WordPress site title followed by “All dates” until customized.
  3. When “Make the GigPress RSS feed discoverable” is enabled, page metadata advertises the all-dates feed. The “Show RSS and iCalendar subscription links” setting does not hide the admin URL or disable this metadata.
  4. Site owners can place a shortcode to show an all-dates link where they choose. The link is absent from the default public show-list footer and renders when manually placed regardless of the existing subscription-links setting.
  5. Existing `gigpress-ical` subscriptions retain their route, upcoming-only membership, filters, and shared RSS/iCalendar limit behavior.

**Plans**: 3/3 plans complete

Plans:
**Wave 1**
- [x] 07-01-PLAN.md — Publish the anonymous all-dates feed and lock its contract beside the unchanged legacy route.

**Wave 2** *(blocked on Wave 1 completion)*
- [x] 07-02-PLAN.md — Add the dynamic all-dates title plus selectable admin URL and resilient Copy control.

**Wave 3** *(blocked on Wave 2 completion)*
- [x] 07-03-PLAN.md — Add `rss_head` discovery and the owner-placed shortcode while keeping default footers untouched.

**UI hint**: yes

### Phase 8: Archive Selection and Calendar Semantics

**Goal**: Site owners can control how much past history the all-dates feed publishes, and calendar subscribers receive stable, meaningful events.
**Depends on**: Phase 7
**Requirements**: CAL-02, CAL-03
**Success Criteria** (what must be TRUE):
  1. The all-dates feed has its own optional past-history setting: missing, blank, or zero keeps all past shows, and it never reads or changes the existing RSS/iCalendar limit.
  2. With a positive past-history cap, the feed includes the most recent N past shows plus every ongoing and future show, in deterministic chronological order.
  3. Subscribers receive one stable event identity per included show even when editable show details change; sold-out shows remain included, cancelled shows are marked cancelled, and deleted shows are excluded.
  4. Large all-dates subscriptions return their complete intended membership across bounded retrieval pages without duplicate or missing events at page boundaries.
  5. A calendar user can subscribe with the public all-dates URL and observe the returned event and cancellation state, without GigPress claiming a client-specific refresh or history-display guarantee.

**Plans**: 3/3 plans complete
**Wave 1**
- [x] 08-01-PLAN.md — Add the independent blank-default history cap to Feeds settings with strict storage validation.
- [x] 08-02-PLAN.md — Preserve stable all-dates event identity and native cancellation semantics while isolating the legacy feed.

**Wave 2**
- [x] 08-03-PLAN.md — Apply capped membership through bounded keyset pages and record production-shaped query evidence.

## Progress

| Phase | Plans Complete | Status | Completed |
|-------|----------------|--------|-----------|
| 1. Compatibility Baseline and Menu Diagnosis | 5/5 | Complete    | 2026-10-04 |
| 2. Data and Upgrade Preservation | 4/4 | Complete    | 2026-10-04 |
| 3. Administration Workflows | 4/4 | Complete    | 2026-10-05 |
| 4. Public Publishing | 5/5 | Complete    | 2026-10-11 |
| 5. CSV Import/Export | 5/5 | Complete    | 2026-10-12 |
| 6. CSV Import Security Revalidation | 1/1 | Complete    | 2026-10-14 |
| 7. All-Dates Subscription Contract | 3/3 | Complete    | 2026-10-14 |
| 8. Archive Selection and Calendar Semantics | 3/3 | Complete    | 2026-12-21 |
