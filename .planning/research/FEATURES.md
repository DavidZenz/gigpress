# Feature Landscape

**Domain:** GigPress CSV-import security follow-up
**Researched:** 2026-10-13
**Scope:** Only CR-01 and WR-01, both already implemented in commit `47285be`.
**Evidence confidence:** MEDIUM — findings were verified against primary WordPress, PHP, and OWASP documentation through the web-search provider; the configured confidence classifier assigns verified web-search material MEDIUM.

## Table Stakes

| Feature | Why Expected | Complexity | Notes | Confidence |
|---------|--------------|------------|-------|------------|
| Inert artist-name output in the Artists administration table (SEC-01 / CR-01) | An imported name is untrusted text. WordPress directs plugins to escape text enclosed by an HTML element at the output sink with `esc_html()`. | Low | Preserve the database value; encode only the table-cell representation after the existing text formatting. | MEDIUM |
| Strict optional URL contract at CSV validation (SEC-02 / WR-01) | URL columns labelled as URLs must not store malformed, relative, whitespace-containing, or unsupported-scheme values. OWASP recommends server-side allowlists; PHP documents that generic URL validation alone is too permissive to establish an expected protocol. | Low | The four columns are Artist URL, Venue URL, Ticket URL, and External URL. Blank remains valid. A nonblank value must be absolute HTTP or HTTPS and must survive the accepted-value check unchanged. | MEDIUM |
| Actionable rejection for each invalid URL column | CSV corrections are practical only when the importer says which column caused the rejection and what a user can enter instead. | Low | The rejection needs the row outcome, exact column name, a reason, and a next step that says to enter an absolute HTTP(S) URL or clear that field. | MEDIUM |
| No persistence for a rejected URL row | Validation must happen before related Artist, Venue, Tour, or Show writes so malformed values cannot create partial import state. | Low | This is part of the existing row-validation contract and protects retry behavior. | MEDIUM |

## Differentiators

No differentiators are appropriate for this milestone. The requested work closes two defined security findings while retaining GigPress's existing CSV format and behavior.

## Anti-Features

| Anti-Feature | Why Avoid | What to Do Instead |
|--------------|-----------|-------------------|
| Sanitizing or rewriting stored artist names | It changes imported source data and violates SEC-01's preservation requirement. | Store the original imported name; encode it only when rendering the Artists table cell. |
| Auto-correcting URLs by adding a scheme, trimming, percent-encoding, or otherwise normalizing them | A transformed value is not the imported CSV value and could silently change a destination. | Reject invalid nonblank input with column-specific correction guidance; persist accepted HTTP(S) input exactly as supplied. |
| Allowing non-HTTP(S) schemes, relative URLs, or hostless URLs | The contract requires an absolute HTTP(S) destination. Generic URL filters can accept schemes outside that contract. | Allowlist only `http` and `https`, require a scheme and host, and retain blank optional cells. |
| Client-side-only URL checks | Imported files can reach server-side validation without browser help, and client checks cannot enforce persistence safety. | Validate every record on the server before writes. |
| A broad data cleanup or public-template rewrite | The milestone addresses the named admin-table sink and four CSV columns; expanding it risks established import/export and presentation contracts. | Keep the fix confined to the Artists table display and CSV validation boundary. |

## Feature Dependencies

```text
CSV row decode
  → retain original scalar field values
  → validate the four optional URL columns before persistence
      → rejected row: row/column/reason/next-step feedback; no writes
      → prepared row: persist each accepted HTTP(S) value unchanged
  → Artists administration table escapes the stored artist name for HTML-text output
```

## Acceptance Behavior and Test Cases

| ID | Scenario | Expected behavior | Persistence assertion |
|----|----------|-------------------|-----------------------|
| SEC-01-A | Import an Artist value containing markup such as an image tag with an event handler. | The import may succeed as an ordinary artist name. The Artists table renders the name as text; the literal tag and event handler do not occur as live HTML. | The artist-name column remains equal to the imported string. |
| SEC-01-B | Render an existing imported artist with ordinary punctuation or markup-like characters. | Existing display formatting may run, then HTML-text escaping occurs at the final table-cell output sink. | Reading the stored artist name returns the original imported value. |
| SEC-02-A | Leave each of Artist URL, Venue URL, Ticket URL, and External URL blank. | The row remains valid under the existing optional-field contract. | Blank values retain their established storage behavior. |
| SEC-02-B | Supply `javascript:alert(1)` in Artist URL. | Reject the row before persistence. Feedback identifies `Artist URL` and instructs the user to enter an absolute HTTP(S) URL or clear the field. | No Artist, Venue, Tour, or Show is created or changed for that row. |
| SEC-02-C | Supply a relative value such as `example.test/venue` in Venue URL. | Reject before persistence with `Venue URL`-specific guidance. | No writes for that row. |
| SEC-02-D | Supply `https://` without a host in Ticket URL. | Reject before persistence with `Ticket URL`-specific guidance. | No writes for that row. |
| SEC-02-E | Supply an External URL containing whitespace. | Reject before persistence with `External URL`-specific guidance. | No writes for that row. |
| SEC-02-F | Supply absolute HTTP(S) values across all four columns, including query strings, percent-encoded data, and fragments. | Accept the row without rewriting any accepted URL. | Artist URL, Venue URL, Ticket URL, and External URL storage fields each equal their corresponding CSV cell exactly. |
| SEC-02-G | Re-import an accepted row, then correct and retry a rejected row. | Duplicate/retry outcomes retain their established reporting behavior; URL validation adds no partial related records. | Snapshots before and after a rejected validation remain identical. |

## MVP Recommendation

Prioritize:

1. Verify SEC-01-A and SEC-01-B against the final source: output is inert while stored artist text is unchanged.
2. Verify SEC-02-A through SEC-02-E: every invalid nonblank optional URL is rejected before any persistence and names its own column.
3. Verify SEC-02-F and SEC-02-G: absolute HTTP(S) values round-trip exactly and retries remain clean.

Defer: any new CSV mapping wizard, URL repair feature, broader stored-data remediation, or support for additional schemes. They do not serve either finding and would change the established import contract.

## Sources

- [WordPress: Escaping Data](https://developer.wordpress.org/apis/security/escaping/) — `esc_html()` for HTML text output, escape late, and URL storage/display distinctions. Confidence: MEDIUM.
- [WordPress: `esc_html()`](https://developer.wordpress.org/reference/functions/esc_html/) — HTML-block output escaping behavior. Confidence: MEDIUM.
- [WordPress: `esc_url_raw()`](https://developer.wordpress.org/reference/functions/esc_url_raw/) — database URL sanitization with an explicit acceptable-protocol parameter, distinct from display escaping. Confidence: MEDIUM.
- [PHP Manual: Validation Filters](https://www.php.net/manual/en/filter.constants.validation.php) — `FILTER_VALIDATE_URL` is permissive and needs additional expected-protocol checks. Confidence: MEDIUM.
- [OWASP: Cross Site Scripting Prevention Cheat Sheet](https://cheatsheetseries.owasp.org/cheatsheets/Cross_Site_Scripting_Prevention_Cheat_Sheet) and [Input Validation Cheat Sheet](https://cheatsheetseries.owasp.org/cheatsheets/Input_Validation_Cheat_Sheet.html) — context-specific encoding and server-side allowlist validation. Confidence: MEDIUM.
