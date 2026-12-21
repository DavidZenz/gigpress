# Architecture Patterns

**Domain:** GigPress v1.0 security follow-up for a procedural WordPress plugin
**Researched:** 2026-10-13
**Confidence:** MEDIUM

## Recommended Architecture

Keep the fix at two distinct boundaries in the existing procedural CSV path. Treat CSV cells and rows read from the database as untrusted until their intended use is known. Validate the four URL fields before any entity or show write; retain accepted literals exactly as supplied. Escape the artist label only at the Artists administration HTML text sink. This preserves GigPress CSV round trips and avoids creating a new normalization layer or a schema migration.

```text
Import/Export admin POST
  → gigpress_import_export()
  → gigpress_import() → gigpress_csv_import_request()
  → upload ownership/nonce/capability checks → parse CSV
  → gigpress_csv_import_records()
  → gigpress_csv_validate_record()
      ├─ required values, size, dates, country, status
      └─ four optional URLs: blank OR literal absolute HTTP(S)
  → gigpress_csv_persist_record() only for prepared rows
  → artists / venues / tours / shows tables
  → CSV export preserves accepted stored strings

Artists admin GET
  → gigpress_artists() reads artist_name and artist_url
  → esc_url(artist_url) at href attribute
  → esc_html(wptexturize(artist_name)) at label text node
```

### Component Boundaries

| Component | Responsibility | Communicates With |
|---|---|---|
| `admin/import-export.php` | Renders the import form and, for an import POST, routes to the import handler and renders the returned result. | `admin/handlers.php`, import-result renderer |
| `admin/handlers.php` | Keeps the established `gigpress_import()` action adapter. | `admin/csv.php` |
| `admin/csv.php` | Owns parsing, per-row validation, duplicate detection, entity resolution, verified writes, and import outcomes. | WordPress upload/capability APIs; four GigPress tables |
| `admin/artists.php` | Renders stored artist names and optional artist links in the Artists table. | `GIGPRESS_ARTISTS`; WordPress HTML escaping helpers |
| `tests/compat/csv-import.php` | Exercises the real validation, persistence, and Artists renderer in the `import-rows` compatibility case. | CSV workflow dispatcher and fixture data |

### Data Flow

The import request already verifies capability, POST method, nonce, database readiness, upload ownership, filename, size, and UTF-8 parsing before it reaches row handling. `gigpress_csv_import_records()` first calls `gigpress_csv_validate_record()` for every record, then calls `gigpress_csv_persist_record()` only for records whose group is `prepared`. The URL check is therefore a validation gate before artist, venue, tour, or show inserts, rather than a cleanup after a partial write.

For CR-01, an Artist cell may contain arbitrary textual data because the CSV contract and export behavior require lossless literal storage. The importer writes that raw value to `artist_name`. On the independent read path, `gigpress_artists()` applies `wptexturize()` for existing visual behavior and then `esc_html()` immediately before emitting the table cell. The separately constructed optional anchor still applies `esc_url()` to its `href`. Database storage is intentionally not HTML-escaped.

For WR-01, `gigpress_csv_valid_optional_url()` accepts an empty optional field. A supplied value must contain no control or whitespace characters or backslashes, parse to a URL with both a scheme and host, use a strictly safelisted `http` or `https` scheme, and survive `esc_url_raw($value, array('http', 'https'))` unchanged. The equality check is the preservation boundary: a value that WordPress would alter is rejected rather than silently normalized. Accepted `Artist URL`, `Venue URL`, `Ticket URL`, and `External URL` strings continue unchanged through verified writes and CSV export. When any rule fails, the row is rejected with its source column, reason, and correction guidance.

## Patterns to Follow

### Pattern 1: Preserve raw content; escape at the final HTML sink

**What:** Store the raw Artist CSV value and escape it only when its destination is an HTML text node. Use `esc_html(wptexturize($artist->artist_name))` in the Artists table, while applying `esc_url()` independently to the URL attribute.

**When:** Every renderer that emits a stored artist name into HTML. The present follow-up scope covers the Artists admin table only; each other renderer remains a separate output-context review.

**Why:** WordPress advises escaping as late as possible and selecting the helper for the output context. `wptexturize()` provides typography but does not constitute context-safe HTML encoding. Escaping before persistence would change the stored literal and break exact CSV round trips; escaping after output construction leaves a cross-site-scripting sink.

**Example:**

```php
if ( ! empty( $artist->artist_url ) ) {
    echo '<a href="' . esc_url( $artist->artist_url ) . '">';
}
echo esc_html( wptexturize( $artist->artist_name ) );
if ( ! empty( $artist->artist_url ) ) {
    echo '</a>';
}
```

### Pattern 2: Validate an optional URL before the first write, then retain its literal form

**What:** A blank URL is valid. Any nonblank CSV URL must be absolute, have a host, use only HTTP(S), contain no disallowed whitespace/control characters or backslash, and pass the WordPress raw URL sanitizer without modification.

**When:** In `gigpress_csv_validate_record()` for `Artist URL`, `Venue URL`, `Ticket URL`, and `External URL`, after scalar/UTF-8/length checks and before country/date/status validation completes.

**Why:** The import contract says these fields are URLs, so rejection is more truthful than storing malformed prose or a disallowed scheme. `wp_parse_url()` establishes that the input has the required structural components; strict `in_array(..., true)` implements the scheme safelist; `esc_url_raw()` checks the value for database use. Exact equality retains existing byte-for-byte export behavior for values that are accepted.

**Example:**

```php
foreach ( array( 'Artist URL', 'Venue URL', 'Ticket URL', 'External URL' ) as $column ) {
    if ( $values[ $column ] !== '' && ! gigpress_csv_valid_optional_url( $values[ $column ] ) ) {
        return gigpress_csv_detail( 'rejected', $csv_row, $identity, $column, $reason, $next_step );
    }
}
```

### Pattern 3: Separate preparation from persistence

**What:** Keep `gigpress_csv_validate_record()` pure with respect to persistence and keep `gigpress_csv_persist_record()` limited to prepared rows.

**When:** All added import validation, including future field-level contract rules.

**Why:** A rejected URL never creates an artist, venue, tour, or show. The current two-pass `gigpress_csv_import_records()` shape gives all failures a per-row report before persistence begins and preserves the existing duplicate/retry behavior for valid rows.

## Anti-Patterns to Avoid

### Anti-Pattern 1: HTML-escape the imported Artist value before storage

**What:** Convert `<` or `&` to HTML entities in the CSV validator or database write.

**Why bad:** It changes the CSV data model and causes export to return an altered literal. It also mistakenly couples one HTML sink to a value shared by CSV and other output formats.

**Instead:** Store the original scalar value and apply `esc_html()` in each HTML text sink.

### Anti-Pattern 2: Use `esc_url_raw()` as the only URL rule

**What:** Accept any nonempty result from `esc_url_raw()`.

**Why bad:** Sanitization alone can clean or transform input, does not require a host or absolute form, and does not express GigPress's narrow HTTP(S)-only CSV contract. It also is unsuitable for display.

**Instead:** Require absolute parsed structure and an explicit strict scheme allowlist; require exact `esc_url_raw()` preservation for storage; use `esc_url()` again at each HTML `href` or `src` sink.

### Anti-Pattern 3: Place the URL checks inside entity/show writes

**What:** Validate `Artist URL` only before inserting the artist, and validate the remaining URLs immediately before their respective inserts.

**Why bad:** A bad later URL can leave earlier related records behind and makes results depend on persistence order.

**Instead:** Keep all four field checks in record preparation, before `gigpress_csv_persist_record()` can resolve or create any related entity.

### Anti-Pattern 4: Test helper output without the real sink or writes

**What:** Unit-check only `gigpress_csv_valid_optional_url()` or only a string-escaping helper.

**Why bad:** That can miss incorrect placement in the import pipeline, accidental storage normalization, and the actual Artists-page rendering context.

**Instead:** Exercise a CSV row through `gigpress_csv_import_records()`, inspect the persisted literal values, then buffer the real `gigpress_artists()` output.

## Regression Integration Points

| Requirement | Production seam | Compatibility assertion |
|---|---|---|
| CR-01: hostile imported artist text is inert in Artists admin | `gigpress_csv_import_records()` → `gigpress_csv_persist_record()` → `gigpress_artists()` | Import `<img src=x onerror=alert(1)>`, assert import succeeds, assert the buffered admin HTML contains the escaped/texturized label, and assert the raw image/event-handler markup is absent. |
| CR-01: raw CSV contract remains intact | `GIGPRESS_ARTISTS.artist_name` and CSV export query | Retain the existing literal-storage assertion: stored `artist_name` equals the fixture's original artist string. |
| WR-01: malformed optional URLs never write | `gigpress_csv_validate_record()` before `gigpress_csv_persist_record()` | Use one bad case per field: JavaScript scheme, relative URL, missing host, and whitespace-containing URL. Assert each reports the exact source column with nonempty reason and next step, with no writes in the validation snapshot. |
| WR-01: accepted URLs are not normalized | `gigpress_csv_valid_optional_url()` → verified entity/show inserts | Import canonical absolute HTTP(S) literals containing query/fragment encoding, then assert artist, venue, ticket, and external URL columns equal the submitted strings. |
| Whole import contract | `tests/compat/csv-workflows.php` dispatches `import-rows` | Preserve `import-rows` as a registered CSV-workflow case so the standard runner requires nonempty, all-true assertions and no PHP/runtime errors. |

The existing compatibility fixture is the correct integration seam because it covers exact CSV parsing, preparation, real database writes, duplicate behavior, and the full Artists renderer in one case. The source-review remediation already records a passing WordPress 7.1.2/PHP 8.3 `import-rows` execution for these checks. Future changes should retain the cross-version CSV-workflow matrix rather than replacing it with an isolated PHP-only test.

## Scalability Considerations

| Concern | At 100 users | At 10K users | At 1M users |
|---|---|---|---|
| Per-row URL validation | Four deterministic string checks per row; no architecture change. | Keep validation before writes and retain bounded upload limits. | Batch import processing only after measured need; preserve the same prepare-before-persist invariant per row. |
| Artists-page escaping | One `esc_html()` call per displayed artist; negligible. | Paginate/query-bound as existing admin behavior requires. | Treat pagination/query work separately; never move escaping from the final rendering context into storage to optimize reads. |
| Exact URL preservation | Direct literal comparison prevents unexpected mutations. | Maintain it for all importer workers or batches. | Version any future normalization policy explicitly and provide a migration/export compatibility plan. |

## Sources

- [WordPress: Escaping Data](https://developer.wordpress.org/apis/security/escaping/) — MEDIUM confidence after official-source verification; documents `esc_html()` for text, `esc_url()` for URLs, and late escaping.
- [WordPress: Validating Data](https://developer.wordpress.org/apis/security/data-validation/) — MEDIUM confidence after official-source verification; recommends early, format-specific validation and strict safelists.
- [WordPress: `esc_url_raw()`](https://developer.wordpress.org/reference/functions/esc_url_raw/) and [WordPress: `esc_url()`](https://developer.wordpress.org/reference/functions/esc_url/) — MEDIUM confidence after official-source verification; distinguish database-safe sanitization from display escaping.
- [WordPress: `wp_parse_url()`](https://developer.wordpress.org/reference/functions/wp_parse_url/) — MEDIUM confidence after official-source verification; documents parsed-component and parse-failure behavior.
- Local implementation evidence: `47285be` (`admin/artists.php`, `admin/csv.php`, and `tests/compat/csv-import.php`) — HIGH confidence for current call paths and regression seams.

---

## Calendar-feed Architecture (CAL-01)

**Scope:** Add a public, site-wide all-dates iCalendar subscription without changing the existing `gigpress-ical` upcoming-feed contract. This section is additive to the security architecture above.

### Recommendation

Register a second, deliberately named WordPress feed, `gigpress-ical-all`, with its own callback and URL constants. It must always select every non-deleted show that has its joined artist and venue, in one stable chronological order. It must not read `show_id`, `artist`, `tour`, or `venue` from the request: CAL-01 defines one site-wide archive subscription, not a parameterized variant of the existing feed.

Keep the existing `gigpress-ical` callback, URL constants, date filter, shared `rss_limit` setting, and subscription links behaviorally unchanged. The all-dates callback may share the already hardened RFC 5545 property/event serializer, but query selection and limit interpretation must be separate. This makes a later change to the archive feed incapable of silently changing current subscribers' upcoming calendar.

```text
Unfiltered public show list or sidebar
  → existing "Subscribe" template branch
  → existing upcoming iCal link: GIGPRESS_WEBCAL
  → new all-dates iCal link: GIGPRESS_WEBCAL_ALL

/?feed=gigpress-ical                 → gigpress_ical()
  → current upcoming query: show_expire >= GIGPRESS_NOW
  → current rss_limit/default 100
  → existing serializer

/?feed=gigpress-ical-all             → gigpress_ical_all()
  → fixed all-dates query: show_status != 'deleted'
  → ical_all_limit: 0 or empty = unlimited past history; positive integer = most recent N past shows, plus every ongoing/future show
  → bounded keyset pages, each serialized immediately
  → existing RFC 5545 escaping, folding, and date conversion
```

### Integration Points

| Boundary | Recommended change | Compatibility contract |
|---|---|---|
| Feed registration | In `add_gigpress_feeds()`, add `add_feed('gigpress-ical-all', 'gigpress_ical_all')`. Define `GIGPRESS_ICAL_ALL` and a corresponding `GIGPRESS_WEBCAL_ALL` beside the existing constants. | The existing feed name and callback remain registered exactly as before. Flush rewrite rules once through the plugin's established activation/upgrade lifecycle when adding the new feed; never flush on normal requests. |
| Feed renderer | In `output/ical.php`, introduce a site-wide all-dates query path and reuse only serialization helpers that retain the existing wire format. Give the new calendar an unambiguous all-dates filename and calendar name derived from the configured title. | Do not route the legacy callback through request mode detection. Existing direct `gigpress_ical()` tests retain their current behavior. |
| Settings defaults and persistence | Add `ical_all_limit => 0` to the defaults for new installs and merge it into existing settings through the established upgrade/default path without overwriting stored, unknown, or falsey values. | `rss_limit` remains the RSS/upcoming-iCalendar setting. A missing legacy `ical_all_limit` is interpreted as unlimited. |
| Settings UI and sanitization | Add a distinct nonnegative integer field in the existing Feeds group, labelled for the all-dates iCalendar feed. Help text must state: blank or `0` includes all past shows; a positive value includes the most recent N past shows plus every ongoing/future show. Add the key to the allowlist/sanitizer used by `gigpress_sanitize_settings()`. | The current `rss_limit` label and its empty/zero = 100 semantics do not change. Preserve the established settings behavior for unknown and malformed stored values. |
| Subscription templates | Add the all-dates `webcal://` link only in the unfiltered site-wide branches of `templates/shows-list-footer.php` and `templates/sidebar-list-footer.php`, adjacent to the existing upcoming iCal link. Leave artist, tour, venue, and per-show links on their existing upcoming/single-event routes. | Theme overrides stay supported. The existing link remains available and means upcoming shows. |
| Compatibility tests | Extend `tests/compat/public-feeds.php`, public HTML/layout checks, browser fixture endpoint checks, and administration-settings coverage. | Keep all existing feed fixture assertions; add independently named all-dates assertions instead of broadening their expected IDs. |

### Data Flow and Event Selection

The archive feed should use the same artist/venue joins and `show_status != 'deleted'` visibility rule as the current iCalendar feed, but intentionally omit `s.show_expire >= GIGPRESS_NOW`. Order every page by:

```sql
s.show_date ASC, s.show_expire ASC, s.show_time ASC, s.show_id ASC
```

`show_id` is the required tie-breaker. The current three-column sort can be retained on the legacy route to avoid a behavior change. The all-dates route needs the fourth column because its keyset cursor must advance even when multiple shows share dates and times. Ascending order produces one human-readable archive timeline and lets a subscriber preserve stable event ordering across refreshes.

For each selected row, pass the row through the existing `gigpress_prepare($show, 'ical')` and current RFC 5545 helpers. Retain current plain-text extraction, UTF-8 scrubbing, TEXT escaping, CRLF line folding, UTC timestamp construction, all-day exclusive end-date logic, stable UID composition, and `DTSTAMP` generation. This prevents the new endpoint from reintroducing output injection or calendar-client incompatibilities already addressed in `output/ical.php`.

### Safe Query Construction

The new endpoint has no request-controlled SQL filter. Build its SELECT, joins, status predicate, order expression, and table names from fixed code and plugin table constants. The only dynamic values are a persisted numeric cap and, after the first page, a typed cursor. Bind every dynamic value with `$wpdb->prepare()` using unquoted `%d` or `%s` placeholders.

For a one-query implementation, apply a positive cap only inside the past-show selection; do not use it as a `LIMIT` on the combined all-dates result. For the recommended paged implementation, bind the fixed page size, any remaining past-show allowance, and cursor values. Never concatenate a setting value into `LIMIT`, a cursor into `WHERE`, or a GET value into either query. A missing/empty/zero all-dates cap means no history truncation; it must not fall back to `rss_limit` or the legacy default of 100.

Use a complete lexicographic keyset predicate after the first page, equivalent to:

```sql
AND (
  s.show_date > %s
  OR (s.show_date = %s AND s.show_expire > %s)
  OR (s.show_date = %s AND s.show_expire = %s AND s.show_time > %s)
  OR (s.show_date = %s AND s.show_expire = %s AND s.show_time = %s AND s.show_id > %d)
)
ORDER BY s.show_date ASC, s.show_expire ASC, s.show_time ASC, s.show_id ASC
LIMIT %d
```

Keep the SQL fragments fixed; prepare each repeated cursor component independently. This is more portable across the project's supported database environments than depending on a row-value comparison and makes the cursor's ordering rule reviewable. Validate the stored cap in the setting sanitizer, normalize it to an integer at the feed boundary, and treat nonpositive values as unlimited. The public callback itself must never treat a malformed persisted value as raw SQL.

### Cap and Retrieval Policy

`ical_all_limit` is a past-history cap, not a total-event cap or per-page page size. A show is treated as past when it falls outside the existing ongoing/future membership boundary (`show_expire < GIGPRESS_NOW`). Its semantics should be:

| Stored value | All-dates result | Reason |
|---|---|---|
| missing, empty, or `0` | Emit every qualifying past, ongoing, and future event. | Preserves the unlimited-history default for upgraded and new sites. |
| positive integer | Emit the most recent N past shows plus every ongoing and future show, in the stable chronological output order. | Bounds older history without silently truncating the live/upcoming schedule. |
| negative, nonnumeric, array, or otherwise malformed post | Reject on settings save and preserve the previously stored setting; at rendering, fail closed to unlimited only for legacy absence/zero, never interpolate the raw value. | Keeps settings integrity and SQL construction safe. |

Use keyset batches (for example, a fixed internal page size of 250 events) from the first implementation. `$wpdb->get_results()` returns an entire SQL result as an array; a no-cap archive therefore cannot safely rely on a single result set remaining small. Each bounded page can be serialized and released before fetching the next page. A positive history cap limits only expired past shows; ongoing/future pages must still be exhausted completely. Do not apply PHP `flush()` as part of this feature: PHP documents that flushing cannot defeat all user-level, web-server, proxy, or client buffering and may interfere with output handlers. Batching still bounds database-result memory even when an environment buffers the response.

Keyset paging is preferable to `OFFSET` because later pages do not become progressively more expensive and the deterministic cursor prevents duplicate events within a stable dataset. A concurrent edit can still move an event across a cursor while a long feed is being generated; do not introduce a long database transaction for this public read. That edge case is less harmful than locking show management, and the next calendar refresh will reconcile the stable UID for each show. Record an operational threshold during implementation (for example, response duration and memory on a fixture with several thousand events); if it is exceeded, advise the owner to set the independent cap while retaining the unlimited default as the documented behavior.

### Anti-Patterns to Avoid

1. **Mode-switching the legacy endpoint with a query flag.** `?feed=gigpress-ical&all=1` risks caches, existing links, and later changes treating upcoming and archive subscriptions as interchangeable. Use a separate feed name and constant.
2. **Reusing `rss_limit` for the archive.** Its empty/zero behavior is the legacy 100-event fallback, which silently violates CAL-01. Give the archive its own option and semantics.
3. **Adding request filters to the all-dates feed.** Artist/tour/venue IDs would make the advertised site-wide link ambiguous and enlarge the public SQL-input surface. Retain the current parameterized behavior only in the legacy endpoint.
4. **Fetching an unlimited archive in one `get_results()` call.** It creates unbounded PHP memory pressure. Page by a stable cursor and serialize a batch at a time.
5. **Applying the history cap to all emitted events.** That could hide ongoing or future shows when the archive grows. Track the past-show count separately and always include every ongoing/future record.
6. **Changing the existing serializer or headers incidentally.** Calendar escaping, folding, plain values, date boundaries, and old response checks are compatibility boundaries. Prove byte/semantic compatibility on the current route before extracting shared helpers.

### Verification Plan

| Contract | Test evidence |
|---|---|
| Existing upcoming feed is unchanged | Existing `ical-contract`, filtered-route, configured-`rss_limit`, header, escaping, folding, and repeat-read checks remain green without altered expectations. |
| New feed is public and site-wide | Anonymous HTTP request to `?feed=gigpress-ical-all` returns `text/calendar`, a valid VCALENDAR envelope, and exact IDs spanning a seeded expired multi-day show, a past show, today, and future shows; request filter parameters do not narrow it. |
| No silent archive cap | Seed more than 100 qualifying events with unset/zero `ical_all_limit`; assert every seeded ID appears once. Set `rss_limit` to 1 in the same fixture and prove it does not change the archive result. |
| Independent positive past-history cap | Set `ical_all_limit` to N; assert the most recent N past shows and every ongoing/future show appear exactly once in chronological order, while existing RSS/upcoming iCalendar retain their own configured limits. |
| Pagination is complete | Seed more than two internal batches, including equal date/time values across a batch boundary; assert no duplicate/missing UID and stable full order over repeated requests. |
| Settings and public links | Assert the new control accepts blank/0/positive integers, rejects invalid submissions without overwriting storage, and that both unfiltered subscription templates expose a safe all-dates `webcal` destination while filtered templates do not. |
| Serializer safety | Reuse the hostile-text, CRLF injection, malformed URL, UTF-8, all-day, timed, and multi-day calendar fixtures against the archive endpoint. |

### Sources and Confidence

- [WordPress `add_feed()`](https://developer.wordpress.org/reference/functions/add_feed/) — MEDIUM confidence from current official documentation; confirms a named custom-feed callback and the one-time rewrite-rule flush requirement.
- [WordPress `$wpdb->prepare()`](https://developer.wordpress.org/reference/classes/wpdb/prepare/) — MEDIUM confidence from current official documentation; confirms unquoted typed placeholders and argument binding for dynamic SQL values.
- [WordPress `$wpdb->get_results()`](https://developer.wordpress.org/reference/classes/wpdb/get_results/) — MEDIUM confidence from current official documentation; confirms it returns the full result set as an array, motivating bounded archive pages.
- [PHP output-buffer flushing](https://www.php.net/manual/en/outcontrol.flushing-system-buffers.php) and [PHP `flush()`](https://www.php.net/flush) — MEDIUM confidence from current primary documentation; documents buffering limits and header/output-handler interactions.
- Local source and tests: `gigpress.php`, `output/ical.php`, `admin/db.php`, `admin/settings.php`, `templates/shows-list-footer.php`, `templates/sidebar-list-footer.php`, and `tests/compat/public-feeds.php` — HIGH confidence for current integration seams and compatibility contracts.
