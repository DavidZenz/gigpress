---
phase: "30"
slug: draft-management-and-previews
status: verified
threats_open: 0
register_authored_at_plan_time: true
asvs_level: 1
created: "2026-12-29"
---

# Phase 30 security verification

The six plans each identify a trust boundary. The configured review uses level 1 checks and blocks at high severity. The evidence below covers `3cc3537`.

## Boundaries

WordPress authenticates each request. The configured GigPress capability allows staff to prepare drafts together. Public changes also require `publish_posts`. Review fields, uploaded rows, submitted IDs and saved preferences cannot grant either permission. Before any lasting publication decision, verify the site, owner, current authority and stored records.

| Threat | Category | Surface | Severity | Strategy | Evidence | Status |
| --- | --- | --- | --- | --- | --- | --- |
| T-30-01 | Tampering | Filters and copies | High | Mitigate | The [list](../../../../admin/show-list.php) rejects invalid visibility. [Entry tickets](../../../../admin/entry-publication.php) bind a copy to the login, site and a draft-only operation. [Copy checks](../../../../tests/compat/publication-entry.php) exercise changed intent, correction, replay, post settings and the original row. | Closed |
| T-30-02 | Information disclosure | Private listing | High | Mitigate | The [Shows request](../../../../admin/shows.php) requires a verified selection. The [preview](../../../../admin/draft-preview.php) rechecks access and the site-specific session nonce. No public selector is added. Only presentation markup survives. Browser checks cover no-store, private, noindex, signed-out access, a different login and a GET. The [upgrade fixture](../../../../tests/compat/updates/site.php) rejects a nonce for another site. | Closed |
| T-30-03 | Elevation of privilege | Publication and retry | High | Mitigate | The [publication channel](../../../../admin/bulk-publish.php) binds the reviewed IDs and failures. The [transaction](../../../../admin/bulk-apply.php) claims the review, checks current rows and saves the outcome together. [Fault injection](../../../../tests/compat/draft-publication.php) covers interrupted writes, stale rows, revoked access, report storage, retry, expiry and erasure. No inverse operation is available. | Closed |
| T-30-04 | Tampering | CSV review | High | Mitigate | [Confirmation](../../../../admin/csv-preview.php) reads the stored mode, checks authority, rejects changed intent and consumes the matching review. [Insertion](../../../../admin/csv.php) rechecks authorization. [Tests](../../../../tests/compat/hardening-import-preview.php) include saved profiles, old reviews, omitted rows, duplicates, replay and late permission changes. | Closed |
| T-30-05 | Information disclosure | Exports | High | Mitigate | [Export](../../../../admin/csv-export.php) uses a separate aggregate for counts. Both downloads retain the public row condition. [Checks](../../../../tests/compat/csv-export.php) cover a private sentinel, restricted preview and download, scoped omissions, Trash and named zones. | Closed |
| T-30-06 | Information disclosure | Test evidence | Medium | Mitigate | The [browser checks](../../../../tests/compat/ADMIN-BROWSER.md) use synthetic local accounts. The [recorded results](30-RESULTS.json) were checked for session paths and credentials. Local packages, screenshots, logs and login data are outside the repository. No release or remote write is part of this phase. | Closed |

## Additional upgrade check

The [upgrade coordinator](../../../../admin/db.php) now acquires the site lock before migrating an existing version and rechecks the markers under the lock. A busy request stops before modifying the schema or the journal. [Two-connection and stale-cache tests](../../../../tests/compat/upgrade-preservation-migrations.php) confirmed that a later request can complete or recognize the finished upgrade. No database field or public permission was added.

## Accepted risks log

None. No mitigation was waived. Review scope is the Phase 30 changes and their integration points. Operator-supplied themes and plugins remain trusted server-side code.
