---
phase: "29"
slug: publication-controls
status: verified
threats_open: 0
register_authored_at_plan_time: true
asvs_level: 1
created: "2026-12-29"
---

# Phase 29 security verification

The six plans identify one threat each. The configured review uses level 1 checks and blocks at high severity. The evidence below covers the publication changes through `8a3ea49`.

## Trust boundaries

- WordPress supplies the authenticated user, session and site. A form can request an action. The database supplies the current visibility, performance status and linked records.
- Staff with the configured capability share drafts. Public changes additionally require permission to publish posts. WordPress controls access to the article itself.
- Pages, name lookups, metadata and subscriptions serve visitors who have no workspace access. All of these paths must exclude private data before filtering or counting.
- Local tests use disposable sites, separate browser contexts and a temporary package. The [compatibility record](29-RESULTS.json) retains aggregate results, versions, checksums and runtime identifiers.

## Threat register

| Threat ID | Category | Component | Severity | Disposition | Mitigation and evidence | Status |
| --- | --- | --- | --- | --- | --- | --- |
| T-29-01 | Tampering | Upgrade | High | Mitigate | [Bootstrap](../../../../admin/db.php) checks types, defaults and journal state before enabling the plugin. [Interrupted upgrades](../../../../tests/compat/upgrade-preservation-migrations.php) include restarts on both sides of the default change. Public reads require an exact stored value. | Closed |
| T-29-02 | Information disclosure | Public readers | High | Mitigate | [Show and directory predicates](../../../../lib/publication.php) constrain rows before counts, dates, pagination or limits. [Isolation checks](../../../../tests/compat/publication-output.php) exercise direct IDs, links, subscriptions, staging, unbooked public names and legacy theme helpers with and without workspace access. [Signed-out requests](../../../../tests/compat/publication.cjs) compare real pages and feed validators. | Closed |
| T-29-03 | Elevation of privilege | Editor and related post | High | Mitigate | A [single-use form](../../../../admin/entry-publication.php) binds a public write to a site, user, session, show and linked directory data. The [handler](../../../../admin/handlers.php) verifies authority under the lock and again after post creation. [Entry tests](../../../../tests/compat/publication-entry.php) exercise permission changes, late failure, replay and article independence. | Closed |
| T-29-04 | Tampering | Shared edits and removal | High | Mitigate | [Directory checks](../../../../admin/publication.php) protect names shared by live and trashed public bookings. [Tests](../../../../tests/compat/publication-changes.php) cover shared edits, reorder, mixed selections, Trash, authorization changes and earlier Undo records. Article cleanup requires an actual deletion and permission for the affected show state. | Closed |
| T-29-05 | Elevation of privilege | Alternate writers and retries | High | Mitigate | [Bulk operations](../../../../admin/bulk-apply.php), [moves](../../../../admin/reschedule-apply.php), [dates](../../../../admin/schedule-save.php), [imports](../../../../admin/csv-preview.php) and [conversion](../../../../admin/tour-conversion.php) recheck permission. [Bulk tests](../../../../tests/compat/publication-bulk.php) exercise confirmation, changed state, retry and Undo. Both export formats select public shows. | Closed |
| T-29-06 | Information disclosure | Browser and build evidence | Medium | Mitigate | The [test procedure](../../../../tests/compat/ADMIN-BROWSER.md) uses local synthetic accounts and a private session path. Fixture cleanup removed the test services and volumes. The [rehearsal](29-ZIP-ACCEPTANCE.md) produced no approval bundle. The repository contains neither credentials nor test packages. | Closed |

## Accepted risks log

None. All six controls were verified against the implementation. No risk was waived or transferred.

## Security audit trail

During review, the tests reproduced a permission change inside the WordPress article callback and an outdated review after a directory change. Both now stop the save. An article deletion by a contributor also leaves the published row alone. The tests verify each condition against actual WordPress records.

## Sign-off

All six planned threats are closed. The result is limited to the changed publication workflow and the [tested environments](29-ZIP-ACCEPTANCE.md).
