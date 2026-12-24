# Phase 15 · Import Profiles and Conflict Management

Approved 2026-12-23. Ready for planning.

<domain>
Reuse mappings, explain issues, select eligible shows and download corrections on the existing import screen. Preserve native exports, pending reviews and the ability to work without JavaScript.
</domain>

<decisions>
- **D-01:** Save named mappings privately for the current site and user. Support reuse, rename, update and deletion. Store layout, field mappings, separator and date format. Exclude uploaded shows. Warn and require fresh review on a changed header.
- **D-02:** Distinguish Ready, Already exists, Duplicate in file, Conflict and Invalid. Identify fields, show differing values and correction instructions and link existing shows when applicable. Never overwrite or merge.
- **D-03:** Initially select all ready rows. Support selecting individual rows, all or none across pages with a running total. Preserve choices across navigation, recheck eligibility before writing and work at 5,000 rows without JavaScript.
- **D-04:** Offer a private CSV issue report during review and after import, expiring automatically after 15 minutes. Include original row numbers, affected fields, reasons and next steps. Keep the 23-column export unchanged.
</decisions>

<canonical_refs>
[Requirements](../../v2.6.0-REQUIREMENTS.md) · [Roadmap](../../v2.6.0-ROADMAP.md) · [Architecture](../../v2.6.0-research/ARCHITECTURE.md) · [Handoff](15-HANDOFF.md) · [CSV](../../../../admin/csv.php) · [Review](../../../../admin/csv-preview.php) · [Custom state](../../../../admin/csv-custom.php) · [Mapping](../../../../admin/csv-mapping.php) · [Admin](../../../../admin/import-export.php) · [Mutation lock](../../../../lib/mutation-lock.php) · [Native acceptance](../../../../tests/compat/release-csv.cjs) · [Custom acceptance](../../../../tests/compat/custom-csv.cjs)
</canonical_refs>

<code_context>
Phase 14 already retains the mapping and source privately for 15 minutes and uses 25-row custom review pages. Both paths share the validator and dry run. Existing native reviews have accepted rows and no selection.
</code_context>

<deferred>
No automatic conflict resolution or external services. Calendar presets belong to Phase 16.
</deferred>
