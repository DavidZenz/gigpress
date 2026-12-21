# Project Research Summary

**Project:** GigPress v1.0 Security Follow-up  
**Domain:** Procedural WordPress publishing plugin: CSV-import safety and public iCalendar feeds
**Researched:** 2026-10-13  
**Confidence:** MEDIUM

## Executive Summary

GigPress is completing a focused milestone with two already implemented CSV-import safeguards and one new publishing capability. The security work retains imported artist names and accepted URL values exactly, while escaping artist text at the Artists admin HTML sink and rejecting malformed optional URLs before a CSV row can write related records. CAL-01 is a separate, site-wide iCalendar subscription that publishes every non-deleted historical and future show. Existing `gigpress-ical` subscriptions remain upcoming-only, filtered where they already are, and governed by their existing `rss_limit` behavior.

Use WordPress core and the established serializer; add neither a calendar package nor a service. Register a distinct feed, give it a dedicated archive-cap setting, and expose a clearly labelled all-dates subscription link only on unfiltered site-wide subscription surfaces. Default archive membership is unlimited, but implementation work must be bounded: keyset-page a deterministic chronological query and serialize each page. A positive cap applies only to past shows; retain every ongoing and future show and include the most recent N past shows. The high risks are silently changing the legacy feed, treating unlimited as an unbounded result set, mutable iCalendar identities that duplicate rescheduled shows, status ambiguity for cancelled shows, and overpromising what calendar clients retain or refresh.

## Key Findings

### Recommended Stack

No stack or database-product change is warranted. WordPress 7.0+ and PHP 8.3+ supply the needed output escaping, validation, custom-feed registration, settings, SQL preparation, and rendering support. The existing WordPress database layer and RFC 5545 serializer remain the right foundations.

**Core technologies:**

- **WordPress `esc_html()`**: render stored artist names as inert HTML text at the final Artists-table sink.
- **WordPress `wp_parse_url()`, `esc_url_raw()`, and `esc_url()`**: validate and preserve accepted CSV URL literals, then escape URLs when displayed.
- **WordPress `add_feed()` and Settings API**: register the separate archive URL and persist an independent archive cap.
- **`$wpdb->prepare()` plus bounded `get_results()` pages**: perform fixed-shape keyset queries without materializing an unlimited archive at once.
- **Existing `output/ical.php` serializer**: retain established TEXT escaping, CRLF folding, UTF-8 handling, all-day/multi-day date handling, and calendar headers.

### Expected Features

**Must have:**

- **SEC-01 / CR-01:** hostile imported artist-name markup is inert in the actual Artists admin table; stored text remains literal.
- **SEC-02 / WR-01:** blank optional URL values remain valid; nonblank Artist URL, Venue URL, Ticket URL, and External URL values must be unchanged absolute HTTP(S) URLs, with column-specific rejection and no writes for rejected rows.
- **CAL-01 endpoint:** a stable, public `gigpress-ical-all`-style feed URL containing every non-deleted historical and future show, while the current upcoming feed retains its route, query predicates, links, filters, headers, and `rss_limit` semantics.
- **Independent archive cap:** `ical_all_limit` is missing/blank/zero for unlimited past history; a positive integer includes the most recent N past shows plus every ongoing and future show, emitted in chronological order. It never reads, changes, or falls back to `rss_limit`.
- **Subscription link:** the unfiltered public list and sidebar subscription surfaces show a distinct label such as “All dates iCalendar” alongside the established upcoming iCal link. Existing filtered and theme-override behavior remains compatible.
- **Calendar semantics:** include active, sold-out, cancelled, and other non-deleted legacy shows; emit `STATUS:CANCELLED` for cancelled events; exclude deleted shows.

**Defer:** URL repair, external reachability checks, broad HTML-sink review, server-side URL fetching, filtered all-dates feeds, provider accounts, analytics, scheduled static exports, cache/job infrastructure, client-specific workarounds, and a subscription-UI redesign. Add a database index only after a production-shaped `EXPLAIN` and benchmark of the finalized all-dates query show it is required.

### Architecture Approach

The security work stays at two existing boundaries: `gigpress_csv_validate_record()` prepares or rejects a CSV row before `gigpress_csv_persist_record()` can write; `gigpress_artists()` escapes names only at the HTML text sink. CAL-01 adds a separate public path rather than a mode switch on the legacy callback. It uses fixed SQL, a persisted numeric setting, and a typed keyset cursor; it accepts no request-controlled selection filters.

**Major components:**

1. **`admin/csv.php` and `admin/artists.php`** — retain the implemented pre-persistence URL validation and late HTML escaping, verified through the real CSV workflow and renderer.
2. **`gigpress.php` / feed constants** — register the independent archive callback and canonical HTTP(S)/`webcal` URLs, flushing rewrites only through the established lifecycle.
3. **`admin/db.php` and `admin/settings.php`** — default, merge, sanitize, and describe `ical_all_limit` without changing the legacy `rss_limit` contract.
4. **`output/ical.php`** — query/iterate the archive separately, reuse serialization helpers, and give archive events a stable identity and explicit cancellation status.
5. **Public templates and compatibility fixtures** — display the all-dates link only where it is site-wide and prove feed membership, legacy preservation, cap behavior, pagination, and real-client acceptance.

### Critical Pitfalls

1. **Changing the legacy feed or borrowing `rss_limit`** — use a named second route, separate callback, constants, setting, and tests. Set legacy `rss_limit` to 1 in fixtures while proving an unset archive cap still returns more than 100 events.
2. **Implementing unlimited as one unbounded query** — fetch a fixed page, serialize and release it, then continue with a lexicographic keyset cursor ordered by `show_date`, `show_expire`, `show_time`, `show_id`. Apply the configured history cap only to expired shows; never stop retrieval of ongoing or future shows when that past-show count is reached.
3. **Mutable `VEVENT` UIDs** — for the new feed, build UID from immutable `show_id` plus a stable site-controlled namespace only. Never derive it from date, time, title, or administrator email. Do not claim `SEQUENCE` or `LAST-MODIFIED` semantics without a reliable revision field.
4. **Collapsing cancelled, sold-out, and deleted states** — include all non-deleted events, map cancelled to `STATUS:CANCELLED`, retain sold-out events without inventing an iCalendar status, and explain that hard deletion cannot guarantee client-side removal.
5. **Treating a successful download as universal subscription support** — validate endpoint membership separately, then manually subscribe in Apple Calendar and a web client. Calendar applications control refresh timing and historical visibility.

## Implications for Roadmap

### Phase 1: Revalidate the CSV security fixes

**Rationale:** SEC-01 and SEC-02 are implemented in `47285be`; they need final-source evidence before adding a related public publishing feature.

**Delivers:** Real workflow evidence that raw artist values render inert in the Artists table; invalid optional URLs identify the failing column and produce no writes; valid HTTP(S) values survive storage and export unchanged.

**Addresses:** SEC-01, SEC-02, rejected-row isolation, and exact-value preservation.

**Avoids:** storage-time encoding, URL auto-repair, and tests that bypass the actual renderer or persistence path.

### Phase 2: Establish the separate archive-feed contract and settings

**Rationale:** The public URL, independent cap semantics, and legacy-feed preservation define the feature boundary before query extraction or template work.

**Delivers:** A new named feed and constants, `ical_all_limit` defaults/sanitization/UI, canonical site-wide URL, and regressions demonstrating that `gigpress-ical`, its date filter, and `rss_limit` are unchanged.

**Addresses:** CAL-01 endpoint identity, unlimited default, optional cap, and stable user-facing link contract.

**Avoids:** query flags on the legacy endpoint, cap fallback to 100, filtered archive variants, and request-derived archive selection.

### Phase 3: Build scalable all-dates selection and correct event semantics

**Rationale:** An unlimited product promise requires bounded implementation work and deterministic membership before release tests can be trusted.

**Delivers:** Fixed-shape, keyset-paged all-dates retrieval; most-recent-N past selection with complete ongoing/future membership; deterministic ascending order; stable new-route UID generation; and `STATUS:CANCELLED` handling while retaining valid legacy serialization.

**Addresses:** Complete historical/future membership, cap semantics, row uniqueness at page boundaries, cancellation status, and reschedule reconciliation.

**Avoids:** unbounded `get_results()`, offset paging, UID changes on editable fields, and ambiguous event status.

### Phase 4: Publish, verify, and accept the subscription

**Rationale:** Feed correctness includes the public link, template compatibility, endpoint validity, and observed client behavior.

**Delivers:** Clearly labelled all-dates links in unfiltered bundled templates, preserved override/filtered surfaces, coverage with more than 100 rows and multiple pages, plus recorded Apple Calendar and one web-client subscription observations.

**Addresses:** discoverability, public URL stability, full membership verification, and bounded calendar-client acceptance.

**Avoids:** representing a download as a subscription, claiming instant refresh, or promising that every client displays all historical events.

### Phase Ordering Rationale

- The verified CSV fixes are an independent active requirement and should remain isolated from feed changes.
- The feed’s externally visible contract and cap semantics must be locked before implementing the query, so retrieval cannot inherit legacy defaults.
- Deterministic retrieval, identity, and status mapping form one correctness layer; template/client work depends on it.
- Release acceptance follows parser and membership checks because client behavior can expose limitations outside GigPress’s control.

### Research Flags

**Needs deeper research during planning:**

- **Phase 3:** inspect the final query plan with production-shaped volume before selecting a composite index; benchmark memory, rows examined, time to first byte, and total time at 101, 1,000, and 10,000 archive rows.
- **Phase 4:** validate actual Apple Calendar and web-client subscription behavior, historical-date navigation, cancellation refresh, and deletion observation. These are release observations, not guaranteed cross-client contracts.

**Standard patterns (skip research-phase):**

- **Phase 1:** WordPress late escaping and allowlist validation are already specified and implemented.
- **Phase 2:** `add_feed()`, Settings API sanitization, and legacy-route regression testing have clear local seams and official documentation.

## Confidence Assessment

| Area | Confidence | Notes |
|---|---|---|
| Stack | MEDIUM | Official WordPress/PHP/IETF documentation and local seams support the no-dependency design; batching and index decisions remain engineering judgment. |
| Features | HIGH | SEC-01, SEC-02, and the CAL-01 scope and cap requirements are explicit in PROJECT.md and source inspection. |
| Architecture | MEDIUM | Local call paths, feed registration, settings, templates, and serializer are identified; large-archive operating limits need measured validation. |
| Pitfalls | MEDIUM | RFC 5545 and official client documentation support UID/status/client limits; client behavior varies by implementation and refresh time. |

**Overall confidence:** MEDIUM

### Gaps to Address

- **Cap selection policy:** Resolved by the user: a positive limit applies only to past shows and keeps the most recent N past shows; all ongoing and future shows remain included. Emit the resulting set in the deterministic chronological order.
- **Index threshold:** Do not add an index by intuition. Capture `EXPLAIN` and benchmark the final keyset query against an archive resembling the largest supported deployment.
- **Revision metadata:** The current model lacks a trustworthy per-show revision counter/timestamp for `SEQUENCE` or `LAST-MODIFIED`; stable UID is required now, richer revision semantics need a separate data-model decision.
- **Hard deletion:** A deleted item can remain in a subscribed client until that client refreshes and reconciles. For a withdrawal that must propagate, keep the show as cancelled long enough for normal client refresh.
- **Client acceptance:** Apple source evidence for refresh/deletion is limited in the reports, and Google/Outlook historical display varies. Record observed results without defining an SLA.

## Sources

### Primary

- [WordPress Escaping Data](https://developer.wordpress.org/apis/security/escaping/), [Validating Data](https://developer.wordpress.org/apis/security/data-validation/), [`add_feed()`](https://developer.wordpress.org/reference/functions/add_feed/), [`$wpdb->prepare()`](https://developer.wordpress.org/reference/classes/wpdb/prepare/), and [`$wpdb->get_results()`](https://developer.wordpress.org/reference/classes/wpdb/get_results/).
- [RFC 5545: iCalendar](https://datatracker.ietf.org/doc/html/rfc5545) — `VEVENT`, UID persistence, status values, and date semantics.
- [RFC 7986](https://datatracker.ietf.org/doc/html/rfc7986) — advisory refresh interval and public-calendar polling constraints.
- Local implementation evidence: `admin/artists.php`, `admin/csv.php`, `gigpress.php`, `output/ical.php`, `admin/db.php`, `admin/settings.php`, subscription templates, and compatibility fixtures.

### Supporting

- [WordPress `esc_html()`](https://developer.wordpress.org/reference/functions/esc_html/), [`esc_url_raw()`](https://developer.wordpress.org/reference/functions/esc_url_raw/), [`esc_url()`](https://developer.wordpress.org/reference/functions/esc_url/), and [`wp_parse_url()`](https://developer.wordpress.org/reference/functions/wp_parse_url/).
- [PHP `parse_url()` manual](https://www.php.net/manual/en/function.parse-url.php), [OWASP XSS Prevention](https://cheatsheetseries.owasp.org/cheatsheets/Cross_Site_Scripting_Prevention_Cheat_Sheet), and [OWASP Input Validation](https://cheatsheetseries.owasp.org/cheatsheets/Input_Validation_Cheat_Sheet.html).
- [Apple Calendar subscriptions](https://support.apple.com/guide/calendar/subscribe-to-calendars-icl1022/mac), [Google Calendar URL subscriptions](https://support.google.com/calendar/answer/37100), and [Outlook subscriptions](https://support.microsoft.com/en-us/outlook/import-or-subscribe-to-a-calendar-in-outlook-com-or-outlook-on-the-web).

---
*Research completed: 2026-10-13*  
*Ready for roadmap: yes*
