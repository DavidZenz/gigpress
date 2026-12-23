# Failure cases for GigPress 2.6.0

Research on 2026-12-23. Each item pairs an observable warning with an acceptance check.

| Phase | Warning | Prevention and recovery |
| --- | --- | --- |
| 13 | A green upgrade test installed a freshly built stand-in for the starting plugin. | Pin the published 2.5.0 archive and manifest. Verify the baseline before starting WordPress and verify the installed target against the candidate. Keep a separately labeled synthetic rehearsal. |
| 13 | The report validates its own list of expected checks. | Define required job names outside the observed results. Inject a missing, repeated, failed and stale job in offline tests. Preserve the 125 existing checks as coverage grows. |
| 13 | A maintainer expects publication after clicking Approve, but GitHub still lists a pending deployment. | Confirm the exact run, environment and reviewer. Read the [review history](https://docs.github.com/en/rest/actions/workflow-runs#get-the-review-history-for-a-workflow-run) and check the publish job. Never retry approval blindly. Preserve the fresh-dispatch rule on failure. |
| 13 | A release exists but a public asset briefly returns 404. | Recheck both public URLs with bounded retries and compare bytes. Report continuing failures separately from publication. Do not recreate an immutable release. |
| 14 | A header after column 24 disappears, or quoted notes become additional rows. | Parse the full supported source width with a bounded parser. Reject excess columns explicitly. Test embedded delimiters, newlines, doubled quotes, non-ASCII text and leading zeros. |
| 14 | An ambiguous date swaps month and day or an impossible date moves to the next month. | Require a declared interpretation and inspect [PHP parse diagnostics](https://www.php.net/manual/en/datetimeimmutable.getlasterrors.php). Test leap days, invalid dates, blank time versus midnight and the site's timezone. |
| 15 | A new source column shifts the mapping, or an old profile imports another site's data. | Validate layout and ownership before reuse. Store settings separately from data. Require a fresh preview for a changed layout. |
| 15 | Selecting thousands of rows silently loses the final choices. | Test above the [input variable limit](https://www.php.net/manual/en/info.configuration.php#ini.max-input-vars) with 5,000 rows. Reject incomplete selection submissions. Test empty, sparse and all-ready selections without JavaScript. |
| 15 | Existing records change after preview, or two rows depend on the same venue. | Re-evaluate only selected ready rows against current data. Reject stale or ineligible rows, keep existing shows unchanged and report the original row numbers. Retry the corrected subset. |
| 15 | The issue report changes transferred values or exposes a private upload. | Keep normal exports unchanged. Limit the report to useful diagnostics, check owner and site, and verify its spreadsheet behavior separately from the transfer CSV. |
| 16 | An invalid list produces a wider feed or returns every event. | Reject invalid or unavailable members as a whole. Distinguish an invalid request from a valid empty result. Exercise malformed, removed and repeated selections. |
| 16 | The preview matches the total but hides missing or repeated events. | Compare actual UID sets, including overlaps, identical dates, pagination boundaries, cancellation and history caps. Retest existing unfiltered, single-ID and UUID links. |
| 16 | Editing a preset changes subscriptions unexpectedly. | Decide whether links capture filters or follow a preset. Document the behavior and test edits, renames and deletion against a previously copied URL. |

## Verification boundaries

The approved 2.5.0 workflow establishes what happened in one run. It does not explain the earlier missing approval records. A successful import in Calc does not predict every spreadsheet's direct-open behavior. A correct calendar response cannot force a client's refresh schedule.
