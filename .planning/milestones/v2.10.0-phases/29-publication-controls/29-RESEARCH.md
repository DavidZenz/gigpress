# Publication controls research

December 29, 2026 · [Four decisions](29-CONTEXT.md) · [2.9.0 comparisons](29-BASELINE.md)

## Data and authority

The installed contributor and author cases demonstrate that changing an article's status cannot keep a performance private. Store `show_publication` independently of `show_status` and keep the original show ID. Give migrated rows the value `published`, including deleted rows for which a prior Undo can still be valid. Default new storage to `draft`. Change the default once after the additive migration so a resumed upgrade never updates existing draft rows. Verify the four tables, field definitions and marker through the current journal. Reject unreadable or malformed state before registering public routes.

The [WordPress capability check](https://developer.wordpress.org/reference/functions/current_user_can/) must use the live site setting and additionally `publish_posts` when changing public data. A [WordPress nonce](https://developer.wordpress.org/apis/security/nonces/) can be reused. Bind the add action to a form instance to prevent a repeated publication. Recheck edit intent against the database under the existing data lock. Keep permissions distinct from validation of dates, relationships and the optional time review. Perform these checks before creating any dependent records.

## Reads

Share one exact eligibility rule across the [listing query](../../../../lib/listing-selection.php), both [sidebar paths](../../../../output/gigpress_sidebar.php), [related shows](../../../../output/gigpress_related.php), [upcoming, all dates and the inner past limit](../../../../output/ical.php). RSS, visitor filters, JSON-LD, the block and the ordinary editor samples must inherit this selection. Exclude hidden rows before computing counts, option lists, grouping, pagination and feed validators.

The [calendar label lookup](../../../../lib/calendar-selection.php) can name an artist with zero dates. A rule requiring every artist to have a public show would break existing empty subscriptions. Distinguish records created privately from the established public directory. Keep newly private labels and artist counts out of public queries until a public performance uses them. Check link targets with [WordPress public visibility](https://developer.wordpress.org/reference/functions/is_post_publicly_viewable/) without changing stored relationships.

## Writes and recovery

- Individual shows need two actions for drafts and a distinct action for public updates. A default submit, invalid request, time preview or stale edit cannot publish an existing draft. Preserve a linked article on edit even if the publisher cannot edit someone else's draft.
- Existing multi-date creation and CSV confirmation create public shows. Tell the publisher, require both capabilities and set visibility explicitly at insertion. Leave draft import choices and reviewed bulk publication to Phase 30.
- Bind edits, shared entity changes, conversion, reordering, date moves, Trash, Undo and retries to current permissions. Normalize the new legacy-equivalent values when computing existing review fingerprints. A change from draft to public must still invalidate a private review.
- Preserve the verified recovery state for old upgrades and uninstall. Validate installed 2.9.0 to candidate transitions on both supported WordPress lines. A new plugin version, release tag or remote push is outside this phase.

## Validation Architecture

Use the repository's real WordPress administration, public publishing, CSV, hardening and upgrade cells. Add role changes and mixed-state controls to existing scenarios. Check signed-out HTTP separately from the logged-in editor. Rehearse the ZIP with temporary version metadata and the complete release inventory. Record browser outcomes, the exact tests, compatibility results, any warnings and known limits in the phase reports.
