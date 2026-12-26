# Phase 22 integration points

| Responsibility | Existing path | Application |
| --- | --- | --- |
| Start from exact checks | [Selection](../../../../admin/show-selection.php) and [list](../../../../admin/show-list.php) | Extend the verified page command. Save visible changes before opening the draft. Carry the canonical return state. |
| Validate and authorize | [Editor](../../../../admin/handlers.php) and [permission](../../../../admin/listing-builder.php) | Reuse the status vocabulary, configured capability and existing records. Whitelist the six editable columns. |
| Serialize and verify | [Data lock](../../../../lib/mutation-lock.php), [calendar identities](../../../../lib/calendar-state.php), [permanent deletion](../../../../admin/permanent-delete.php) | Serialize with all other mutations. Re-read under lock. Check the transaction, before-image and final row. |
| Private lifetime | [Cleanup](../../../../admin/db.php) and [hooks](../../../../gigpress.php) | Scope records to this installation, site and operator. Use an independent namespace for edits and a scheduled expiry callback. |
| WordPress screen | [Shows](../../../../admin/shows.php) and [styles](../../../../css/gigpress-admin.css) | Use the load hook for submission and native 303 return. Escape at render time. Keep list forms and Trash intact. |
| Acceptance | [Administration](../../../../tests/compat/administration-list.php), [browser](../../../../tests/compat/show-management.cjs), [matrix](../../../../tools/release/matrix.py) | Verify persisted state through isolated requests and the installed candidate. Fail an incomplete report. |
