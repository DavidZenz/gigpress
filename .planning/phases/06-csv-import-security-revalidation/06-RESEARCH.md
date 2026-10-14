# Phase 6: CSV Import Security Revalidation - Research

**Researched:** 2026-10-14
**Domain:** WordPress/PHP administration security; CSV row validation and persistence
**Confidence:** HIGH

<user_constraints>
## User Constraints (from CONTEXT.md)

### Locked Decisions

- **D-01:** Escape artist names at the Artists-table output sink so markup is displayed as inert text. Preserve the exact stored artist-name value.
- **D-02:** Reject a row containing an invalid nonblank value in Artist URL, Venue URL, Ticket URL, or External URL before that row changes its show or related records. Report the affected CSV column.
- **D-03:** Blank optional URL values are valid. Preserve accepted absolute HTTP(S) values exactly; do not repair, normalize, or rewrite them.
- **D-04:** Retain the established capability and nonce protections on the CSV import and affected administration paths.

### the agent's Discretion

The phase scope and observable outcomes are already defined by the approved requirements and roadmap, so no unresolved product choices were identified. The planner may choose the smallest useful source-bound regression checks, fixtures, and task breakdown. Keep changes within the two security requirements and preserve existing CSV and administration behavior outside them.

### Deferred Ideas (OUT OF SCOPE)

None — discussion stayed within the Phase 6 boundary.
</user_constraints>

<phase_requirements>
## Phase Requirements

| ID | Description | Research Support |
|----|-------------|------------------|
| SEC-01 | CSV-imported artist names containing markup render as inert text in the Artists administration table while their stored values remain unchanged, and the import/admin paths retain their required capability and nonce checks. [VERIFIED: `.planning/REQUIREMENTS.md:13`] | The current import row regression imports a hostile name and renders the Artists screen; add exact DB readback for that same value, then verify inert output. Current import entry and artist routes have capability and nonce guards. |
| SEC-02 | CSV import rejects invalid values in optional Artist URL, Venue URL, Ticket URL, and External URL columns before persistence, reports the affected column, and preserves accepted absolute HTTP(S) values unchanged. [VERIFIED: `.planning/REQUIREMENTS.md:14`] | The current row harness tests invalid values in all four columns, unchanged table snapshots, column-specific feedback, exact storage for accepted values, and a prepared base row whose four URL cells are blank. Keep checks at the row validation/write boundary. |
</phase_requirements>

## Project Constraints (from AGENTS.md)

- The supplied project instruction requires every shell command to start with `rtk`; follow this in planning and execution commands.
- No additional project-local skill rules were present in the repository directories inspected.

## Summary

The current source already follows the intended separation: it keeps CSV values as received, validates all four optional URL columns before a row is marked prepared, and sends only prepared rows to persistence. Invalid rows do not enter `gigpress_csv_persist_record`; feedback retains the field name and is escaped where the import result is rendered. [VERIFIED: `admin/csv.php:145-193,265-275`; `admin/import-export.php:20-30`]

The Artists administration table keeps the artist URL link and escapes its label. The import and affected admin routes also have established authorization boundaries. Existing compatibility tests cover hostile-name rendering, exact storage for a separate literal name, invalid URLs, exact URL storage, blank URL cells in a prepared base row, and import capability/nonce guards. Close the smallest remaining evidence gap by reading back the hostile name from the database for that same input. [VERIFIED: `admin/artists.php:157-164`; `tests/compat/csv-import.php:25-29,93-126`; `tests/compat/csv-workflows.php:55-65`; `tests/compat/fixtures/csv/import-records.php:4-9`]

**Primary recommendation:** Keep the work on these existing seams. Extend `import-rows` with exact storage readback for the hostile artist and explicit blank optional URL acceptance; revalidate the source-bound CSV workflow suite and the owned browser CSV smoke case for the actual multipart route and authorization behavior.

## Architectural Responsibility Map

| Capability | Primary Tier | Secondary Tier | Rationale |
|------------|-------------|----------------|-----------|
| CSV upload authorization, parsing, validation, and row outcomes | API / Backend | Database / Storage | WordPress admin PHP receives and validates the request before calling row persistence. |
| Artist, venue, tour, and show persistence | Database / Storage | API / Backend | Prepared row values are written through `$wpdb` and checked by readback. |
| Artists-table label rendering and import feedback | Frontend Server (SSR) | Browser / Client | WordPress PHP emits the admin HTML; context-specific escaping makes stored text inert in the browser. |
| Capability and nonce enforcement | API / Backend | Frontend Server (SSR) | Authorization is enforced at the request/action boundary; forms provide the nonce field. |

## Standard Stack

### Core

| Library | Version | Purpose | Why Standard |
|---------|---------|---------|--------------|
| WordPress core | 7.0+ | Admin pages, capabilities, nonces, URL and HTML escaping | Existing plugin runtime and security APIs. [VERIFIED: `.planning/PROJECT.md:72,85`] Quote: “WordPress 7.0+ and PHP 8.3+ are the minimum support targets” and “Set the minimum WordPress version to 7.0.” |
| PHP | 8.3+ | CSV validation and persistence code | Project support floor; no new PHP package is needed. [VERIFIED: `.planning/PROJECT.md:72,84`] Quote: “WordPress 7.0+ and PHP 8.3+ are the minimum support targets” and “Set the minimum PHP version to 8.3.” |
| `$wpdb` | WordPress-provided | Prepared queries and writes to GigPress tables | Existing persistence layer; the phase adds no database library. [VERIFIED: `admin/csv.php:221-262`] |

### Supporting

| Library | Version | Purpose | When to Use |
|---------|---------|---------|-------------|
| WordPress `esc_html()` / `esc_url()` / `esc_url_raw()` | Core | Escape HTML text and URL attributes; validate that an accepted URL would not be rewritten by storage sanitation | `esc_html()` for artist labels, `esc_url()` for the existing artist link, and `esc_url_raw()` as the URL acceptance round-trip check. [CITED: developer.wordpress.org/apis/security/escaping/] |
| WordPress `current_user_can()` and nonce APIs | Core | Enforce capability and CSRF checks on admin actions | Preserve the current import and administration request boundaries. [CITED: developer.wordpress.org/apis/security/nonces/; developer.wordpress.org/reference/functions/current_user_can/] |

### Alternatives Considered

| Instead of | Could Use | Tradeoff |
|------------|-----------|----------|
| Escaping the artist label where it is printed | Sanitizing/stripping markup before storage | Changes the literal artist name and conflicts with D-01. WordPress recommends context-specific escaping at output. [CITED: developer.wordpress.org/apis/security/escaping/] |
| Preserving an invalid URL by sanitizing or normalizing it | Rejecting the row with its field name | Rewriting violates D-03 and can conceal the source error. |

**Installation:** None. The phase needs no external packages.

## Architecture Patterns

### System Architecture Diagram

```mermaid
flowchart LR
  A[Authorized WordPress admin multipart request] --> B[Capability, method, action, and nonce gates]
  B --> C[CSV parser]
  C --> D[Validate complete row and four optional URLs]
  D -->|invalid| E[Rejected row with field, reason, next step]
  E --> F[Escaped import result HTML]
  D -->|prepared| G[Per-row persistence]
  G --> H[(Artists, venues, tours, shows)]
  H --> I[Artists admin table]
  I --> J[Artist URL via esc_url; label via esc_html]
```

The edges mirror the current request, validation, persistence, and rendering boundaries in `admin/csv.php`, `admin/import-export.php`, and `admin/artists.php`. [VERIFIED: `admin/csv.php:145-165,265-275,308-317`; `admin/import-export.php:20-30,53-70`; `admin/artists.php:157-164`]

### Recommended Project Structure

No new source directories are required. Extend the current contracts in `admin/csv.php`, the existing Artists output sink in `admin/artists.php`, and the compatibility tests in `tests/compat/csv-import.php`; use `tests/compat/run.sh` as the owned WordPress/OrbStack runner. [VERIFIED: `.planning/phases/06-csv-import-security-revalidation/06-CONTEXT.md:53-60,81-86`]

### Pattern 1: Validate the row before any row writes

**What:** Build the prepared record only after every CSV column passes validation. Loop over the four named URL columns, accepting blank strings and rejecting invalid nonblank values with the failing column in the outcome. Only a `prepared` outcome reaches persistence. The source says `return array('group' => 'prepared', ... 'values' => $values, ...)` and `($record['group'] ?? '') === 'prepared'`. [VERIFIED: `admin/csv.php:191-192,265-275`]

The source defines the acceptance predicate as:

```php
if ($value === '') return true;
if (preg_match('/[\x00-\x20\x7f\\\\]/', $value)) return false;
$parts = wp_parse_url($value);
if (!is_array($parts) || empty($parts['host']) || empty($parts['scheme'])) return false;
if (!in_array(strtolower($parts['scheme']), array('http', 'https'), true)) return false;
return esc_url_raw($value, array('http', 'https')) === $value;
```

**When to use:** Keep this invariant for Artist URL, Venue URL, Ticket URL, and External URL. The current exact values are `array('Artist URL', 'Venue URL', 'Ticket URL', 'External URL')`, and a rejection returns the original column through `gigpress_csv_detail(..., $column, ...)`. The source quote is: “foreach (array('Artist URL', 'Venue URL', 'Ticket URL', 'External URL') as $column)”; the rejection code is exactly `gigpress_csv_detail('rejected', $csv_row, $identity, $column, ...)`. [VERIFIED: `admin/csv.php:161-164`]

### Pattern 2: Escape at the HTML output sink

**What:** Keep the stored artist name intact; escape it when printed as the table link label. The current sink is:

```php
<td><?php if(!empty($artist->artist_url)) echo '<a href="'.esc_url($artist->artist_url).'">'; echo esc_html(wptexturize($artist->artist_name)); if(!empty($artist->artist_url)) echo '</a>';?></td>
```

**When to use:** Keep the existing optional link and its `esc_url()` behavior while preserving `esc_html()` on label text. WordPress documents `esc_html()` for text inside an HTML element, `esc_url()` for displayed URLs, and `esc_url_raw()` for storage. [VERIFIED: `admin/artists.php:160`; CITED: developer.wordpress.org/apis/security/escaping/]

### Pattern 3: Preserve separate capability and nonce guards

**What:** The import endpoint checks the configured capability, POST method, import action, then verifies the action nonce before upload processing. The source quote is: “if (!gigpress_csv_user_can_manage() || ($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST'” and “wp_verify_nonce($nonce, 'gigpress-action')”. [VERIFIED: `admin/csv.php:308-317`]

Artist add/update/delete actions use `check_admin_referer('gigpress-action')`, and the Artists submenu is registered with `$gpo['user_level']`. [VERIFIED: `admin/handlers.php:773-780,818-825,864-873`; `gigpress.php:95-104`] WordPress explicitly says nonces do not provide authorization and recommends `current_user_can()` for access control. Preserve both the capability route and nonce checks; don't treat a nonce as the permission check. [CITED: developer.wordpress.org/apis/security/nonces/]

### Anti-Patterns to Avoid

- **Sanitizing artist names on import:** loses literal characters and violates D-01; escape at the Artists-table sink.
- **Persisting `esc_url_raw()` output as a repair:** changes accepted URL values; compare the sanitized result to the original and reject values that would change.
- **Persisting before all row validation finishes:** allows an invalid URL to leave artist, venue, tour, or show writes behind.
- **Treating all-file atomicity as a requirement:** current logic validates then handles outcomes per row; the locked behavior is that the invalid row does not write its related records.
- **Dropping either the capability check or nonce:** WordPress documents these as separate controls. [CITED: developer.wordpress.org/apis/security/nonces/]

## Don't Hand-Roll

| Problem | Don't Build | Use Instead | Why |
|---------|-------------|-------------|-----|
| HTML text escaping | Manual entity replacement or tag stripping | WordPress `esc_html()` at the output sink | It is context-specific and protects literal markup as text. [CITED: developer.wordpress.org/apis/security/escaping/] |
| URL output escaping | Reuse HTML text escaping for an `href` | WordPress `esc_url()` | URL attributes have a distinct output context. [CITED: developer.wordpress.org/apis/security/escaping/] |
| Admin capability/CSRF checks | Custom role comparisons or nonce-only authorization | Existing `current_user_can()`/configured capability and WordPress nonce APIs | WordPress says nonce is not authorization. [CITED: developer.wordpress.org/apis/security/nonces/; developer.wordpress.org/reference/functions/current_user_can/] |

**Key insight:** Preserve values at input/storage boundaries and use WordPress's context-specific escaping only at the output boundary; URL validation should reject values whose allowed-protocol sanitation would rewrite them.

## Common Pitfalls

### Pitfall 1: A test proves inert HTML but not exact storage

**What goes wrong:** The hostile-name test can pass if the page escapes the right text while import has silently altered the database value.
**Why it happens:** The current hostile-name assertions check import success and escaped output, while the exact database assertion is for a different fixture name. [VERIFIED: `tests/compat/csv-import.php:113-126`]
**How to avoid:** Read back the hostile artist row and assert its `artist_name` is byte-for-byte the submitted value, then assert the Artists table contains only the escaped label and no raw event-handler markup.
**Warning signs:** Escaped HTML assertion exists without a stored-value assertion for the same hostile input.

### Pitfall 2: Blank URL fields become invalid

**What goes wrong:** Empty optional cells are rejected or rewritten, breaking the existing blank-column contract.
**Why it happens:** The URL predicate has an explicit empty-string success case; a refactor can accidentally move parsing ahead of this branch. [VERIFIED: `admin/csv.php:48-54`; `tests/compat/fixtures/csv/import-records.php:4-9`]
**How to avoid:** Assert that the fixture's four empty URL cells produce a prepared row and import without changing them into nonblank values.
**Warning signs:** A URL parser is invoked for `''`, or tests cover only populated URLs.

### Pitfall 3: Accepted values are normalized by validation

**What goes wrong:** Query escapes, percent encodings, fragments, or punctuation change between CSV input and storage.
**Why it happens:** `esc_url_raw()` is a sanitizer; its output can differ from the submitted value. The current equality check is what rejects such changes rather than storing them. [VERIFIED: `admin/csv.php:48-54`]
**How to avoid:** Retain exact-value comparisons after persistence for all four URL destinations. WordPress distinguishes `esc_url_raw()` for storage from `esc_url()` for display. [CITED: developer.wordpress.org/reference/functions/esc_url_raw/]
**Warning signs:** The prepared/persisted value is assigned from `esc_url_raw()` rather than retained from the CSV.

### Pitfall 4: UI visibility is mistaken for handler protection

**What goes wrong:** A route remains visible only to permitted users, but the import handler loses its request-time capability or nonce check.
**Why it happens:** WordPress nonces protect against CSRF and are not an authorization check. [CITED: developer.wordpress.org/apis/security/nonces/]
**How to avoid:** Keep the direct import guard assertions and the real multipart browser assertions for invalid nonce and subscriber requests; snapshot the database before and after denied requests.
**Warning signs:** Tests only inspect the menu capability or only submit a valid admin nonce.

## Code Examples

Verified patterns from the current source and WordPress documentation:

### URL decision and row rejection

```php
foreach (array('Artist URL', 'Venue URL', 'Ticket URL', 'External URL') as $column) {
    if ($values[$column] !== '' && !gigpress_csv_valid_optional_url($values[$column])) {
        return gigpress_csv_detail('rejected', $csv_row, $identity, $column, $reason, $next_step);
    }
}
```

Source: `admin/csv.php:161-165`. The exact list is quoted in Pattern 1; the branch uses the same source values. Row persistence only handles `prepared` records. [VERIFIED: `admin/csv.php:265-275`]

### Table label and URL output

```php
echo '<a href="' . esc_url($artist->artist_url) . '">';
echo esc_html(wptexturize($artist->artist_name));
echo '</a>';
```

Source: `admin/artists.php:160`. This preserves the link label structure and uses WordPress's escaping function for each context. [CITED: developer.wordpress.org/apis/security/escaping/]

## State of the Art

| Old Approach | Current Approach | When Changed | Impact |
|--------------|------------------|--------------|--------|
| Transform input values to make them safe for HTML | Keep stored text and escape at the HTML sink | WordPress documentation recommends escaping as late as possible; current checked-out source already uses this pattern. [CITED: developer.wordpress.org/apis/security/escaping/] | Stored artist names remain available as literal data; the table renders them as text. |
| Accept URL sanitation output as canonical storage | Require allowed absolute HTTP(S) input and exact `esc_url_raw()` round-trip | Current checked-out `admin/csv.php` implementation | Rewritten values are rejected rather than silently normalized. [VERIFIED: `admin/csv.php:48-54`] |

**Deprecated/outdated:** None specific to this phase. Do not introduce additional sanitizers or packages.

## Assumptions Log

| # | Claim | Section | Risk if Wrong |
|---|-------|---------|---------------|
| A1 | [ASSUMED] The one-runtime browser CSV smoke is sufficient to exercise the request route while the PHP/WordPress compatibility matrix exercises row validation on supported runtimes. | Validation Architecture | If the browser path differs by runtime, add the browser smoke to each runtime cell. |

## Resolved Questions

1. **[RESOLVED IN PLAN 06-01] Does the current hostile artist test prove stored-value preservation for that same input?**
   - Evidence gap: The current test checks import success and escaped output, while exact storage is checked for a separate literal artist value; it has no database readback for the hostile row. [VERIFIED: `tests/compat/csv-import.php:93-126`]
   - Planned resolution: Plan 06-01 adds a same-row database readback by the imported `artist_id` and compares stored `artist_name` to the submitted decoded PHP string with strict `===`.
   - Runtime status: Pending plan execution. This research resolution records the coverage decision and does not claim that the new assertion has passed.

## Environment Availability

| Dependency | Required By | Available | Version | Fallback |
|------------|------------|-----------|---------|----------|
| RTK | Required shell-command prefix | ✓ | Installed at `/opt/homebrew/bin/rtk` [VERIFIED: `command -v rtk`, 2026-10-14] | — |
| Docker CLI / Compose | Disposable WordPress/MariaDB compatibility and browser harness | CLI ✓ / daemon unavailable | Docker 29.8.2; Compose v5.5.0 [VERIFIED: Docker CLI and Compose version probes, 2026-10-14] | Retry when OrbStack's daemon socket is accessible; no local PHP runner was found. |
| PHP CLI | Optional local syntax/test execution | ✗ [VERIFIED: `command -v php`, 2026-10-14] | — | Use the PHP runtime inside the compatibility containers. |
| WordPress | Runtime for the harness | Container image not started because Docker daemon is unavailable [VERIFIED: `docker info`, 2026-10-14] | Selected by test runner | Existing owned Docker fixture. |

**Missing dependencies with no fallback:** None for the planned container-based checks. The current environment's Docker daemon was not reachable: `docker info` returned “permission denied while trying to connect to the Docker API at unix:///Users/davidzenz/.orbstack/run/docker.sock”.

## Validation Architecture

### Test Framework

| Property | Value |
|----------|-------|
| Framework | Repository compatibility harness: PHP assertions under WordPress + MariaDB containers |
| Config file | `tests/compat/compose.yaml`; browser HTTP fixture additionally uses `tests/compat/compose.browser.yaml` |
| Quick run command | `rtk proxy bash tests/compat/run.sh matrix --wp-lines 7.1 --php-branches 8.3 --scenario csv-workflows --case import-rows` |
| Full suite command | `rtk proxy bash tests/compat/run.sh matrix --wp-lines 7.0,7.1 --php-supported upstream --php-min 8.3 --error-reporting E_ALL --scenario csv-workflows --case all` |

These harness commands are source-derived from the runner's `csv-workflows` case registry and matrix options. [VERIFIED: `tests/compat/run.sh:550-585,1750-1755`; `tests/compat/csv-workflows.php:4-6`]

### Phase Requirements → Test Map

| Req ID | Behavior | Test Type | Automated Command | File Exists? |
|--------|----------|-----------|-------------------|-------------|
| SEC-01 | Hostile artist text imports, stored value remains exact, table label is inert, and import/admin protections remain | Integration + HTTP | Quick run above; then `rtk proxy bash tests/compat/run.sh browser-fixture --action smoke --wp [current exact 7.1 patch] --php 8.3 --case csv` | Existing `tests/compat/csv-import.php`, `tests/compat/csv-workflows.php`, `tests/compat/browser-bootstrap.php`; add hostile-row exact DB readback assertion |
| SEC-02 | Each invalid URL field rejects before related writes with field-specific feedback; blanks pass and accepted URL values remain exact | Integration | Quick run above | Existing `tests/compat/csv-import.php`; the blank fixture already passes validation, with an optional named assertion for traceability |

### Sampling Rate

- **Per task commit:** Run the targeted `import-rows` matrix case.
- **Per wave merge:** Run the `csv-workflows --case all` supported-runtime matrix.
- **Phase gate:** Run the matrix and the `browser-fixture --case csv` HTTP smoke against the same checked-out source; inspect both emitted results for PASS and database snapshot preservation on denied requests.

### Wave 0 Gaps

- [ ] Extend `tests/compat/csv-import.php` to read back the hostile artist row and assert exact stored `artist_name` for that same submitted input.
- [ ] Optional traceability improvement: give the blank-URL prepared-row check a specific assertion name and verify blank storage explicitly; the current fixture already has all four URL fields empty and the base row is asserted prepared.
- No framework install or new fixtures are necessary; current `import-rows` and CSV browser fixture already exist. [VERIFIED: `tests/compat/fixtures/csv/import-records.php:4-9`; `tests/compat/csv-import.php:25-29`; `tests/compat/browser-bootstrap.php:103-109`]

## Security Domain

The config contains the exact values `"security_enforcement": true` and `"security_asvs_level": 1`. [VERIFIED: `.planning/config.json:48-50`] The relevant controls are persistent-XSS output encoding, access control, input validation, and CSRF protection.

### Applicable ASVS Categories

| ASVS Category | Applies | Standard Control |
|---------------|---------|-----------------|
| V2 Authentication | No new authentication mechanism | Use the existing WordPress authenticated admin session. |
| V3 Session Management | Existing platform boundary | Preserve WordPress session-backed admin requests; this phase does not change sessions. |
| V4 Access Control | Yes | Keep the configured capability check at the admin route and request handler. |
| V5 Input Validation | Yes | Reject unsupported nonblank URL values before the row persistence boundary; preserve accepted values. |
| V6 Cryptography | No custom cryptography | Use WordPress nonce facilities; do not implement tokens or cryptography by hand. |

### Known Threat Patterns for WordPress/PHP

| Pattern | STRIDE | Standard Mitigation |
|---------|--------|---------------------|
| Stored markup rendered in Artists table | Tampering / Information disclosure | `esc_html()` on artist label at output; keep `esc_url()` for the optional href. |
| Forged import mutation | Spoofing / Elevation of privilege | Separate configured capability check and action nonce check. WordPress says nonce is not authorization. [CITED: developer.wordpress.org/apis/security/nonces/] |
| Invalid or unsupported CSV URL persisted into related records | Tampering | Require blank or an unchanged absolute HTTP(S) value before preparing the row. |
| Field/error text reflected into admin HTML | XSS | Escape field, reason, and next-step feedback with `esc_html()`. [VERIFIED: `admin/import-export.php:23-30`] |

## Sources

### Primary (HIGH confidence)

- Current checked-out source: `admin/csv.php`, `admin/artists.php`, `admin/handlers.php`, `admin/import-export.php`, `admin/csv-export.php`, `gigpress.php`.
- Current compatibility harness: `tests/compat/csv-import.php`, `tests/compat/csv-workflows.php`, `tests/compat/browser-bootstrap.php`, `tests/compat/run.sh`.
- Project decisions and requirements: `.planning/phases/06-csv-import-security-revalidation/06-CONTEXT.md`, `.planning/REQUIREMENTS.md`, `.planning/PROJECT.md`, `.planning/config.json`.

### Secondary (MEDIUM confidence)

- [WordPress Escaping Data handbook](https://developer.wordpress.org/apis/security/escaping/) — context-specific escaping, late escaping, `esc_html()`, `esc_url()`, and `esc_url_raw()`.
- [WordPress Nonces handbook](https://developer.wordpress.org/apis/security/nonces/) — nonce purpose and explicit separation from authorization.
- [WordPress `current_user_can()` reference](https://developer.wordpress.org/reference/functions/current_user_can/) — capability check API.
- [WordPress `esc_url_raw()` reference](https://developer.wordpress.org/reference/functions/esc_url_raw/) — URL sanitation intended for database/redirect use, not display.

## Metadata

**Confidence breakdown:**
- Standard stack: HIGH — current project metadata and current source were read; no package additions are needed.
- Architecture: HIGH — import, validation, persistence, rendering, and auth seams are all present in checked-out files.
- Pitfalls: HIGH — current test assertions expose the small same-input DB readback gap; WordPress guidance supports sink escaping and separate capability/nonce controls.

**Research date:** 2026-10-14
**Valid until:** 2026-11-13 (stable WordPress security APIs; revisit PHP/WordPress matrix and container availability before execution)
