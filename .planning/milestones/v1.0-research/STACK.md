# Technology Stack

**Project:** GigPress v1.0 Security Follow-up

**Researched:** 2026-10-13

**Scope:** CR-01 and WR-01 in the existing CSV-import fix (commit `47285be`)
**Confidence:** MEDIUM — current official WordPress and PHP documentation was cross-checked; the project’s declared compatibility levels were verified in source.

## Recommended Stack

### Core Framework

| Technology | Version | Purpose | Why |
|---|---:|---|---|
| WordPress core | 7.0+ (project requirement) | Rendering, URL parsing, URL cleaning, and context-aware output escaping | Keep the existing core APIs. They satisfy both findings without introducing a dependency or changing the plugin’s supported platform. `esc_html()` makes CSV-derived artist labels inert when emitted as table text; it does not require changing the stored label. |
| PHP | 8.3+ (project requirement) | Runtime for the existing typed CSV validation helper | Keep PHP 8.3+; the fix uses only standard language features and WordPress APIs already available in the project’s supported environment. |

### Database

| Technology | Version | Purpose | Why |
|---|---:|---|---|
| Existing WordPress database layer | Host WordPress installation | Persist artist, venue, and show fields after validation | No schema or database dependency change is needed. CR-01 is solved at the HTML output boundary, and WR-01 rejects invalid CSV values before the existing persistence path runs. |

### Infrastructure

| Technology | Version | Purpose | Why |
|---|---:|---|---|
| None added | — | — | These are in-process validation and output-encoding changes. A URL fetcher, network service, browser library, or WAF would add scope without addressing the local CSV-to-database boundary. |

### Supporting Libraries

| Library / API | Version | Purpose | When to Use |
|---|---:|---|---|
| `esc_html()` | WordPress core; introduced in 2.8.0 | Escape artist-name text at the Artists admin-table output sink | Use for CR-01 exactly where the label is written between the table-cell tags. The WordPress handbook recommends escaping late; this keeps stored CSV text unchanged while treating markup characters as text. |
| `wp_parse_url()` | WordPress core; introduced in 4.4.0 | Decompose a candidate URL to prove it has a scheme and host | Use as one validation predicate for nonempty CSV URL fields. It is a parser, so pair it with the explicit scheme allowlist and cleaning equality check. |
| `esc_url_raw( $value, array( 'http', 'https' ) )` | WordPress core; introduced in 2.8.0 | Apply WordPress URL cleaning with the exact allowed protocol set | Use during WR-01 validation and accept only when its result equals the original value. This rejects inputs that core would modify, preserving accepted absolute HTTP(S) values byte-for-byte for persistence. |
| `esc_url()` | WordPress core; introduced in 2.8.0 | Escape an accepted URL when later emitted in an HTML attribute | Continue to use at link output. `esc_url_raw()` is for database/redirect handling and is not the display escape function. |

## Concrete Validation Contract

For each nonempty **Artist URL**, **Venue URL**, **Ticket URL**, and **External URL** CSV value:

1. Reject ASCII control or whitespace characters and backslashes before parsing.
2. Parse with `wp_parse_url()`; require an array containing both a nonempty `scheme` and `host`.
3. Require `strtolower( $parts['scheme'] )` to be exactly `http` or `https`, using strict comparison.
4. Require `esc_url_raw( $value, array( 'http', 'https' ) ) === $value`.
5. Persist the original `$value` only after all predicates pass. Blank values remain allowed.

This is validation rather than lossy repair, which matches the requirement that accepted absolute HTTP(S) URLs remain unchanged. PHP’s manual explicitly warns that `parse_url()` is not a validator and can accept partial or malformed input; the explicit WordPress-core predicates are therefore required around parsing.

## Alternatives Considered

| Category | Recommended | Alternative | Why Not |
|---|---|---|---|
| Artist-name handling | `esc_html()` at table output | Sanitize or HTML-encode before storing | Early transformation changes the imported content and conflicts with the preservation requirement. WordPress recommends output-context escaping late. |
| URL policy | `wp_parse_url()` + HTTP(S) allowlist + `esc_url_raw()` equality | `esc_url_raw()` alone | Core documents `esc_url_raw()` as a sanitizer for database/redirect use; alone it does not establish this product’s absolute-URL and exact-preservation policy. |
| URL policy | WordPress core helpers | `filter_var()` / `FILTER_VALIDATE_URL` | PHP parsing/validation behavior alone does not express the plugin’s WordPress protocol policy or output-context rules. The existing WordPress APIs are already loaded and directly support the required policy. |
| URL parser | Existing `wp_parse_url()` | PHP `Uri\\Rfc3986\\Uri` or `Uri\\WhatWg\\Url` classes | PHP’s current manual recommends those classes for newly written URL code, but they are unavailable in the declared PHP 8.3 baseline. Adding a polyfill would be disproportionate for four locally validated admin fields. |
| External security dependency | None | URL-validation package or HTTP request validator | No URL is fetched during import. The requirement is syntax, scheme, and stored-value policy, all covered by WordPress core. |

## Installation

No packages or development dependencies are required.

```bash
# Uses the WordPress core APIs already required by GigPress.
# No npm, Composer, or PHP extension installation is needed.
```

## Implementation Status

Commit `47285be` already follows the recommended stack:

- `admin/artists.php` applies `esc_html( wptexturize( $artist->artist_name ) )` at the Artists admin-table text output.
- `admin/csv.php` validates nonempty URL columns through `wp_parse_url()`, a strict HTTP(S) scheme allowlist, and equality with `esc_url_raw( ..., array( 'http', 'https' ) )` before the import persistence path.

No stack change is recommended for this follow-up.

## Sources

- [WordPress Escaping Data handbook](https://developer.wordpress.org/apis/security/escaping/) — use `esc_html()` for arbitrary text in HTML and escape as late as possible. Updated 2025-05-22. Confidence: MEDIUM.
- [WordPress `esc_html()` reference](https://developer.wordpress.org/reference/functions/esc_html/) — HTML-block escaping behavior and 2.8.0 introduction. Confidence: MEDIUM.
- [WordPress Validating Data handbook](https://developer.wordpress.org/apis/security/data-validation/) — validation should occur before action; strict allowlists are appropriate. Updated 2023-11-15. Confidence: MEDIUM.
- [WordPress `wp_parse_url()` reference](https://developer.wordpress.org/reference/functions/wp_parse_url/) — compatibility wrapper over PHP URL parsing, introduced in 4.4.0. Confidence: MEDIUM.
- [WordPress `esc_url_raw()` reference](https://developer.wordpress.org/reference/functions/esc_url_raw/) — URL cleaning for database/redirect use and protocol allowlist parameter. Confidence: MEDIUM.
- [WordPress `esc_url()` reference](https://developer.wordpress.org/reference/functions/esc_url/) — display-context URL escaping. Confidence: MEDIUM.
- [PHP `parse_url()` manual](https://www.php.net/manual/en/function.parse-url.php) — parses URL components but does not validate a URL and may accept partial/malformed inputs. Confidence: MEDIUM.

---

## v1.0 CAL-01 — Separate all-dates iCalendar feed

**Scope:** A public, site-wide subscription feed that includes historical and future shows. It is independent of the existing upcoming-only `gigpress-ical` feed and of the shared `rss_limit` setting.

**Confidence:** MEDIUM — behavior and extension points were verified in the project and against official WordPress, IETF, Apple, and Google documentation. The bounded-memory retrieval recommendation is an engineering inference from WordPress's documented materialization behavior, rather than a WordPress-prescribed implementation.

### Decision

Use the existing WordPress/PHP stack. **Add no package, service, Composer dependency, database product, or calendar library.** Register one additional custom feed with WordPress `add_feed()` and reuse the established RFC 5545 serializer in `output/ical.php`. The existing upcoming feed, its route, its date predicate, and its shared `rss_limit` calculation remain untouched.

RFC 5545 permits a `VCALENDAR` object to contain multiple `VEVENT` components and does not restrict `VEVENT` instances to future dates. The present serializer already writes the key event properties and correctly emits `text/calendar`; CAL-01 is a query/scope and subscription-link change, not a format rewrite.

### Recommended components

| Component | Recommended approach | Why |
|---|---|---|
| Public endpoint | Register a distinct route such as `?feed=gigpress-ical-all` through `add_feed( 'gigpress-ical-all', ... )`. Define a matching `GIGPRESS_ICAL_ALL`/`GIGPRESS_WEBCAL_ALL` constant. | `add_feed()` is WordPress's native custom-feed extension point. A separate endpoint makes the subscription URL stable and leaves `?feed=gigpress-ical` exactly as it is. |
| Feed selection | Give the archive endpoint an explicit all-dates selection mode: retain `show_status != 'deleted'` and the existing joins/filters, omit only the `show_expire >= GIGPRESS_NOW` predicate, and order deterministically by `show_date`, `show_expire`, `show_time`, then `show_id`. | This includes past and future shows without treating a query parameter as authority to change the established upcoming feed. `show_id` is the tie-breaker required for repeatable batching. |
| Subscription UI | Add a plainly labelled site-wide archive iCalendar link to the unfiltered branch of the default `templates/shows-list-footer.php` subscription output. Preserve the existing RSS and upcoming iCal links and filtered artist/tour/venue links. If the sidebar's feed controls represent the same public subscription affordance, expose the archive link there only when there is no entity filter. | The default template currently offers site-wide upcoming links via `GIGPRESS_RSS` and `GIGPRESS_WEBCAL`; the archive must be visibly separate so subscribers can choose its broader scope. Theme overrides remain the existing customization mechanism. |
| Independent option | Add `ical_all_limit` to the existing `gigpress_settings` array, defaulting to `0` (or blank) meaning **unlimited**. Accept only a non-negative integer through the existing `gigpress_sanitize_settings()` path. A positive value caps only this archive feed. | It meets CAL-01 without changing the current `rss_limit` default of 100 or its semantics. Do not reuse `! empty( $gpo['rss_limit'] ) ? ... : 100`, because that deliberately turns zero into 100. |
| Large-feed retrieval | Publish events in fixed-size WordPress database batches (for example 250 rows), immediately serialize each batch, discard it, then continue until no rows remain or `ical_all_limit` is reached. Use keyset continuation over the complete sort tuple rather than a single unbounded `$wpdb->get_results()` call. | WordPress documents `get_results()` as retrieving an entire result set. The current single call therefore materializes every selected row. Batching holds only one page in PHP memory while still making the default result logically unlimited. Keyset continuation avoids the increasingly expensive scans and duplicate/skip risks of offset pagination while rows are changing. |
| Cap enforcement | Apply the configured positive cap only to past shows; include all ongoing and future shows regardless of that value. With a blank/zero setting, include all past shows too. | The user approved a cap on historical depth, not a total-event cap. The current/upcoming schedule must remain complete, while a large past archive can be bounded without changing legacy feeds. |

### Retrieval contract for an unlimited archive

`$wpdb->get_results()` is still appropriate for each bounded page because GigPress already uses `$wpdb` and the selected rows are serialized with the present PHP code. Do not use it once for the complete archive. The publisher should:

1. Write the `VCALENDAR` preamble once.
2. Fetch at most one page using the existing joins and a stable ascending order: `show_date`, `show_expire`, `show_time`, `show_id`.
3. Serialize each page's rows with the current `gigpress_prepare()` and iCalendar-property helpers, then release that page before the next query.
4. Carry the last row's complete four-field sort tuple into the next keyset predicate. This protects identical date/time values from duplicate or missing events.
5. Stop at exhaustion or after emitting the independent positive cap, then write `END:VCALENDAR` once.

This is bounded-memory iteration, which is the relevant protection for default-unlimited history. It does not promise a permanently open network stream: host output buffering and client refresh policy are outside the plugin's control. Apple documents that a subscription is refreshed according to the client-selected schedule and that its shown events are controlled by the provider; Google also accepts a published-calendar URL. The plugin's responsibility is a stable URL and a complete, valid response when fetched.

Do not add a new schema index as part of CAL-01 by default. The shows table presently has only the primary key, so very large real archives may need a measured follow-up based on the actual query plan. If evidence shows the ordered archive query is a bottleneck, research and introduce a migration-managed composite index for the finalized predicate and sort tuple; do not guess an index before fixing the final query shape.

### Alternatives considered

| Category | Recommended | Alternative | Why not |
|---|---|---|---|
| Archive feed design | Separate named WordPress feed | Add an `all=1` request switch to the current endpoint | A shared URL can silently change what existing subscribers receive and makes the two product promises indistinct. |
| Default limit | Unlimited through repeated bounded pages | Reuse `rss_limit` or quietly fall back to 100 | CAL-01 specifically requires complete history by default and an independent optional cap. |
| Query strategy | Keyset-paginated `$wpdb->get_results()` pages | One unbounded `get_results()` | WordPress documents that `get_results()` returns the complete result set; archive size would directly determine PHP memory use. |
| Query strategy | Keyset pages | `LIMIT`/`OFFSET` pages | Offset pagination grows less efficient for later pages and is vulnerable to shifts in a live dataset. The stable sort tuple gives the archive a clear continuation point. |
| iCalendar generation | Existing serializer | Third-party iCalendar package | The existing serializer already handles escaping, folding, CRLF, all-day events, UTC values, and headers. Adding a dependency would duplicate working behavior without solving archive selection or memory bounds. |
| Caching/background export | No new cache or job system in v1.0 | Generate an uploaded static file, cron job, or external feed service | Those mechanisms introduce refresh invalidation and deployment concerns. A request-time bounded publisher meets the requirement and preserves current feed behavior. |

### Installation

No packages or development dependencies are required.

```bash
# Uses existing WordPress feed registration, Settings API, $wpdb, and PHP 8.3+.
# No npm, Composer, extension, queue, or external calendar service installation is needed.
```

### Implementation and verification boundaries

- Keep `GIGPRESS_ICAL` / `GIGPRESS_WEBCAL`, `gigpress-ical`, `show_expire >= GIGPRESS_NOW`, and `rss_limit` behavior covered by regression checks.
- Add fixtures containing both past and future events, more rows than the shared 100 default, and multiple shows sharing the same date/expiry/time tuple.
- Verify: the archive URL returns every non-deleted fixture show by default; a configured `ical_all_limit` truncates only the archive; the current upcoming URL returns the same limited upcoming set as before; and the default subscription template exposes an unmistakably separate all-dates link.
- Treat any theme override as an established extension point: the bundled default changes, but existing overridden templates may intentionally retain their current links.

### Sources for CAL-01

- [WordPress `add_feed()` reference](https://developer.wordpress.org/reference/functions/add_feed/) — official custom-feed registration API, callback contract, and feed-name constraint. Confidence: MEDIUM (official primary source, independently checked).
- [WordPress `wpdb::get_results()` reference](https://developer.wordpress.org/reference/classes/wpdb/get_results/) — states that it retrieves an entire SQL result set; this supports bounded pages for a default-unlimited archive. Confidence: MEDIUM (official primary source, independently checked).
- [WordPress `register_setting()` reference](https://developer.wordpress.org/reference/functions/register_setting/) — documents a sanitize callback for option persistence, matching GigPress's current settings registration. Confidence: MEDIUM (official primary source, independently checked).
- [RFC 5545, iCalendar](https://datatracker.ietf.org/doc/html/rfc5545) — defines `VCALENDAR`/`VEVENT`, including the `DTSTART`, `DTSTAMP`, and `UID` event contract, with no future-only restriction. Confidence: MEDIUM (IETF standards-track primary source, independently checked).
- [Apple Calendar: Subscribe to calendars](https://support.apple.com/guide/calendar/subscribe-to-calendars-icl1022/mac) — subscription by calendar web address; provider controls shown events. Confidence: MEDIUM (official product documentation, independently checked).
- [Google Calendar: Subscribe to someone else's calendar](https://support.google.com/calendar/answer/37100) — published calendar URLs can be subscribed to. Confidence: MEDIUM (official product documentation, independently checked).
