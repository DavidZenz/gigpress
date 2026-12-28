# Phase 26 research · International Tour Management

December 27, 2026 · [Decisions](26-CONTEXT.md) · [Earlier research](../../v2.9.0-research/ARCHITECTURE.md)

## Starting behavior

On `3619ea8` the [scheduler](../../../../admin/schedule-dates.php) validates a clock before looking up the venue. [Moving dates](../../../../admin/reschedule-dates.php) calls the same site-only check. I ran both checks against the [Phase 25 validator](../../../../lib/event-time.php) in the pinned PHP 8.3.38 and 8.6.1 images with a Vienna site and a New York performance. Both runtimes gave these results.

| Local date and clock | Schedule and move | New York |
| --- | --- | --- |
| 2027-03-14 02:30 | Allowed | Missing |
| 2027-03-28 02:30 | Blocked | Valid |
| 2027-10-31 02:30 | Blocked | Valid |
| 2027-11-07 01:30 | Allowed | Repeated |

[CSV](../../../../admin/csv.php) accepts exactly 23 headers. The [mapping suggestions](../../../../admin/csv-mapping.php) ignore `Show timezone` and the [encoder](../../../../admin/csv-export.php) drops an extra key. The 23-field output has a pinned digest that must remain valid. The existing [spreadsheet check](../../../../tools/release/spreadsheet.py) compares independent sites, spreadsheet cells, formula counts and exported bytes.

## Integration choices

1. Resolve the venue once per proposed performance using the existing batched lookup. Preserve a row’s choice across preview, correction and failed-insert retry. A saved empty choice follows WordPress even if its venue now has a named default.
2. [Bulk review](../../../../admin/bulk-fields.php) has one patch per action. Applying defaults instead needs a value per row. Derive and display it before confirmation, then compare against locked records and the effective rules. Preserve the existing source and destination checks, owner checks and per-row rollback.
3. [Moves](../../../../admin/reschedule-apply.php) retain groups and savepoints. Keep the grouping key independent of timezone. Move the two local dates, validate each clock against its own rules and keep guarded Undo. A changed site setting cannot alter a named show’s instant.
4. Version the interchange by exact header shape. Keep the original ordered 23 fields. The optional last column contains a named timezone or `site`. Rows without the column retain the site clock. Show validation results during [selective review](../../../../admin/csv-preview.php). Check changed interpretations and conflicting local slots again on confirmation. Never derive a venue default from an imported performance.
5. The [installed upgrade test](../../../../tests/compat/updates/preferences.php) compares review fingerprints generated on the published release. Keep empty choices comparable. Exercise the new behavior through the [release matrix](../../../../tools/release/matrix.py) without lowering prior checks.

## Validation Architecture

Use real WordPress cases for save, conflict, failed write and restore. Check keyboard, narrow screens and JavaScript disabled on installed fixtures. Include both clock-change weekends and a half-hour transition. Verify legacy output bytes alongside a separate 24-column spreadsheet round trip. No new runtime package, schema conversion or public rendering change is required.
