# Phase 08: Archive Selection and Calendar Semantics - Research

**Researched:** 2026-10-14  
**Domain:** WordPress/PHP public iCalendar feed selection, iCalendar identity, and cancellation semantics  
**Confidence:** HIGH

<user_constraints>
## User Constraints (from CONTEXT.md)

### Locked Decisions

### Past-history cap and settings
- **D-01:** Keep the all-dates past-history cap independent of the existing RSS/iCalendar limit. Missing, blank, or zero means unlimited past history; a positive N selects the most recent N past shows and retains every ongoing and future show.
- **D-02:** Leave the setting blank by default. Place it in the existing Feeds settings section, directly below the all-dates URL and title.
- **D-03:** Label the numeric setting **Past shows to include**. Use this helper text exactly: “Leave blank or enter 0 to include all past shows. Ongoing and future shows are always included.”
- **D-04:** A multi-day show remains ongoing and outside the cap through its end date. Rank past multi-day shows by end date when selecting the most recent N; keep the resulting feed in deterministic chronological order.
- **D-05:** Past cancelled and sold-out shows count toward N like other past shows. The cap remains a firm bound on past shows.

### Calendar event identity and cancellations
- **D-06:** Give each included show a stable event identity that does not change when editable show details change. If an owner changes a cancelled show back to active, restore the same calendar event.
- **D-07:** Mark cancelled events using calendar-native cancellation status. Retain the show's original title, description/details, scheduled date and time, location, and show-page link; do not prefix the title with “Cancelled” or replace its details with a cancellation notice.
- **D-08:** Include sold-out shows and exclude deleted shows.

### the agent's Discretion
- Choose the settings storage and validation details, stable UID construction, standard iCalendar cancellation encoding, bounded query strategy, and deterministic tie-breakers, provided they satisfy these decisions and the roadmap criteria.
- Use authoritative iCalendar standards research to resolve protocol details; do not promise behavior every calendar client may handle differently.

### Deferred Ideas (OUT OF SCOPE)

None — discussion stayed within Phase 8 scope.
</user_constraints>

## Project Constraints (from AGENTS.md)

No repository-root `AGENTS.md` exists. The requester supplied these applicable directives: prefix shell commands with `rtk proxy`; use Plan mode for a discussion that needs user choices; in Default-mode discussion, ask numbered questions rather than selecting defaults. This phase is planning research, so the first directive governs its commands. [VERIFIED: requester-provided project instruction]

<phase_requirements>
## Phase Requirements

| ID | Description | Research Support |
|----|-------------|------------------|
| CAL-02 | The all-dates feed is unlimited by default and has an independent optional past-history cap; when capped, it still includes every ongoing and future show plus the most recent N past shows, without using the existing RSS/iCalendar limit. | Two-stage membership selection, end-date ranking, unique keyset pagination, settings validation, and complete-membership tests. |
| CAL-03 | The all-dates feed uses stable event identities, includes sold-out shows, marks cancelled shows as cancelled, and excludes deleted shows. | Persistent show-ID-derived UID, `STATUS:CANCELLED`, unchanged detail serialization, and status-transition tests. |
</phase_requirements>

## Summary

Implement the cap as an all-dates-only setting and selection pipeline. Treat a show as current when its end date is today or later; with a positive cap, first choose exactly the N latest past *show IDs* by end-date ranking, then page through the union of those IDs and all current shows in one unique ascending display order. This separates membership ranking from feed order, keeps ongoing multi-day events outside the cap, and prevents the legacy feed's limit from entering the path. The current all-dates query is already separate from the legacy `gigpress-ical` query, but it currently fetches all rows in one query. [VERIFIED: output/ical.php:85-130]

Use the immutable show primary key plus the canonical site host as the all-dates event UID namespace, such as `show-<show_id>@<canonical-host>`. This removes the current date-dependent identifier while retaining RFC 5545's domain-qualified uniqueness pattern. For cancellation, keep the current publication method and emit `STATUS:CANCELLED` on that VEVENT only; preserve its existing fields and UID. The public subscription has no organizer, attendee list, or revision state needed to send an RFC 5546 scheduling `METHOD:CANCEL` message. [CITED: https://www.rfc-editor.org/rfc/rfc5545.html] [CITED: https://www.rfc-editor.org/rfc/rfc5546.html]

**Primary recommendation:** Add the blank-default all-dates cap, select capped past IDs by descending end date, render the combined membership through ascending keyset pages, and serialize a show-ID-based UID with `STATUS:CANCELLED` only for cancelled records.

## Architectural Responsibility Map

| Capability | Primary Tier | Secondary Tier | Rationale |
|------------|-------------|----------------|-----------|
| Cap setting and validation | WordPress admin / settings | Database option storage | The existing Settings API form owns option submission and the plugin's settings array persists the value. [VERIFIED: gigpress.php:550-614; admin/settings.php:40-45] |
| Past/current membership decision | API / backend | Database / storage | PHP applies the history policy while SQL filters and orders stored show rows. [VERIFIED: output/ical.php:122-130] |
| Bounded ordered retrieval | Database / storage | API / backend | SQL supplies the ordered pages; PHP retains the cursor and appends serialized events. [CITED: https://dev.mysql.com/doc/refman/8.0/en/limit-optimization.html] |
| iCalendar identity and cancellation state | API / backend | Client calendar | The serializer writes UID and VEVENT status; calendar clients interpret the subscription without a client-specific guarantee. [VERIFIED: output/ical.php:133-187] [CITED: https://www.rfc-editor.org/rfc/rfc5545.html] |

## Standard Stack

### Core

| Library / platform | Version | Purpose | Why Standard |
|--------------------|---------|---------|--------------|
| Existing GigPress procedural PHP + WordPress Settings API | Existing project stack | Store and validate the cap, query show rows, render the public feed | The all-dates route, settings form, and feed serializer are already implemented in this stack. [VERIFIED: gigpress.php:461-492; admin/settings.php:3-151] |
| Existing WordPress `$wpdb` / MariaDB-compatible SQL | Existing project stack | Ordered show selection and bounded retrieval | Current all-dates selection already uses `$wpdb->get_results()` against the show table and joined lookup tables. [VERIFIED: output/ical.php:122-130] |
| RFC 5545 iCalendar | RFC 5545 | Persistent event UID and VEVENT cancellation status | UID is the persistent, globally unique component identifier; `CANCELLED` is a VEVENT status value. [CITED: https://www.rfc-editor.org/rfc/rfc5545.html] |

### Supporting

| Component | Purpose | When to Use |
|-----------|---------|-------------|
| Existing `tests/compat` WordPress/PHP harness | HTTP feed, parser, settings DOM, and matrix regression checks | Extend `ical-all-contract` and `settings-sections` for CAL-02/CAL-03. [VERIFIED: tests/compat/public-publishing.php:4-38; tests/compat/administration-settings.php:1-497] |
| MySQL `EXPLAIN` | Inspect the final query plan before any index decision | Run against the production-shaped all-dates selector and bounded-page query before proposing an index. [CITED: https://dev.mysql.com/doc/refman/8.0/en/using-explain.html] |

### Alternatives Considered

| Instead of | Could Use | Tradeoff |
|------------|-----------|----------|
| Keyset retrieval with a unique order | Offset pagination | Offset is simpler to write but is more exposed to shifting row boundaries and does not encode the required unique continuation key. [ASSUMED] |
| VEVENT `STATUS:CANCELLED` in the published feed | `METHOD:CANCEL` scheduling message | RFC 5546 CANCEL is for organizer-to-attendee scheduling messages and requires properties this public subscription does not have; do not change the feed method. [CITED: https://www.rfc-editor.org/rfc/rfc5546.html] |

**Installation:** No package installation is required. [VERIFIED: existing repository stack and Phase 08 scope]

## Architecture Patterns

### System Architecture Diagram

```mermaid
flowchart TD
  A[WordPress admin Feeds form] --> B[all-dates past cap option]
  B --> C[All-dates selector]
  D[Show table] --> E{show end date < today?}
  E -- current --> F[All ongoing and future membership]
  E -- past --> G[Rank by end date DESC and take N IDs]
  G --> H[Selected historical membership]
  F --> I[Combined membership]
  H --> I
  I --> J[Ascending keyset pages: start, end, time, show ID]
  J --> K[Shared iCalendar serializer]
  K --> L{show status cancelled?}
  L -- yes --> M[VEVENT with stable UID and STATUS:CANCELLED]
  L -- no --> N[VEVENT with same stable UID and normal status]
  M --> O[public gigpress-ical-all feed]
  N --> O
```

### Recommended Project Structure

Keep this phase inside the established files: the setting definition and its row remain in `admin/settings.php`; defaults stay in `admin/db.php`; settings validation and route registration stay in `gigpress.php`; all-dates selection and VEVENT serialization stay in `output/ical.php`; compatibility assertions extend `tests/compat/public-feeds.php` and `tests/compat/administration-settings.php`. [VERIFIED: admin/settings.php:3-151; admin/db.php:90-122; gigpress.php:461-492,550-614; output/ical.php:122-187]

### Pattern 1: Separate membership ranking from publication ordering

**What:** For an unlimited cap, membership is every non-deleted row. For a positive cap, first select past show IDs ordered by end date descending, then render selected past IDs plus every row whose end date is current or future. Page that fixed request-local membership in a distinct ascending display order. [ASSUMED]

**When to use:** Always for `gigpress-ical-all`; never reuse it for the existing upcoming-only feed. The current source keeps the two routes and selectors separate. [VERIFIED: output/ical.php:85-130]

**Current contract values that must remain explicit:**

DATA_X2mQ8kLp_START
```text
s.show_status != 'deleted'
ORDER BY s.show_date ASC, s.show_expire ASC, s.show_time ASC, s.show_id ASC
$limit = (!empty($gpo['rss_limit'])) ? $gpo['rss_limit'] : 100;
add_feed('gigpress-ical','gigpress_ical');
add_feed('gigpress-ical-all','gigpress_ical_all');
```
DATA_X2mQ8kLp_END

The first two lines are the present all-dates status predicate and deterministic display order; the third is legacy-only behavior; the final two are the two public route registrations. [VERIFIED: output/ical.php:92-95,122-130; gigpress.php:461-470]

**Implementation skeleton:**

```php
// Select capped historical IDs by end-date rank, then retain them in this request.
$pastIds = select_past_ids_by_end_date_desc($cap);

// Fetch every current row plus those selected IDs in pages using the last full
// display tuple as the next cursor. The ORDER BY ends in unique show_id.
while ($page = fetch_all_dates_page($pastIds, $cursor, $pageSize)) {
    foreach ($page as $show) render_all_dates_vevent($show);
    $cursor = last_display_tuple($page);
}
```

The page predicate must be lexicographic over the same four ascending columns as the `ORDER BY`: greater start date, then equal start date with greater end date, then equal end date with greater time, then equal time with greater show ID. The last element is mandatory because MySQL warns that ties not ordered by additional columns can change order with `LIMIT`. [VERIFIED: output/ical.php:126-127] [CITED: https://dev.mysql.com/doc/refman/8.0/en/limit-optimization.html]

Use an in-request list of past IDs, not an OFFSET value, so the cap applies once to exactly N past records. The historical rank must be `show_expire DESC` and then deterministic descending tie-breakers such as start date, time, and show ID; the final output remains the quoted ascending order above. This is the direct implementation of the locked end-date rule. [ASSUMED]

### Pattern 2: Stable UID with native cancellation status

**What:** Make the UID a deterministic identity for one stored show, independent of show date, title, description, location, link, and status. Use the current canonical site host on the right side to namespace numeric show IDs; preserve that UID on cancelled-to-active reversal. RFC 5545 makes UID the persistent globally unique identifier and describes a domain-qualified value as a recommended way to assure uniqueness. [CITED: https://www.rfc-editor.org/rfc/rfc5545.html]

DATA_H7vN3qRs_START
```text
$uid = ($noTime ? $startDate : $start) . '-' . (int) $show->show_id . '-' . (string) get_bloginfo('admin_email');
echo gigpress_ical_property('UID', $uid, 'text');
echo gigpress_ical_property('URL', $showdata['permalink'] ?? get_bloginfo('url'), 'uri');
echo gigpress_ical_property('METHOD', 'PUBLISH', 'text');
```
DATA_H7vN3qRs_END

The current UID contains the rendered start date/time, so a show-date edit changes identity; the serializer already emits URL and `METHOD:PUBLISH`. [VERIFIED: output/ical.php:144,174-176]

DATA_J4cT9wBx_START
```text
STATUS:CANCELLED
```
DATA_J4cT9wBx_END

Use this VEVENT property only when the stored show status is cancelled. RFC 5545 defines it as the native cancelled status for a VEVENT. Do not write a `METHOD:CANCEL` feed: RFC 5546's CANCEL flow is a scheduling message between organizer and attendees, whereas this route is a public published calendar. [CITED: https://www.rfc-editor.org/rfc/rfc5545.html] [CITED: https://www.rfc-editor.org/rfc/rfc5546.html]

The existing status switch provides the required status vocabulary without needing a new enum or a package.

DATA_F6rP1sZa_START
```text
case 'active':
case 'soldout' :
case 'cancelled' :
```
DATA_F6rP1sZa_END

[VERIFIED: gigpress.php:328-335]

For a cancelled event, emit `STATUS:CANCELLED` beside the usual `SUMMARY`, `DESCRIPTION`, `LOCATION`, `URL`, dates, and stable UID. On reactivation, omit the cancellation status and keep the UID. Do not add a title prefix or replace details: that is locked D-07. [VERIFIED: output/ical.php:170-185] [CITED: https://www.rfc-editor.org/rfc/rfc5545.html]

### Anti-Patterns to Avoid

- **Use `rss_limit` in the all-dates selector:** This violates CAL-02 and changes legacy behavior. The legacy query reads its limit separately, while the all-dates query has none today. [VERIFIED: output/ical.php:92-95,122-130]
- **Apply the cap after fetching and serializing current shows:** This can drop ongoing or future shows and makes large feeds unbounded in PHP. [ASSUMED]
- **Rank past shows by start date:** A multi-day show can be older by start but newer by end, contrary to D-04. [ASSUMED]
- **Use `OFFSET` as the continuation state:** It does not express a stable boundary; use the full unique display tuple. [ASSUMED]
- **Derive UID from date, email, title, or location:** Each can change through routine edits. [VERIFIED: output/ical.php:174-175]
- **Change VCALENDAR to `METHOD:CANCEL`:** This turns a published subscription into an iTIP scheduling message without its organizer/attendee semantics. [CITED: https://www.rfc-editor.org/rfc/rfc5546.html]

## Don't Hand-Roll

| Problem | Don't Build | Use Instead | Why |
|---------|-------------|-------------|-----|
| iCalendar escaping, folding, and date serialization | A replacement serializer | Existing `gigpress_ical_property()`, `gigpress_ical_fold_line()`, and date helpers | Existing code normalizes UTF-8 and text, folds at 75 octets, and terminates with CRLF; Phase 08 only adds status and stable identity. [VERIFIED: output/ical.php:3-83] |
| HTTP calendar parsing in tests | A new calendar-client simulation | Existing independent parser and anonymous HTTP harness | Existing tests parse the envelope, folds, UTF-8, dates, and events independently of the serializer. [VERIFIED: tests/compat/public-feeds.php:4-163] |
| Schema index before evidence | A speculative migration/index | `EXPLAIN` plus a production-shaped benchmark of the final query | MySQL exposes optimizer plans through EXPLAIN; LIMIT and ordering choices can materially change the plan. [CITED: https://dev.mysql.com/doc/refman/8.0/en/using-explain.html] [CITED: https://dev.mysql.com/doc/refman/8.0/en/limit-optimization.html] |

**Key insight:** This phase needs a small selector change and new assertions, not new dependencies or a replacement calendar stack. [VERIFIED: output/ical.php:3-187; tests/compat/public-feeds.php:108-163]

## Common Pitfalls

### Pitfall 1: Count current events against the past cap

**What goes wrong:** Ongoing or future events disappear when there are more than N total results.  
**Why it happens:** A single overall `LIMIT N` conflates historical membership with all-dates feed membership.  
**How to avoid:** Build past membership only when the cap is positive, then union it with unbounded current membership.  
**Warning signs:** A fixture with one ongoing show, one future show, and N historical rows returns fewer than N+2 IDs. [ASSUMED]

### Pitfall 2: Unstable ordering at a page boundary

**What goes wrong:** Events are duplicated or skipped when multiple rows share an ordering value.  
**Why it happens:** `LIMIT` does not make ties deterministic.  
**How to avoid:** Use the same complete unique order and cursor predicate in every page; include `show_id` as the final tie-breaker.  
**Warning signs:** Rows tied on date/end/time change relative order between repeated requests or across a forced small page size. [CITED: https://dev.mysql.com/doc/refman/8.0/en/limit-optimization.html]

### Pitfall 3: Mutating the UID when the event is edited

**What goes wrong:** Calendar applications receive an unrelated event instead of an update.  
**Why it happens:** Current UID composition includes start date/time.  
**How to avoid:** Key UID to the stored show identity and stable site namespace only.  
**Warning signs:** Editing date, time, title, venue, notes, URL, cancellation state, or sold-out state changes UID in a regression fixture. [VERIFIED: output/ical.php:174-175]

### Pitfall 4: Treat a public feed as an iTIP delivery channel

**What goes wrong:** `METHOD:CANCEL` is emitted without required scheduling participants and revision handling.  
**Why it happens:** Calendar cancellation terminology is conflated with VEVENT status.  
**How to avoid:** Retain publication mode and serialize `STATUS:CANCELLED` on cancelled records.  
**Warning signs:** A proposal adds ORGANIZER, ATTENDEE, or SEQUENCE solely to change the VCALENDAR method. [CITED: https://www.rfc-editor.org/rfc/rfc5546.html]

### Pitfall 5: Add an index before inspecting the final plan

**What goes wrong:** A migration is added for an unmeasured query shape or does not help the joined, ordered selector.  
**Why it happens:** The query's predicates, order, and cap shape have not stabilized.  
**How to avoid:** Capture `EXPLAIN` and elapsed-time evidence for unlimited, positive-cap, and multi-page fixtures first; only then decide whether an index needs a separately reviewed migration.  
**Warning signs:** A plan proposes DDL before the final selector exists. [VERIFIED: .planning/STATE.md:91-94] [CITED: https://dev.mysql.com/doc/refman/8.0/en/using-explain.html]

## Code Examples

### Stable all-dates VEVENT additions

```php
// Keep the field serializers and preserve their values.
$uid = gigpress_ical_all_uid($show); // show ID + canonical site-host namespace
echo gigpress_ical_property('UID', $uid, 'text');
if ($show->show_status === 'cancelled') {
    echo gigpress_ical_property('STATUS', 'CANCELLED', 'text');
}
```

The current serializer already uses the quoted status field on a show object and writes VEVENT fields through `gigpress_ical_property()`. The `cancelled` literal appears in the verified status switch above; the `STATUS:CANCELLED` property is RFC 5545. [VERIFIED: gigpress.php:328-335; output/ical.php:170-185] [CITED: https://www.rfc-editor.org/rfc/rfc5545.html]

### Bounded page continuation

```text
display order = (start_date ASC, end_date ASC, time ASC, show_id ASC)
next page = rows whose display tuple is strictly greater than the final tuple
```

This is a plan-level algorithm, not a public parameter or API. The repository's current all-dates order is quoted in Pattern 1; the full tuple is required for deterministic `LIMIT` results. [VERIFIED: output/ical.php:126-127] [CITED: https://dev.mysql.com/doc/refman/8.0/en/limit-optimization.html]

## State of the Art

| Old Approach | Current Approach | When Changed | Impact |
|--------------|------------------|--------------|--------|
| A date-dependent UID and no cancelled VEVENT status in the all-dates serializer | Show-ID-derived UID plus `STATUS:CANCELLED` for cancelled records | Phase 08 | Edits correlate to one event identity and cancellation is represented in calendar data. [ASSUMED] |
| One unbounded all-dates query | Positive-cap historical selection plus bounded chronological retrieval | Phase 08 | Bounded retrieval can preserve complete membership without changing the legacy feed. [ASSUMED] |

**Deprecated/outdated:** Do not use a date/time component in the all-dates UID; the present implementation does, and Phase 08 supersedes it. [VERIFIED: output/ical.php:174-175; Phase 08 CONTEXT.md D-06]

## Assumptions Log

| # | Claim | Section | Risk if Wrong |
|---|-------|---------|---------------|
| A1 | A numeric `show_id` plus canonical site host supplies a sufficiently stable UID namespace for this phase's editable-show contract. | Architecture Patterns | A site-host migration could alter identities; add persisted installation namespace only if that migration must also preserve subscriptions. |
| A2 | Internal keyset pages can be exercised by a deliberately small test page size without exposing a user-configurable feed parameter. | Validation Architecture | Tests might not prove cross-page behavior if the page boundary cannot be controlled. |
| A3 | Positive-cap membership can be held as request-local show IDs while output pages are fetched. | Architecture Patterns | A different SQL shape may be needed if production measurements expose a material cost. |

## Open Questions

1. **What is the measured cost and optimizer plan of the final selector on production-shaped data?**
   - What we know: The phase state requires a benchmark and plan inspection before any index. [VERIFIED: .planning/STATE.md:91-94]
   - What's unclear: Table volume, row distribution, and the final plan do not exist in repository evidence.
   - Recommendation: Add an early implementation checkpoint that records `EXPLAIN` and benchmark output for unlimited, capped, and multi-page shapes. Do not schedule an index migration unless that evidence justifies a separately scoped decision. [CITED: https://dev.mysql.com/doc/refman/8.0/en/using-explain.html]

2. **Should a site-domain migration also preserve event UID namespace?**
   - What we know: CAL-03 requires stability across editable show details, and RFC 5545 recommends a domain-qualified unique value. [CITED: https://www.rfc-editor.org/rfc/rfc5545.html]
   - What's unclear: Domain migration is outside the locked Phase 08 scope.
   - Recommendation: Use canonical host plus show ID now; do not add a new persisted UID namespace or schema migration unless the owner expands the identity promise. [ASSUMED]

## Environment Availability

| Dependency | Required By | Available | Version | Fallback |
|------------|-------------|-----------|---------|----------|
| Docker CLI | Disposable WordPress/MariaDB compatibility cells | ✓ | 29.8.2 | — |
| Docker Compose | Harness orchestration | ✓ | 5.5.0 | — |
| `jq` | Harness JSON contract | ✓ | 1.7.1 | — |
| Host PHP | Direct local PHP execution | ✗ | — | Existing containerized compatibility harness |

**Missing dependencies with no fallback:** None.  
**Missing dependencies with fallback:** Host PHP; use `tests/compat/run.sh` containers. [VERIFIED: environment probes, 2026-10-14]

## Validation Architecture

### Test Framework

| Property | Value |
|----------|-------|
| Framework | Repository-owned Bash, Docker, WordPress/PHP harness with PHP contract modules and `jq` assertions. [VERIFIED: tests/compat/run.sh:1740-1853] |
| Config file | `tests/compat/compose.yaml` and `tests/compat/run.sh`. [VERIFIED: tests/compat/run.sh:1740-1853] |
| Quick feed run | `rtk proxy bash tests/compat/run.sh cell --wp 7.1.3 --php 8.3 --scenario public-publishing --case ical-all-contract` [VERIFIED: tests/compat/run.sh:550-557,1754-1755] |
| Quick settings run | `rtk proxy bash tests/compat/run.sh cell --wp 7.1.3 --php 8.3 --scenario administration-workflows --case settings-sections` [VERIFIED: tests/compat/run.sh:1754,1822-1837] |
| Full suite command | `rtk proxy bash tests/compat/run.sh matrix --scenario public-publishing --case all --wp-lines 7.0,7.1 --wp-patches latest --php-supported upstream --php-min 8.3 --error-reporting E_ALL` [VERIFIED: tests/compat/run.sh:1037-1050] |

### Phase Requirements → Test Map

| Req ID | Behavior | Test Type | Automated Command | File Exists? |
|--------|----------|-----------|-------------------|-------------|
| CAL-02 | Blank/missing/zero is unlimited and independent of `rss_limit`; positive N includes N latest past-by-end-date plus all ongoing/future, with cancelled and sold-out counting toward N. | Integration + settings | Both quick commands | Extend existing cases |
| CAL-02 | Tie-safe end-date ranking and forced multi-page chronological retrieval contain every intended ID once, in final deterministic order. | Integration | Quick feed run | Extend `public-feeds.php` fixture |
| CAL-03 | Each event UID stays equal through edits to date/time, title, details, location, link, sold-out, cancellation, and cancellation reversal. | Integration | Quick feed run | Extend `public-feeds.php` parser assertions |
| CAL-03 | Cancelled events retain normal fields and add native status; sold-out remains present; deleted remains absent; legacy route/filter/`rss_limit` contract remains unchanged. | Regression/integration | Quick feed run | Existing legacy and all-dates assertions extendable |
| CAL-02 | Admin control has blank default, locked label/help copy, number behavior, and invalid submitted value retains previous storage with an error. | Settings DOM + Settings API | Quick settings run | Extend `administration-settings.php` |

The existing all-dates fixture already seeds a historical record, an ongoing record, a cancelled ongoing record, a deleted record, a future record, and sets legacy `rss_limit` to one before calling the public route. Extend this fixture rather than adding a second harness. [VERIFIED: tests/compat/public-feeds.php:405-454]

**Required new assertions:**

1. Seed more historical rows than a forced internal page size, including equal end-date/time ties and a multi-day record whose start date would yield the wrong result. Verify cap N chooses by end date, counts cancelled and sold-out past rows, excludes deleted, preserves all current rows, and returns the ascending complete ID list once. [ASSUMED]
2. Repeat the all-dates read with blank, absent, zero, and positive cap values; assert `rss_limit = 1` still changes only the legacy upcoming route. The existing all-dates case already asserts legacy selectors and shared limit do not affect it. [VERIFIED: tests/compat/public-feeds.php:419-451]
3. Capture an event by show ID, edit each mutable field in turn, toggle cancelled then active, and assert the UID stays equal, `STATUS:CANCELLED` appears only in the cancelled response, and ordinary fields stay visible in the cancelled response. [ASSUMED]
4. Extend `gigpress_public_feeds_parse_ical()` only if needed to preserve a parsed `STATUS` property; it already records arbitrary VEVENT properties by raw name. [VERIFIED: tests/compat/public-feeds.php:108-153]
5. Extend the settings group membership array and Settings API cases so the new control remains in Feeds and preserves existing unknown/falsey settings. [VERIFIED: tests/compat/administration-settings.php:251-330; gigpress.php:556-614]

### Sampling Rate

- **Per task commit:** Run the affected quick case: `ical-all-contract` for selector/serializer changes and `settings-sections` for option/UI changes. [VERIFIED: tests/compat/public-publishing.php:13-21; tests/compat/run.sh:1754-1755]
- **Per wave merge:** Run both quick commands. [ASSUMED]
- **Phase gate:** Run the full public-publishing matrix and review the recorded `EXPLAIN`/benchmark evidence; do not promise refresh timing or historical display in any calendar client. [VERIFIED: .planning/ROADMAP.md:217-222; .planning/STATE.md:91-94]

### Wave 0 Gaps

- [ ] Extend `tests/compat/public-feeds.php` with cap membership, end-date ranking, ties, forced pagination, UID edit stability, cancellation reversal, and cancelled-field preservation assertions.
- [ ] Extend `tests/compat/administration-settings.php` with default merge, field placement/order, exact copy, sanitizer, invalid input, and storage-preservation assertions for the cap.
- [ ] Add the early production-shaped `EXPLAIN` plus benchmark evidence step before any index decision; no index is a Wave 0 deliverable.

No new test framework or package is needed. [VERIFIED: tests/compat/public-publishing.php:4-38; tests/compat/run.sh:1751-1853]

## Security Domain

Security enforcement is enabled at ASVS level 1. [VERIFIED: .planning/config.json:20-42]

### Applicable ASVS Categories

| ASVS Category | Applies | Standard Control |
|---------------|---------|-----------------|
| V2 Authentication | No | The all-dates feed remains intentionally public. [VERIFIED: Phase 08 CONTEXT.md D-08 and Phase 07 route contract] |
| V3 Session Management | No | No session behavior changes. [ASSUMED] |
| V4 Access Control | Yes, admin setting only | Keep the field in the existing Settings API form and existing capability/nonce flow. [VERIFIED: admin/settings.php:68-149; gigpress.php:550-565] |
| V5 Input Validation | Yes | Accept blank or an unsigned integer within `PHP_INT_MAX`; reject non-scalars, negatives, floats, and invalid text while preserving prior storage and surfacing a settings error. Existing `rss_limit` validation supplies the pattern. [VERIFIED: gigpress.php:556-614] |
| V6 Cryptography | No | No credential or cryptographic operation is introduced. [ASSUMED] |

### Known Threat Patterns for WordPress/PHP Feed Surfaces

| Pattern | STRIDE | Standard Mitigation |
|---------|--------|---------------------|
| Invalid or oversized cap reaches SQL | Tampering / availability | Reuse Settings API scalar and bounded-integer validation; pass integer parameters through `$wpdb->prepare`. [VERIFIED: gigpress.php:556-614; output/ical.php:92-95] |
| Calendar property injection through retained cancellation details | Tampering | Continue routing title, description, location, UID, and status through `gigpress_ical_property()`; add status as a controlled literal only. [VERIFIED: output/ical.php:3-58,170-185] |
| Incorrect cancellation data loses original event information | Tampering | Add status only; preserve summary, description, location, URL, and dates as locked by D-07. [VERIFIED: output/ical.php:170-185; Phase 08 CONTEXT.md D-07] |
| UID exposes mutable admin email | Information disclosure | Replace the current date/email-derived UID with show ID plus canonical public host, avoiding admin-email disclosure in the all-dates UID. [VERIFIED: output/ical.php:174-175] [ASSUMED] |

## Sources

### Primary (HIGH confidence)

- Repository source cited inline: current all-dates and legacy queries, serializer, settings, status switch, route registration, and compatibility harness.
- [RFC 5545](https://www.rfc-editor.org/rfc/rfc5545.html) — UID persistence/uniqueness and VEVENT `STATUS:CANCELLED`.
- [RFC 5546](https://www.rfc-editor.org/rfc/rfc5546.html) — iTIP CANCEL message scope and required scheduling semantics.
- [MySQL LIMIT optimization](https://dev.mysql.com/doc/refman/8.0/en/limit-optimization.html) — deterministic ordering with LIMIT and ordered-index behavior.
- [MySQL EXPLAIN](https://dev.mysql.com/doc/refman/8.0/en/using-explain.html) — plan inspection before index changes.

### Secondary (MEDIUM confidence)

- Research-plan provider resolution selected Context7 for RFC questions, but the Context7 CLI was unavailable in this environment; the RFC Editor primary documents were fetched through WebSearch. [VERIFIED: research-plan output, 2026-10-14]

### Tertiary (LOW confidence)

- None beyond the implementation assumptions listed above.

## Metadata

**Confidence breakdown:**

- Standard stack: HIGH — current source and compatibility harness were opened; no package recommendation is made.
- Architecture: HIGH — selector boundaries follow locked decisions and current independent feed seam; pagination details have explicit assumptions.
- Pitfalls: HIGH — risks are tied to current query/UID code, the state benchmark requirement, or primary standards.
- Validation: HIGH — current case registry, parser, fixtures, and exact harness acceptance contracts were inspected.

**Research date:** 2026-10-14  
**Valid until:** 2026-11-13 (recheck if Phase 08 changes feed storage, route ownership, or selector structure first)
