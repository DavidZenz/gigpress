# Phase 25 research · Timezone Foundations

December 27, 2026 · [Decisions](25-CONTEXT.md) · [Measured behavior](25-BASELINE.md) · [Research for the entire milestone](../../v2.9.0-research/SUMMARY.md)

## Architecture

1. **One local clock.** Extend [event boundaries](../../../../lib/event-time.php) with an optional named show zone. Resolve an empty value through [WordPress site time](https://developer.wordpress.org/reference/functions/wp_timezone_string/), including configured manual offsets. Only use the venue as a suggestion at entry. The calendar reader must never look up the latest venue default. Preserve ISO date-only, inclusive spans, UTC and the existing unknown-duration policy.
2. **Strict proposals and compatible reads.** Validate named input against [PHP identifiers](https://www.php.net/manual/en/datetimezone.listidentifiers.php). Check strict round trips and actual offset deltas with [bounded transitions](https://www.php.net/manual/en/datetimezone.gettransitions.php) around each instant. An explicit upper bound covers dates past 2038. Offset-only zones lack transitions. Keep existing reads deterministic for repeated historical times. Reuse the same check in the scheduler. Do not silently normalize a gap or change the global PHP timezone.
3. **Storage.** Schema 1.7 can add two short named-zone columns with empty defaults. [Bootstrap](../../../../admin/db.php) currently skips DDL at 1.6. Use the existing [WordPress table migration mechanism](https://developer.wordpress.org/plugins/creating-tables-with-plugins/) for historical paths. Avoid repeating artist or venue conversions for 1.6. Verify both columns, retain settings and confirm the final marker after a retry. Handle recognizable old journals without treating unknown metadata as a fresh site.
4. **Preview first.** [The existing editor](../../../../admin/new.php) restores submitted values after errors. Its [preparation function](../../../../admin/handlers.php) can create real records. Resolve and verify the clock before that boundary. Render a server-side preview even without scripts, keeping the local clock, UTC and site equivalents together. Revalidate it on save, including a changed venue default. Reuse existing nonce, capability and readiness checks.
5. **Related posts.** [WordPress](https://developer.wordpress.org/reference/functions/wp_insert_post/) infers GMT from a post date if GMT is absent. Supply the site-local and GMT strings for a new post at a timed performance, particularly across midnight or an overlap in the site timezone. Existing posts stay untouched.
6. **Compatibility.** Keep the runtime at 2.8.0. Use the reviewed ZIP with both [pinned hashes](../../../../tools/release/baseline.json). Installed tests must capture a 1.6 database before replacing the plugin. The release rehearsal in dist has different digests. Source fixtures remain useful for historical upgrades.

## Validation Architecture

Run the [compatibility runner](../../../../tests/compat/run.sh) against disposable WordPress and MariaDB sites. Extend time-calendar, current-1.6, settings-repeat, historical and editor regression cases. Use literal expected UTC values and stored rows. Test real forms with keyboard input and scripts disabled as well as enabled. Compare named and site-time shows after venue and site changes. Include a second run following a partial migration. Require core and PHP versions, assertion counts, error checks and cleanup. Full release qualification remains with Phase 28.

## Risks

- The existing [bulk fingerprint](../../../../admin/bulk-fields.php) includes whole rows. Empty new columns can affect pre-upgrade review records. Test continuity or protect old records explicitly. Preserve current slot, status and scheduling behavior until Phase 26.
- The [calendar state](../../../../lib/calendar-state.php) stores identities independently of the payload. Keep those keys and advance revisions only for changed content. Avoid extra queries in public loops.
- The unknown clock is exactly `00:00:01`. Real midnight and seconds ending in one are valid. A multi-day span may have different offsets on its endpoints. Validate each endpoint independently.
- The earlier [codebase map](../../../codebase/STACK.md) predates the supported runtimes. Use the plugin header and current test runner for versions.
