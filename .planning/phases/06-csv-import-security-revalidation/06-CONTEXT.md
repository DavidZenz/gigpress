# Phase 6: CSV Import Security Revalidation - Context

**Gathered:** 2026-10-14
**Status:** Ready for planning

<domain>
## Phase Boundary

Revalidate the final source for the two approved CSV import security fixes: imported artist names containing markup must remain unchanged in storage and render as inert text in the Artists administration table; invalid nonblank Artist URL, Venue URL, Ticket URL, and External URL values must reject their row before it changes a show or related records, with the affected column identified. Blank optional URLs remain valid, accepted absolute HTTP(S) values remain unchanged, and existing capability and nonce protections remain in place.

This phase is limited to SEC-01 and SEC-02. It does not add URL repair or normalization, arbitrary CSV mapping, new import formats, or a new import workflow.
</domain>

<decisions>
## Implementation Decisions

### SEC-01 — Artist names

- **D-01:** Escape artist names at the Artists-table output sink so markup is displayed as inert text. Preserve the exact stored artist-name value.

### SEC-02 — Optional URLs

- **D-02:** Reject a row containing an invalid nonblank value in Artist URL, Venue URL, Ticket URL, or External URL before that row changes its show or related records. Report the affected CSV column.
- **D-03:** Blank optional URL values are valid. Preserve accepted absolute HTTP(S) values exactly; do not repair, normalize, or rewrite them.

### Authorization

- **D-04:** Retain the established capability and nonce protections on the CSV import and affected administration paths.

### the agent's Discretion

The phase scope and observable outcomes are already defined by the approved requirements and roadmap, so no unresolved product choices were identified. The planner may choose the smallest useful source-bound regression checks, fixtures, and task breakdown. Keep changes within the two security requirements and preserve existing CSV and administration behavior outside them.

</decisions>

<canonical_refs>
## Canonical References

**Downstream agents MUST read these before planning or implementing.**

### Scope and acceptance

- `.planning/ROADMAP.md` — Phase 6 goal and success criteria, including rejection before show or related-record changes.
- `.planning/REQUIREMENTS.md` — SEC-01 and SEC-02 requirements and their traceability.
- `.planning/PROJECT.md` — milestone purpose, compatibility constraints, and previously approved security decisions.

### Finding history and prior fix

- `.planning/milestones/archived-20261013-phases/01-compatibility-baseline-and-menu-diagnosis/01-REVIEW.md` — source review findings CR-01 and WR-01.
- `.planning/milestones/archived-20261013-phases/01-compatibility-baseline-and-menu-diagnosis/01-REVIEW-DISPOSITION.md` — recorded resolution of CR-01 and WR-01.
- `.planning/milestones/archived-20261013-phases/01-compatibility-baseline-and-menu-diagnosis/01-REVIEW-FIX.md` — implementation and verification record for those findings.

### Current source and regression coverage

- `admin/csv.php` — CSV field validation and import preparation/persistence flow; current source is authoritative over older code maps.
- `admin/artists.php` — Artists administration table output sink.
- `admin/handlers.php` — existing admin mutation entry point and import wrapper.
- `admin/import-export.php` — import results and affected-column feedback rendering.
- `tests/compat/csv-import.php` — current URL rejection, write-boundary, literal-value, and hostile artist-name regression checks.
- `tests/compat/administration-list.php` — administration table rendering checks.

No external specifications were supplied.
</canonical_refs>

<code_context>
## Existing Code Insights

### Reusable Assets

- `gigpress_csv_valid_optional_url()` and `gigpress_csv_validate_record()` in `admin/csv.php` already provide focused URL and row validation seams.
- `gigpress_csv_persist_record()` separates prepared row validation from writes to artist, venue, tour, and show records.
- `admin/artists.php` renders artist names in the existing artist URL link when present; retain the link behavior while ensuring the label text is escaped.
- `tests/compat/csv-import.php` already exercises all four URL columns, rejection before database writes, exact accepted URL storage, and hostile artist-name rendering.

### Established Patterns

- Admin pages and import outcomes are server-rendered and use WordPress escaping functions at output sinks.
- CSV input is validated into prepared records before the persistence path; row-level outcomes identify a field and provide correction guidance.
- Import and admin mutations use WordPress authorization and nonce boundaries. Verify these from the current source rather than assuming menu visibility alone provides authorization.

### Integration Points

- `admin/import-export.php` renders the upload and row-result UI, and routes import submissions through `admin/handlers.php`.
- `admin/handlers.php` delegates CSV work to `admin/csv.php`.
- `admin/artists.php` displays the persisted artist name and optional artist URL.
- `tests/compat/run.sh` and the compatibility test files provide the repository's WordPress/OrbStack verification harness; test setup must respect its owned-fixture lifecycle.
</code_context>

<specifics>
## Specific Ideas

- Preserve artist names and accepted URL strings byte-for-byte at the stored-value level; protect output by escaping at the HTML sink.
- Invalid URL feedback should identify the affected column without storing or silently rewriting the invalid value.
- No additional user-facing behavior or copy was requested.
</specifics>

<deferred>
## Deferred Ideas

None — discussion stayed within the Phase 6 boundary.
</deferred>

---

*Phase: 6-CSV Import Security Revalidation*
*Context gathered: 2026-10-14*
