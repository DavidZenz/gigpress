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
