# Phase 31 research

December 30, 2026 · [Context](31-CONTEXT.md) · [Architecture](../../../research/ARCHITECTURE.md)

## Timing and visibility

The [WordPress site timezone](https://developer.wordpress.org/reference/functions/wp_timezone/) can be a named zone or a fixed offset. Seed the selector with that concrete value. Use the existing strict calendar parser, [PHP timezone transitions](https://www.php.net/manual/en/datetimezone.gettransitions.php) and an exact round trip for each candidate UTC second. A gap yields no candidate. A fold yields two choices. Store the chosen wall time, zone, offset and integer UTC second. Never use a performance's unspecified-time sentinel for an announcement.

[WP-Cron](https://developer.wordpress.org/plugins/cron/) may run after the intended deadline. GigPress already captures a request second for every public day comparison. Compare each member's committed UTC second with that same cutoff in the common SQL predicate before ordering, paging and limiting. Read the actual current second again under the mutation lock to authorize writes. External caches and calendar refreshes can lag the origin.

## Data and concurrency

Use the existing additive upgrade journal for schema 1.9. Add a UTC second and an opaque revision to each show. Neutral defaults leave the old publication state and fingerprints unchanged. On the site options table, store one private, non-autoloaded record with the exact IDs and resolved clock per active group. The show columns project its deadline and revision into public queries. The group and every projection commit together. This avoids joins or per-show reads on the public path. Validate the complete projection before commit. No scheduled job is required for release.

A new revision invalidates pending decisions. Cancellation clears the instant and leaves a new revision on the draft so an old review or Undo cannot match it again. A draft copy starts with empty membership. Require publisher review for a scheduled change and protect shared artist, tour and venue updates. Preserve the existing rules for linked posts and calendar identities.

Use [WordPress nonces](https://developer.wordpress.org/apis/security/nonces/) for form origin, then check both capabilities, site, owner, action, saved selection, current row fingerprints and revision. A review is temporary and consumed with the write. A pending group is available to other current publishers. Recheck storage, lock ownership and current time before committing. Keep values escaped and IDs server-side.

## Validation Architecture

Use the [validation plan](31-VALIDATION.md) with the existing disposable site, installed browser and candidate runners. Inspect the query plan on a large result and compare exact ID sets across a 100-row boundary. Keep a test clock outside production HTTP input. Compare unmodified controls, filters, exports and output before and at the Vienna instant. Deliberately fail a group write and race two saved reviews. Exercise both supported WordPress lines and verify upgrades from the pinned 2.9.0 ZIP.
