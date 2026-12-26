# Phase 21 research · December 26, 2026

[Approved decisions](21-CONTEXT.md) · [Measured behavior](21-BASELINE.md) · [Milestone research](../../v2.8.0-research/SUMMARY.md)

## Integration points

The historical codebase map predates the Listing Builder and the 2.7.1 patch. The current sources and tests are authoritative. The existing [Shows screen](../../../../admin/shows.php) renders a GET filter form and a separate Trash form. Its navigation links cannot submit unsaved checks when scripts are disabled. The current [state and query helpers](../../../../admin/handlers.php) accept one scalar ID per group. PHP arrays and comma-separated lists currently fall back to a broader result.

Use the [shared selection parser](../../../../lib/calendar-selection.php) for complete groups and verified active names. Keep the saved list state scalar for the existing action links and confirmations. Encode URL values exactly once. Bind literal search text using [wpdb::esc_like](https://developer.wordpress.org/reference/classes/wpdb/esc_like/) followed by preparation. Keep the existing expiry boundary and ID tie breaker. Report a filtered total distinct from global scope totals.

Use native submits to send just the currently visible checks. Re-read the ordered page and bind its IDs, state, site and selection revision to the request. Reject incomplete forms and stale pages. Successful navigation returns a canonical GET so refreshing cannot resubmit a selection. Use an expiring site-local reference for selected IDs, including owner and membership filters. An independent list starts empty. Review against fresh rows and provide a clear recovery path for expiry and unavailable shows. A stale selection must never silently become all results.

## Validation Architecture

Keep [server-side coverage](../../../../tests/compat/administration-list.php) in the existing navigation and bulk cases, including exact rendered IDs and a previous-state comparison. Run real forms in the loopback browser fixture with and without scripts on each supported WordPress line. Test stable sorting, return links, the clear warning, stale checks, page-size changes, narrow reflow and the 2.7.1 mixed-status Undo. Measure the filtered page on a synthetic 50,000-show archive. Add no new package dependency.
