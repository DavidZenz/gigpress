# Phase 14 handoff to import profiles and conflict management

The [Phase 14 verification](../14-flexible-csv-imports/14-VERIFICATION.md) covers custom imports and the original template. Start the next discussion with [CSV-08 through CSV-12](../../v2.6.0-REQUIREMENTS.md#import-profiles-and-conflict-management) and the [research summary](../../v2.6.0-research/SUMMARY.md).

- [Mapping](../../../../admin/csv-mapping.php) uses source positions, an explicit separator and date format, and canonical destinations. The current review also contains the uploaded source. Named profiles must exclude uploaded show data. Discuss ownership and how to review header changes.
- [Review state](../../../../admin/csv-custom.php) expires 15 minutes after upload. Back discards the accepted rows and issues. It retains the mapping and replaces the token. [Confirmation](../../../../admin/csv-preview.php) consumes a private, site-specific review and rechecks eligible shows. Previously saved native reviews must still work.
- The [review screen](../../../../admin/csv-custom-view.php) displays 25 records per page. Today all ready rows across pages are imported together. Discuss explicit row choices at the 5,000-row limit, how to explain duplicates and conflicts, and what the correction report should contain. Preserve original record numbers and keyboard operation with JavaScript disabled.
- Keep the [three-site comparison](../../../../tools/release/spreadsheet.py) and [upgrade checks](../../../../tests/compat/updates/site.php) passing. The published baseline remains 2.5.0. Run the full compatibility inventory when qualifying the integrated milestone.

No Phase 15 design decisions have been recorded.
