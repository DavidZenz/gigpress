# Phase 21 handoff to bulk editing

[Phase 21 verification](../21-advanced-show-management/21-VERIFICATION.md) covers the exact set administrators can review. [BULK-01 through BULK-05](../../v2.8.0-REQUIREMENTS.md#bulk-editing) and the [roadmap](../../v2.8.0-ROADMAP.md#phase-22-bulk-editing) describe the next work. No Phase 22 interaction or write decisions have been recorded.

- [Selection helpers](../../../../admin/show-selection.php) recheck the owner, site, filter set, ordered page and revision under the [data lock](../../../../lib/mutation-lock.php). Use the eligible selected IDs. A match count, a rendered page and a stored reference each have different meanings.
- [The Shows screen](../../../../admin/shows.php) accepts native submissions. Paging and review merge visible checks. The selection expires two hours after its last change and can disappear earlier. A preview needs its own record of which rows, field values and destinations were reviewed.
- [Existing Trash and Undo](../../../../admin/handlers.php) verify the original status per row. Keep bulk field history separate and preserve later edits. The [administration fixtures](../../../../tests/compat/show-management.php) cover a stale warning, 301 checked rows, two unchecked neighbors and a mixed-status restore.
- [The rehearsal](../21-advanced-show-management/21-ZIP-ACCEPTANCE.md) uses the verified 2.7.1 upgrade baseline. Continue testing WordPress administration, public views, CSV and subscribed calendars as the editing workflow grows. The plugin and public release stay at 2.7.1.
