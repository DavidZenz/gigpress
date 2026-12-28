# Phase 26 implementation patterns

| Responsibility | Reuse | Constraint |
| --- | --- | --- |
| Clock boundaries | [Event helpers](../../../../lib/event-time.php), [single-show editor](../../../../admin/timezones.php) | Validate exact identifiers and both dates. Preserve second precision, true midnight and unknown times. |
| Multiple dates | [Input](../../../../admin/schedule.php), [review](../../../../admin/schedule-dates.php), [insert](../../../../admin/schedule-save.php) | Carry overrides by occurrence key. Batch venue reads. Confirm only previously eligible dates. |
| Bulk changes | [History](../../../../admin/bulk-store.php), [comparison](../../../../admin/bulk-fields.php), [transaction](../../../../admin/bulk-apply.php) | Keep previews server-side. Recalculate before writing. Retain the original value per show. |
| Moves | [Occupant checks](../../../../admin/reschedule-dates.php), [group writes](../../../../admin/reschedule-apply.php) | Preserve IDs and relationships. Never write a partial linked group. |
| File transfer | [Mapping](../../../../admin/csv-mapping.php), [review](../../../../admin/csv-preview.php), [report](../../../../admin/csv-report.php), [export](../../../../admin/csv-export.php) | Keep native and mapped input on the same validator. Keep a single result per source row. |
| Verification | [Browser fixtures](../../../../tests/compat/run.sh), [release checks](../../../../tools/release/matrix.py) | Use owned disposable sites. Verify the pinned legacy bytes and separate mixed-zone transfer. |
