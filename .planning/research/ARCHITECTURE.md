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
