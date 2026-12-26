# Scheduling integration points

| Source | Apply to Phase 23 |
| --- | --- |
| [Show entry](../../../../admin/new.php) and [validation](../../../../admin/handlers.php) | Use the established Add destination, labelled controls and field errors. Keep the existing single-show submission path intact. |
| [Event times](../../../../lib/event-time.php) | Validate calendar values before constructing clock times. Retain the unspecified sentinel, seconds and an inclusive end. |
| [CSV preview](../../../../admin/csv-preview.php) and [writer](../../../../admin/csv.php) | Freeze input, report existing matches and recheck eligible rows. A failed read cannot mean no duplicate. |
| [Review commands](../../../../admin/bulk-edit.php), [private records](../../../../admin/bulk-store.php) and [confirmation](../../../../admin/bulk-apply.php) | Scope nonces and records to the action and current operator. Reuse transaction and expiry safeguards. Allow only new shows from schedule tokens. |
| [Permanent deletion](../../../../admin/permanent-delete.php) and [uninstall](../../../../admin/db.php) | Drop references to removed shows and clean up owned options and scheduled work. |
| [Entry cases](../../../../tests/compat/administration-entry.php) and [browser acceptance](../../../../tests/compat/ADMIN-BROWSER.md) | Compare exact snapshots and real form submissions. Keep browser data separate from other fixtures and remove it after tests. |
