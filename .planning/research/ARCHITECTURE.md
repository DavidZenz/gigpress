# Integration points for GigPress 2.8.0

December 26, 2026 · Proposed design based on the 2.7.1 checkout

The list answers “which shows match?” The selection answers “which shows did I check?” A preview records “what exactly did I agree to change?” Keep these three answers separate. An edit must never rerun a filter to decide which rows to write.

## 21 · Resolve the list and capture the selected IDs

1. **Parse once.** Extend [gigpress_list_state](../../admin/handlers.php#L394). Accept existing single-ID links and retain the meaning of `-1` for an unfiltered group. Treat a malformed group, an unavailable member and a valid empty result distinctly. Continue to honor `view_show_id` as a deliberate direct link from a result. Preserve the existing user preferences for scope and page size.
2. **Filter and count.** Map artist, tour and venue choices to the [existing ID parser and SQL rules](../../lib/calendar-selection.php). A group can match several IDs, with an intersection across groups. Resolve names in batches and check active tours. Keep admin permission and error handling local. The [public listing](../../lib/listing-selection.php) has its own output policy.
3. **Choose the time rule explicitly.** For inclusive overlap, add `show_expire >= from` and `show_date <= through` independently when supplied. Apply the existing Upcoming or Past rule on expiry using [GIGPRESS_NOW](../../gigpress.php#L48). It has a deliberate offset and can differ from the site's local date. Use the site timezone when constructing show times in Phases 23–24.
4. **Render the same state everywhere.** The current [query](../../admin/handlers.php#L443) shares conditions for total and rows, clamps the page and breaks ties by ID. The [scope tab counts](../../admin/shows.php#L50) are separate, global totals. Make the filtered total clear. Keep URLs, hidden fields, Reset, pagination, Edit/Copy, Trash, Undo and [permanent deletion](../../admin/permanent-delete.php#L159) compatible. Current hidden fields assume scalar values.
5. **Track exact choices.** Adapt [CSV page validation](../../admin/csv-selection.php#L30) to live show IDs. A CSV row number is stable only inside its review. Bind a short-lived selection to the site, user and particular list session. Keep the rendered IDs for each submitted page and a revision. Merge only that page's checked and unchecked IDs. Reject missing end markers, unexpected IDs or stale submissions without losing earlier choices. Recheck availability at review. Keep row actions limited to their own row.

For a native form, support an explicit way to save selections and move to another page. JavaScript can enhance navigation and counts. Keep the search, date and selection policies open for Phase 21 discussion. Test multiple tabs and an archive too large to load into a single page.

## 22 · Preview a change and retain its inverse

Use a distinct operation type for bulk edits. The [Trash confirmation](../../admin/handlers.php#L516) already checks permission, expiry, ownership, the exact selected IDs and row snapshots. It uses a 15-minute preview and a single-use claim. Its [Undo record](../../admin/handlers.php#L482) contains the original status, owner and token. It cannot restore a previous venue, tour or price.

- Validate the intended field changes and related IDs. Resolve each selected ID to a show and generate a per-show before/after comparison. Make missing, unchanged and conflicting rows visible. A preview must not save a show, create a related record or update defaults.
- On confirmation, recheck the [capability](https://developer.wordpress.org/reference/functions/current_user_can/) and [request intent](https://developer.wordpress.org/reference/functions/check_admin_referer/), claim the operation once under the [data lock](../../lib/mutation-lock.php) and compare the current records with the review. Initialize calendar identities before changing rows. Verify writes by reading back the exact result. Decide with the user how a mixed set of conflicts should proceed.
- Reserve durable, private Undo data before writing. Make only verified successes eligible. On Undo compare the saved result with current data, restore prior values only where safe, verify each result and consume it once. Handle interrupted operations without replaying successful writes. Include expiry and cleanup in [uninstall](../../admin/db.php#L527). Avoid adding bulk data to URLs or global preferences.

## 23 · Expand dates before saving

[Show preparation](../../admin/handlers.php#L161) can create an artist, venue, tour or related post. The [save operation](../../admin/handlers.php#L241) can also update defaults. Separate pure validation and date generation from those side effects. Generate a finite ordered list, apply exclusions, retain multi-day spans and validate each local start and end. Present the exact proposed rows.

Use the same identity as the [CSV duplicate check](../../admin/csv.php#L296) for an existing non-deleted show with the same artist, venue, start date and time. Check within the proposed list too. Verify again under the lock at confirmation. Return one ordinary show ID per success. Report failed dates so retrying cannot recreate earlier successes. Decide whether new related records can be shared or should be chosen in advance.

## 24 · Move existing records and verify what subscribers see

Use Phase 22's review and inverse with Phase 23's date checks. Calculate each proposed start and inclusive end by civil days. Compare the entire set of proposed destinations with each other and the rest of the schedule. A target that another selected show might vacate needs a safe outcome even if that other move fails.

Update the existing IDs. Before mutation preserve the [regular, all-dates and stable UIDs](../../lib/calendar-state.php#L65). On a fresh feed request the [revision code](../../lib/calendar-state.php#L155) compares the exported payload. A cancellation must remain visible as cancelled. An unchanged payload must keep its revision. Check the original subscription URLs with [filtered feeds](../../tests/compat/public-filtered-calendar.php), including movement out of a visible month and across a history limit.

## Upgrade and release verification

The checked-in [previous version](../../tools/release/baseline.json) remains 2.7.0 from the 2.7.1 release. Use the verified 2.7.1 pair when preparing 2.8.0 upgrade tests. Preserve the existing 2.4.5 manual bridge, failed native installation and retry in the [upgrade browser](../../tests/compat/updates/browser.cjs). At the 2.7.1 checkpoint create a saved listing, block and shortcode alongside the existing CSV profile and calendar preset. Compare settings, selected IDs, published output, pending reviews and feed identities after failure and retry on single site and multisite. Extend [matrix evidence](../../tools/release/matrix.py) for the new workflows before a full rehearsal. Leave versioning and publication to the [release process](../../docs/releasing.md).
