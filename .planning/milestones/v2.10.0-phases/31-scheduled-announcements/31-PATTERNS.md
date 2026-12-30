# Phase 31 integration patterns

| Requirement | Existing pattern | Extension |
| --- | --- | --- |
| ANN-01 | [Shows selection](../../../../admin/show-selection.php), [publish review](../../../../admin/bulk-publish.php) | Save the exact checked IDs and show each exclusion. Use private 15-minute decisions and fresh publisher checks. |
| ANN-02 | [Event time](../../../../lib/event-time.php), [tour clocks](../../../../admin/tour-time.php) | Round-trip all candidate offsets. Require a real occurrence. Show local and UTC labels in every review. |
| ANN-03 | [Schema journal](../../../../admin/db.php), [visibility](../../../../lib/publication.php), [calendar pages](../../../../output/ical.php) | Add neutral columns and compare one request cutoff before counts, caps and paging in SQL. |
| ANN-04 | [Bulk storage](../../../../admin/bulk-store.php), [transactions](../../../../admin/bulk-apply.php), [snapshots](../../../../admin/bulk-fields.php) | Lock the current record and all members. Rotate a group revision with the full verified write. |
| ANN-05 | [Entry checks](../../../../admin/entry-publication.php), [Undo](../../../../admin/handlers.php), [site lock](../../../../lib/mutation-lock.php) | Protect pending rows from other routes. Return the group to drafts with a fresh revision. Keep article and performance state independent. |

Follow [the interface contract](31-UI-SPEC.md). Keep [the existing test matrix](../../../../tools/release/matrix.py) and extend its mandatory evidence.
