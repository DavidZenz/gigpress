# Required Phase 05 review follow-ups

The Phase 03 review deferred the three items below to Phase 05. On December 21, 2026 they were reconciled against [Phase 05 verification](milestones/archived-20261013-phases/05-csv-import-export/05-VERIFICATION.md) and fresh CSV workflow results. All three are closed.

- **CR-04** passed escaped outcome, literal storage, upload and field error checks.
- **CR-05** passed the conversion preview and retry cases, including injected failures, retained relationships and duplicate prevention.
- **CR-07** passed the migrated row and export checks. Existing status `0` is preserved on export and rejected on new import for explicit manual correction, as recorded in [decision D-13](milestones/archived-20261013-phases/05-csv-import-export/05-01-SUMMARY.md).

## Original acceptance criteria

| Finding | Required work | Required evidence |
|---|---|---|
| CR-04 | Destination-encode every imported artist/city/venue, filename and error notice, including skipped and upload-failure outcomes. | Actual hostile CSV import outcomes remain text, cannot create executable markup and preserve intended stored data. |
| CR-05 | Tour conversion must verify artist identity and every show reassignment before deleting the source; preserve failed relationships for safe retry and accumulate all outcomes. | Inject INSERT/UPDATE/DELETE failures for early and late tours; no dangling relationships/data loss, truthful partial results, safe retry without duplicates. |
| CR-07 | Use textual show_status format and validate active/cancelled/soldout supported values; prevent positional format drift. | Round-trip every supported status, exact relationships/counts; an explicit human decision for preexisting status 0 because original status cannot be inferred. |

Keep Phase 04 migrated public/feed/template and Phase 05 migrated CSV evidence separate from synthetic fresh-workflow matrix checks.
