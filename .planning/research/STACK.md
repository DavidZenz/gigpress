# Stack Research

GigPress 2.10.0 · Show Drafts and Scheduled Announcements · December 28, 2026

## Recommended stack

Keep the [supported runtimes](../../README.md), WordPress 7.0+ and PHP 8.3+. The installed 2.9.0 package already has the database, permission, time and feed primitives that this milestone needs. No new runtime library, service or build step is required.

| Concern | Existing component | Use in 2.10.0 |
| --- | --- | --- |
| Visibility | [Show schema and migration journal](../../admin/db.php), [bootstrap](../../gigpress.php) | Add independently verifiable publication data. Existing records keep their previous eligibility, including Trash and Undo history. Make every writer choose a state for new rows. |
| Authority | [Management setting](../../admin/settings.php), [show handlers](../../admin/handlers.php) | Preserve the site's configured management threshold. Check the agreed publication capability at the time of each public change. Check post creation and publication separately. |
| Review and retry | [Selection](../../admin/show-selection.php), [review storage](../../admin/bulk-store.php), [data lock](../../lib/mutation-lock.php) | Reuse site and user scoping, reviewed IDs, stale checks and recovery messages. The write lock alone cannot make a series of writes appear simultaneously to readers. |
| Time | [Clock validation](../../lib/event-time.php), [request clock and local day](../../lib/public-day.php) | Resolve one announcement to an absolute instant. Compare against a single clock reading across all queries in a response. Keep each performance's clock and date classification independent. |
| Public responses | [Feed handling](../../lib/feed-response.php), [calendar identities](../../lib/calendar-state.php) | Keep public membership and validators aligned. Preserve route-specific UIDs and event revisions. Keep private previews outside these responses. |
| Qualification | [Install and update harness](../../tests/compat/updates/compose.yaml), [job inventory](../../tools/release/matrix.py) | Use the pinned 2.9.0 assets, disposable sites, controllable time, existing browser tests, parsed feeds and packaged upgrades. |

## WordPress contracts

- The [table creation guide](https://developer.wordpress.org/plugins/creating-tables-with-plugins/) describes `dbDelta` and a stored schema version. Extend the existing checks for exact column definitions and interrupted migrations. Confirm the schema before exposing the new controls. A failed migration must leave a safe recovery path.
- [Capabilities](https://developer.wordpress.org/reference/functions/current_user_can/) express what the current account may do. [Nonces](https://developer.wordpress.org/apis/security/nonces/) protect a request against forgery and can be reused. Pair them with permission checks and a separate, single-use reviewed operation where a repeat would matter.
- A [REST permission callback](https://developer.wordpress.org/rest-api/extending-the-rest-api/adding-custom-endpoints/) can authorize a specific preview request. A [private, no-store response](https://developer.wordpress.org/reference/functions/wp_get_nocache_headers/) protects its contents from reuse. Test the actual HTTP headers as well as the PHP result.
- [WordPress site time](https://developer.wordpress.org/reference/functions/wp_timezone/) can supply the initial choice for an announcement. Retain the selected zone and resolved instant through site-setting changes. Show a named zone or explicit offset in the review.
- [WP-Cron](https://developer.wordpress.org/plugins/cron/) may run after the intended time when traffic is low. Use the first eligible request for visibility. If background cleanup is needed, [single events](https://developer.wordpress.org/reference/functions/wp_schedule_single_event/) take UTC timestamps and can suppress similar jobs close together. Pass the site, announcement identity and revision and [recheck current state](https://developer.wordpress.org/reference/functions/check_and_publish_future_post/) when the job fires.

## Alternatives considered

| Alternative | Decision for planning |
| --- | --- |
| Treat the linked WordPress post as the show | A show may have no post or share one with other dates. The installed tests also show that a post can be private while the show is public. Keep separate lifecycles. |
| Add Draft and Scheduled to the performance status menu | A sold-out or cancelled performance still needs a publication state. Reusing the status loses that information and interferes with Undo. |
| One scheduled job per show | Individual callbacks can expose only part of a tour. Store a common release instant and require a complete, verified set before the announcement can become visible. |
| Public preview URLs, a hosted queue or a page-cache dependency | An authenticated preview and a common public query rule suffice. A CDN or subscriber can still delay observing a change. Document this limit. |

## Compatibility checkpoints

The [2.9.0 release](https://github.com/DavidZenz/gigpress/releases/tag/2.9.0) is pinned in [baseline.json](../../tools/release/baseline.json). Repeat the WordPress 7.0 and 7.1 tests across PHP 8.3–8.6. Retain the previous 23- and 24-column CSV formats, site-local and named-zone times, template overrides, saved filters and old subscription URLs. Require the complete [release process](../../docs/releasing.md) for a candidate. The baseline checks here describe the shipped version only.
