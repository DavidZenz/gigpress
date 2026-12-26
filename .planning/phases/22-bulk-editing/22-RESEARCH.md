# Bulk editing research

## User constraints

[Decisions D-01 through D-04](22-CONTEXT.md) and [the handoff](22-HANDOFF.md) require six explicit choices, a per-show comparison, a mixed result and a private recovery window. Use the checked set even if a filter later matches more rows. No new entities, scheduling, defaults, related post edits, public endpoints or database schema changes.

## Selection and intent

The list handler already merges visible checks with the eligible off-page IDs under the site lock. Freeze these IDs in a draft. The review should store a full-row fingerprint, the relevant names, the exact old and new values for requested columns and the reviewed destinations. The fields other than status and venue can be cleared. An empty Set is invalid. The database distinguishes a null ticket value from an empty string. Preserve that distinction on Undo.

[Transients may disappear before expiry](https://developer.wordpress.org/apis/transients/). Store the draft, 15-minute review and 24-hour report independently of list caching. [WordPress nonces](https://developer.wordpress.org/apis/security/nonces/) permit repeat requests. Combine stage-specific POST nonces with a single-use record scoped to the site, owner and installation epoch. Check current capability on every access. Keep the token and IDs out of new query parameters.

## Confirmation and recovery

Use private [non-autoloaded options](https://developer.wordpress.org/reference/functions/add_option/) in the current site's table. Follow the raw database pattern for irreversible deletion to keep transactional writes independent of object cache. Require transactional storage before mutation. Initialize calendar identity outside the edit transaction. Lock the review and current rows, reserve recovery data first, then isolate each edit with a savepoint. A stale record or destination is a conflict. Ignore unchanged columns and verify [affected rows](https://developer.wordpress.org/reference/classes/wpdb/update/) and full readback before recording success. Failure to save the complete report rolls back show changes and the claim.

Retain only the field values needed for comparison and restoration, identity labels and fingerprints. Recheck a failed subset when retrying, and consume its parent's retry right together with the new result. An Undo must match the verified state and available original relationships. Keep its outcome beside the original result. Enforce expiry on every request and [schedule cleanup](https://developer.wordpress.org/reference/functions/wp_schedule_single_event/). Purge owned records at opt-in removal.

## Validation Architecture

Run the existing WordPress administration and uninstall fixtures. Compare database snapshots across drafts, cancel, expiry, authorization changes, mixed writes, repeated submissions, failed history persistence and Undo. Include 301 checked shows, two neighbors and the existing status-preserving Trash test. Run native forms on both WordPress lines with keyboard, no scripts, long strings and a narrow viewport. Require the evidence in the installed ZIP rehearsal. No new package dependency.
