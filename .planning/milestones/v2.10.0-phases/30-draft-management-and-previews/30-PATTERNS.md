# Phase 30 patterns

| Change | Use | Constraint |
| --- | --- | --- |
| List membership | [List](../../../../admin/show-list.php) and [selection](../../../../admin/show-selection.php) | Validate before paging. A new filter set needs confirmation to discard old checks. |
| Copy | [Entry](../../../../admin/new.php), [ticket](../../../../admin/entry-publication.php), [write](../../../../admin/handlers.php) | Keep seconds, timezone, performance status and end date. Save to a new ID only. |
| Preview | [Shows](../../../../admin/shows.php) and [template loop](../../../../output/gigpress_shows.php) | Pass a finite private row set. Leave the [block](../../../../lib/shows-block.php) and public predicate unchanged. |
| Publication | [Bulk storage](../../../../admin/bulk-store.php), [snapshot](../../../../admin/bulk-fields.php) and [verified write](../../../../admin/bulk-apply.php) | One claim and report, row savepoints, independent privilege check and no inverse. |
| Import | [Upload](../../../../admin/csv.php), [preview](../../../../admin/csv-preview.php), [custom mapping](../../../../admin/csv-custom.php), [profiles](../../../../admin/csv-profiles.php) | Bind the chosen mode independently of layout. Only server-stored accepted rows are eligible. |
| Export | [Selection](../../../../admin/csv-export.php) and [live count](../../../../scripts/gigpress-admin.js) | Count exclusions under identical filters and preserve the original file contracts. |
| Acceptance | [Matrix](../../../../tools/release/matrix.py), [bulk](../../../../tests/compat/bulk-editing.cjs) and [selective CSV](../../../../tests/compat/selection-csv.cjs) | Require named assertions, inspect mobile and no-script behavior and check package identity. |
