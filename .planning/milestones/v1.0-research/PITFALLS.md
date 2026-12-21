# Domain Pitfalls

**Domain:** GigPress v1.0 Security Follow-up: CSV safety and public all-dates iCalendar feed
**Researched:** 2026-10-13
**Confidence:** MEDIUM

## Critical Pitfalls

### Pitfall 1: Escaping artist names before or away from the HTML output sink

**What goes wrong:** CSV text is persisted exactly, then an artist name such as an image element with an event handler is interpolated into the Artists administration table. If the label is emitted as HTML, an editor who can import CSV data can cause script execution when a higher-privileged user opens the table.

**Why it happens:** Stored database text is mistaken for display-safe HTML, or an input sanitizer is used as the only protection. Both fail the two required contracts: hostile text must be inert in the table, and the imported database value must remain unchanged for existing data and CSV round trips.

**Consequences:** Stored XSS in an authenticated administration page. In addition, early sanitization can silently mutate artist names and break export/read-back expectations.

**Prevention:** Preserve the received name in storage and escape at each output sink. For the Artists table, render the text node as `esc_html( wptexturize( $artist->artist_name ) )`; use `esc_url()` separately for the optional anchor `href`. Keep every future context-specific sink separate: `esc_attr()` for attributes, `esc_textarea()` for textarea contents, and `esc_url()` for displayed URLs. WordPress expressly recommends escaping as data is echoed and selects `esc_html()` for text inside an HTML element.

**Detection:** Import a name containing tags, quotes, an apparent closing anchor, and an event-handler attribute. Assert the database still contains the exact received value, the rendered HTML contains the encoded text, and it contains no element or attribute introduced by the payload. Inspect the actual Artists table rather than only testing a helper.

**Current evidence:** Commit `47285be` changes the table sink to `esc_html( wptexturize( $artist->artist_name ) )` and the compatibility regression imports an image/event-handler payload, renders the real Artists screen, and rejects unescaped markup. This is the correct boundary for CR-01.

### Pitfall 2: Treating a parseable or sanitized string as an acceptable URL

**What goes wrong:** A nonempty optional URL cell is accepted when it merely parses, uses an unexpected scheme, lacks a host, contains whitespace or control characters, or is silently rewritten by URL sanitization. Examples needing rejection include `javascript:alert(1)`, a schemeless hostname, a relative path, `https://` without a host, raw whitespace, backslashes, and encoded CR/LF that URL cleanup removes.

**Why it happens:** `FILTER_VALIDATE_URL` is too permissive for an HTTP(S)-only import contract: the PHP manual says schemes themselves are not validated and shows values using `javascript`, `phar`, unknown schemes, and loopback hosts being accepted. Conversely, WordPress `esc_url()` is designed to clean a URL for display and may prepend a scheme or encode characters, so it cannot define this import contract by itself.

**Consequences:** Unsupported destinations are stored and later produce empty or misleading public links. Normalizing a value during import also violates GigPress's exact-cell preservation rule.

**Prevention:** For each nonblank Artist URL, Venue URL, Ticket URL, and External URL, require all of the following before persistence:

- no ASCII control characters, whitespace, or backslashes;
- `wp_parse_url()` returns both a nonempty scheme and host;
- the scheme is exactly HTTP or HTTPS after case-insensitive comparison; and
- `esc_url_raw( $value, array( 'http', 'https' ) ) === $value`.

The equality check turns URL cleanup into validation: it rejects a value WordPress would change instead of saving the changed value. Preserve the original string only after all checks pass; still call `esc_url()` at every HTML link sink. Do not replace this with a reachability or DNS check, which would alter the stated syntax contract and introduce network behavior.

**Detection:** Run the same invalid cases against every one of the four columns and assert the result identifies that exact column, has a correction message, and reports one rejected row. Also test accepted literal URLs with query parameters, percent encoding, fragments, and mixed-case schemes; database read-back must equal the input byte-for-byte. Include a duplicate-looking row with an invalid URL to prove validation occurs before duplicate classification.

**Current evidence:** `gigpress_csv_valid_optional_url()` in commit `47285be` applies this exact host, allowlist, and equality policy. The regression covers an unsafe scheme, a relative URL, a missing host, whitespace, column-specific feedback, and read-back of literal Artist, Venue, Ticket, and External URLs.

### Pitfall 3: Allowing an invalid row to enter any persistence path

**What goes wrong:** Validation is mixed with entity creation or duplicate handling, so a rejected row can leave an artist, venue, tour, show, or related-post association behind. A later retry then sees partial data and is misclassified as a duplicate or updates an unintended record.

**Why it happens:** CSV workflows naturally fan one row into several tables. A validator added only at an individual insert call leaves earlier related writes exposed.

**Consequences:** The UI claims a row was rejected although database state changed. This is difficult to repair because a failed row may have created a shared artist or venue that looks legitimate.

**Prevention:** Retain the two-pass row contract: validate every decoded row into either `prepared` or `rejected`, then call `gigpress_csv_persist_record()` only for `prepared` rows. Every URL failure must return a normal rejected-row detail with `field`, `reason`, and `next_step`; it must never become a persistence failure. Treat no-write as per rejected row: valid rows in the same upload may still proceed under the established non-transactional batch semantics.

**Detection:** Start from an empty snapshot, import one row for each invalid URL class, and compare artists, venues, tours, shows, and related posts before and after. Repeat with a row whose artist and venue names match existing records, and with valid neighboring rows, to distinguish rejected-row isolation from an accidental all-file rollback claim.

**Current evidence:** `gigpress_csv_import_records()` validates its complete input collection before its persistence pass and only forwards `prepared` records. The `47285be` regression snapshots all affected tables around invalid URL imports and requires them to remain unchanged.

## Moderate Pitfalls

### Pitfall 1: Using display escaping to validate or store source URL values

**What goes wrong:** `esc_url()` is applied before storage or its output is compared with the input. It is a display-oriented function that can encode ampersands and remove unsafe characters, creating a false pass or persisting a rewritten URL.

**Prevention:** Use `wp_parse_url()` plus the explicit scheme/host policy and the non-display `esc_url_raw()` equality check for import validation. Use `esc_url()` only when outputting the accepted value into an `href` or other display URL context.

### Pitfall 2: Broadening the URL policy beyond the accepted product contract

**What goes wrong:** A security follow-up begins rejecting syntactically valid HTTP(S) URLs because they use a localhost name, an IP literal, credentials, an IDN form, an unusual port, or an unresolvable host. Such a change alters established import behavior without a stated requirement.

**Prevention:** The contract is syntax plus HTTP(S) scheme, host, no unsafe characters, and no sanitizer rewrite. Add a stricter destination policy only after a product decision and separate research. If the plugin later fetches imported URLs server-side, perform a new SSRF threat review; `esc_url_raw()` is not sufficient for HTTP-request safety.

### Pitfall 3: Testing only a visible escaped string and missing DOM injection

**What goes wrong:** A test checks that a payload string appears somewhere in a response but never asserts that markup is encoded or that the browser-facing table has no injected node. A regression can therefore pass while a tag or event handler remains live.

**Prevention:** Pair an exact stored-value assertion with both negative and positive output checks: encoded label present, raw tag absent, and no payload-created element/handler in rendered output. Keep the test on the real Artists-table code path.

## Minor Pitfalls

### Pitfall 1: Losing field-specific repair guidance

**What goes wrong:** All four optional URL failures collapse into a generic import error. A user cannot locate the bad cell in a wide CSV and may repeatedly re-upload the same file.

**Prevention:** Include the canonical column name in the rejected-row `field` property and give a reason and next step that state the absolute HTTP(S)-or-blank rule. Maintain this for all four URL columns.

### Pitfall 2: Confusing stored preservation with visual typography

**What goes wrong:** A test expects the table's texturized label to be byte-for-byte identical to storage, or a later change drops typography solely to satisfy that mistaken test.

**Prevention:** Assert exact storage and CSV data separately from the safely rendered text representation. `wptexturize()` may change presentation punctuation; it must never be used to rewrite the saved source value.

## Phase-Specific Warnings

| Phase Topic | Likely Pitfall | Mitigation |
|-------------|----------------|------------|
| CR-01 final verification | Testing a helper while the actual table still echoes raw artist names | Import hostile data, render `gigpress_artists()`, then assert encoded text and absent raw markup/handler. |
| CR-01 maintenance | Applying a general input sanitizer and corrupting names | Preserve storage; escape at each destination-specific sink. |
| WR-01 final verification | Checking only `javascript:` | Cover every URL column plus relative, hostless, whitespace/control, backslash, and sanitizer-rewrite cases. |
| WR-01 data integrity | A rejected URL row creates related entities before its error is returned | Take complete table snapshots around every invalid-row case; require no changes for that row. |
| WR-01 compatibility | Sanitizing valid URLs into a different value | Read back accepted query, percent-encoded, and fragment URL strings exactly as submitted. |
| Future URL features | Reusing CSV validation for server-side fetches | Perform a separate SSRF design and validation review before any outbound request feature. |

## Calendar Feed Extension (CAL-01)

The following findings apply only to the new, separate public all-dates subscription. They preserve the established upcoming iCalendar endpoint and its shared setting as a compatibility contract.

### Critical Pitfall 1: Reusing the upcoming endpoint, predicate, or `rss_limit`

**What goes wrong:** The implementation adds an `all` switch to `gigpress_ical()` or changes its query in place. The current endpoint is registered as `gigpress-ical`, filters `s.show_expire >= GIGPRESS_NOW`, and falls back to the shared `rss_limit` of 100. Existing subscribers then receive historical events, lose their expected 100-event limit, or both. Conversely, a superficially separate URL that still reads `rss_limit` silently truncates the archive.

**Why it happens:** RSS and iCalendar share a legacy setting and almost identical query code. It is tempting to parameterize that code before the endpoint and setting boundaries are made explicit.

**Consequences:** Existing subscriptions change meaning without a URL change. The new feed fails CAL-01 for archives with more than 100 rows, and operators cannot cap the archive without also changing RSS or upcoming iCalendar behavior.

**Prevention:** Register a distinct, public feed route and constant for the all-dates URL; leave `gigpress-ical`, `GIGPRESS_ICAL`, its date predicate, and `rss_limit` untouched. Give the new feed a separately named numeric setting whose blank or zero value explicitly means unlimited and whose positive value is the only cap it reads. Its selection predicate should include every non-deleted show, without `GIGPRESS_NOW`; it must not reuse current-feed filters by accident. Render one clearly labelled subscription link from the established feed-links setting, using the canonical all-dates URL rather than a query argument on the legacy URL.

**Detection:** Seed more than 100 past rows plus future rows, set the old `rss_limit` to 1 and the new cap to blank, then assert the existing feed remains one upcoming event while the all-dates feed contains all non-deleted rows. Repeat with only the all-dates cap set. Capture and compare the legacy URL and output before and after the feature.

**Current evidence:** `output/ical.php` currently applies `show_expire >= GIGPRESS_NOW` and `$gpo['rss_limit'] ?: 100`; `admin/db.php` defaults `rss_limit` to 100; `gigpress.php` registers only `gigpress-ical` for iCalendar.

### Critical Pitfall 2: Treating “unlimited” as one unbounded `get_results()` call

**What goes wrong:** Removing `LIMIT` causes `$wpdb->get_results()` to materialize the complete joined archive, followed by a second in-memory array and one serialized `VEVENT` per row. A large history can exhaust PHP memory, hold a slow database request open, produce a response too large for a proxy or client, and repeat all of that work each time a calendar client polls.

**Why it happens:** Unlimited is mistaken for one SQL result of unbounded size. The schema currently has only a primary key on `show_id`; its historical feed predicate and chronological ordering have no dedicated supporting index.

**Consequences:** The advertised archive endpoint becomes intermittently unavailable precisely for sites with the longest history. A frequent subscription population multiplies database, PHP, and transfer costs. Adding a hidden fallback limit would violate the approved unlimited-default behavior.

**Prevention:** Keep unlimited as a product result, while bounding implementation work: fetch ordered records in fixed-size pages and write each page before releasing it, stopping only when no rows remain or the independent cap is reached. Use an explicit total order ending in `show_id`, for example start date, time, then ID, and use the same tuple as a keyset cursor so duplicate timestamps cannot yield skips or repeats. Select only fields needed by the serializer rather than `SELECT *`, and run `EXPLAIN` against a production-shaped archive before deciding on a composite index that supports the non-deleted chronological scan. Do not buffer the entire `.ics` body in a transient: if caching is added after measurement, cache only a bounded response or a small version marker and invalidate it on every show, artist, venue, tour, feed-title, or all-feed-cap change.

**Detection:** Exercise 101, 1,000, and 10,000 seeded past rows with the cap blank and measure peak PHP memory, SQL rows examined, response bytes, time to first byte, total response time, and repeated-request cost. Add equal-date/time records on page boundaries and assert every non-deleted ID occurs exactly once and in the documented order. Repeat with a positive cap smaller than, equal to, and larger than a page.

**Current evidence:** The present schema defines no date/status index, and `gigpress_ical()` selects `*` through all four joins into one `$shows` array. WordPress documents transients as useful for expensive expiring data but makes clear that they can disappear before expiry, so a cache must be an optimization with safe regeneration and deliberate invalidation, not a correctness dependency.

### Critical Pitfall 3: Giving subscriptions a mutable event identity

**What goes wrong:** The new feed copies the current UID construction: event start stamp, show ID, and administrator email. Editing the date, time, or site email changes the UID, so subscribers can treat the revised show as a new event and retain the old event. The current serializer also emits a new `DTSTAMP` on every request, which must not be treated as a durable revision mechanism.

**Why it happens:** A query result has an ID, while iCalendar requires a persistent globally unique identifier; using visible event fields seems convenient until those fields change.

**Consequences:** Rescheduled shows duplicate in subscriber calendars. Site-email changes alter every archived identity at once. Client reconciliation is inconsistent because the feed has no stable revision field or historical change timestamp.

**Prevention:** For the new all-dates route, derive `UID` solely from the immutable show ID plus a stable site-controlled namespace, such as the canonical site host or a persisted namespace, and never from date, time, title, or administrator email. Keep that construction unchanged through edits, cancellations, and restores. Do not claim `LAST-MODIFIED` or a monotonic `SEQUENCE` unless the data model records a trustworthy per-show revision time or counter; add and maintain one first if client update ordering becomes a requirement. This recommendation applies only to the new route so the legacy upcoming feed remains unchanged.

**Detection:** Subscribe or import the all-dates feed into two calendar clients, then edit a show’s title, date, time, venue, and the site admin email one at a time. Assert one unchanged UID, one event after refresh, and changed event fields. Unit-test the UID helper independently from time formatting and test a migration-free existing show.

**Current evidence:** RFC 5545 requires each `VEVENT` to have a persistent globally unique UID. It defines `SEQUENCE` as a monotonically incremented revision number. `output/ical.php` currently derives UID from the formatted start, `show_id`, and `get_bloginfo('admin_email')`, and regenerates `DTSTAMP` for every response.

### Critical Pitfall 4: Letting cancellations, sold-out shows, and deletions collapse into the same absence

**What goes wrong:** The archive query includes every status except `deleted`, as the current feed does, but serialization does not expose the distinction. A cancelled show looks active; a later delete simply disappears and some subscribed clients can retain a stale event. Conversely, filtering cancelled or sold-out rows out of the all-dates archive removes legitimate historical information.

**Why it happens:** GigPress’s internal statuses serve administration and publishing, whereas iCalendar has its own defined `VEVENT` status vocabulary. There is no automatic tombstone after a row is removed from a feed, and refresh/reconciliation behavior differs by client.

**Consequences:** Users may attend a cancelled show, infer a sold-out show is available, or keep an event that an operator believes was removed. Changing the established upcoming route while fixing this would breach its compatibility requirement.

**Prevention:** Define and test the all-feed eligibility contract before implementation: exclude only `deleted`; include `active`, `soldout`, `cancelled`, and any preserved non-deleted legacy status in both historical and future rows. Map `cancelled` to `STATUS:CANCELLED` in the new feed. iCalendar has no `SOLDOUT` event status, so retain sold-out events and express that condition in a deliberately chosen human-readable field if product wording requires it; do not invent an iCalendar status. Document that hard deletion cannot guarantee removal from already-subscribed clients; preserve a cancelled record long enough for clients to refresh when removal needs to propagate. Keep the existing upcoming serializer and its status behavior unchanged.

**Detection:** Seed each status in past and future dates. Assert the new feed contains active and sold-out records, contains `STATUS:CANCELLED` for cancelled records with the stable UID, and excludes deleted records. Subscribe in Apple Calendar and Google Calendar as release acceptance, change a cancellation and a deletion separately, then record actual post-refresh behavior instead of promising an unsupported removal SLA.

**Current evidence:** Both current feed queries exclude only `show_status = 'deleted'`; the public fixture deliberately contains active, cancelled, sold-out, and deleted shows. RFC 5545 defines `CANCELLED` as a valid `VEVENT` `STATUS` value, but the current serializer emits no status property.

### Moderate Pitfall 1: Breaking chronology or date semantics at archive scale

**What goes wrong:** Pagination relies on an order with ties, uses a different order from output, or treats multi-day/all-day records like timed events. The archive then skips or duplicates tied rows, shifts events across dates, or emits invalid `VEVENT`s for historically malformed dates.

**Prevention:** Specify one total chronological order, including `show_id` as the final tie-breaker, and use it in every page and test. Preserve existing all-day handling: the `00:00:01` sentinel is serialized as a `VALUE=DATE` start and a one-day-exclusive `DTEND`; a multi-day timed show keeps its same clock time on the end date only when it is after the start. Preserve past records without deriving eligibility from a browser timezone. Validate serialization dates before opening `VEVENT`; skip and report a malformed legacy record rather than emitting an event without `DTSTART`, and never rewrite archived source rows as a side effect.

**Detection:** Test same-day and same-time rows across page boundaries, all-day one-day and multi-day events, timed multi-day events, dates around daylight-saving changes, and a deliberately invalid legacy fixture. Parse every resulting calendar with a strict iCalendar parser and assert the expected IDs, date types, exclusive all-day end date, and CRLF/folding rules.

**Current evidence:** The existing serializer already separates all-day and timed output and calculates an exclusive all-day end date, but it opens `VEVENT` even if date conversion returns an empty value. Its existing SQL order lacks `show_id` as a final tie-breaker.

### Moderate Pitfall 2: Caching the wrong representation or serving stale feed metadata

**What goes wrong:** A full iCalendar string is cached under a key that omits the all-feed cap, title, canonical URL, or data revision; changing a show or setting then returns an old feed until an arbitrary timeout. Alternately, a cache miss turns back into a large synchronized regeneration spike.

**Prevention:** Ship the first implementation correct without a full-blob cache unless measured archive cost demands one. If measurement warrants caching, use a versioned key that includes the all-feed settings and all serialization-affecting identity values; bump or delete it in the same paths that create, edit, trash, restore, purge, import, or convert shows and update artists, venues, tours, or feed settings. Treat transient expiration as a maximum lifetime and regenerate safely on every miss. Set a conservative response cache policy only after testing authenticated and anonymous intermediaries; never cache an error, partial response, or a feed for one filtered request as the site-wide archive.

**Detection:** Request the feed, change each relevant show and setting field, request again through the same application and a cache-enabled layer, and verify the changed bytes and headers. Force transient eviction and simultaneous cold requests; the response must remain valid and no partial `.ics` may be stored.

### Minor Pitfall 1: Publishing a download-only or unstable subscription link

**What goes wrong:** The visible all-dates link points to a temporary, filtered, redirected, or HTML URL; it works as a manual download but does not remain a reliable public subscription source. A URL constructed by string replacement may also mishandle HTTPS when offering `webcal` links.

**Prevention:** Publish one absolute, anonymous, canonical all-dates feed URL that returns `text/calendar` directly and remains stable across settings changes. Keep it separate from one-show downloads and the current feed. Test the displayed link and the raw URL with no WordPress login, HTTPS, and pretty-permalink settings. Treat `webcal` as a convenience link only after explicitly transforming the parsed scheme; the HTTPS feed URL itself remains the canonical subscription contract.

**Detection:** Copy the rendered URL into Apple Calendar and Google Calendar’s “from URL” workflow, reload it unauthenticated, and assert a valid calendar response rather than HTML or a redirect loop. Run the check under both HTTP fixture and HTTPS deployment configuration.

### Minor Pitfall 2: Promising client refresh behavior the server cannot control

**What goes wrong:** Product copy says changes are immediate or deletions are guaranteed to disappear. Calendar clients choose their own polling, caching, and reconciliation schedules; RFC 7986’s `REFRESH-INTERVAL` is advisory.

**Prevention:** Describe the link as a subscription that refreshes according to the subscriber’s calendar client. If adding `REFRESH-INTERVAL`, use a conservative positive interval such as a day and treat it as a suggestion, not an SLA. Do not set a short interval to compensate for bad server caching: RFC 7986 requires clients to throttle and warns that rapid polling can consume client and server resources. Record actual acceptance observations for the two nominated clients before release.

**Detection:** Include copy review and browser/client UAT in the release gate. Change an event after subscribing, observe the next refresh in each client, and record the observed result and elapsed time without converting it into a general guarantee.

## Calendar Feed Phase-Specific Warnings

| Phase Topic | Likely Pitfall | Mitigation |
|-------------|----------------|------------|
| CAL-01 route and settings | Adding a flag to the legacy endpoint or reusing `rss_limit` | Add a distinct route, constant, label, and independently sanitized cap; regression-test the legacy bytes/selection. |
| CAL-01 unlimited archive | Loading every joined row and output into arrays | Keyset-page a total order and stream serialization; benchmark with large history fixtures before choosing an index/cache. |
| CAL-01 identity | Date/time or admin-email changes create a new UID | Stable `show_id` plus stable site namespace only; test edits and email changes. |
| CAL-01 status policy | Cancelled and sold-out shows become invisible or appear active | Include non-deleted rows, emit `STATUS:CANCELLED`, retain sold-out record with documented text, and record deletion limits. |
| CAL-01 date correctness | Page boundaries skip tied rows or a malformed old row emits no DTSTART | Add ID tie-breaker, preserve all-day/multi-day semantics, validate every event before output. |
| CAL-01 delivery | A browser download works but a subscription does not | Test the rendered canonical URL anonymously in Apple Calendar and Google Calendar; keep HTTPS URL canonical. |
| CAL-01 caching | A cached archive outlives show/status/title/cap changes | Start uncached or use a versioned, explicitly invalidated bounded cache; safely regenerate on eviction. |

## Sources

- [WordPress: Escaping Data](https://developer.wordpress.org/apis/security/escaping/) — official, updated 2025-05-22; escape late, `esc_html()` for element text, `esc_url()` for displayed URLs. Confidence: MEDIUM via verified web-search classification.
- [WordPress: esc_url_raw()](https://developer.wordpress.org/reference/functions/esc_url_raw/) — official reference, current crawled source; database/redirect sanitization and its display and SSRF limits. Confidence: MEDIUM via verified web-search classification.
- [WordPress: esc_url()](https://developer.wordpress.org/reference/functions/esc_url/) — official reference, current crawled source; display cleaning and automatic scheme/HTML-entity behavior. Confidence: MEDIUM via verified web-search classification.
- [WordPress: wp_parse_url()](https://developer.wordpress.org/reference/functions/wp_parse_url/) — official reference, current crawled source; parsing return contract and URL components. Confidence: MEDIUM via verified web-search classification.
- [PHP Manual: Validation Filters](https://www.php.net/manual/en/filter.constants.validation.php) — official reference, current crawled source; `FILTER_VALIDATE_URL` permissiveness and scheme limitations. Confidence: MEDIUM via verified web-search classification.
- Local implementation evidence: `admin/artists.php`, `admin/csv.php`, and `tests/compat/csv-import.php` at commit `47285be`; review disposition in `.planning/milestones/archived-20261013-phases/01-compatibility-baseline-and-menu-diagnosis/01-REVIEW-DISPOSITION.md`.

### Calendar Feed Sources

- [RFC 5545: iCalendar](https://datatracker.ietf.org/doc/html/rfc5545) — IETF standards-track specification; UID persistence/uniqueness, `SEQUENCE`, `VEVENT` status values, and date semantics. Confidence: MEDIUM via verified web-search classification.
- [RFC 7986: New Properties for iCalendar](https://datatracker.ietf.org/doc/html/rfc7986) — IETF standards-track specification; `REFRESH-INTERVAL` is advisory and public-calendar polling should be throttled. Confidence: MEDIUM via verified web-search classification.
- [WordPress Transients API](https://developer.wordpress.org/apis/transients/) — official documentation; expiring expensive cached data, early eviction, and safe regeneration. Confidence: MEDIUM via verified web-search classification.
- [Google Calendar Help: Add a shared calendar](https://support.google.com/a/users/answer/178357) — official guidance that a public iCalendar URL can be added from Calendar in a web browser. Confidence: MEDIUM via verified web-search classification.
- Local implementation evidence: `output/ical.php`, `gigpress.php`, `admin/db.php`, `admin/settings.php`, and `tests/compat/fixtures/public-publishing/supplemental.php`, inspected 2026-10-13.

## Research Limits

- The research cache could not be written because its configured path is outside this task's writable filesystem boundary. Source retrieval and direct code inspection completed.
- Context7 and the configured Brave-backed search provider were unavailable in this agent environment, so the official WordPress and PHP pages were fetched through the available web-search fallback.
- This report evaluates CR-01, WR-01, and the CAL-01 design risks only. It does not certify every other historical or future GigPress output sink.
- Direct Apple primary documentation for subscribed-calendar refresh and deletion behavior was not available through the configured research providers. Apple Calendar acceptance remains a required release observation, and no client-refresh SLA is asserted.
