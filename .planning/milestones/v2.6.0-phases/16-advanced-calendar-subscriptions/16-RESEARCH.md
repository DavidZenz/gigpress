# Phase 16 research

## Existing contracts

[Milestone findings](../../v2.6.0-research/FEATURES.md) and [Phase 09](../../v2.5.0-phases/09-filtered-all-dates-subscriptions/09-CONTEXT.md) establish the filtered route, HTTP status distinctions and event identity. The builder already shares its server preview with AJAX. Preserve the existing read-only GET form and WordPress save boundary.

- Parse each scalar using strict positive IDs. Keep the existing request check for repeated keys. The general public list parser silently drops bad members and would broaden a calendar. Resolve all entities per category in one ordered query and check the number of results. Set a limit of 25 entries per category before deduplication to bound query and URL sizes. Canonical decimal lists serialize directly in URLs, filenames and shortcodes.
- Use prepared membership predicates for both history ranking and every page. The preview can reuse the first page with a smaller limit for a read-only sample, bypassing event priming. Count with the same joins and effective caps. Keep Upcoming scalar and limit-aware.
- [CSV profiles](../../../../admin/csv-profiles.php) illustrate site-keyed user metadata, ownership, explicit changes and read-back verification. A preset stores only its name and normalized filters. Never resolve a private preset on a public request.
- [Public fixture](../../../../tests/compat/public-filtered-calendar.php) includes competitors differing in one dimension, inactive tours, cancellation revisions and tied pages. Replace obsolete list rejection with mixed invalid cases and positive membership. [Settings tests](../../../../tests/compat/administration-calendar.php) compare previews with HTTP responses. The browser suite exercises stale responses and native forms.

## Validation Architecture

Run the public and administration cells on disposable sites, browser acceptance with and without scripts, release tooling tests and the pinned offline rehearsal. Require the new cases within existing jobs and run the 5,000-row script on its own disposable installation. Preserve the 125 job names, both builds, manifest comparison and four upgrade sites.
