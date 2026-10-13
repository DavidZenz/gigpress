# Project Research Summary

**Project:** GigPress v1.0 Security Follow-up  
**Domain:** Procedural WordPress plugin CSV-import security verification  
**Researched:** 2026-10-13  
**Confidence:** MEDIUM

## Executive Summary

This milestone is a focused final-source verification of two already implemented CSV-import security fixes in commit `47285be`. GigPress must keep imported artist names as their original stored values while making those values inert when read into the Artists administration table. It must also allow blank optional URL cells, while rejecting nonblank values unless they are unchanged, absolute HTTP(S) URLs before a row can create or update any artist, venue, tour, or show data.

The recommended approach is to retain the current WordPress and PHP stack and verify the established end-to-end seams rather than add dependencies or a normalization layer. At the HTML boundary, `esc_html( wptexturize( $artist->artist_name ) )` makes table text safe while preserving the database literal. At the CSV boundary, `gigpress_csv_valid_optional_url()` applies structural parsing, a strict HTTP(S) allowlist, unsafe-character rejection, and `esc_url_raw()` equality before persistence. The central risk is a superficially passing test that skips the real render or persistence path; the verification phase must assert both no HTML injection/no invalid-row writes and exact stored-value preservation.

## Key Findings

### Recommended Stack

No stack change is warranted. WordPress 7.0+ and PHP 8.3+ already supply the complete policy surface, and the current implementation at `47285be` uses it correctly. Adding a package, network validation, schema change, or migration would widen scope without improving either finding.

**Core technologies:**

- **WordPress `esc_html()`**: encodes imported artist labels at the HTML text sink while leaving stored CSV values raw.
- **WordPress `wp_parse_url()` and `esc_url_raw()`**: establish URL structure and an unchanged-value check for CSV persistence.
- **WordPress `esc_url()`**: remains the correct escape at link-attribute output sinks.
- **PHP 8.3+**: supports the existing typed helper; no additional runtime feature is required.

### Expected Features

**Must have (table stakes):**

- **CR-01 / SEC-01**: an artist name containing markup renders as inert text in the real Artists admin table, while stored `artist_name` equals the imported literal.
- **WR-01 / SEC-02**: blank URL columns remain valid; every nonblank Artist URL, Venue URL, Ticket URL, and External URL must be an unchanged absolute HTTP(S) URL.
- **Actionable invalid-row outcomes**: rejection identifies the exact column, gives correction guidance, and prevents all row-related writes.
- **Exact accepted-value preservation**: valid URLs with query strings, percent encoding, fragments, or mixed-case schemes persist exactly as submitted.

**Should have (competitive):**

- None. This milestone closes defined security findings and should not add user-facing scope.

**Defer (v2+):**

- URL repair, scheme insertion, trimming, normalization, reachability/DNS checks, broader data remediation, and reviews of unrelated HTML sinks.
- Any server-side URL fetching requires a separate SSRF design review.

### Architecture Approach

Keep the existing two-boundary design. `gigpress_csv_validate_record()` prepares or rejects every decoded row before `gigpress_csv_persist_record()` can create related entities; the URL helper permits blank values and otherwise requires no whitespace/control/backslash characters, a scheme and host from `wp_parse_url()`, an HTTP(S) scheme, and exact `esc_url_raw()` preservation. Separately, `gigpress_artists()` owns the final HTML text encoding for artist labels while continuing to use `esc_url()` for optional `href` values.

**Major components:**

1. **`admin/csv.php`** — parses records, validates all four optional URLs, classifies row outcomes, and persists only prepared rows.
2. **`admin/artists.php`** — renders raw stored names safely in the Artists administration table.
3. **`tests/compat/csv-import.php` / `import-rows` workflow** — integration seam for CSV parsing, writes, stored-value checks, and the real Artists renderer.

### Critical Pitfalls

1. **Escaping at storage rather than the final HTML sink** — preserve the raw name and escape only when rendering each context-specific output.
2. **Treating parseable or sanitized text as a valid URL** — require host, HTTP(S), unsafe-character rejection, and equality with `esc_url_raw()`.
3. **Validating after related writes begin** — keep every optional URL check in record preparation so a rejected row leaves no entities or associations behind.
4. **Testing only a helper or a visible string** — invoke the real CSV import and Artists renderer, then assert encoded output, absent injected markup, and exact database values.
5. **Broadening the URL destination policy** — do not reject otherwise accepted HTTP(S) hosts, ports, credentials, or IDN forms without a new product/security decision.

## Implications for Roadmap

Based on the narrow scope and complete implementation, use one verification-focused phase.

### Phase 1: Final-source CSV security verification

**Rationale:** Both fixes are present in `47285be`; the remaining work is to establish that the final source retains the correct output and pre-persistence boundaries across the repository compatibility workflow.

**Delivers:** Evidence that hostile artist-name markup is stored literally but emitted as inert text; invalid nonblank values in all four URL columns are rejected with column-specific guidance and no writes; blank URLs still work; and accepted absolute HTTP(S) literals persist byte-for-byte.

**Addresses:** CR-01 / SEC-01, WR-01 / SEC-02, actionable rejection, rejected-row isolation, and exact accepted-value preservation.

**Avoids:** premature storage escaping, URL auto-repair, sanitization-as-validation, partial writes, and renderer-independent tests.

### Phase Ordering Rationale

- The output and validation checks are independent runtime boundaries but share one existing `import-rows` integration fixture, so they belong in a single verification phase.
- Validate before inspecting persistence and rendering: proving row rejection has no writes establishes the prerequisite state for all read-back assertions.
- No implementation, dependency, schema, or migration phase is justified because the final-source remediation is already committed.

### Research Flags

Phases likely needing deeper research during planning:

- **Phase 1:** No external research pass is needed. Planning should inspect the final source and run the existing compatibility matrix; the policy and seams are already documented.
- **Future outbound URL feature:** Requires a dedicated SSRF review before any imported URL is fetched server-side.

Phases with standard patterns (skip research-phase):

- **Phase 1:** WordPress late output escaping and strict server-side allowlist validation are established, official-documentation-backed patterns.

## Confidence Assessment

| Area | Confidence | Notes |
|------|------------|-------|
| Stack | MEDIUM | Official WordPress/PHP documentation supports the chosen core APIs; local commit evidence confirms the supported baseline and implementation. |
| Features | MEDIUM | Primary WordPress, PHP, and OWASP guidance supports the behavior; scope is explicitly constrained by SEC-01 and SEC-02. |
| Architecture | HIGH | Local code and `47285be` identify the exact validation, persistence, rendering, and compatibility-test seams. |
| Pitfalls | MEDIUM | Prevention strategy is supported by official guidance and local regression coverage; the review does not certify unrelated sinks. |

**Overall confidence:** MEDIUM

### Gaps to Address

- **Final-source runtime evidence:** Re-run the supported WordPress/PHP CSV-workflow matrix against the final source; research records prior passing evidence but this milestone exists to revalidate it.
- **Boundary scope:** The findings certify the Artists administration label sink and four named CSV URL columns only. Treat every other template or renderer as separate scope.
- **URL policy scope:** No decision establishes DNS, reachability, redirect, private-network, or destination-host restrictions. Preserve the current syntax contract unless product requirements change.

## Sources

### Primary (HIGH confidence)

- Local implementation at commit `47285be` — `admin/artists.php`, `admin/csv.php`, and `tests/compat/csv-import.php`; confirms the current call paths and regression seams.
- [WordPress Escaping Data](https://developer.wordpress.org/apis/security/escaping/) — late, context-specific escaping.
- [WordPress Validating Data](https://developer.wordpress.org/apis/security/data-validation/) — server-side, allowlist-based validation.
- [WordPress `esc_html()`](https://developer.wordpress.org/reference/functions/esc_html/), [`esc_url_raw()`](https://developer.wordpress.org/reference/functions/esc_url_raw/), [`esc_url()`](https://developer.wordpress.org/reference/functions/esc_url/), and [`wp_parse_url()`](https://developer.wordpress.org/reference/functions/wp_parse_url/) — exact core API roles.
- [PHP `parse_url()` manual](https://www.php.net/manual/en/function.parse-url.php) — parsing is not URL validation.

### Secondary (MEDIUM confidence)

- [OWASP Cross Site Scripting Prevention Cheat Sheet](https://cheatsheetseries.owasp.org/cheatsheets/Cross_Site_Scripting_Prevention_Cheat_Sheet) — context-specific encoding.
- [OWASP Input Validation Cheat Sheet](https://cheatsheetseries.owasp.org/cheatsheets/Input_Validation_Cheat_Sheet.html) — server-side allowlist validation.

---
*Research completed: 2026-10-13*  
*Ready for roadmap: yes*
