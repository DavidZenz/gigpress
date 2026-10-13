# Domain Pitfalls

**Domain:** GigPress v1.0 Security Follow-up: CSV artist-name output and optional URL validation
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

## Sources

- [WordPress: Escaping Data](https://developer.wordpress.org/apis/security/escaping/) — official, updated 2025-05-22; escape late, `esc_html()` for element text, `esc_url()` for displayed URLs. Confidence: MEDIUM via verified web-search classification.
- [WordPress: esc_url_raw()](https://developer.wordpress.org/reference/functions/esc_url_raw/) — official reference, current crawled source; database/redirect sanitization and its display and SSRF limits. Confidence: MEDIUM via verified web-search classification.
- [WordPress: esc_url()](https://developer.wordpress.org/reference/functions/esc_url/) — official reference, current crawled source; display cleaning and automatic scheme/HTML-entity behavior. Confidence: MEDIUM via verified web-search classification.
- [WordPress: wp_parse_url()](https://developer.wordpress.org/reference/functions/wp_parse_url/) — official reference, current crawled source; parsing return contract and URL components. Confidence: MEDIUM via verified web-search classification.
- [PHP Manual: Validation Filters](https://www.php.net/manual/en/filter.constants.validation.php) — official reference, current crawled source; `FILTER_VALIDATE_URL` permissiveness and scheme limitations. Confidence: MEDIUM via verified web-search classification.
- Local implementation evidence: `admin/artists.php`, `admin/csv.php`, and `tests/compat/csv-import.php` at commit `47285be`; review disposition in `.planning/milestones/archived-20261013-phases/01-compatibility-baseline-and-menu-diagnosis/01-REVIEW-DISPOSITION.md`.

## Research Limits

- The research cache could not be written because its configured path is outside this task's writable filesystem boundary. Source retrieval and direct code inspection completed.
- Context7 and the configured Brave-backed search provider were unavailable in this agent environment, so the official WordPress and PHP pages were fetched through the available web-search fallback.
- This report evaluates CR-01 and WR-01 only. It does not certify every other historical or future GigPress output sink.
