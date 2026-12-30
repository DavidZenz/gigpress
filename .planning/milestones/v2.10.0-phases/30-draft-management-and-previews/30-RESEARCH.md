# Phase 30 research

December 29, 2026 · [Context](30-CONTEXT.md) · [Milestone architecture](../../../research/ARCHITECTURE.md)

## Finding and copying shows

[Selection](../../../../admin/show-selection.php) binds ordered IDs and a revision to a site, user and filter set. Extend both the list predicate and membership criteria. Retain the warning on a real filter change and the ordinary sort and page behavior. The [entry ticket](../../../../admin/entry-publication.php) already covers the login and source facts. Bind the copy action to the ticket and keep it through time previews and validation. Copy performance data into an unsaved entry without assuming the source post is editable. Ignore site preferences that would create an article on a new entry.

## Private listing

The [builder sample](../../../../lib/listing-preview.php) is intentionally limited and represents the public query. Use a separate authenticated Shows POST, restrict rows to selected active draft records including sold-out and cancelled performances, and render the public layout without subscription controls, structured data or remote resources. Reuse the page nonce with the site and exact membership. Check the management capability again before output. No public query parameter, URL ticket or global query exception is needed.

WordPress documents [nonces](https://developer.wordpress.org/apis/security/nonces/), [session tokens](https://developer.wordpress.org/reference/functions/wp_get_session_token/), [capabilities](https://developer.wordpress.org/reference/functions/current_user_can/) and [private response headers](https://developer.wordpress.org/reference/functions/wp_get_nocache_headers/). Use nonce verification for request origin, an independent permission check for access and a consumed review for a one-time write. Check actual response headers in Chromium.

## Reviewed publication

[Bulk transactions](../../../../admin/bulk-apply.php) check table engines, claim the review under lock, verify connection ownership, roll back individual write mismatches and commit the complete report with changes. Use a dedicated channel and fixed draft-to-published transition. Leave the generic bulk field allowlist closed. Snapshot the show and its shared entities, including clock facts, and recheck before writing. Retain only failed IDs for a fresh retry against the old facts. Expire records and remove erased IDs. The history resolves a lost confirmation response without a second write.

## CSV

Native and mapped reviews share [token rotation and storage](../../../../admin/csv-custom.php) and [selection](../../../../admin/csv-selection.php). Persist visibility on the review itself. Keep it out of saved profiles and source columns. On confirmation, validate access and preserve intent under the write lock. Existing reviews without an explicit mode need conservative handling. Use the existing diagnostic-only report and a fresh review after source correction. Include drafts in duplicate detection. Keep new names private until a public booking uses them. Count omitted drafts with the same scope as the public export, without reading draft values into the download.

## Validation Architecture

Run the existing WordPress harness against live tables, use disposable synthetic roles, compare visitor responses, inject changed data and failed writes and check the installed ZIP across both supported WordPress lines. Require additive checks in the release inventory. Keep the 2.9.0 baseline and plugin version fixed. See [validation](30-VALIDATION.md).

The optional codebase map predates several release and block files. Planning uses current tracked handlers, tests, scripts and templates as the source of truth. No new dependency or database migration is needed.
