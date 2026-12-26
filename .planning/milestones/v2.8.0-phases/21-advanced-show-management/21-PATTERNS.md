# Phase 21 implementation patterns

| Area | Nearest example | Adaptation |
| --- | --- | --- |
| Query | [Calendar selection](../../../../lib/calendar-selection.php) | Parse every member, canonicalize IDs, bind values and reject incomplete groups. Keep admin scopes separate. |
| Entity controls | [Listing Builder](../../../../admin/listing-builder.php) | Reuse searchable checkbox groups and accessible summaries. Preserve native submission and labels. |
| Page changes | [CSV page validation](../../../../admin/csv-selection.php) | Require a final marker. Use real show IDs and verify the current ordered page before merging. |
| Selection ownership | [CSV previews](../../../../admin/csv-preview.php) and [uninstall](../../../../admin/db.php) | Isolate temporary choices by user, site and list. Fail closed on expiry, stale revisions and missing data. |
| Writes | [Trash and Undo](../../../../admin/handlers.php) | Hand explicit IDs to the existing review. Preserve row-only Trash, confirmation rechecks and exact status restoration. |
| Evidence | [Visitor browser](../../../../tests/compat/visitor-filters.cjs) | Use the same synthetic sites and package verification. Assert selected IDs and untouched neighbors, including keyboard-only use. |
