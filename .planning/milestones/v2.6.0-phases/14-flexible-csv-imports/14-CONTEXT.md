# Phase 14 · Flexible CSV imports

Decisions approved 2026-12-23.

<domain>
Import third-party schedules on the existing Import/Export screen. Preserve the native 23-column template, exports, previously saved reviews, permissions and upload limits.
</domain>

<decisions>
## Implementation decisions

- **D-01** — Offer Custom CSV alongside the native import. Suggest comma, semicolon or tab, allow manual correction and show up to five sample records. Retain the 2 MB, site upload and 5,000-row limits.
- **D-02** — Suggest mappings for recognized source labels in any order. Require Date, Artist, Venue, City and Country once each. Offer all optional fields and Ignore. Flag missing, duplicate and ambiguous assignments.
- **D-03** — Use YYYY-MM-DD, DD.MM.YYYY, DD/MM/YYYY or MM/DD/YYYY as declared. Require the user to confirm the interpretation of ambiguous dates. Show normalized values. Accept HH:MM and HH:MM:SS and preserve blank versus midnight.
- **D-04** — Guide upload, mapping, review and import. Show original and normalized values together and errors by source row. Return to mapping without re-upload. Keep related posts opt-in, skip duplicates and conflicts, and preserve the existing explicit confirmation. Support keyboard use and JavaScript disabled.
</decisions>

<canonical_refs>
[Requirements](../../v2.6.0-REQUIREMENTS.md) · [Roadmap](../../v2.6.0-ROADMAP.md) · [Handoff](14-HANDOFF.md) · [Architecture](../../v2.6.0-research/ARCHITECTURE.md) · [CSV](../../../../admin/csv.php) · [Preview](../../../../admin/csv-preview.php) · [Admin](../../../../admin/import-export.php) · [Export](../../../../admin/csv-export.php) · [Browser check](../../../../tests/compat/release-csv.cjs)
</canonical_refs>

<code_context>
The current parser assumes a comma and stores at most 24 cells. The preview is private to the user and site. Reuse its validator, dry run and one-time confirmation.
</code_context>

<deferred>
Phase 15 owns reusable profiles, selective confirmation and issue reports. No automatic changes to existing shows.
</deferred>
