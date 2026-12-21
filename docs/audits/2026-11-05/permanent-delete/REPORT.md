# Permanent-delete follow-up

Implemented locally against the previously delivered 2.4.1 working tree. No deployment, subscription change, schema migration or production data access occurred. The earlier ZIP remains the historical artifact from the preceding hardening pass; this follow-up is an uncommitted source change.

## Behavior

Emptying show/tour trash and deleting unused artists/venues now require POST at both preview and confirmation. Old nonce-bearing GET links cannot delete. The UI uses explicit review buttons, exact per-type/total counts, a required acknowledgment, a counted “Permanently delete” button and a native Cancel button that works without checking the acknowledgment.

The trash preview explicitly covers all trashed shows/tours, independent of list filters. It records every reviewed ID and a hash of every full row in bounded pages; large reviews show the first 20 identities per type while retaining the exact total. A new preview replaces that user's previous review for the same operation.

Each review is private, user/site/operation-bound, expires in 15 minutes and stores a hash of an opaque token. Confirmation rechecks GigPress permissions, separate action nonces, target, acknowledgment, expiry and current data. The server compares exact IDs and values, not just a count: replacing a record with another at the same count is rejected. Database-backed compare-and-delete consumes the review before destructive SQL, so rollback, a crash or a lost response cannot re-arm it. Confirmation reads bypass stale option caches; reinstall/removal epochs invalidate old reviews.

Active and trashed shows both prevent artist/venue deletion. A surviving show referencing a trashed tour blocks that purge. Pending conversion journals protect their source tours, target artists, original/intended relationships and show records; malformed recovery data blocks deletion. Restore maps, conversion journals, linked WordPress posts, calendar UID records and unrelated entities remain unchanged. Permanently deleted records cannot be restored through Undo; Undo for retained records keeps its existing verification/retry behavior.

## Atomicity and recovery

Only reviewed IDs are deleted, in chunks, with matching trash-status/dependency predicates. All target tables and the shows dependency table must use InnoDB; otherwise the operation is blocked before data writes. Every affected count and absence readback is checked inside the transaction, then verified again after commit.

A failed delete/readback rolls back the whole transaction. If rollback and unchanged data can be verified, the UI reports a blocked operation and requires a fresh review. If the commit outcome cannot be established, it explicitly says some records may have been deleted and asks the administrator to check the current data before another review. It never automatically retries an uncertain commit.

Show saving, CSV row persistence, show/tour trash, Undo and conversion confirmation share the existing database advisory lock with permanent deletion and uninstall, held only for each operation and released in finally. This closes the plugin writer/dependency race; concurrent requests fail with recoverable busy feedback and preserve entry values/reusable import records. Independent direct SQL or third-party writers do not participate in this advisory protocol. No foreign keys, table conversions or archive-wide application cache were added.

This follows the separation between nonce checks and capabilities in [WordPress nonce guidance](https://developer.wordpress.org/apis/security/nonces/). The per-operation lock remains held across transaction commit and releases on connection termination, consistent with [MariaDB GET_LOCK semantics](https://mariadb.com/docs/server/reference/sql-functions/secondary-functions/miscellaneous-functions/get_lock).

## Verification

**PASS:** 264 hardening assertions; 1,164 administration assertions; 126 CSV/conversion assertions; all 11 preservation cases; full end-to-end workflows; 17 real HTTP deletion checks plus the case-set assertion. The 54 focused deletion checks passed on WordPress 7.0.8 / 7.1.4 × PHP 8.3.36 / 8.4.26 / 8.5.11. Baseline: WordPress 7.1.3 / PHP 8.3.36. No plugin errors were reported.

Named runtime checks and immutable runtime identities are recorded in [results.json](results.json). Final implementation/test hashes are in [source-hashes.json](source-hashes.json).

Coverage includes old/new GET routes, nonce/role/owner/target tampering, revoked permissions, explicit acknowledgment, cancellation, expiry, replaced reviews, same-count/different-ID changes, new/restored trash, active/trashed dependencies, pending/corrupt recovery journals, original recovery relationships, nontransactional tables, concurrent connections/imports/entry, second-delete failure, readback failure, commit failure, lost commit acknowledgment, post-commit readback failure and replay prevention.

Real authenticated HTTP tests exercise all three screens, POST preview/cancel/confirm, denied subscribers and exact surviving records. Browser review/cancellation used desktop, 390 px and 320 px; both mobile widths have no horizontal overflow. Preview focus is visible, Cancel works through Enter without acknowledgment, and result focus is retained. WordPress's notice relocation initially removed result focus; marking the result as an inline notice fixes that.

Screenshots: [desktop review](preview-desktop.png), [390 px](preview-390.png), [320 px](preview-320.png), [cancelled result](cancelled.png). [UI measurements](ui-observations.json) retain the intermediate focus measurement and the passing final check.

The first HTTP harness attempt referenced a fixture module at the wrong mounted path. Its [error is archived](initial-harness-error.json); the include was corrected and a clean real HTTP rerun was required. An older administration test assumed exactly two forms; it now validates the separate third review form and checks actual nesting/balanced tags. Assertions protecting selected data were retained.

Screen-reader sessions, production themes, nonparticipating third-party writers and ambiguous network commits on a real remote database were not exercised. Lost-acknowledgment tests simulate the database committing before the error response. No production safety certification or deployment is implied.

## Owned changes

- New flow: admin/permanent-delete.php.
- Routing/forms: admin/shows.php, admin/artists.php, admin/venues.php; existing permanent-delete handler names delegate to the guarded flow.
- Coordination: lib/mutation-lock.php, admin/handlers.php, admin/csv.php, admin/tour-conversion.php.
- Lifecycle/assets: admin/db.php, gigpress.php, scripts/gigpress-admin.js, css/gigpress-admin.css.
- Tests: hardening-permanent-delete.php, browser-permanent.php, the hardening/browser registries and runner; existing entity-guard and list-form expectations use the new legitimate workflow.
- Changelog/FAQ and this report. Earlier planning/browser changes and the preceding implementation are preserved.

The incremental runtime patch against the preceding ZIP is [permanent-delete-runtime.patch](permanent-delete-runtime.patch). Test and documentation changes are also present in the workspace.
