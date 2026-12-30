---
phase: "31"
slug: scheduled-announcements
status: verified
threats_open: 0
register_authored_at_plan_time: true
asvs_level: 1
created: "2026-12-30"
---

# Phase 31 security verification

The six plans identify one threat each. Review used the configured level 1 checks, with high severity as the blocking threshold, and verified the controls on `52b94b7`.

## Trust boundaries

| Boundary | Data and control |
| --- | --- |
| Publisher and Shows | WordPress authenticates each action. Editing a shared draft does not grant publishing access. A publisher needs the configured GigPress capability and `publish_posts` on this site. |
| Browser and stored review | The browser submits a signed command. Only the server-side selection and snapshot supply the IDs for a confirmation. Review and result records expire independently of the confirmed group. |
| Publisher and database | A site lock serializes changes. Transactions include the option record, show rows, review and result. Shared entries, the target performance, permissions, lock and deadlines are rechecked. |
| Database and visitor | A request gets one UTC cutoff. Only eligible public rows enter searches, counts, feeds and downloads. Neither a visitor nor an editor can pass a cutoff through a request parameter. |
| Test stack and distribution | The controllable clock is installed in a disposable container after CLI, ownership, site and loopback checks. The ZIP contains no fixture or browser runner. |

## Threat register

| Threat ID | Category | Component | Severity | Disposition | Mitigation and verification | Status |
| --- | --- | --- | --- | --- | --- | --- |
| T-31-01 | Information disclosure | Storage and public output | High | Mitigate | [Schema checks](../../../../admin/db.php) verify neutral defaults and a resumable upgrade. [Visibility](../../../../lib/publication.php) requires the correct state, deadline and revision for a scheduled show. The three SQL aliases, deleted rows, incomplete projections, legacy states and interrupted upgrades are exercised. | Closed |
| T-31-02 | Tampering | Local time | High | Mitigate | [Resolver](../../../../admin/announcement-time.php) checks scalar input, named choices or the site offset, strict wall times and the selected repeated instant. Validation covers both folds, gaps and fractional transitions. | Closed |
| T-31-03 | Elevation of privilege | Confirm and store | High | Mitigate | [Scope and nonce](../../../../admin/announcements.php), [locked transaction](../../../../admin/bulk-apply.php) and [verified projections](../../../../admin/announcement-store.php) reject wrong owners, extra fields, stale rows and lost authority. Partial writes, failed reports and a clock crossing before commit roll back. | Closed |
| T-31-04 | Tampering | Revisions and Undo | High | Mitigate | [Reviewed changes](../../../../admin/announcement-change.php) recheck the full member set, destination and clocks. Each decision rotates the revision. Concurrent publication, retries, old cancellation and Undo fail to reverse a later decision. Purging an original member leaves a survivor public. | Closed |
| T-31-05 | Information disclosure | Pending controls | High | Mitigate | [Server-rendered forms](../../../../admin/announcement-screen.php) escape labels and attributes, use POST for private actions and withhold the pending view without publisher access. A contributor could copy a show but could not manage its announcement. | Closed |
| T-31-06 | Tampering | Verification | High | Mitigate | [Matrix](../../../../tools/release/matrix.py) requires a clean source revision, package hashes, the exact named assertions and both installed browser results. [Negative tests](../../../../tools/release/test_release.py) reject missing, duplicate, false or mistyped evidence. | Closed |

## Accepted risks log

None. The guarantee covers fresh origin requests. External page caches and calendar clients can refresh later. Direct database writes outside GigPress are outside the application transaction.

## Security audit 2026-12-30

Six threats reviewed, six closed, zero open, zero transferred and zero waivers. See the [implementation review](31-REVIEW.md) and [execution evidence](31-RESULTS.json).
